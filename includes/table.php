<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every column title safe to print.

// On every list, opens a table: returns the scrolling box, the fixed header with each column's title above its filter, and the start of the rows.
// $headers lists the column titles. An empty title "" marks the last column, which holds the row's action buttons.
// $filters lists the HTML of each column's filter, in the same order as $headers, or "" for a column with none. The page writes this HTML from fixed text.
// A row's cells carry data-label="Title", so on a phone each row becomes a box with every value labeled.
function table_start($headers, $filters = [])
{
    $html = '<div class="table-scroll">';
    $html .= '<table class="table table-boxes align-middle">';
    $html .= '<thead class="align-top"><tr>';
    foreach ($headers as $index => $header) {
        $html .= '<th scope="col">';

        // The title sits above the column's filter, & the action column has neither.
        if ($header !== "") {
            $html .= '<span class="form-label d-block">' . esc_html($header) . '</span>';
        }
        $html .= $filters[$index] ?? "";
        $html .= '</th>';
    }
    $html .= '</tr></thead>';
    $html .= '<tbody>';

    return $html;
}

// On every list, closes the table that table_start() opened: returns the end of the rows, the table, and the scrolling box.
function table_end()
{
    return '</tbody></table></div>';
}
