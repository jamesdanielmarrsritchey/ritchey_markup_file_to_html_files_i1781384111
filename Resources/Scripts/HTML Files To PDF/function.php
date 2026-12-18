<?php
// Description: Standalone Debian 13 Chromium PDF utility. WRITES FILES AND FOLDERS.
// No dependency on the RML converter. Run as an ordinary user; Chromium sandbox stays enabled.
// Delete only the private temporary tree made by this invocation; never follow symlinks.
function fun_a2d78b4c_cleanup_private_folder($var_a2d78b4c_path_str) {
    if (is_link($var_a2d78b4c_path_str) === TRUE || is_dir($var_a2d78b4c_path_str) !== TRUE) { return @unlink($var_a2d78b4c_path_str); }
    $var_a2d78b4c_entries_arr = scandir($var_a2d78b4c_path_str);
    if ($var_a2d78b4c_entries_arr === FALSE) { return FALSE; }
    $var_a2d78b4c_success_boo = TRUE;
    foreach ($var_a2d78b4c_entries_arr as $var_a2d78b4c_entry_str) {
        if ($var_a2d78b4c_entry_str === '.' || $var_a2d78b4c_entry_str === '..') { continue; }
        if (fun_a2d78b4c_cleanup_private_folder($var_a2d78b4c_path_str . '/' . $var_a2d78b4c_entry_str) !== TRUE) { $var_a2d78b4c_success_boo = FALSE; }
    }
    return @rmdir($var_a2d78b4c_path_str) === TRUE && $var_a2d78b4c_success_boo === TRUE;
}
// Execute fixed programs with safely quoted arguments and a finite runtime.
function fun_a2d78b4c_run_command($var_a2d78b4c_args_arr) {
    $var_a2d78b4c_command_str = 'LC_ALL=C ' . implode(' ', array_map('escapeshellarg', $var_a2d78b4c_args_arr)) . ' 2>&1';
    $var_a2d78b4c_lines_arr = array();
    $var_a2d78b4c_status_num = 0;
    exec($var_a2d78b4c_command_str, $var_a2d78b4c_lines_arr, $var_a2d78b4c_status_num);
    if ($var_a2d78b4c_status_num !== 0) { throw new RuntimeException(basename($var_a2d78b4c_args_arr[3] ?? $var_a2d78b4c_args_arr[0]) . ' failed (exit ' . $var_a2d78b4c_status_num . '): ' . implode("\n", array_slice($var_a2d78b4c_lines_arr, -8))); }
    return implode("\n", $var_a2d78b4c_lines_arr);
}
// Check each PDF using Poppler; return its physical page count.
function fun_a2d78b4c_pdf_page_count($var_a2d78b4c_path_str) {
    if (is_file($var_a2d78b4c_path_str) !== TRUE || filesize($var_a2d78b4c_path_str) < 5 || file_get_contents($var_a2d78b4c_path_str, FALSE, NULL, 0, 5) !== '%PDF-') { throw new RuntimeException('Invalid or missing PDF: ' . basename($var_a2d78b4c_path_str)); }
    $var_a2d78b4c_info_str = fun_a2d78b4c_run_command(array('/usr/bin/timeout','--kill-after=5s','30s','/usr/bin/pdfinfo',$var_a2d78b4c_path_str));
    if (preg_match('/^Pages:\s+([1-9][0-9]*)\s*$/m', $var_a2d78b4c_info_str, $var_a2d78b4c_match_arr) !== 1) { throw new RuntimeException('Unable to verify PDF page count.'); }
    return (int)$var_a2d78b4c_match_arr[1];
}
/*
PARAMETERS:
- source_folder, var_a2d78b4c_source_folder_str, required, folder
- destination_file, var_a2d78b4c_destination_file_str, required, file
- overwrite, var_a2d78b4c_overwrite_boo, optional, boolean
- display_output, var_a2d78b4c_display_output_boo, optional, boolean
- display_errors, var_a2d78b4c_display_errors_boo, optional, boolean
*/
function fun_a2d78b4c_html_files_to_pdf_file($var_a2d78b4c_source_folder_str, $var_a2d78b4c_destination_file_str, $var_a2d78b4c_overwrite_boo = FALSE, $var_a2d78b4c_display_output_boo = TRUE, $var_a2d78b4c_display_errors_boo = TRUE) {
    $var_a2d78b4c_temp_str = '';
    $var_a2d78b4c_result_boo = FALSE;
    try {
        if (is_string($var_a2d78b4c_source_folder_str) !== TRUE || $var_a2d78b4c_source_folder_str === '' || is_string($var_a2d78b4c_destination_file_str) !== TRUE || $var_a2d78b4c_destination_file_str === '' || is_bool($var_a2d78b4c_overwrite_boo) !== TRUE || is_bool($var_a2d78b4c_display_output_boo) !== TRUE || is_bool($var_a2d78b4c_display_errors_boo) !== TRUE) { throw new RuntimeException('Invalid PDF parameters.'); }
        // Verify the Debian package executables and PHP's command execution facility.
        if (function_exists('exec') !== TRUE) { throw new RuntimeException('PHP exec() is unavailable.'); }
        foreach (array('/usr/bin/chromium','/usr/bin/pdfunite','/usr/bin/pdfinfo','/usr/bin/timeout') as $var_a2d78b4c_binary_str) {
            if (is_executable($var_a2d78b4c_binary_str) !== TRUE) { throw new RuntimeException('Missing dependency: ' . $var_a2d78b4c_binary_str . '. On Debian 13 install chromium, poppler-utils and coreutils.'); }
        }
        $var_a2d78b4c_source_str = realpath($var_a2d78b4c_source_folder_str);
        $var_a2d78b4c_parent_str = realpath(dirname($var_a2d78b4c_destination_file_str));
        if ($var_a2d78b4c_source_str === FALSE || is_dir($var_a2d78b4c_source_str) !== TRUE || is_readable($var_a2d78b4c_source_str) !== TRUE || $var_a2d78b4c_parent_str === FALSE || is_dir($var_a2d78b4c_parent_str) !== TRUE) { throw new RuntimeException('Source and destination parent folders must exist.'); }
        $var_a2d78b4c_destination_str = $var_a2d78b4c_parent_str . '/' . basename($var_a2d78b4c_destination_file_str);
        if (preg_match('/\.pdf$/iD', $var_a2d78b4c_destination_str) !== 1 || is_link($var_a2d78b4c_destination_str) === TRUE || (file_exists($var_a2d78b4c_destination_str) === TRUE && (is_file($var_a2d78b4c_destination_str) !== TRUE || $var_a2d78b4c_overwrite_boo !== TRUE))) { throw new RuntimeException('Invalid or already existing PDF destination.'); }
        // Read only immediate HTML files, in natural filename order (1, 2, 10).
        $var_a2d78b4c_names_arr = scandir($var_a2d78b4c_source_str);
        if ($var_a2d78b4c_names_arr === FALSE) { throw new RuntimeException('Cannot list HTML source folder.'); }
        $var_a2d78b4c_html_arr = array();
        foreach ($var_a2d78b4c_names_arr as $var_a2d78b4c_name_str) {
            if (preg_match('/\.html?$/iD', $var_a2d78b4c_name_str) !== 1) { continue; }
            $var_a2d78b4c_path_str = $var_a2d78b4c_source_str . '/' . $var_a2d78b4c_name_str;
            if (is_file($var_a2d78b4c_path_str) !== TRUE || is_readable($var_a2d78b4c_path_str) !== TRUE) { throw new RuntimeException('Unreadable HTML file: ' . $var_a2d78b4c_name_str); }
            $var_a2d78b4c_html_arr[] = $var_a2d78b4c_path_str;
        }
        if (count($var_a2d78b4c_html_arr) === 0) { throw new RuntimeException('No HTML files found.'); }
        natcasesort($var_a2d78b4c_html_arr);
        $var_a2d78b4c_candidate_str = $var_a2d78b4c_parent_str . '/.rml-pdf-' . bin2hex(random_bytes(16));
        if (@mkdir($var_a2d78b4c_candidate_str, 0700) !== TRUE) { throw new RuntimeException('Cannot create private PDF working directory.'); }
        $var_a2d78b4c_temp_str = $var_a2d78b4c_candidate_str;
        $var_a2d78b4c_pdfs_arr = array();
        $var_a2d78b4c_total_num = 0;
        // Convert without modifying the HTML files; preserve relative image and CSS references.
        foreach (array_values($var_a2d78b4c_html_arr) as $var_a2d78b4c_index_num => $var_a2d78b4c_path_str) {
            $var_a2d78b4c_pdf_str = $var_a2d78b4c_temp_str . '/' . ($var_a2d78b4c_index_num + 1) . '.pdf';
            $var_a2d78b4c_url_str = 'file://' . implode('/', array_map('rawurlencode', explode('/', $var_a2d78b4c_path_str)));
            fun_a2d78b4c_run_command(array('/usr/bin/timeout','--kill-after=5s','120s','/usr/bin/chromium','--headless','--disable-gpu','--disable-dev-shm-usage','--no-first-run','--no-default-browser-check','--disable-component-update','--disable-background-networking','--timeout=15000','--no-pdf-header-footer','--user-data-dir=' . $var_a2d78b4c_temp_str . '/profile','--print-to-pdf=' . $var_a2d78b4c_pdf_str,$var_a2d78b4c_url_str));
            $var_a2d78b4c_total_num += fun_a2d78b4c_pdf_page_count($var_a2d78b4c_pdf_str);
            $var_a2d78b4c_pdfs_arr[] = $var_a2d78b4c_pdf_str;
        }
        // Merge in the same order and validate that all physical pages survived.
        $var_a2d78b4c_merged_str = $var_a2d78b4c_temp_str . '/merged.pdf';
        if (count($var_a2d78b4c_pdfs_arr) === 1) { $var_a2d78b4c_merged_str = $var_a2d78b4c_pdfs_arr[0]; }
        else { fun_a2d78b4c_run_command(array_merge(array('/usr/bin/timeout','--kill-after=5s','120s','/usr/bin/pdfunite'), $var_a2d78b4c_pdfs_arr, array($var_a2d78b4c_merged_str))); }
        if (fun_a2d78b4c_pdf_page_count($var_a2d78b4c_merged_str) !== $var_a2d78b4c_total_num) { throw new RuntimeException('Merged PDF page count mismatch.'); }
        if (is_link($var_a2d78b4c_destination_str) === TRUE || (file_exists($var_a2d78b4c_destination_str) === TRUE && is_file($var_a2d78b4c_destination_str) !== TRUE)) { throw new RuntimeException('Unsafe PDF output target.'); }
        // Atomic publication; no-overwrite mode never replaces a file.
        if ($var_a2d78b4c_overwrite_boo === TRUE) { $var_a2d78b4c_result_boo = @rename($var_a2d78b4c_merged_str, $var_a2d78b4c_destination_str); }
        else { $var_a2d78b4c_result_boo = @link($var_a2d78b4c_merged_str, $var_a2d78b4c_destination_str); }
        if ($var_a2d78b4c_result_boo !== TRUE) { throw new RuntimeException('Cannot publish PDF (destination may already exist).'); }
        if ($var_a2d78b4c_display_output_boo === TRUE) { echo 'Created PDF with ' . $var_a2d78b4c_total_num . ' page(s).' . PHP_EOL; }
    } catch (Throwable $var_a2d78b4c_error_obj) {
        if ($var_a2d78b4c_display_errors_boo === TRUE) { if (defined('STDERR') === TRUE) { fwrite(STDERR, 'Error: ' . $var_a2d78b4c_error_obj->getMessage() . PHP_EOL); } else { echo 'Error: ' . $var_a2d78b4c_error_obj->getMessage() . PHP_EOL; } }
        $var_a2d78b4c_result_boo = FALSE;
    } finally {
        if ($var_a2d78b4c_temp_str !== '' && fun_a2d78b4c_cleanup_private_folder($var_a2d78b4c_temp_str) !== TRUE && $var_a2d78b4c_display_errors_boo === TRUE) { echo 'Warning: Unable to fully remove private PDF working directory: ' . $var_a2d78b4c_temp_str . PHP_EOL; }
    }
    return $var_a2d78b4c_result_boo;
}
