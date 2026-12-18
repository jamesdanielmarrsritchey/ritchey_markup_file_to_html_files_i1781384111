<?php
// Description: Check the generated HTML tag stack and asset references without extra PHP modules.
function fun_91ac38e2_validate_html($var_91ac38e2_html_str, $var_91ac38e2_files_arr) {
    // Verify the RHFS v1 section, metadata, content and numbered holder hierarchy.
    if (preg_match('~<body>\s*<div class="content_section" id="content_section_1"><div class="content_section_meta"></div><div class="content_section_content" id="content_section_1_content"><div class="holder" id="holder_1">.*</div></div></div>\s*</body>~s', $var_91ac38e2_html_str) !== 1) {
        throw new RuntimeException('Generated HTML does not have the required section and holder structure.');
    }
    $var_91ac38e2_ids_arr = array();
    $var_91ac38e2_uuids_arr = array();
    // All user data has been escaped by the parser, so only generated tags can match here.
    if (preg_match_all('~<(/?)([a-z][a-z0-9]*)\b[^>]*>~i', $var_91ac38e2_html_str, $var_91ac38e2_matches_arr, PREG_SET_ORDER) === FALSE) { throw new RuntimeException('Unable to inspect generated HTML.'); }
    // Keep an explicit stack of open elements and define HTML void elements used by this project.
    $var_91ac38e2_stack_arr = array();
    $var_91ac38e2_void_arr = array('meta', 'link', 'img', 'hr', 'br');
    foreach ($var_91ac38e2_matches_arr as $var_91ac38e2_match_arr) {
        $var_91ac38e2_tag_str = $var_91ac38e2_match_arr[2];
        // Generated IDs must use underscore-separated words and be unique per HTML file.
        if (preg_match('/\sid="([^"]+)"/', $var_91ac38e2_match_arr[0], $var_91ac38e2_id_arr) === 1) {
            $var_91ac38e2_id_str = $var_91ac38e2_id_arr[1];
            if (preg_match('/^[a-z0-9]+(?:_[a-z0-9]+)*$/D', $var_91ac38e2_id_str) !== 1 || isset($var_91ac38e2_ids_arr[$var_91ac38e2_id_str]) === TRUE) {
                throw new RuntimeException('Invalid or duplicate generated HTML ID: ' . $var_91ac38e2_id_str);
            }
            $var_91ac38e2_ids_arr[$var_91ac38e2_id_str] = TRUE;
        }
        // UUIDs may repeat, but must be lowercase MD5 with a defined parent suffix.
        if (preg_match('/\sdata-uuid="([^"]*)"/', $var_91ac38e2_match_arr[0], $var_91ac38e2_uuid_arr) === 1) {
            if (preg_match('/^[0-9a-f]{32}(?:_p[12])?$/D', $var_91ac38e2_uuid_arr[1]) !== 1) {
                throw new RuntimeException('Invalid generated data-uuid.');
            }
            if (preg_match('/\sid="([^"]+)"/', $var_91ac38e2_match_arr[0], $var_91ac38e2_id_arr) === 1) {
                $var_91ac38e2_uuids_arr[$var_91ac38e2_id_arr[1]] = $var_91ac38e2_uuid_arr[1];
            }
        }
        // Every non-void closing tag must match the most recent open tag.
        if ($var_91ac38e2_match_arr[1] === '/') {
            if (array_pop($var_91ac38e2_stack_arr) !== $var_91ac38e2_tag_str) { throw new RuntimeException('Generated HTML has a mismatched closing tag: ' . $var_91ac38e2_tag_str); }
        } elseif (in_array($var_91ac38e2_tag_str, $var_91ac38e2_void_arr, TRUE) !== TRUE) {
            // Check structural parent relationships for lists and tables.
            $var_91ac38e2_parent_uns = end($var_91ac38e2_stack_arr);
            if (($var_91ac38e2_tag_str === 'li' && in_array($var_91ac38e2_parent_uns, array('ul','ol'), TRUE) !== TRUE) || ($var_91ac38e2_tag_str === 'tr' && $var_91ac38e2_parent_uns !== 'tbody') || (in_array($var_91ac38e2_tag_str, array('td','th'), TRUE) === TRUE && $var_91ac38e2_parent_uns !== 'tr')) { throw new RuntimeException('Generated HTML has an invalid list or table structure.'); }
            $var_91ac38e2_stack_arr[] = $var_91ac38e2_tag_str;
        } elseif ($var_91ac38e2_tag_str === 'img' || $var_91ac38e2_tag_str === 'link') {
            // Every generated image or stylesheet must have corresponding staged bytes.
            if (preg_match('~(?:src|href)="(assets/[^"<>]+)"~', $var_91ac38e2_match_arr[0], $var_91ac38e2_asset_arr) !== 1 || isset($var_91ac38e2_files_arr[$var_91ac38e2_asset_arr[1]]) !== TRUE) { throw new RuntimeException('Generated HTML references a missing asset.'); }
        }
    }
    // Every numbered outer/inner wrapper must agree with its content element's UUID.
    foreach ($var_91ac38e2_ids_arr as $var_91ac38e2_id_str => $var_91ac38e2_present_boo) {
        if (preg_match('/^(.+_[0-9]+)_(outter|inner|content)$/D', $var_91ac38e2_id_str, $var_91ac38e2_parts_arr) !== 1 || $var_91ac38e2_id_str === 'content_section_1_content') { continue; }
        if (isset($var_91ac38e2_uuids_arr[$var_91ac38e2_id_str]) !== TRUE) { throw new RuntimeException('Missing generated data-uuid: ' . $var_91ac38e2_id_str); }
        $var_91ac38e2_base_str = $var_91ac38e2_parts_arr[1] . '_content';
        $var_91ac38e2_suffix_str = array('outter'=>'_p1', 'inner'=>'_p2', 'content'=>'')[$var_91ac38e2_parts_arr[2]];
        if (isset($var_91ac38e2_uuids_arr[$var_91ac38e2_base_str]) !== TRUE || $var_91ac38e2_uuids_arr[$var_91ac38e2_id_str] !== $var_91ac38e2_uuids_arr[$var_91ac38e2_base_str] . $var_91ac38e2_suffix_str || strlen($var_91ac38e2_uuids_arr[$var_91ac38e2_base_str]) !== 32) {
            throw new RuntimeException('Inconsistent generated data-uuid: ' . $var_91ac38e2_id_str);
        }
    }
    // No open elements may remain at the end of an HTML document.
    if (count($var_91ac38e2_stack_arr) !== 0) { throw new RuntimeException('Generated HTML has unclosed tags.'); }
}
