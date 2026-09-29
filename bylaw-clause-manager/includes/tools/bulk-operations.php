<?php

defined('ABSPATH') || exit;

/**
 * Identify which numbering sequence a section ID belongs to: plain number, single letter
 * (a-z, either case), or roman numeral. Returns null for anything else (free text section IDs
 * are never auto-renumbered). Reuses this plugin's own bcm_roman_to_int() (functions.php),
 * which is case-insensitive and returns false, not null, for an invalid numeral.
 *
 * @param string $value
 * @return string|null 'number', 'letter', 'roman', or null.
 */
function bcm_section_sequence_type($value)
{
    $value = (string) $value;

    if ($value === '') {
        return null;
    }
    if (ctype_digit($value)) {
        return 'number';
    }
    if (preg_match('/^[a-zA-Z]$/', $value)) {
        return 'letter';
    }
    if (preg_match('/^[ivxlcdmIVXLCDM]+$/', $value) && bcm_roman_to_int($value) !== false) {
        return 'roman';
    }

    return null;
}

/**
 * Returns a section ID's position within its sequence type, for ordering siblings.
 *
 * @param string $value
 * @param string $type 'number', 'letter', or 'roman'.
 * @return int
 */
function bcm_section_sequence_position($value, $type)
{
    switch ($type) {
        case 'number':
            return (int) $value;
        case 'letter':
            return ord(strtolower($value)) - ord('a') + 1;
        case 'roman':
            $int = bcm_roman_to_int($value);
            return false === $int ? 0 : (int) $int;
        default:
            return 0;
    }
}

/**
 * Steps a section ID forward or backward within its sequence type.
 *
 * @param string $value
 * @param string $type  'number', 'letter', or 'roman'.
 * @param int    $delta Usually -1 (shift back after a deletion) or +1.
 * @return string|null New section ID, or null if the step would go out of range.
 */
function bcm_section_sequence_step($value, $type, $delta)
{
    $position = bcm_section_sequence_position($value, $type) + $delta;

    if ($position < 1) {
        return null;
    }

    // bcm_int_to_roman() only accepts a genuine int and requires $position <= 3999; both hold here.
    $is_upper = $value === strtoupper($value) && $value !== strtolower($value);

    switch ($type) {
        case 'number':
            return (string) $position;
        case 'letter':
            if ($position > 26) {
                return null;
            }
            $letter = chr(ord('a') + $position - 1);
            return $is_upper ? strtoupper($letter) : $letter;
        case 'roman':
            $roman = bcm_int_to_roman($position);
            if (false === $roman) {
                return null;
            }
            return $is_upper ? $roman : strtolower($roman);
        default:
            return null;
    }
}

/**
 * Preview deleting a clause and shifting every later sibling (and each one's whole subtree, via
 * the same rename-cascade engine bcm_execute_bulk_rename() uses) back by one step.
 *
 * Read-only: does not trash anything, so its own "does the new title already exist" check
 * deliberately excludes the clause being deleted (still present in the database at preview time,
 * but gone by the time these renames actually run).
 *
 * @param int $clause_id The clause to delete.
 * @return array|WP_Error {
 *     clause_id, clause_title, group: the clause being deleted.
 *     shifts: one row per shifting sibling — its own old/new title and section ID, plus how many
 *             descendant clauses will cascade with it.
 * }
 */
