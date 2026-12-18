<?php
// Description: WRITES FILES AND FOLDERS. Publishes validated bytes with rollback on ordinary failures.
// Existing unrelated files are never removed. Symlinks at destination entries are refused.
function fun_91ac38e2_publish_files($var_91ac38e2_destination_str, $var_91ac38e2_files_arr, $var_91ac38e2_overwrite_boo, $var_91ac38e2_protected_arr) {
    // Require an existing parent; only the named output directory and assets may be created.
    $var_91ac38e2_destination_str = rtrim($var_91ac38e2_destination_str, '/');
    if ($var_91ac38e2_destination_str === '') { throw new RuntimeException('Invalid destination folder.'); }
    $var_91ac38e2_parent_str = realpath(dirname($var_91ac38e2_destination_str));
    if ($var_91ac38e2_parent_str === FALSE || is_dir($var_91ac38e2_parent_str) !== TRUE) { throw new RuntimeException('Destination parent folder must exist.'); }
    $var_91ac38e2_destination_str = $var_91ac38e2_parent_str . '/' . basename($var_91ac38e2_destination_str);
    if (is_link($var_91ac38e2_destination_str) === TRUE || (file_exists($var_91ac38e2_destination_str) === TRUE && is_dir($var_91ac38e2_destination_str) !== TRUE)) { throw new RuntimeException('Destination must be a real directory.'); }
    $var_91ac38e2_created_folder_boo = FALSE;
    $var_91ac38e2_created_assets_boo = FALSE;
    $var_91ac38e2_stage_str = '';
    $var_91ac38e2_published_arr = array();
    $var_91ac38e2_backups_arr = array();
    $var_91ac38e2_rollback_failed_boo = FALSE;
    try {
        // Create only required output directories and record ownership for rollback.
        if (is_dir($var_91ac38e2_destination_str) !== TRUE) {
            if (@mkdir($var_91ac38e2_destination_str, 0755) !== TRUE) { throw new RuntimeException('Cannot create destination folder.'); }
            $var_91ac38e2_created_folder_boo = TRUE;
        }
        $var_91ac38e2_destination_str = realpath($var_91ac38e2_destination_str);
        $var_91ac38e2_assets_str = $var_91ac38e2_destination_str . '/assets';
        $var_91ac38e2_needs_assets_boo = FALSE;
        // Preflight every target, including existing assets, before any final file writes.
        foreach ($var_91ac38e2_files_arr as $var_91ac38e2_name_str => $var_91ac38e2_bytes_str) {
            if (preg_match('~^(?:[1-9][0-9]*\.html|assets/[a-zA-Z0-9._-]+)$~D', $var_91ac38e2_name_str) !== 1) { throw new RuntimeException('Invalid internal output filename.'); }
            if (str_starts_with($var_91ac38e2_name_str, 'assets/') === TRUE) { $var_91ac38e2_needs_assets_boo = TRUE; }
            $var_91ac38e2_target_str = $var_91ac38e2_destination_str . '/' . $var_91ac38e2_name_str;
            if ($var_91ac38e2_needs_assets_boo === TRUE && (is_link($var_91ac38e2_assets_str) === TRUE || (file_exists($var_91ac38e2_assets_str) === TRUE && is_dir($var_91ac38e2_assets_str) !== TRUE))) { throw new RuntimeException('Assets path must be a real directory.'); }
            if (is_link($var_91ac38e2_target_str) === TRUE || (file_exists($var_91ac38e2_target_str) === TRUE && is_file($var_91ac38e2_target_str) !== TRUE)) { throw new RuntimeException('Unsafe output target: ' . $var_91ac38e2_name_str); }
            if (file_exists($var_91ac38e2_target_str) === TRUE && in_array(realpath($var_91ac38e2_target_str), $var_91ac38e2_protected_arr, TRUE) === TRUE) { throw new RuntimeException('Output would replace an input file: ' . $var_91ac38e2_name_str); }
            if (file_exists($var_91ac38e2_target_str) === TRUE && $var_91ac38e2_overwrite_boo !== TRUE) { throw new RuntimeException('Output already exists: ' . $var_91ac38e2_name_str); }
        }
        // Stage in the destination so hard links and renames stay on the same filesystem.
        $var_91ac38e2_stage_str = $var_91ac38e2_destination_str . '/.rml-' . bin2hex(random_bytes(16));
        if (@mkdir($var_91ac38e2_stage_str, 0700) !== TRUE) { $var_91ac38e2_stage_str = ''; throw new RuntimeException('Cannot create staging folder.'); }
        $var_91ac38e2_index_num = 0;
        $var_91ac38e2_staged_arr = array();
        foreach ($var_91ac38e2_files_arr as $var_91ac38e2_name_str => $var_91ac38e2_bytes_str) {
            $var_91ac38e2_temp_str = $var_91ac38e2_stage_str . '/new-' . $var_91ac38e2_index_num++;
            if (@file_put_contents($var_91ac38e2_temp_str, $var_91ac38e2_bytes_str, LOCK_EX) !== strlen($var_91ac38e2_bytes_str) || @hash_file('sha256', $var_91ac38e2_temp_str) !== hash('sha256', $var_91ac38e2_bytes_str)) { throw new RuntimeException('Cannot write or verify staged file: ' . $var_91ac38e2_name_str); }
            $var_91ac38e2_staged_arr[$var_91ac38e2_name_str] = $var_91ac38e2_temp_str;
        }
        if ($var_91ac38e2_needs_assets_boo === TRUE && is_dir($var_91ac38e2_assets_str) !== TRUE) {
            if (@mkdir($var_91ac38e2_assets_str, 0755) !== TRUE) { throw new RuntimeException('Cannot create assets directory.'); }
            $var_91ac38e2_created_assets_boo = TRUE;
        }
        // Keep backups of overwritten files until every new file has been published.
        foreach ($var_91ac38e2_staged_arr as $var_91ac38e2_name_str => $var_91ac38e2_temp_str) {
            $var_91ac38e2_target_str = $var_91ac38e2_destination_str . '/' . $var_91ac38e2_name_str;
            if (is_link($var_91ac38e2_target_str) === TRUE || (str_starts_with($var_91ac38e2_name_str, 'assets/') === TRUE && is_link($var_91ac38e2_assets_str) === TRUE)) { throw new RuntimeException('Output target became unsafe.'); }
            if (file_exists($var_91ac38e2_target_str) === TRUE) {
                if ($var_91ac38e2_overwrite_boo !== TRUE || is_file($var_91ac38e2_target_str) !== TRUE || in_array(realpath($var_91ac38e2_target_str), $var_91ac38e2_protected_arr, TRUE) === TRUE) { throw new RuntimeException('Cannot replace output: ' . $var_91ac38e2_name_str); }
                $var_91ac38e2_backup_str = $var_91ac38e2_stage_str . '/old-' . count($var_91ac38e2_backups_arr);
                if (@rename($var_91ac38e2_target_str, $var_91ac38e2_backup_str) !== TRUE) { throw new RuntimeException('Cannot back up output: ' . $var_91ac38e2_name_str); }
                $var_91ac38e2_backups_arr[$var_91ac38e2_target_str] = $var_91ac38e2_backup_str;
            }
            // link() fails rather than silently overwriting a newly appeared target.
            if (@link($var_91ac38e2_temp_str, $var_91ac38e2_target_str) !== TRUE) { throw new RuntimeException('Cannot publish output: ' . $var_91ac38e2_name_str); }
            $var_91ac38e2_published_arr[] = $var_91ac38e2_target_str;
        }
    } catch (Throwable $var_91ac38e2_error_obj) {
        // Undo only files created or moved by this invocation; retain backup data if restoration fails.
        foreach (array_reverse($var_91ac38e2_published_arr) as $var_91ac38e2_target_str) { if (@unlink($var_91ac38e2_target_str) !== TRUE) { $var_91ac38e2_rollback_failed_boo = TRUE; } }
        foreach ($var_91ac38e2_backups_arr as $var_91ac38e2_target_str => $var_91ac38e2_backup_str) { if (file_exists($var_91ac38e2_target_str) === TRUE || @rename($var_91ac38e2_backup_str, $var_91ac38e2_target_str) !== TRUE) { $var_91ac38e2_rollback_failed_boo = TRUE; } }
        if ($var_91ac38e2_rollback_failed_boo === TRUE) { throw new RuntimeException($var_91ac38e2_error_obj->getMessage() . '; rollback incomplete; inspect ' . $var_91ac38e2_stage_str); }
        throw $var_91ac38e2_error_obj;
    } finally {
        // Remove only staging files we created, never recurse into existing user directories.
        if ($var_91ac38e2_stage_str !== '' && $var_91ac38e2_rollback_failed_boo !== TRUE) {
            foreach (glob($var_91ac38e2_stage_str . '/*') ?: array() as $var_91ac38e2_temp_str) { @unlink($var_91ac38e2_temp_str); }
            @rmdir($var_91ac38e2_stage_str);
        }
        // Empty newly-created directories are removed after failed runs (nonempty directories survive).
        if ($var_91ac38e2_created_assets_boo === TRUE) { @rmdir($var_91ac38e2_destination_str . '/assets'); }
        if ($var_91ac38e2_created_folder_boo === TRUE) { @rmdir($var_91ac38e2_destination_str); }
    }
}
