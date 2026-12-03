<?php

defined('ABSPATH') || exit;

/**
 * Reads every clause once and files each under its parent, so rendering the tree needs one query instead of one per clause.
 * $statuses null keeps WordPress's default visibility for the current user; the shared cached copy passes 'publish'.
 */
function bcm_bylaw_clause_index($statuses = null)
{
    $args = [
        'post_type'   => 'bylaw_clause',
        'numberposts' => -1,
        'orderby'     => ['date' => 'DESC', 'ID' => 'ASC'],
    ];

    if ($statuses !== null) {
        $args['post_status'] = $statuses;
    }

    $index = ['roots' => [], 'children' => []];

    foreach (get_posts($args) as $position => $clause) {
        $parent = rtrim((string) get_post_meta($clause->ID, 'parent_clause', true));
        $entry  = [$position, $clause, bcm_title_sort_key($clause->post_title)];

        if ($parent === '' || $parent === '0') {
            $index['roots'][] = $entry;
        } else {
            $index['children'][strtolower($parent)][] = $entry;
        }
    }

    return $index;
}

/**
 * Orders sibling clauses by title key, then by query position. Positions where a title part doesn't fit its slot are
 * re-keyed from the numbering style of all the titled siblings there.
 */
function bcm_sort_clause_entries(array $entries)
{
    $off_pattern = [];
    foreach ($entries as $entry) {
        if (!$entry[1]->post_title) continue;
        foreach ($entry[2] as $at => $value) {
            if ($value >= BCM_SORT_OFF_PATTERN) $off_pattern[$at] = true;
        }
    }

    foreach (array_keys($off_pattern) as $at) {
        $column = [];
        foreach ($entries as $i => $entry) {
            if ($entry[1]->post_title && isset($entry[2][$at])) {
                $column[$i] = bcm_title_parts($entry[1]->post_title)[$at];
            }
        }
        foreach (bcm_sibling_part_values($column) as $i => $value) {
            $entries[$i][2][$at] = $value;
        }
    }

    usort($entries, function ($a, $b) {
        return ($a[2] <=> $b[2]) ?: ($a[0] <=> $b[0]);
    });

    return $entries;
}

function bcm_render_bylaw_tree($parent_id = 0, $depth = 0, $group = null, $index = null, $statuses = null)
{
    if ($index === null) {
        $index = bcm_bylaw_clause_index($statuses);
    }

    $entries = ($parent_id === 0)
        ? $index['roots']
        : (isset($index['children'][strtolower((string) $parent_id)]) ? $index['children'][strtolower((string) $parent_id)] : []);

    if ($depth === 0 && $group) {
        $entries = array_values(array_filter($entries, function ($entry) use ($group) {
            return strcasecmp(rtrim((string) get_post_meta($entry[1]->ID, 'bylaw_group', true)), rtrim((string) $group)) === 0;
        }));
    }

    if (!$entries) return;

    foreach (bcm_sort_clause_entries($entries) as $entry) {
        $clause       = $entry[1];
        $section      = get_post_meta($clause->ID, 'section_id', true);
        $content      = $clause->post_content;
        $parent       = get_post_meta($clause->ID, 'parent_clause', true);

        // Build vote tooltip
        $vote_marker = bcm_generate_vote_tooltip($clause->ID);

        if ((int)$clause->ID === (int)$parent) continue;

        $anchor_id = sanitize_title($section ?: $clause->ID);
        $margin    = 20 * (int)$depth;

        // Store content in data attribute for searching
        $search_content = wp_strip_all_tags($content);

        echo "\n" . '<div class="bylaw-clause" id="clause-' . esc_attr($anchor_id) . '" data-id="' . esc_attr($clause->ID) . '" data-parent="' . esc_attr($parent ?: 0) . '" data-content="' . esc_attr(strtolower($search_content)) . '" style="margin-left:' . esc_attr($margin) . 'px;">';
        echo "\n  <div class=\"bylaw-label-wrap\">";
        echo "\n    <div class=\"bylaw-label-text\">";

        // Section number rendered via data attribute + CSS ::before to prevent TranslatePress translation
        echo "\n      <span class=\"bylaw-section-id\" data-no-translation data-section=\"" . esc_attr($section) . ".\"></span>";
        $filtered_content = apply_filters('the_content', $content);
        echo wp_kses_post($filtered_content);
        if (!empty($vote_marker)) {
            echo wp_kses_post($vote_marker);
        }

        echo "\n    </div>";
        echo "\n  </div>";
        echo "\n</div>\n";

        bcm_render_bylaw_tree($clause->ID, $depth + 1, $group, $index, $statuses);
    }
}

/** Generates a tooltip for the vote information of a Bylaw Clause.
 * This function retrieves the vote date, reference, and URL from the post meta of the given clause ID.
 * If any of these values are present, it constructs a tooltip string with the relevant information.
 * The tooltip is returned as a span element with the class 'vote-tooltip', which can be styled with CSS.
 * If no vote information is available, an empty string is returned.
 */
function bcm_generate_vote_tooltip($clause_id)
{
    $vote_date = get_post_meta($clause_id, 'vote_date', true);
    $vote_ref  = get_post_meta($clause_id, 'vote_reference', true);
    $vote_url  = get_post_meta($clause_id, 'vote_url', true);

    if (!$vote_date && !$vote_ref && !$vote_url) return '';

    $tooltip_parts = [];
    if ($vote_date) $tooltip_parts[] = 'Date: ' . esc_html($vote_date);
    if ($vote_ref)  $tooltip_parts[] = 'Reference: ' . esc_html($vote_ref);
    if ($vote_url)  $tooltip_parts[] = 'URL: <a href="' . esc_url($vote_url) . '" target="_blank" rel="noopener noreferrer">' . esc_html($vote_url) . '</a>';

    // Return tooltip safely inside span
    return '<span class="vote-tooltip">[ref]<span class="tooltip-content">' . implode('<br />', $tooltip_parts) . '</span></span>';
}
