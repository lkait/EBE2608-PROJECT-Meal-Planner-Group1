<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every column title safe to print.

// On every list, opens a table: returns the scrolling box, the fixed header with each column's title above its filter, and the start of the rows.
// $headers lists the column titles. An empty title "" marks the last column, which holds the row's action buttons, & is named "Actions" for a screen reader.
// $filters lists the HTML of each column's filter, in the same order as $headers, or "" for a column with none. The page writes this HTML from fixed text.
// A row's cells carry data-label="Title", so on a phone each row becomes a box with every value labeled.
// $fillWindow is true where the rows reach down to the footer on a wide, tall window. The table's wrapper must be a direct child of the page's main part.
// $emptyNames gives a screen reader's name for an empty title, by the column's number: "Actions" where none is given.
// $clear is the HTML of the Clear button, or "" for none: it sits at the left of the first column's field, & the title stays above the field alone.
// An empty title keeps the height of a title (so its button is level with the other filters), & the last column's is right-aligned.
/** @param array<int, string> $emptyNames */
function table_start($headers, $filters = [], $fillWindow = false, array $emptyNames = [], string $clear = ""): string
{
    $html = '<div class="table-scroll' . ($fillWindow ? ' table-fill' : '') . '">';
    $html .= '<table class="table table-boxes align-middle">';
    $html .= '<thead class="align-top"><tr>';
    foreach ($headers as $index => $header) {
        $isLast = $index === count($headers) - 1;   // True for the last column, which holds Apply.
        $html .= '<th scope="col"' . ($header === "" && $isLast ? ' class="text-end"' : "") . '>';
        $hasClear = $index === 0 && $clear !== "";   // True for the column that holds Clear at the left of its field.

        // Clear & the title with its filter share a line, so the title is above the field & never above Clear.
        if ($hasClear) {
            $html .= '<div class="filter-start">' . $clear . '<div class="flex-grow-1">';
        }

        // The title sits above the column's filter. An empty title is a hidden name for a screen reader & an invisible line of the title's height.
        if ($header !== "") {
            $html .= '<span class="form-label d-block">' . esc_html($header) . '</span>';
        } else {
            $html .= '<span class="visually-hidden">' . esc_html($emptyNames[$index] ?? "Actions") . '</span>';
            $html .= '<span class="form-label d-block invisible" aria-hidden="true">&nbsp;</span>';
        }
        $html .= $filters[$index] ?? "";

        if ($hasClear) {
            $html .= '</div></div>';
        }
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
        $apply = '<button type="submit" form="' . $form . '" name="do" value="apply" class="btn btn-primary" data-keep-view="recipe_list">Apply</button>';
        $clear = '<button type="submit" form="' . $form . '" name="do" value="clear" class="btn btn-outline-secondary" data-keep-view="recipe_list">Clear</button>';
    } else {
        $apply = '<button type="submit" form="' . $form . '" class="btn btn-primary">Apply</button>';
        $clear = '<a class="btn btn-outline-secondary" href="' . esc_html($clearAddress) . '">Clear</a>';   // Clear opens the page with no filters.
    }

    return ["clear" => $clear, "apply" => $apply];
}

// On a total & its noun, builds the total's words of an admin table: "Total: 8 users." for every row, "Total: 3 of 8 users." when a filter is in use.
// $shown is the number of rows that match, $all the number without the filters, & the nouns are the singular & the plural.
function admin_total_text(int $shown, int $all, string $singular, string $plural): string
{
    if ($shown !== $all) {
        return "Total: " . $shown . " of " . $all . " " . $plural . ".";
    }
    return "Total: " . $all . " " . ($all === 1 ? $singular : $plural) . ".";
}

// On every admin table, opens the shaded box of the table: returns the box with its title line (the hint in the middle, the total at the right) & the table from table_start().
// $options: "emptyNames", "clear", & "fillWindow" (true when missing) as in table_start(), "class" (more classes for the box, like "food-list"), & "wide" (true where a phone has its own list: the box shows from 992 px up only).
// The hint shows from 992 px up (a phone has its own hint with its search box). The total shows on every screen.
/**
 * @param list<string> $headers
 * @param array<int, string> $filters
 * @param array<string, mixed> $options
 */
function admin_table_start(string $hint, string $total, array $headers, array $filters, array $options = []): string
{
    $display = ($options["wide"] ?? false) ? "d-none d-lg-flex" : "d-flex";   // The box on every screen, or from 992 px up.

    $hasClearBesideTitle = ($options["clear"] ?? "") !== "" && $headers[0] !== "";   // True when Clear sits left of the first column's field, so the rows start where that field starts.

    $html = '<div class="list-box admin-box ' . $display . ' flex-column ' . ($hasClearBesideTitle ? "clear-beside-title " : "") . esc_html($options["class"] ?? "") . '">';
    $html .= '<div class="d-flex justify-content-end d-lg-grid title-line page-first-line">';
    $html .= '<div class="d-none d-lg-block"></div>';
    $html .= '<span class="small text-body-secondary text-center d-none d-lg-inline">' . esc_html($hint) . '</span>';
    $html .= '<span class="text-end title-count">' . esc_html($total) . '</span>';
    $html .= '</div>';

    return $html . table_start($headers, $filters, $options["fillWindow"] ?? true, $options["emptyNames"] ?? [], $options["clear"] ?? "");
}

// On every admin table, closes what admin_table_start() opened: returns the end of the rows, the table, its scrolling box, & the shaded box.
function admin_table_end(): string
{
    return table_end() . '</div>';
}

// On every list, closes the table that table_start() opened: returns the end of the rows, the table, and the scrolling box.
function table_end()
{
    return '</tbody></table></div>';
}
