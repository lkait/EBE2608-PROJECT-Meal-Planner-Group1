<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every diet's name safe to print.
require_once __DIR__ . "/popup.php";    // Loads label_more_button(), the "+ N" button that opens the labels popup.

// On the recipe page, builds the diet labels: returns the heading ("Diet-friendly:" on a desktop, "Diets:" on a phone), the labels that fit the line, & the "+ N" button that opens the popup with every diet of $subject (the recipe's title), or an empty text for no diets.
function diet_labels($dietNames, $subject)
{
    if (count($dietNames) === 0) {
        return "";   // No diets, so no line.
    }

    $html = '<div class="chip-line mb-1">';
    $html .= '<strong><span class="d-none d-lg-inline">Diet-friendly:</span><span class="d-lg-none">Diets:</span></strong>';
    $html .= fit_chips($dietNames, "Diets", $subject);
    $html .= '</div>';
    return $html;
}
