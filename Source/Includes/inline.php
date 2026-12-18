<?php
// Description: Read-only inline RML parsing, escaping and image collection.
// Escape HTML text and attribute values using UTF-8.
function fun_91ac38e2_escape_html($var_91ac38e2_text_str) {
    return htmlspecialchars($var_91ac38e2_text_str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}
// Stop parsing with a source-line diagnostic.
function fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, $var_91ac38e2_message_str) {
    throw new RuntimeException('Line ' . $var_91ac38e2_line_num . ': ' . $var_91ac38e2_message_str);
}
// Escape plain inline text while retaining tab markers.
function fun_91ac38e2_escape_inline_text($var_91ac38e2_text_str) {
    return str_replace("\t", '<span class="tab_outter"' . fun_91ac38e2_uuid_attribute("\t") . '>&#9;</span>', fun_91ac38e2_escape_html($var_91ac38e2_text_str));
}
// Allocate a document-wide element instance number, independently for each type.
function fun_91ac38e2_element_id($var_91ac38e2_kind_str, &$var_91ac38e2_state_arr) {
    if (isset($var_91ac38e2_state_arr['elements'][$var_91ac38e2_kind_str]) !== TRUE) {
        $var_91ac38e2_state_arr['elements'][$var_91ac38e2_kind_str] = 0;
    }
    $var_91ac38e2_state_arr['elements'][$var_91ac38e2_kind_str]++;
    return $var_91ac38e2_kind_str . '_' . $var_91ac38e2_state_arr['elements'][$var_91ac38e2_kind_str];
}
// MD5 identifies source content, not HTML or positional IDs. Parents share the same base.
function fun_91ac38e2_uuid_attribute($var_91ac38e2_content_str, $var_91ac38e2_suffix_str = '') {
    return ' data-uuid="' . md5($var_91ac38e2_content_str) . $var_91ac38e2_suffix_str . '"';
}
// Render a block or inline element with separate outer, inner and content hooks.
// Only fixed tags/classes and already escaped content/attributes are supplied here.
function fun_91ac38e2_wrap_element($var_91ac38e2_kind_str, $var_91ac38e2_id_str, $var_91ac38e2_content_str, $var_91ac38e2_tag_str, $var_91ac38e2_raw_str, $var_91ac38e2_inline_boo = FALSE, $var_91ac38e2_attributes_str = '', $var_91ac38e2_meta_boo = FALSE, $var_91ac38e2_outer_extra_str = '', $var_91ac38e2_outer_attributes_str = '') {
    $var_91ac38e2_wrapper_str = $var_91ac38e2_inline_boo === TRUE ? 'span' : 'div';
    $var_91ac38e2_html_str = '<' . $var_91ac38e2_wrapper_str . ' class="' . $var_91ac38e2_kind_str . '_outter' . $var_91ac38e2_outer_extra_str . '" id="' . $var_91ac38e2_id_str . '_outter"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_raw_str, '_p1') . $var_91ac38e2_outer_attributes_str . '>';
    $var_91ac38e2_html_str .= '<' . $var_91ac38e2_wrapper_str . ' class="' . $var_91ac38e2_kind_str . '_inner" id="' . $var_91ac38e2_id_str . '_inner"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_raw_str, '_p2') . '>';
    if ($var_91ac38e2_meta_boo === TRUE) {
        $var_91ac38e2_html_str .= '<div class="' . $var_91ac38e2_kind_str . '_meta" id="' . $var_91ac38e2_id_str . '_meta"></div>';
    }
    $var_91ac38e2_html_str .= '<' . $var_91ac38e2_tag_str . ' class="' . $var_91ac38e2_kind_str . '_content" id="' . $var_91ac38e2_id_str . '_content"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_raw_str) . $var_91ac38e2_attributes_str . '>';
    if (in_array($var_91ac38e2_tag_str, array('img', 'hr', 'br'), TRUE) !== TRUE) {
        $var_91ac38e2_html_str .= $var_91ac38e2_content_str . '</' . $var_91ac38e2_tag_str . '>';
    }
    return $var_91ac38e2_html_str . '</' . $var_91ac38e2_wrapper_str . '></' . $var_91ac38e2_wrapper_str . '>';
}
// Collect image bytes before publishing any output. Hash names avoid collisions.
function fun_91ac38e2_collect_image($var_91ac38e2_path_str, $var_91ac38e2_line_num, &$var_91ac38e2_state_arr, $var_91ac38e2_standalone_boo = FALSE) {
    if ($var_91ac38e2_path_str === '' || preg_match('~^(?:[/\\\\]|[a-z][a-z0-9+.-]*:)~i', $var_91ac38e2_path_str) === 1 || strpos($var_91ac38e2_path_str, '\\') !== FALSE || preg_match('/[\x00-\x1f]/', $var_91ac38e2_path_str) === 1) {
        fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Image path must be a relative filesystem path.');
    }
    $var_91ac38e2_real_str = realpath($var_91ac38e2_state_arr['base'] . '/' . $var_91ac38e2_path_str);
    if ($var_91ac38e2_real_str === FALSE || is_file($var_91ac38e2_real_str) !== TRUE || is_readable($var_91ac38e2_real_str) !== TRUE) {
        fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Image is missing or unreadable: ' . $var_91ac38e2_path_str);
    }
    $var_91ac38e2_bytes_str = @file_get_contents($var_91ac38e2_real_str);
    if ($var_91ac38e2_bytes_str === FALSE || $var_91ac38e2_bytes_str === '') { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Cannot read image: ' . $var_91ac38e2_path_str); }
    $var_91ac38e2_info_arr = @getimagesizefromstring($var_91ac38e2_bytes_str);
    $var_91ac38e2_types_arr = array('image/jpeg'=>'jpg', 'image/png'=>'png', 'image/gif'=>'gif', 'image/webp'=>'webp', 'image/bmp'=>'bmp', 'image/x-ms-bmp'=>'bmp', 'image/avif'=>'avif', 'image/vnd.microsoft.icon'=>'ico');
    if ($var_91ac38e2_info_arr !== FALSE && isset($var_91ac38e2_types_arr[$var_91ac38e2_info_arr['mime']])) {
        $var_91ac38e2_extension_str = $var_91ac38e2_types_arr[$var_91ac38e2_info_arr['mime']];
    } elseif (preg_match('/\.svg$/i', $var_91ac38e2_real_str) === 1 && function_exists('finfo_open') === TRUE) {
        $var_91ac38e2_finfo_obj = finfo_open(FILEINFO_MIME_TYPE);
        $var_91ac38e2_mime_str = finfo_buffer($var_91ac38e2_finfo_obj, $var_91ac38e2_bytes_str);
        if ($var_91ac38e2_mime_str !== 'image/svg+xml') { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Invalid SVG image: ' . $var_91ac38e2_path_str); }
        $var_91ac38e2_extension_str = 'svg';
    } else { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Unsupported or invalid image: ' . $var_91ac38e2_path_str); }
    $var_91ac38e2_name_str = 'assets/' . hash('sha256', $var_91ac38e2_bytes_str) . '.' . $var_91ac38e2_extension_str;
    $var_91ac38e2_state_arr['files'][$var_91ac38e2_name_str] = $var_91ac38e2_bytes_str;
    $var_91ac38e2_state_arr['protected'][] = $var_91ac38e2_real_str;
    $var_91ac38e2_attributes_str = ' src="' . $var_91ac38e2_name_str . '" alt="' . fun_91ac38e2_escape_html(basename($var_91ac38e2_path_str)) . '"';
    $var_91ac38e2_id_str = fun_91ac38e2_element_id('image', $var_91ac38e2_state_arr);
    return fun_91ac38e2_wrap_element('image', $var_91ac38e2_id_str, '', 'img', $var_91ac38e2_bytes_str, $var_91ac38e2_standalone_boo !== TRUE, $var_91ac38e2_attributes_str, FALSE, $var_91ac38e2_standalone_boo === TRUE ? ' image_standalone' : ' image_inline');
}
// Render recognized inline constructs once; generated HTML never returns to the parser.
function fun_91ac38e2_parse_inline($var_91ac38e2_text_str, $var_91ac38e2_line_num, &$var_91ac38e2_state_arr) {
    $var_91ac38e2_html_str = '';
    $var_91ac38e2_offset_num = 0;
    $var_91ac38e2_pattern_str = '~\{[^{}\r\n]*\}[ \t]*\([^()\r\n]*\)|\((?:IMAGE|STYLE)\s*:[^()\r\n]*\)|\([^()\r\n]+\)~i';
    while (preg_match($var_91ac38e2_pattern_str, $var_91ac38e2_text_str, $var_91ac38e2_match_arr, PREG_OFFSET_CAPTURE, $var_91ac38e2_offset_num) === 1) {
        $var_91ac38e2_token_str = $var_91ac38e2_match_arr[0][0];
        $var_91ac38e2_position_num = $var_91ac38e2_match_arr[0][1];
        $var_91ac38e2_before_str = substr($var_91ac38e2_text_str, $var_91ac38e2_offset_num, $var_91ac38e2_position_num - $var_91ac38e2_offset_num);
        if (preg_match('/\((?:IMAGE|STYLE)\s*:/i', $var_91ac38e2_before_str) === 1 || preg_match('/\{[^{}]*\}\s*\($/', $var_91ac38e2_before_str) === 1) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Malformed inline markup.'); }
        $var_91ac38e2_html_str .= fun_91ac38e2_escape_inline_text($var_91ac38e2_before_str);
        if ($var_91ac38e2_token_str[0] === '{') {
            if (str_ends_with($var_91ac38e2_before_str, '{') === TRUE || preg_match('/\{[^{}]*$/', $var_91ac38e2_before_str) === 1) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Nested or malformed selector.'); }
            if (preg_match('/^\{([^{}]+)\} (\([^()]+\))$/D', $var_91ac38e2_token_str, $var_91ac38e2_parts_arr) !== 1) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'A nonempty selector must be followed by exactly one space and a comment.'); }
            $var_91ac38e2_value_str = substr($var_91ac38e2_parts_arr[2], 1, -1);
            $var_91ac38e2_content_str = fun_91ac38e2_escape_inline_text($var_91ac38e2_parts_arr[1]);
            if (str_starts_with($var_91ac38e2_value_str, 'STYLE: ') === TRUE) {
                $var_91ac38e2_tags_arr = array('Bold'=>'strong','Italic'=>'em','Underline'=>'u','Underlined'=>'u','Strikethrough'=>'s');
                $var_91ac38e2_used_arr = array();
                foreach (explode(', ', substr($var_91ac38e2_value_str, 7)) as $var_91ac38e2_style_str) {
                    if (isset($var_91ac38e2_tags_arr[$var_91ac38e2_style_str]) !== TRUE || in_array($var_91ac38e2_tags_arr[$var_91ac38e2_style_str], $var_91ac38e2_used_arr, TRUE) === TRUE) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Unsupported, repeated or malformed style: ' . $var_91ac38e2_style_str); }
                    $var_91ac38e2_tag_str = $var_91ac38e2_tags_arr[$var_91ac38e2_style_str];
                    $var_91ac38e2_used_arr[] = $var_91ac38e2_tag_str;
                    $var_91ac38e2_classes_arr = array('strong'=>'bold', 'em'=>'italic', 'u'=>'underline', 's'=>'strikethrough');
                    $var_91ac38e2_content_str = '<' . $var_91ac38e2_tag_str . ' class="' . $var_91ac38e2_classes_arr[$var_91ac38e2_tag_str] . '">' . $var_91ac38e2_content_str . '</' . $var_91ac38e2_tag_str . '>';
                }
                $var_91ac38e2_html_str .= fun_91ac38e2_wrap_element('styledtext', fun_91ac38e2_element_id('styledtext', $var_91ac38e2_state_arr), $var_91ac38e2_content_str, 'span', $var_91ac38e2_parts_arr[1], TRUE);
            } else {
                if (preg_match('~^(?:https?://[^\s/]+[^\s]*|mailto:[^\s]+|tel:[^\s]+|(?:\./|\.\./|/|\#)[^\s]*)$~iD', $var_91ac38e2_value_str) !== 1 || str_starts_with($var_91ac38e2_value_str, '//') === TRUE || strpos($var_91ac38e2_value_str, '\\') !== FALSE || preg_match('/[\x00-\x20\x7f]/', $var_91ac38e2_value_str) === 1) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Invalid or unsupported link target: ' . $var_91ac38e2_value_str); }
                $var_91ac38e2_html_str .= fun_91ac38e2_wrap_element('hyperlink', fun_91ac38e2_element_id('hyperlink', $var_91ac38e2_state_arr), $var_91ac38e2_content_str, 'a', $var_91ac38e2_parts_arr[1], TRUE, ' href="' . fun_91ac38e2_escape_html($var_91ac38e2_value_str) . '"');
            }
        } elseif (str_starts_with($var_91ac38e2_token_str, '(IMAGE: ') === TRUE) {
            $var_91ac38e2_html_str .= fun_91ac38e2_collect_image(substr($var_91ac38e2_token_str, 8, -1), $var_91ac38e2_line_num, $var_91ac38e2_state_arr);
        } elseif (preg_match('/^\((?:IMAGE|STYLE)\s*:/i', $var_91ac38e2_token_str) === 1) {
            fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Malformed image or style comment (style requires a selector).');
        } elseif (preg_match('/\p{Ll}/u', $var_91ac38e2_token_str) === 0) {
            $var_91ac38e2_id_str = fun_91ac38e2_element_id('special_comment', $var_91ac38e2_state_arr);
            $var_91ac38e2_html_str .= '<span class="special_comment_outter" id="' . $var_91ac38e2_id_str . '_outter"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_token_str, '_p1') . '><span class="special_comment_text_text" id="' . $var_91ac38e2_id_str . '_content"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_token_str) . ' data-comment="' . fun_91ac38e2_escape_html(substr($var_91ac38e2_token_str, 1, -1)) . '">' . fun_91ac38e2_escape_html($var_91ac38e2_token_str) . '</span></span>';
        } else { $var_91ac38e2_html_str .= fun_91ac38e2_escape_inline_text($var_91ac38e2_token_str); }
        $var_91ac38e2_offset_num = $var_91ac38e2_position_num + strlen($var_91ac38e2_token_str);
    }
    $var_91ac38e2_remaining_str = substr($var_91ac38e2_text_str, $var_91ac38e2_offset_num);
    if (preg_match('/\((?:IMAGE|STYLE)\s*:/i', $var_91ac38e2_remaining_str) === 1 || preg_match('/\{[^{}]*\}\s*\(/', $var_91ac38e2_remaining_str) === 1 || preg_match('/\{[^{}]*\s*\((?:https?:|STYLE:)/i', $var_91ac38e2_remaining_str) === 1) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Unclosed or malformed inline markup.'); }
    return $var_91ac38e2_html_str . fun_91ac38e2_escape_inline_text($var_91ac38e2_remaining_str);
}