function bcm_preview_delete_and_renumber($clause_id)
{
    $clause_id = absint($clause_id);
    $clause = get_post($clause_id);

    if (!$clause || $clause->post_type !== 'bylaw_clause') {
        return new WP_Error('not_found', __('Clause not found.', 'bylaw-clause-manager'));
    }

    $children = get_posts([
        'post_type'      => 'bylaw_clause',
        'posts_per_page' => -1,
        'post_status'    => ['publish', 'draft', 'pending', 'private'],
        'fields'         => 'ids',
        'meta_query'     => [['key' => 'parent_clause', 'value' => $clause_id, 'compare' => '=']],
    ]);
    if (!empty($children)) {
        return new WP_Error('has_children', sprintf(
            /* translators: 1: clause title, 2: number of direct sub-clauses */
            __('"%1$s" has %2$d sub-clause(s). Delete or move them first — deleting a clause with children would orphan them.', 'bylaw-clause-manager'),
            get_the_title($clause),
            count($children)
        ));
    }

    $group = get_post_meta($clause_id, 'bylaw_group', true);
    $section_id = get_post_meta($clause_id, 'section_id', true);
    $parent_id = get_post_meta($clause_id, 'parent_clause', true);

    $type = bcm_section_sequence_type($section_id);
    if ($type === null) {
        return new WP_Error('not_sequential', sprintf(
            __('"%s" has a non-sequential section ID ("%s") and can\'t be auto-renumbered.', 'bylaw-clause-manager'),
            get_the_title($clause),
            $section_id ?: '—'
        ));
    }

    // Siblings: same parent (or same root level if no parent), same group, excluding the clause itself.
    $sibling_args = [
        'post_type'      => 'bylaw_clause',
        'posts_per_page' => -1,
        'post_status'    => ['publish', 'draft', 'pending', 'private'],
        'post__not_in'   => [$clause_id],
        'meta_query'     => [
            'relation' => 'AND',
            ['key' => 'bylaw_group', 'value' => $group, 'compare' => '='],
            $parent_id
                ? ['key' => 'parent_clause', 'value' => $parent_id, 'compare' => '=']
                : ['key' => 'parent_clause', 'compare' => 'NOT EXISTS'],
        ],
    ];
    $siblings = get_posts($sibling_args);

    $own_position = bcm_section_sequence_position($section_id, $type);
    $later = [];

    foreach ($siblings as $sibling) {
        $sibling_section = get_post_meta($sibling->ID, 'section_id', true);
        $sibling_type = bcm_section_sequence_type($sibling_section);

        if ($sibling_type !== $type) {
            continue; // A differently-typed sibling (or free-text) is left exactly as it is.
        }
        if (bcm_section_sequence_position($sibling_section, $type) > $own_position) {
            $later[] = ['post' => $sibling, 'section' => $sibling_section];
        }
    }

    // Ascending by position: shift the nearest gap first, so each step's target slot is already free.
    usort($later, function ($a, $b) use ($type) {
        return bcm_section_sequence_position($a['section'], $type) <=> bcm_section_sequence_position($b['section'], $type);
    });

    $shifts = [];
    $reserved_titles = []; // new titles this batch itself is about to free up or claim.

    foreach ($later as $entry) {
        $new_section = bcm_section_sequence_step($entry['section'], $type, -1);
        if (null === $new_section) {
            return new WP_Error('out_of_range', sprintf(
                __('Could not shift "%s" back — it would go out of range.', 'bylaw-clause-manager'),
                get_the_title($entry['post'])
            ));
        }

        // The sibling's own title, with only its own last segment (== its section ID) replaced.
        $old_title = get_the_title($entry['post']);
        $new_title = substr($old_title, 0, -strlen($entry['section'])) . $new_section;

        // A real conflict is a clause holding $new_title that is neither the doomed clause (about
        // to be trashed) nor another sibling in this same batch (about to move out of the way).
        if (
            $new_title !== $old_title
            && !in_array($new_title, $reserved_titles, true)
            && bcm_clause_title_exists($new_title, $group, $clause_id)
        ) {
            return new WP_Error('shift_conflict', sprintf(
                __('Renumbering "%1$s" to "%2$s" failed: a clause with that title already exists.', 'bylaw-clause-manager'),
                $old_title,
                $new_title
            ));
        }
        $reserved_titles[] = $old_title;

        $shifts[] = [
            'old_title'        => $old_title,
            'new_title'        => $new_title,
            'old_section_id'   => $entry['section'],
            'new_section_id'   => $new_section,
            'descendant_count' => count(bcm_get_clauses_by_prefix($old_title, $group)) - 1,
        ];
    }

    return [
        'clause_id'    => $clause_id,
        'clause_title' => get_the_title($clause),
        'group'        => $group,
        'shifts'       => $shifts,
    ];
}

/**
 * Executes bcm_preview_delete_and_renumber(): trashes the target clause first — clearing its
 * title out of the way — then shifts every later sibling (and its whole subtree, via the
 * already-proven bcm_execute_bulk_rename() cascade) back one step, nearest gap first.
 *
 * @param int $clause_id The clause to delete.
 * @return array|WP_Error {clause_id, clause_title, renamed: int, trashed: bool}
 */
