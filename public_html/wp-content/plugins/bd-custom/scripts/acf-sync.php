<?php
/**
 * Syncs ACF Local JSON field groups (and post types/taxonomies, if any) into
 * the database - the same operation as clicking "Sync" in
 * Custom Fields > Field Groups > Sync available, just non-interactive.
 *
 * WHY THIS IS NEEDED: ACF's Local JSON does NOT make JSON take priority over
 * the DB automatically. A field group's location rules (and everything else)
 * are only actually read from JSON once ACF has, at some point in the same
 * request, resolved that group by its string key - which establishes an
 * alias from the DB's numeric post ID to the JSON version. On a fresh
 * request that alias doesn't exist yet, so ACF falls back to whatever is
 * still in the DB. A bug fixed only in the JSON file (like the missing
 * location "value" that broke the RegFox and Mega Menu blocks) can sit
 * broken in the DB indefinitely unless synced.
 *
 * Deliberately does NOT replicate admin-internal-post-type-list.php's
 * setup_sync() timestamp check ("json modified newer than DB modified").
 * That comparison uses the "modified" field stored INSIDE the JSON file's
 * own content, which only gets bumped when ACF itself saves the file via
 * its export/save mechanism - not when the JSON is hand-edited with a text
 * editor (as a git commit normally would). A hand-edited JSON file can
 * easily have an older internal "modified" stamp than a DB copy that was
 * touched more recently by something else entirely, which would make the
 * timestamp check silently skip a real, needed fix. For a deploy script we
 * always want the DB to end up matching whatever JSON git just shipped, so
 * this imports every JSON-sourced group unconditionally instead.
 *
 * Ported from vvv/clients/www/nore/scripts/acf-sync.php, as the dev-root
 * CLAUDE.md asks for any ACF Pro project that deploys by copying files rather
 * than migrating the database. bain.design deploys by git reset, so it does.
 *
 * It lives inside bd-custom rather than the repo's /scripts/ directory for
 * two reasons: /scripts/ is gitignored, and production's sparse checkout only
 * materialises public_html/*, so nothing outside it ever reaches the server.
 *
 * Usage, locally:
 *   ddev wp eval-file public_html/wp-content/plugins/bd-custom/scripts/acf-sync.php
 * Usage, on the server, from ~/applications/baindesign/public_html:
 *   wp eval-file wp-content/plugins/bd-custom/scripts/acf-sync.php
 */

if (!function_exists('acf_get_internal_post_type_posts')) {
    WP_CLI::error('ACF Pro is not active.');
}

$post_types = ['acf-field-group', 'acf-post-type', 'acf-taxonomy'];
$total_synced = 0;

foreach ($post_types as $post_type) {
    $files = acf_get_local_json_files($post_type);
    if (!$files) {
        continue;
    }

    $all_posts = acf_get_internal_post_type_posts($post_type);
    $to_sync = [];

    foreach ($all_posts as $post) {
        $local = $post['local'] ?? null;
        $private = $post['private'] ?? false;

        if ($private || $local !== 'json') {
            continue;
        }

        $to_sync[$post['key']] = $post;
    }

    if (!$to_sync) {
        WP_CLI::log("{$post_type}: nothing to sync.");
        continue;
    }

    // Prevent the JSON file from being rewritten as a side effect of import
    // (we're importing FROM json TO db, not exporting).
    acf_update_setting('json', false);

    foreach ($to_sync as $key => $post) {
        if (!isset($files[$key])) {
            WP_CLI::warning("{$post_type} {$key}: sync needed but no JSON file found, skipping.");
            continue;
        }

        $local_post = json_decode(file_get_contents($files[$key]), true);
        $local_post['ID'] = $post['ID']; // 0 if new, or the existing DB post ID to update.

        $result = acf_import_internal_post_type($local_post, $post_type);

        WP_CLI::success("{$post_type} synced: {$result['title']} (key: {$key}, ID: {$result['ID']})");
        $total_synced++;
    }

    acf_update_setting('json', true);
}

WP_CLI::log($total_synced ? "Done. {$total_synced} item(s) synced." : 'Done. Nothing needed syncing.');
