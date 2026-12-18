<?php
// Description: Convert one UTF-8 RML v5 document into sequential HTML files.
// Load the inline parser and image collector.
require_once __DIR__ . '/Includes/inline.php';
// Load the structured block parser.
require_once __DIR__ . '/Includes/parser.php';
// Load the independent generated-HTML sanity checks.
require_once __DIR__ . '/Includes/validate.php';
// Load the separately auditable file-writing implementation.
require_once __DIR__ . '/Includes/output.writer.php';
/*
PARAMETERS:
- source_file, var_91ac38e2_source_file_str, required, file
- destination_folder, var_91ac38e2_destination_folder_str, required, folder
- css_file, var_91ac38e2_css_file_str, optional, file
- overwrite, var_91ac38e2_overwrite_boo, optional, boolean
- display_output, var_91ac38e2_display_output_boo, optional, boolean
- display_errors, var_91ac38e2_display_errors_boo, optional, boolean
*/
function fun_91ac38e2_markup_file_to_html_files($var_91ac38e2_source_file_str, $var_91ac38e2_destination_folder_str, $var_91ac38e2_css_file_str = NULL, $var_91ac38e2_overwrite_boo = FALSE, $var_91ac38e2_display_output_boo = TRUE, $var_91ac38e2_display_errors_boo = TRUE) {
    try {
        // Check parameters explicitly so CLI callers receive FALSE rather than a fatal type error.
        if (is_string($var_91ac38e2_source_file_str) !== TRUE || $var_91ac38e2_source_file_str === '' || is_string($var_91ac38e2_destination_folder_str) !== TRUE || $var_91ac38e2_destination_folder_str === '' || ($var_91ac38e2_css_file_str !== NULL && is_string($var_91ac38e2_css_file_str) !== TRUE) || is_bool($var_91ac38e2_overwrite_boo) !== TRUE || is_bool($var_91ac38e2_display_output_boo) !== TRUE || is_bool($var_91ac38e2_display_errors_boo) !== TRUE) { throw new RuntimeException('Invalid parameter type or empty path.'); }
        $var_91ac38e2_source_str = realpath($var_91ac38e2_source_file_str);
        if ($var_91ac38e2_source_str === FALSE || is_file($var_91ac38e2_source_str) !== TRUE || is_readable($var_91ac38e2_source_str) !== TRUE) { throw new RuntimeException('Source file is missing or unreadable.'); }
        $var_91ac38e2_text_str = @file_get_contents($var_91ac38e2_source_str);
        if ($var_91ac38e2_text_str === FALSE || preg_match('//u', $var_91ac38e2_text_str) !== 1 || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f]/', $var_91ac38e2_text_str) === 1) { throw new RuntimeException('Source must be readable UTF-8 text without invalid control characters.'); }
        // Accept BOM and CRLF/CR line endings; do not trim meaningful whitespace.
        if (str_starts_with($var_91ac38e2_text_str, "\xEF\xBB\xBF") === TRUE) { $var_91ac38e2_text_str = substr($var_91ac38e2_text_str, 3); }
        $var_91ac38e2_text_str = str_replace(array("\r\n", "\r"), "\n", $var_91ac38e2_text_str);
        $var_91ac38e2_lines_arr = explode("\n", $var_91ac38e2_text_str);
        // A final newline terminates the last line; it does not create another blank line.
        if (str_ends_with($var_91ac38e2_text_str, "\n") === TRUE) { array_pop($var_91ac38e2_lines_arr); }
        $var_91ac38e2_state_arr = array('lines'=>$var_91ac38e2_lines_arr, 'i'=>0, 'breaks'=>array(), 'ids'=>array(), 'elements'=>array(), 'files'=>array(), 'protected'=>array($var_91ac38e2_source_str), 'base'=>dirname($var_91ac38e2_source_str));
        $var_91ac38e2_css_str = '';
        if ($var_91ac38e2_css_file_str !== NULL && $var_91ac38e2_css_file_str !== '') {
            $var_91ac38e2_real_css_str = realpath($var_91ac38e2_css_file_str);
            if ($var_91ac38e2_real_css_str === FALSE || is_file($var_91ac38e2_real_css_str) !== TRUE || is_readable($var_91ac38e2_real_css_str) !== TRUE) { throw new RuntimeException('CSS file is missing or unreadable.'); }
            $var_91ac38e2_css_bytes_str = @file_get_contents($var_91ac38e2_real_css_str);
            if ($var_91ac38e2_css_bytes_str === FALSE || preg_match('//u', $var_91ac38e2_css_bytes_str) !== 1 || strpos($var_91ac38e2_css_bytes_str, "\0") !== FALSE) { throw new RuntimeException('CSS file is not readable UTF-8 text.'); }
            $var_91ac38e2_state_arr['files']['assets/theme.css'] = $var_91ac38e2_css_bytes_str;
            $var_91ac38e2_state_arr['protected'][] = $var_91ac38e2_real_css_str;
            $var_91ac38e2_css_str = '<link rel="stylesheet" href="assets/theme.css">' . "\n";
        }
        // Parse the entire document before touching the destination.
        $var_91ac38e2_pages_arr = fun_91ac38e2_parse_blocks($var_91ac38e2_state_arr);
        $var_91ac38e2_ends_arr = $var_91ac38e2_state_arr['breaks'];
        $var_91ac38e2_ends_arr[] = count($var_91ac38e2_state_arr['lines']);
        $var_91ac38e2_start_num = 0;
        foreach ($var_91ac38e2_pages_arr as $var_91ac38e2_index_num => $var_91ac38e2_page_str) {
            $var_91ac38e2_number_num = $var_91ac38e2_index_num + 1;
            $var_91ac38e2_html_str = '<!DOCTYPE html>' . "\n" . '<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Page ' . $var_91ac38e2_number_num . '</title>' . "\n" . $var_91ac38e2_css_str . '</head><body>' . "\n";
            $var_91ac38e2_raw_str = implode("\n", array_slice($var_91ac38e2_state_arr['lines'], $var_91ac38e2_start_num, $var_91ac38e2_ends_arr[$var_91ac38e2_index_num] - $var_91ac38e2_start_num));
            $var_91ac38e2_start_num = $var_91ac38e2_ends_arr[$var_91ac38e2_index_num] + 1;
            // A page containing exactly one standalone image can use a marginless theme layout.
            // Match the complete generated element, not the original source or inline images.
            $var_91ac38e2_image_only_boo = preg_match('~^\s*<div class="image_outter image_standalone" id="image_[0-9]+_outter"[^>]*><div class="image_inner" id="image_[0-9]+_inner"[^>]*><img class="image_content" id="image_[0-9]+_content"[^>]*></div></div>\s*$~D', preg_replace('~<br class="br_content"[^>]*>~', '', $var_91ac38e2_page_str)) === 1;
            // RHFS v1 section and holder IDs coexist with individually addressable page IDs.
            $var_91ac38e2_html_str .= '<div class="content_section" id="content_section_1"><div class="content_section_meta"></div><div class="content_section_content" id="content_section_1_content"><div class="holder" id="holder_1">' . "\n";
            $var_91ac38e2_html_str .= '<div class="page_outter page_' . $var_91ac38e2_number_num . '_outter' . ($var_91ac38e2_image_only_boo === TRUE ? ' page_image_only' : '') . '" id="page_' . $var_91ac38e2_number_num . '_outter"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_raw_str, '_p1') . '><div class="page_inner" id="page_' . $var_91ac38e2_number_num . '_inner"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_raw_str, '_p2') . '><div class="page_meta" id="page_' . $var_91ac38e2_number_num . '_meta"></div><div class="page_content" id="page_' . $var_91ac38e2_number_num . '_content"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_raw_str) . '>' . "\n" . $var_91ac38e2_page_str . '</div></div></div>' . "\n";
            $var_91ac38e2_html_str .= '</div></div></div>' . "\n" . '</body></html>' . "\n";
            // Each page is built from balanced fixed templates, with only escaped user data.
            fun_91ac38e2_validate_html($var_91ac38e2_html_str, $var_91ac38e2_state_arr['files']);
            $var_91ac38e2_state_arr['files'][$var_91ac38e2_number_num . '.html'] = $var_91ac38e2_html_str;
        }
        fun_91ac38e2_publish_files($var_91ac38e2_destination_folder_str, $var_91ac38e2_state_arr['files'], $var_91ac38e2_overwrite_boo, $var_91ac38e2_state_arr['protected']);
        if ($var_91ac38e2_display_output_boo === TRUE) { echo 'Created ' . count($var_91ac38e2_pages_arr) . ' HTML file(s).' . PHP_EOL; }
        return TRUE;
    } catch (Throwable $var_91ac38e2_error_obj) {
        if ($var_91ac38e2_display_errors_boo === TRUE) { if (defined('STDERR') === TRUE) { fwrite(STDERR, 'Error: ' . $var_91ac38e2_error_obj->getMessage() . PHP_EOL); } else { echo 'Error: ' . fun_91ac38e2_escape_html($var_91ac38e2_error_obj->getMessage()) . PHP_EOL; } }
        return FALSE;
    }
}