function bcm_execute_delete_and_renumber($clause_id)
{
    $preview = bcm_preview_delete_and_renumber($clause_id);
    if (is_wp_error($preview)) {
        return $preview;
    }

    $trashed = wp_trash_post($preview['clause_id']);
    if (!$trashed) {
        return new WP_Error('trash_failed', sprintf(
            __('Could not move "%s" to the trash. Nothing was renumbered.', 'bylaw-clause-manager'),
            $preview['clause_title']
        ));
    }

    $renamed_count = 0;
    foreach ($preview['shifts'] as $row) {
        $result = bcm_execute_bulk_rename($row['old_title'], $row['new_title'], $preview['group']);
        if (is_wp_error($result)) {
            return new WP_Error('shift_failed', sprintf(
                __('"%1$s" was trashed, but renumbering "%2$s" to "%3$s" failed: %4$s. Remaining clauses were not renumbered — please check the tree by hand.', 'bylaw-clause-manager'),
                $preview['clause_title'],
                $row['old_title'],
                $row['new_title'],
                $result->get_error_message()
            ));
        }
        $renamed_count += count($result['success']);
    }

    bcm_clear_bylaw_cache($preview['clause_id']);

    return [
        'clause_id'    => $preview['clause_id'],
        'clause_title' => $preview['clause_title'],
        'renamed'      => $renamed_count,
        'trashed'      => true,
    ];
}

/**
 * Check if a clause title already exists in a bylaw group.
 *
 * @param string $title The title to check.
 * @param string $group The bylaw group.
 * @param int    $exclude_id Optional post ID to exclude from check.
 * @return bool True if exists, false if available.
 */
function bcm_clause_title_exists($title, $group, $exclude_id = 0)
{
    $args = [
        'post_type'      => 'bylaw_clause',
        'post_status'    => ['publish', 'draft', 'pending', 'private'],
        'title'          => $title,
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_query'     => [
            [
                'key'     => 'bylaw_group',
                'value'   => $group,
                'compare' => '='
            ]
        ]
    ];

    if ($exclude_id) {
        $args['post__not_in'] = [$exclude_id];
    }

    $existing = get_posts($args);
    return !empty($existing);
}

/**
 * Get all clauses matching a title prefix in a group.
 *
 * @param string $prefix The title prefix to match.
 * @param string $group  The bylaw group.
 * @return array Array of WP_Post objects.
 */
function bcm_get_clauses_by_prefix($prefix, $group)
{
    $args = [
        'post_type'      => 'bylaw_clause',
        'posts_per_page' => -1,
        'post_status'    => ['publish', 'draft', 'pending', 'private'],
        'orderby'        => 'title',
        'order'          => 'ASC',
        'meta_query'     => [
            [
                'key'     => 'bylaw_group',
                'value'   => $group,
                'compare' => '='
            ]
        ]
    ];

    $all_posts = get_posts($args);

    // Filter by prefix
    return array_filter($all_posts, function ($post) use ($prefix) {
        $title = get_the_title($post);
        return $title === $prefix || strpos($title, $prefix . '_') === 0;
    });
}

/**
 * Calculate new title by replacing the old prefix with new prefix.
 *
 * @param string $old_title  Current title.
 * @param string $old_prefix Old prefix to replace.
 * @param string $new_prefix New prefix.
 * @return string New title.
 */
function bcm_calculate_new_title($old_title, $old_prefix, $new_prefix)
{
    if ($old_title === $old_prefix) {
        return $new_prefix;
    }

    // Replace prefix portion
    if (strpos($old_title, $old_prefix . '_') === 0) {
        return $new_prefix . substr($old_title, strlen($old_prefix));
    }

    return $old_title;
}

/**
 * Calculate new section ID based on title change.
 *
 * @param string $old_section_id Current section ID.
 * @param string $old_title      Old title.
 * @param string $new_title      New title.
 * @return string New section ID.
 */
function bcm_calculate_new_section_id($old_section_id, $old_title, $new_title)
{
    // Extract the last segment from titles
    $old_parts = explode('_', $old_title);
    $new_parts = explode('_', $new_title);

    $old_last = end($old_parts);
    $new_last = end($new_parts);

    // If section ID matches old last segment, update it
    if ($old_section_id === $old_last) {
        return $new_last;
    }

    return $old_section_id;
}

/**
 * Preview bulk rename operation without making changes.
 *
 * @param string $old_prefix Old title prefix.
 * @param string $new_prefix New title prefix.
 * @param string $group      Bylaw group.
 * @return array|WP_Error Preview data or error.
 */
