<?php

defined('ABSPATH') || exit;

function bcm_normalize_clause_title($title)
{
    return strtolower(str_replace('.', '_', $title));
}

/**
 * The parent changes one bylaw group needs so that each clause sits under the clause its title names: `2_g_i` under
 * `2_g`. Titles are matched inside the group only, in either `_` or `.` form. A clause whose parent title isn't in
 * the group, or is held by more than one clause there, is left as it is.
 *
 * @param string $group Bylaw group key.
 * @return array{changes: array<int,array{id:int,title:string,from:int,from_title:string,to:int,to_title:string}>, unmatched: int, ambiguous: string[]}
 */
function bcm_plan_parent_fixes($group)
{
    $posts = get_posts([
        'post_type'   => 'bylaw_clause',
        'numberposts' => -1,
        'post_status' => ['draft', 'publish', 'pending', 'future', 'private'],
        'meta_key'    => 'bylaw_group',
        'meta_value'  => (string) $group,
    ]);

    $by_title = [];
    $titles   = [];
    foreach ($posts as $post) {
        $key              = bcm_normalize_clause_title($post->post_title);
        $by_title[$key][] = (int) $post->ID;
        $titles[$post->ID] = $post->post_title;
    }

    $plan = ['changes' => [], 'unmatched' => 0, 'ambiguous' => []];
    foreach ($posts as $post) {
        $parts = preg_split('/[_\.]/', $post->post_title);
        if (count($parts) <= 1) {
            continue;
        }
        array_pop($parts);
        $parent_key = strtolower(implode('_', $parts));

        if (empty($by_title[$parent_key])) {
            $plan['unmatched']++;
            continue;
        }
        if (count($by_title[$parent_key]) > 1) {
            $plan['ambiguous'][$parent_key] = $parent_key;
            continue;
        }

        $parent_id = $by_title[$parent_key][0];
        $current   = (int) get_post_meta($post->ID, 'parent_clause', true);
        if ($current !== $parent_id) {
            $plan['changes'][] = [
                'id'         => (int) $post->ID,
                'title'      => $post->post_title,
                'from'       => $current,
                'from_title' => $current ? (string) ($titles[$current] ?? get_the_title($current)) : '',
                'to'         => $parent_id,
                'to_title'   => $titles[$parent_id],
            ];
        }
    }
    $plan['ambiguous'] = array_values($plan['ambiguous']);

    return $plan;
}

/**
 * Applies bcm_plan_parent_fixes() to one bylaw group, worked out afresh, and refreshes the public bylaw pages.
 *
 * @param string $group Bylaw group key.
 * @return int How many clauses got a new parent.
 */
function bcm_apply_parent_fixes($group)
{
    $plan = bcm_plan_parent_fixes($group);
    foreach ($plan['changes'] as $change) {
        update_post_meta($change['id'], 'parent_clause', $change['to']);
    }
    if (!empty($plan['changes'])) {
        bcm_bump_bylaw_cache();
    }
    return count($plan['changes']);
}

/** Sort-key values at or above this mark a title part that doesn't fit the number/letter/roman slot of its position. */
const BCM_SORT_OFF_PATTERN = 900000;

/** Splits a clause title into its upper-cased parts: `2_g_i` gives 2, G, I. */
function bcm_title_parts($title)
{
    return preg_split('/[\.\-_]/', strtoupper(trim($title)));
}

/** Title sorting function for Bylaw Clauses.
 * This function generates a sort key array based on the hierarchical parts of the title.
 * It supports numeric, single-letter, and Roman numeral components.
 */
function bcm_title_sort_key($title)
{
    if (!$title) return [999999];

    $parts = bcm_title_parts($title);
    $key = [];

    // Define repeating pattern
    $pattern = ['ordinal', 'alpha', 'roman'];

    foreach ($parts as $index => $part) {
        $type = $pattern[$index % count($pattern)];

        switch ($type) {
            case 'ordinal':
                $key[] = is_numeric($part) ? (int)$part : 900000 + crc32($part);
                break;

            case 'alpha':
                if (preg_match('/^[A-Z]$/', $part)) {
                    $key[] = ord($part) - ord('A'); // A = 0
                } else {
                    $key[] = 900000 + crc32($part);
                }
                break;

            case 'roman':
                $roman = bcm_roman_to_int($part);
                $key[] = $roman !== false ? $roman : (900000 + crc32($part));
                break;
        }
    }

    return $key;
}

/**
 * Sort values for the parts sibling clauses hold at one position, keyed as given. Used where a part doesn't fit the slot
 * its position calls for, such as letters straight under a roman numeral: the numbering style is read from all the
 * siblings, in this order: all numbers, all single letters, all roman numerals, else natural text order.
 */
function bcm_sibling_part_values(array $parts)
{
    $all = function ($test) use ($parts) {
        foreach ($parts as $part) {
            if (!$test($part)) return false;
        }
        return true;
    };

    if ($all('is_numeric')) {
        return array_map('intval', $parts);
    }

    if ($all(function ($part) { return (bool) preg_match('/^[A-Z]$/', $part); })) {
        return array_map(function ($part) { return ord($part) - ord('A'); }, $parts);
    }

    if ($all(function ($part) { return bcm_roman_to_int($part) !== false; })) {
        return array_map('bcm_roman_to_int', $parts);
    }

    $sorted = array_values(array_unique($parts));
    usort($sorted, 'strnatcasecmp');
    $rank = array_flip($sorted);

    return array_map(function ($part) use ($rank) { return $rank[$part]; }, $parts);
}

