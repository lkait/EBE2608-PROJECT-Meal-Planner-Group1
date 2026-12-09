<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every column title safe to print.

// On every admin list, opens a table: returns the wrapper that scrolls sideways on a phone, the column titles, and the start of the rows.
// $headers lists the column titles. An empty title "" marks the last column, which holds the row's action buttons.
function table_start($headers)
{
    $html = '<div class="table-responsive">';
    $html .= '<table class="table">';
    $html .= '<thead><tr>';
    foreach ($headers as $header) {
        $html .= '<th scope="col">' . esc_html($header) . '</th>';
    }
    $html .= '</tr></thead>';
    $html .= '<tbody>';

    return $html;
}

// On every admin list, closes the table that table_start() opened: returns the end of the rows, the table, and the wrapper.
function table_end()
{
    return '</tbody></table></div>';
}
