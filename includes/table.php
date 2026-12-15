<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every column title safe to print.

// On every list, opens a table: returns the scrolling box, the fixed header with each column's title above its filter, and the start of the rows.
// $headers lists the column titles. An empty title "" marks the last column, which holds the row's action buttons, & is named "Actions" for a screen reader.
// $filters lists the HTML of each column's filter, in the same order as $headers, or "" for a column with none. The page writes this HTML from fixed text.
// A row's cells carry data-label="Title", so on a phone each row becomes a box with every value labeled.
// $fillWindow is true where the rows reach down to the footer on a wide, tall window. The table's wrapper must be a direct child of the page's main part.
function table_start($headers, $filters = [], $fillWindow = false)
{
    $html = '<div class="table-scroll' . ($fillWindow ? ' table-fill' : '') . '">';
    $html .= '<table class="table table-boxes align-middle">';
    $html .= '<thead class="align-top"><tr>';
    foreach ($headers as $index => $header) {
        $html .= '<th scope="col">';

        // The title sits above the column's filter, & the action column has a hidden name instead.
        if ($header !== "") {
            $html .= '<span class="form-label d-block">' . esc_html($header) . '</span>';
        } else {
            $html .= '<span class="visually-hidden">Actions</span>';
        }
        $html .= $filters[$index] ?? "";
        $html .= '</th>';
    }
    $html .= '</tr></thead>';
    $html .= '<tbody>';

    return $html;
}

// On every table with filters, builds Apply & Clear for the filter row: returns "clear" (left end) & "apply" (right end) of the form $formId, Clear opening $clearAddress, & both sending the form as do=apply & do=clear when $sendsForm is true (the filters sit in the page's own form).
function table_filter_buttons($formId, $clearAddress, $sendsForm = false)
{
    $form = esc_html($formId);   // The form the buttons belong to, safe to print.

    // Apply sends the filters, & is the button that Enter in a text box presses.
    if ($sendsForm) {
        $apply = '<button type="submit" form="' . $form . '" name="do" value="apply" class="btn btn-primary">Apply</button>';
        $clear = '<button type="submit" form="' . $form . '" name="do" value="clear" class="btn btn-outline-secondary">Clear</button>';
    } else {
        $apply = '<button type="submit" form="' . $form . '" class="btn btn-primary">Apply</button>';
        $clear = '<a class="btn btn-outline-secondary" href="' . esc_html($clearAddress) . '">Clear</a>';   // Clear opens the page with no filters.
    }

    return ["clear" => $clear, "apply" => $apply];
}

// On every list, closes the table that table_start() opened: returns the end of the rows, the table, and the scrolling box.
function table_end()
{
    return '</tbody></table></div>';
}