/** Converts a Bylaw Clause sequence string to an integer for sorting.
 * Handles numeric sequences, single letters, and Roman numerals.
 * Returns a large integer for non-standard sequences to ensure they sort last.
 *
 * @param string $seq
 * @return int
 */
function bcm_sequence_to_int($seq)
{
    if (!$seq) return 999999;

    $seq = trim($seq);
    $lower = strtolower($seq);

    // Numeric
    if (is_numeric($seq)) return (int)$seq;

    // Single letter
    if (preg_match('/^[a-zA-Z]$/', $seq)) {
        return ord($lower) - ord('a') + 1000;
    }

    // Roman numerals
    $roman_value = bcm_roman_to_int($seq);
    if ($roman_value !== false) {
        return 2000 + $roman_value;
    }

    // Fallback
    return 900000 + crc32($seq);
}

/** Converts a Roman numeral string to an integer.
 * This function supports standard Roman numeral notation and returns false for invalid input.
 * It handles both uppercase and lowercase letters, and trims whitespace.
 * It uses a mapping of Roman numeral symbols to their integer values.
 */
function bcm_roman_to_int($roman)
{
    $roman = strtoupper(trim($roman));
    if (!$roman) return false;

    $map = [
        'M' => 1000,
        'CM' => 900,
        'D' => 500,
        'CD' => 400,
        'C' => 100,
        'XC' => 90,
        'L' => 50,
        'XL' => 40,
        'X' => 10,
        'IX' => 9,
        'V' => 5,
        'IV' => 4,
        'I' => 1,
    ];

    $i = 0;
    $value = 0;
    while ($i < strlen($roman)) {
        if ($i + 1 < strlen($roman) && isset($map[substr($roman, $i, 2)])) {
            $value += $map[substr($roman, $i, 2)];
            $i += 2;
        } elseif (isset($map[$roman[$i]])) {
            $value += $map[$roman[$i]];
            $i++;
        } else {
            return false; // invalid character
        }
    }

    return $value;
}

/** Converts an integer to a Roman numeral string. 
 * This function supports integers from 1 to 3999, as Roman numerals are not typically used for larger numbers.
 * It returns false for out-of-range values or non-integer inputs.
 */
function bcm_int_to_roman($number)
{
    if (!is_int($number) || $number <= 0 || $number > 3999) {
        return false; // Out of standard Roman numeral range
    }

    $map = [
        'M'  => 1000,
        'CM' => 900,
        'D'  => 500,
        'CD' => 400,
        'C'  => 100,
        'XC' => 90,
        'L'  => 50,
        'XL' => 40,
        'X'  => 10,
        'IX' => 9,
        'V'  => 5,
        'IV' => 4,
        'I'  => 1,
    ];

    $result = '';

    foreach ($map as $roman => $value) {
        while ($number >= $value) {
            $result .= $roman;
            $number -= $value;
        }
    }

    return $result;
}

/** Inline Styles for Bylaw Clause Manager.
 * This function generates a string of CSS styles to be applied inline.
 * It styles the toolbar, buttons, labels, and Bylaw Clause elements.
 * It also includes styles for vote tooltips and their content.
 * The styles are designed to be minimal and functional, ensuring a clean and user-friendly interface.
 */
function bcm_get_inline_styles()
{
    $css = '';

    $css .= "#bcm-toolbar{margin-bottom:1em;display:flex;align-items:center;gap:0.75em;flex-wrap:wrap;}";
    $css .= "#bcm-toolbar button{padding:4px 10px;font-size:0.9em;border-radius:4px;border:1px solid #ccc;background:#f5f5f5;cursor:pointer;transition:0.2s;line-height:1.2;}";
    $css .= "#bcm-toolbar button:hover{background:#e6e6e6;border-color:#999;}";
    $css .= "#bcm-toolbar label{margin-right:0.5em;font-size:0.95em;font-weight:500;}";

    $css .= ".bylaw-clause{display:block;margin-bottom:0em;}";
    $css .= ".bylaw-label-wrap{display:flex;align-items:flex-start;gap:1em;flex-wrap:wrap;margin-bottom:0.1em;line-height:1.1;}";
    $css .= ".bylaw-label-number{white-space:nowrap;font-size:1em;flex-shrink:0;}";
    $css .= ".bylaw-label-text{word-break:break-word;font-size:0.95em;flex:1;min-width:0;}";

    $css .= ".vote-tooltip{position:relative;display:inline-block;color:#555;cursor:help;font-size:0.85em;}";
    $css .= ".vote-tooltip .tooltip-content{display:none;position:absolute;top:100%;left:50%;transform:translateX(-50%);background:#333;color:#fff;padding:6px 8px;border-radius:4px;font-size:0.75em;z-index:9999;min-width:160px;max-width:280px;text-align:left;box-shadow:0 2px 6px rgba(0,0,0,0.3);white-space:normal;}";
    $css .= ".vote-tooltip:hover .tooltip-content{display:block;}";
    $css .= ".tooltip-content a{color:#9cf;text-decoration:underline;}";
    $css .= ".tooltip-content a:hover{color:#cde;}";

    return $css;
}
