<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every printed value safe.

/* ========== Name menus: a text field with a menu of names ========== */

// On every text filter with a menu of names, builds the field: returns the input, & after it the menu of the names (each a button that js/name_menu.js fills the field with). Without the script the menu stays shut & the field is a plain text field.
/** @param list<string> $names */
function name_menu_field(string $id, string $placeholder, string $value, string $formId, array $names): string
{
    $field = '<input type="text" class="form-control" id="' . esc_html($id) . '" name="' . esc_html($id) . '" form="' . esc_html($formId) . '" placeholder="' . esc_html($placeholder) . '" value="' . esc_html($value) . '"';

    $html = '<div class="dropdown">' . $field . ' autocomplete="off" data-suggest data-bs-popper-config="{&quot;strategy&quot;:&quot;fixed&quot;}">';   // The menu opens over the table, like the Foods menu.
    $html .= '<div class="dropdown-menu fw-normal suggest-menu" tabindex="-1">';   // The scrolling list skips Tab too, so the first Tab after typing leaves the field.
    foreach ($names as $name) {   // The buttons skip Tab (tabindex -1), so Tab leaves the field for the next control.
        $html .= '<button type="button" tabindex="-1" class="dropdown-item text-truncate" data-name="' . esc_html($name) . '" title="' . esc_html($name) . '">' . esc_html($name) . '</button>';   // The title shows the whole name when it is cut.
    }
    return $html . '</div></div>';
}
