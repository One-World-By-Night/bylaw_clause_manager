<?php

defined('ABSPATH') || exit;

/** Clause meta keys that appear in the rendered bylaws listing. */
const BCM_RENDERED_META_KEYS = ['parent_clause', 'section_id', 'bylaw_group', 'vote_date', 'vote_reference', 'vote_url'];

/**
 * Invalidates every cached bylaws listing: a new version number changes the cache key, and the old copies are deleted.
 */
function bcm_bump_bylaw_cache()
{
    global $wpdb;

    remove_action('shutdown', 'bcm_bump_bylaw_cache');

    update_option('bcm_cache_version', (string) round(microtime(true) * 1000), false);

    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
        $wpdb->esc_like('_transient_bcm_bylaws_') . '%',
        $wpdb->esc_like('_transient_timeout_bcm_bylaws_') . '%'
    ));
}

/** Clears the listing cache once, at the end of the request, however many clauses the request changed. */
function bcm_queue_bylaw_cache_clear()
{
    if (!has_action('shutdown', 'bcm_bump_bylaw_cache')) {
        add_action('shutdown', 'bcm_bump_bylaw_cache');
    }
}

add_action('clean_post_cache', function ($post_id, $post) {
    if ($post instanceof WP_Post && $post->post_type === 'bylaw_clause') {
        bcm_queue_bylaw_cache_clear();
    }
}, 10, 2);

foreach (['added_post_meta', 'updated_post_meta', 'deleted_post_meta'] as $bcm_meta_hook) {
    add_action($bcm_meta_hook, function ($meta_id, $post_id, $meta_key) {
        if (in_array($meta_key, BCM_RENDERED_META_KEYS, true) && get_post_type($post_id) === 'bylaw_clause') {
            bcm_queue_bylaw_cache_clear();
        }
    }, 10, 3);
}
unset($bcm_meta_hook);
