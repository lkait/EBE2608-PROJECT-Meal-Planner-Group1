<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every diet's name safe to print.
require_once __DIR__ . "/popup.php";    // Loads label_more_button(), the "+ N" button that opens the labels popup.

const DIET_LABELS_SHOWN_PHONE = 1;     // How many diet labels a phone shows before "+ N".
const DIET_LABELS_SHOWN_DESKTOP = 2;   // How many diet labels a desktop shows on its 1 line before "+ N".

// On the recipe page, builds the diet labels: returns the heading ("Diet-friendly:" on a desktop, "Diets:" on a phone), the first labels, & the "+ N" button that opens the popup with every diet of $subject (the recipe's title), or an empty text for no diets.
function diet_labels($dietNames, $subject)
{
    $count = count($dietNames);   // How many diets the recipe fits.
    if ($count === 0) {
        return "";   // No diets, so no line.
    }

    $html = '<div class="mb-1">';
    $html .= '<div class="d-flex flex-wrap gap-2 align-items-center">';
    $html .= '<span class="fw-semibold"><span class="d-none d-lg-inline">Diet-friendly:</span><span class="d-lg-none">Diets:</span></span>';

    // The labels a desktop shows: the first stays on a phone too, the next ones to the desktop's limit show on a desktop only.
    foreach (array_slice($dietNames, 0, DIET_LABELS_SHOWN_DESKTOP) as $position => $name) {
        $hidden = $position >= DIET_LABELS_SHOWN_PHONE ? " d-none d-lg-inline-block" : "";   // The classes that hide the label on a phone.
        $html .= '<span class="diet-chip' . $hidden . '">' . esc_html($name) . '</span>';
    }

    // The phone's button counts the labels after the first one, the desktop's the labels after the first 2.
    if ($count > DIET_LABELS_SHOWN_PHONE) {
        $html .= label_more_button($count - DIET_LABELS_SHOWN_PHONE, $dietNames, "Diets", $subject, "d-lg-none");
    }
    if ($count > DIET_LABELS_SHOWN_DESKTOP) {
        $html .= label_more_button($count - DIET_LABELS_SHOWN_DESKTOP, $dietNames, "Diets", $subject, "d-none d-lg-inline-block");
    }

    $html .= '</div>';
    $html .= '</div>';
    return $html;
}
