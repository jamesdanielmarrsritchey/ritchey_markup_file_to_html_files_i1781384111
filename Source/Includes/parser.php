<?php
// Description: Structured line parser. Only blockstyled contents are parsed recursively.
function fun_91ac38e2_match_list_item($var_91ac38e2_text_str) {
    if (preg_match('/^( *)(-|([0-9]+)\.) (.+)$/D', $var_91ac38e2_text_str, $var_91ac38e2_match_arr) !== 1) { return FALSE; }
    return array(strlen($var_91ac38e2_match_arr[1]), $var_91ac38e2_match_arr[2] === '-' ? 'ul' : 'ol', $var_91ac38e2_match_arr[3], $var_91ac38e2_match_arr[4]);
}
// Recursively consume lists, requiring dedents to match an existing indentation level.
function fun_91ac38e2_parse_list(&$var_91ac38e2_state_arr, $var_91ac38e2_indent_num, $var_91ac38e2_depth_num = 0) {
    if ($var_91ac38e2_depth_num > 100) { fun_91ac38e2_fail_at_line($var_91ac38e2_state_arr['i'] + 1, 'List nesting exceeds 100 levels.'); }
    $var_91ac38e2_html_str = '';
    while ($var_91ac38e2_state_arr['i'] < count($var_91ac38e2_state_arr['lines'])) {
        $var_91ac38e2_item_arr = fun_91ac38e2_match_list_item($var_91ac38e2_state_arr['lines'][$var_91ac38e2_state_arr['i']]);
        if ($var_91ac38e2_item_arr === FALSE || $var_91ac38e2_item_arr[0] < $var_91ac38e2_indent_num) { break; }
        if ($var_91ac38e2_item_arr[0] !== $var_91ac38e2_indent_num) { fun_91ac38e2_fail_at_line($var_91ac38e2_state_arr['i'] + 1, 'List dedent does not match a previous indentation level.'); }
        $var_91ac38e2_type_str = $var_91ac38e2_item_arr[1];
        $var_91ac38e2_kind_str = $var_91ac38e2_type_str === 'ul' ? 'dotlist' : 'numberedlist';
        $var_91ac38e2_list_id_str = fun_91ac38e2_element_id($var_91ac38e2_kind_str, $var_91ac38e2_state_arr);
        $var_91ac38e2_start_num = $var_91ac38e2_state_arr['i'];
        $var_91ac38e2_entries_str = "\n";
        while ($var_91ac38e2_state_arr['i'] < count($var_91ac38e2_state_arr['lines'])) {
            $var_91ac38e2_item_arr = fun_91ac38e2_match_list_item($var_91ac38e2_state_arr['lines'][$var_91ac38e2_state_arr['i']]);
            if ($var_91ac38e2_item_arr === FALSE || $var_91ac38e2_item_arr[0] !== $var_91ac38e2_indent_num || $var_91ac38e2_item_arr[1] !== $var_91ac38e2_type_str) { break; }
            $var_91ac38e2_line_num = $var_91ac38e2_state_arr['i'] + 1;
            if (trim($var_91ac38e2_item_arr[3]) === '') { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Empty list item.'); }
            $var_91ac38e2_value_str = '';
            if ($var_91ac38e2_type_str === 'ol') {
                if (strlen(ltrim($var_91ac38e2_item_arr[2], '0')) > 10 || (float)$var_91ac38e2_item_arr[2] > 2147483647) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Numbered list value is too large.'); }
                $var_91ac38e2_value_str = ' value="' . (int)$var_91ac38e2_item_arr[2] . '"';
            }
            $var_91ac38e2_content_str = fun_91ac38e2_parse_inline($var_91ac38e2_item_arr[3], $var_91ac38e2_line_num, $var_91ac38e2_state_arr);
            if ($var_91ac38e2_type_str === 'ul' && str_ends_with($var_91ac38e2_item_arr[3], ':') === TRUE && preg_match('/\p{Ll}/u', $var_91ac38e2_item_arr[3]) === 0) { $var_91ac38e2_content_str = '<strong class="label_text">' . $var_91ac38e2_content_str . '</strong>'; }
            $var_91ac38e2_entries_str .= '<li class="' . $var_91ac38e2_kind_str . '_entry"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_item_arr[3]) . $var_91ac38e2_value_str . '>' . $var_91ac38e2_content_str;
            $var_91ac38e2_state_arr['i']++;
            if ($var_91ac38e2_state_arr['i'] < count($var_91ac38e2_state_arr['lines'])) {
                $var_91ac38e2_next_arr = fun_91ac38e2_match_list_item($var_91ac38e2_state_arr['lines'][$var_91ac38e2_state_arr['i']]);
                if ($var_91ac38e2_next_arr !== FALSE && $var_91ac38e2_next_arr[0] > $var_91ac38e2_indent_num) { $var_91ac38e2_entries_str .= "\n" . fun_91ac38e2_parse_list($var_91ac38e2_state_arr, $var_91ac38e2_next_arr[0], $var_91ac38e2_depth_num + 1); }
            }
            $var_91ac38e2_entries_str .= '</li>' . "\n";
        }
        $var_91ac38e2_raw_arr = array_slice($var_91ac38e2_state_arr['lines'], $var_91ac38e2_start_num, $var_91ac38e2_state_arr['i'] - $var_91ac38e2_start_num);
        foreach ($var_91ac38e2_raw_arr as $var_91ac38e2_index_num => $var_91ac38e2_raw_str) {
            $var_91ac38e2_raw_arr[$var_91ac38e2_index_num] = substr($var_91ac38e2_raw_str, $var_91ac38e2_indent_num);
        }
        $var_91ac38e2_html_str .= fun_91ac38e2_wrap_element($var_91ac38e2_kind_str, $var_91ac38e2_list_id_str, $var_91ac38e2_entries_str, $var_91ac38e2_type_str, implode("\n", $var_91ac38e2_raw_arr)) . "\n";
    }
    return $var_91ac38e2_html_str;
}
// Split the exact delimiter; allow empty table cells and padding.
function fun_91ac38e2_split_cells($var_91ac38e2_text_str, $var_91ac38e2_table_boo, $var_91ac38e2_line_num) {
    $var_91ac38e2_edge_str = $var_91ac38e2_table_boo === TRUE ? '||' : '|';
    $var_91ac38e2_start_str = $var_91ac38e2_edge_str . ' ';
    $var_91ac38e2_end_str = ' ' . $var_91ac38e2_edge_str;
    if (str_starts_with($var_91ac38e2_text_str, $var_91ac38e2_start_str) !== TRUE || str_ends_with($var_91ac38e2_text_str, $var_91ac38e2_end_str) !== TRUE || strlen($var_91ac38e2_text_str) < strlen($var_91ac38e2_start_str) + strlen($var_91ac38e2_end_str)) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Malformed list or table delimiters.'); }
    return explode(' ' . $var_91ac38e2_edge_str . ' ', substr($var_91ac38e2_text_str, strlen($var_91ac38e2_start_str), -strlen($var_91ac38e2_end_str)));
}
// Block markers use the specification's exact spelling and optional unique ID.
function fun_91ac38e2_parse_blocks(&$var_91ac38e2_state_arr, $var_91ac38e2_close_str = '', $var_91ac38e2_opening_num = 0, $var_91ac38e2_depth_num = 0) {
    if ($var_91ac38e2_depth_num > 100) { fun_91ac38e2_fail_at_line($var_91ac38e2_opening_num, 'Block nesting exceeds 100 levels.'); }
    $var_91ac38e2_pages_arr = array('');
    $var_91ac38e2_page_num = 0;
    while ($var_91ac38e2_state_arr['i'] < count($var_91ac38e2_state_arr['lines'])) {
        $var_91ac38e2_text_str = $var_91ac38e2_state_arr['lines'][$var_91ac38e2_state_arr['i']];
        $var_91ac38e2_line_num = $var_91ac38e2_state_arr['i'] + 1;
        $var_91ac38e2_state_arr['i']++;
        if ($var_91ac38e2_close_str !== '' && $var_91ac38e2_text_str === $var_91ac38e2_close_str) { return $var_91ac38e2_pages_arr; }
        if (preg_match('/^(["(\[])(?:&([a-z0-9]+))?$/D', $var_91ac38e2_text_str, $var_91ac38e2_match_arr) === 1) {
            $var_91ac38e2_id_str = isset($var_91ac38e2_match_arr[2]) ? $var_91ac38e2_match_arr[2] : '';
            if ($var_91ac38e2_id_str !== '') {
                if (isset($var_91ac38e2_state_arr['ids'][$var_91ac38e2_id_str]) === TRUE) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Duplicate block ID: ' . $var_91ac38e2_id_str); }
                $var_91ac38e2_state_arr['ids'][$var_91ac38e2_id_str] = TRUE;
            }
            $var_91ac38e2_end_str = array('"'=>'"', '('=>')', '['=>']')[$var_91ac38e2_match_arr[1]] . ($var_91ac38e2_id_str === '' ? '' : '&' . $var_91ac38e2_id_str);
            if ($var_91ac38e2_match_arr[1] === '[') {
                $var_91ac38e2_start_num = $var_91ac38e2_state_arr['i'];
                $var_91ac38e2_break_start_num = count($var_91ac38e2_state_arr['breaks']);
                $var_91ac38e2_parts_arr = fun_91ac38e2_parse_blocks($var_91ac38e2_state_arr, $var_91ac38e2_end_str, $var_91ac38e2_line_num, $var_91ac38e2_depth_num + 1);
                $var_91ac38e2_ends_arr = array_slice($var_91ac38e2_state_arr['breaks'], $var_91ac38e2_break_start_num);
                $var_91ac38e2_ends_arr[] = $var_91ac38e2_state_arr['i'] - 1;
                foreach ($var_91ac38e2_parts_arr as $var_91ac38e2_index_num => $var_91ac38e2_part_str) {
                    if ($var_91ac38e2_index_num > 0) { $var_91ac38e2_page_num++; $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] = ''; }
                    $var_91ac38e2_element_str = fun_91ac38e2_element_id('blockstyled', $var_91ac38e2_state_arr);
                    $var_91ac38e2_attributes_str = $var_91ac38e2_id_str === '' ? '' : ' data-rml-id="' . $var_91ac38e2_id_str . '"';
                    $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] .= fun_91ac38e2_wrap_element('blockstyled', $var_91ac38e2_element_str, "\n" . $var_91ac38e2_part_str, 'div', implode("\n", array_slice($var_91ac38e2_state_arr['lines'], $var_91ac38e2_start_num, $var_91ac38e2_ends_arr[$var_91ac38e2_index_num] - $var_91ac38e2_start_num)), FALSE, '', TRUE, '', $var_91ac38e2_attributes_str) . "\n";
                    $var_91ac38e2_start_num = $var_91ac38e2_ends_arr[$var_91ac38e2_index_num] + 1;
                }
            } else {
                $var_91ac38e2_literal_arr = array();
                while ($var_91ac38e2_state_arr['i'] < count($var_91ac38e2_state_arr['lines']) && $var_91ac38e2_state_arr['lines'][$var_91ac38e2_state_arr['i']] !== $var_91ac38e2_end_str) {
                    $var_91ac38e2_literal_arr[] = $var_91ac38e2_state_arr['lines'][$var_91ac38e2_state_arr['i']++];
                }
                if ($var_91ac38e2_state_arr['i'] === count($var_91ac38e2_state_arr['lines'])) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Unclosed literal block; expected ' . $var_91ac38e2_end_str); }
                $var_91ac38e2_state_arr['i']++;
                $var_91ac38e2_kind_str = $var_91ac38e2_match_arr[1] === '"' ? 'blockquote' : 'blockmessage';
                $var_91ac38e2_element_str = fun_91ac38e2_element_id($var_91ac38e2_kind_str, $var_91ac38e2_state_arr);
                $var_91ac38e2_attributes_str = $var_91ac38e2_id_str === '' ? '' : ' data-rml-id="' . $var_91ac38e2_id_str . '"';
                $var_91ac38e2_content_str = "\n" . fun_91ac38e2_escape_html(implode("\n", $var_91ac38e2_literal_arr));
                $var_91ac38e2_tag_str = 'pre';
                if ($var_91ac38e2_kind_str === 'blockquote') {
                    $var_91ac38e2_content_str = '<pre>' . $var_91ac38e2_content_str . '</pre>';
                    $var_91ac38e2_tag_str = 'blockquote';
                }
                $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] .= fun_91ac38e2_wrap_element($var_91ac38e2_kind_str, $var_91ac38e2_element_str, $var_91ac38e2_content_str, $var_91ac38e2_tag_str, implode("\n", $var_91ac38e2_literal_arr), FALSE, '', TRUE, '', $var_91ac38e2_attributes_str) . "\n";
            }
            continue;
        }
        if (preg_match('/^["()\[\]]&|^[)\]]$/D', $var_91ac38e2_text_str) === 1) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Unexpected or mismatched block marker: ' . $var_91ac38e2_text_str); }
        if ($var_91ac38e2_text_str === '--') { $var_91ac38e2_state_arr['breaks'][] = $var_91ac38e2_state_arr['i'] - 1; $var_91ac38e2_page_num++; $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] = ''; continue; }
        if ($var_91ac38e2_text_str === '---') { $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] .= fun_91ac38e2_wrap_element('hr', fun_91ac38e2_element_id('hr', $var_91ac38e2_state_arr), '', 'hr', '') . "\n"; continue; }
        if (str_starts_with($var_91ac38e2_text_str, '// ') === TRUE) { continue; }
        if (trim($var_91ac38e2_text_str) === '') {
            $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] .= '<br class="br_content" id="' . fun_91ac38e2_element_id('br', $var_91ac38e2_state_arr) . '_content"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_text_str) . '>' . "\n";
            continue;
        }
        if (preg_match('/^(#{1,6}) (.+)$/D', $var_91ac38e2_text_str, $var_91ac38e2_match_arr) === 1) {
            $var_91ac38e2_tag_str = 'h' . strlen($var_91ac38e2_match_arr[1]);
            $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] .= fun_91ac38e2_wrap_element($var_91ac38e2_tag_str, fun_91ac38e2_element_id($var_91ac38e2_tag_str, $var_91ac38e2_state_arr), fun_91ac38e2_parse_inline($var_91ac38e2_match_arr[2], $var_91ac38e2_line_num, $var_91ac38e2_state_arr), $var_91ac38e2_tag_str, $var_91ac38e2_match_arr[2]) . "\n";
        } elseif (preg_match('/^#{1,}(?:\s|$)/', $var_91ac38e2_text_str) === 1) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Invalid heading.');
        } elseif (preg_match('/^\(IMAGE: ([^()]+)\)$/D', $var_91ac38e2_text_str, $var_91ac38e2_match_arr) === 1) {
            $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] .= fun_91ac38e2_collect_image($var_91ac38e2_match_arr[1], $var_91ac38e2_line_num, $var_91ac38e2_state_arr, TRUE) . "\n";
        } elseif (fun_91ac38e2_match_list_item($var_91ac38e2_text_str) !== FALSE) {
            $var_91ac38e2_state_arr['i']--;
            if (fun_91ac38e2_match_list_item($var_91ac38e2_text_str)[0] !== 0) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'A list must start without indentation.'); }
            $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] .= fun_91ac38e2_parse_list($var_91ac38e2_state_arr, 0);
        } elseif (preg_match('/^ *(?:-|[0-9]+\.) $/D', $var_91ac38e2_text_str) === 1) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Empty list item.');
        } elseif (str_starts_with($var_91ac38e2_text_str, '||') === TRUE) {
            $var_91ac38e2_state_arr['i']--;
            $var_91ac38e2_start_num = $var_91ac38e2_state_arr['i'];
            $var_91ac38e2_html_str = '<tbody>' . "\n";
            $var_91ac38e2_columns_num = 0;
            while ($var_91ac38e2_state_arr['i'] < count($var_91ac38e2_state_arr['lines']) && str_starts_with($var_91ac38e2_state_arr['lines'][$var_91ac38e2_state_arr['i']], '||') === TRUE) {
                $var_91ac38e2_line_num = $var_91ac38e2_state_arr['i'] + 1;
                $var_91ac38e2_cells_arr = fun_91ac38e2_split_cells($var_91ac38e2_state_arr['lines'][$var_91ac38e2_state_arr['i']++], TRUE, $var_91ac38e2_line_num);
                if ($var_91ac38e2_columns_num === 0) { $var_91ac38e2_columns_num = count($var_91ac38e2_cells_arr); }
                if ($var_91ac38e2_columns_num !== count($var_91ac38e2_cells_arr)) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Table column count does not match previous row.'); }
                $var_91ac38e2_html_str .= '<tr' . fun_91ac38e2_uuid_attribute($var_91ac38e2_state_arr['lines'][$var_91ac38e2_state_arr['i'] - 1]) . '>';
                foreach ($var_91ac38e2_cells_arr as $var_91ac38e2_cell_str) {
                    $var_91ac38e2_cell_str = trim($var_91ac38e2_cell_str, ' ');
                    $var_91ac38e2_tag_str = preg_match('/^#[^\s#]/u', $var_91ac38e2_cell_str) === 1 ? 'th' : 'td';
                    if ($var_91ac38e2_tag_str === 'th') { $var_91ac38e2_cell_str = substr($var_91ac38e2_cell_str, 1); }
                    $var_91ac38e2_html_str .= '<' . $var_91ac38e2_tag_str . fun_91ac38e2_uuid_attribute($var_91ac38e2_cell_str) . '>' . fun_91ac38e2_parse_inline($var_91ac38e2_cell_str, $var_91ac38e2_line_num, $var_91ac38e2_state_arr) . '</' . $var_91ac38e2_tag_str . '>';
                }
                $var_91ac38e2_html_str .= '</tr>' . "\n";
            }
            $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] .= fun_91ac38e2_wrap_element('table', fun_91ac38e2_element_id('table', $var_91ac38e2_state_arr), $var_91ac38e2_html_str . '</tbody>', 'table', implode("\n", array_slice($var_91ac38e2_state_arr['lines'], $var_91ac38e2_start_num, $var_91ac38e2_state_arr['i'] - $var_91ac38e2_start_num))) . "\n";
        } elseif (str_starts_with($var_91ac38e2_text_str, '|') === TRUE) {
            $var_91ac38e2_html_str = '';
            foreach (fun_91ac38e2_split_cells($var_91ac38e2_text_str, FALSE, $var_91ac38e2_line_num) as $var_91ac38e2_cell_str) {
                if (trim($var_91ac38e2_cell_str) === '') { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Empty flat-list entry.'); }
                $var_91ac38e2_html_str .= '<li class="flatlist_entry"' . fun_91ac38e2_uuid_attribute(trim($var_91ac38e2_cell_str, ' ')) . '>' . fun_91ac38e2_parse_inline(trim($var_91ac38e2_cell_str, ' '), $var_91ac38e2_line_num, $var_91ac38e2_state_arr) . '</li>';
            }
            $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] .= fun_91ac38e2_wrap_element('flatlist', fun_91ac38e2_element_id('flatlist', $var_91ac38e2_state_arr), $var_91ac38e2_html_str, 'ul', $var_91ac38e2_text_str) . "\n";
        } elseif (str_starts_with($var_91ac38e2_text_str, '[') === TRUE && str_ends_with($var_91ac38e2_text_str, ']') === TRUE) {
            if (preg_match('/^(?:\[[^\[\]]+\])+$/D', $var_91ac38e2_text_str) !== 1) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Malformed tag list.'); }
            preg_match_all('/\[([^\[\]]+)\]/', $var_91ac38e2_text_str, $var_91ac38e2_tags_arr);
            $var_91ac38e2_html_str = '';
            foreach ($var_91ac38e2_tags_arr[1] as $var_91ac38e2_tag_str) { $var_91ac38e2_html_str .= '<li class="tag_entry"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_tag_str) . '>' . fun_91ac38e2_parse_inline($var_91ac38e2_tag_str, $var_91ac38e2_line_num, $var_91ac38e2_state_arr) . '</li>'; }
            $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] .= fun_91ac38e2_wrap_element('tags', fun_91ac38e2_element_id('tags', $var_91ac38e2_state_arr), $var_91ac38e2_html_str, 'ul', $var_91ac38e2_text_str) . "\n";
        } elseif (preg_match('/^\[[^\[\]]+\]\s*\[/', $var_91ac38e2_text_str) === 1) { fun_91ac38e2_fail_at_line($var_91ac38e2_line_num, 'Malformed tag list.');
        } elseif (preg_match('/^([^:(){}\[\]\p{Ll}]+): (.+)$/uD', $var_91ac38e2_text_str, $var_91ac38e2_match_arr) === 1) {
            $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] .= '<p class="label_value" id="' . fun_91ac38e2_element_id('label_value', $var_91ac38e2_state_arr) . '_content"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_text_str) . '><strong class="label_outter"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_match_arr[1], '_p1') . '><span class="label_text"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_match_arr[1]) . '>' . fun_91ac38e2_parse_inline($var_91ac38e2_match_arr[1], $var_91ac38e2_line_num, $var_91ac38e2_state_arr) . '</span><span class="label_end"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_match_arr[1]) . '>:</span></strong> <span class="value_text"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_match_arr[2]) . '>' . fun_91ac38e2_parse_inline($var_91ac38e2_match_arr[2], $var_91ac38e2_line_num, $var_91ac38e2_state_arr) . '</span></p>' . "\n";
        } elseif (str_ends_with($var_91ac38e2_text_str, ':') === TRUE) {
            $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] .= '<p class="item_label" id="' . fun_91ac38e2_element_id('item_label', $var_91ac38e2_state_arr) . '_content"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_text_str) . '><strong class="label_outter"' . fun_91ac38e2_uuid_attribute(substr($var_91ac38e2_text_str, 0, -1), '_p1') . '><span class="label_text"' . fun_91ac38e2_uuid_attribute(substr($var_91ac38e2_text_str, 0, -1)) . '>' . fun_91ac38e2_parse_inline(substr($var_91ac38e2_text_str, 0, -1), $var_91ac38e2_line_num, $var_91ac38e2_state_arr) . '</span><span class="label_end"' . fun_91ac38e2_uuid_attribute(substr($var_91ac38e2_text_str, 0, -1)) . '>:</span></strong></p>' . "\n";
        } else {
            // A source line is a paragraph; preserve whitespace in themed output.
            $var_91ac38e2_pages_arr[$var_91ac38e2_page_num] .= '<p class="p_content" id="' . fun_91ac38e2_element_id('p', $var_91ac38e2_state_arr) . '_content"' . fun_91ac38e2_uuid_attribute($var_91ac38e2_text_str) . '>' . fun_91ac38e2_parse_inline($var_91ac38e2_text_str, $var_91ac38e2_line_num, $var_91ac38e2_state_arr) . '</p>' . "\n";
        }
    }
    if ($var_91ac38e2_close_str !== '') { fun_91ac38e2_fail_at_line($var_91ac38e2_opening_num, 'Unclosed block; expected ' . $var_91ac38e2_close_str); }
    return $var_91ac38e2_pages_arr;
}