function bcm_preview_bulk_rename($old_prefix, $new_prefix, $group)
{
    // Validate inputs
    if (empty($old_prefix) || empty($new_prefix) || empty($group)) {
        return new WP_Error('invalid_input', __('All fields are required.', 'bylaw-clause-manager'));
    }

    if ($old_prefix === $new_prefix) {
        return new WP_Error('same_prefix', __('Old and new prefixes are the same.', 'bylaw-clause-manager'));
    }

    // Check if new base title already exists
    if (bcm_clause_title_exists($new_prefix, $group)) {
        return new WP_Error('title_exists', sprintf(
            __('A clause with title "%s" already exists in this group.', 'bylaw-clause-manager'),
            $new_prefix
        ));
    }

    // Get all clauses to rename
    $clauses = bcm_get_clauses_by_prefix($old_prefix, $group);

    if (empty($clauses)) {
        return new WP_Error('no_clauses', sprintf(
            __('No clauses found with prefix "%s".', 'bylaw-clause-manager'),
            $old_prefix
        ));
    }

    // Build preview data
    $preview = [];
    $new_titles_map = []; // old_id => new_title for parent lookups

    // First pass: calculate all new titles
    foreach ($clauses as $clause) {
        $old_title = get_the_title($clause);
        $new_title = bcm_calculate_new_title($old_title, $old_prefix, $new_prefix);
        $new_titles_map[$clause->ID] = $new_title;

        // Check for conflicts with existing titles (outside our rename set)
        if ($old_title !== $new_prefix && bcm_clause_title_exists($new_title, $group, $clause->ID)) {
            return new WP_Error('conflict', sprintf(
                __('Conflict: "%s" would become "%s" which already exists.', 'bylaw-clause-manager'),
                $old_title,
                $new_title
            ));
        }
    }

    // Second pass: build full preview with parent info
    foreach ($clauses as $clause) {
        $old_title = get_the_title($clause);
        $new_title = $new_titles_map[$clause->ID];
        $old_section_id = get_post_meta($clause->ID, 'section_id', true);
        $new_section_id = bcm_calculate_new_section_id($old_section_id, $old_title, $new_title);

        $old_parent_id = get_post_meta($clause->ID, 'parent_clause', true);
        $old_parent_title = $old_parent_id ? get_the_title($old_parent_id) : '';
        $new_parent_title = $old_parent_title;

        // If parent is in our rename set, show its new title
        if ($old_parent_id && isset($new_titles_map[$old_parent_id])) {
            $new_parent_title = $new_titles_map[$old_parent_id];
        }

        $preview[] = [
            'id'               => $clause->ID,
            'old_title'        => $old_title,
            'new_title'        => $new_title,
            'old_section_id'   => $old_section_id,
            'new_section_id'   => $new_section_id,
            'old_parent_id'    => $old_parent_id,
            'old_parent_title' => $old_parent_title,
            'new_parent_title' => $new_parent_title,
            'parent_changed'   => $old_parent_title !== $new_parent_title,
        ];
    }

    return $preview;
}

/**
 * Execute bulk rename operation.
 *
 * @param string $old_prefix Old title prefix.
 * @param string $new_prefix New title prefix.
 * @param string $group      Bylaw group.
 * @return array|WP_Error Results or error.
 */
function bcm_execute_bulk_rename($old_prefix, $new_prefix, $group)
{
    // Run preview first to validate
    $preview = bcm_preview_bulk_rename($old_prefix, $new_prefix, $group);

    if (is_wp_error($preview)) {
        return $preview;
    }

    $results = [
        'success' => [],
        'failed'  => [],
    ];

    // Build ID-to-new-title map for parent updates
    $id_to_new_title = [];
    foreach ($preview as $item) {
        $id_to_new_title[$item['id']] = $item['new_title'];
    }

    // Execute updates
    foreach ($preview as $item) {
        $update_result = wp_update_post([
            'ID'         => $item['id'],
            'post_title' => $item['new_title'],
            'post_name'  => sanitize_title($item['new_title']),
        ], true);

        if (is_wp_error($update_result)) {
            $results['failed'][] = [
                'id'    => $item['id'],
                'title' => $item['old_title'],
                'error' => $update_result->get_error_message(),
            ];
            continue;
        }

        // Update section ID
        update_post_meta($item['id'], 'section_id', $item['new_section_id']);

        $results['success'][] = [
            'id'        => $item['id'],
            'old_title' => $item['old_title'],
            'new_title' => $item['new_title'],
        ];
    }

    return $results;
}
