<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every diet's name safe to print.

const DIET_LABELS_SHOWN_PHONE = 1;     // How many diet labels a phone shows before "+ N more".
const DIET_LABELS_SHOWN_DESKTOP = 2;   // How many diet labels a desktop shows on its 1 line before "+ N more".

// On the recipe page, builds the diet labels: returns the heading ("Diet-friendly:" on a desktop, "Diets:" on a phone), a label for each diet, & the buttons that unfold & fold them, or an empty text for no diets.
// The page's script (diet_labels.js) folds the labels at load & swaps them with the buttons: without it every label stays shown & the buttons stay hidden.
function diet_labels($dietNames)
{
    $count = count($dietNames);   // How many diets the recipe fits.
    if ($count === 0) {
        return "";   // No diets, so no line.
    }

    $html = '<div class="mb-1" data-diets>';
    $html .= '<div class="d-flex flex-wrap gap-2 align-items-center">';
    $html .= '<span class="fw-semibold"><span class="d-none d-lg-inline">Diet-friendly:</span><span class="d-lg-none">Diets:</span></span>';

    // A label for each diet: the first stays shown, the next ones to the desktop's limit hide on a phone when folded, & the rest hide on every screen when folded.
    foreach ($dietNames as $position => $name) {
        $folded = $position >= DIET_LABELS_SHOWN_DESKTOP ? "d-none" : "d-none d-lg-inline-block";   // The classes that hide the label while folded.
        $attributes = $position >= DIET_LABELS_SHOWN_PHONE ? ' data-folded-class="' . $folded . '" data-open-class=""' : "";
        $html .= '<span class="diet-chip" data-diet' . $attributes . '>' . esc_html($name) . '</span>';
    }

    $html .= diet_label_buttons($count);
    $html .= '</div>';
    $html .= '</div>';
    return $html;
}

// On call with the number of diets, builds the buttons that unfold & fold the labels: Returns "+ N more" for a phone & for a desktop when labels are hidden there, & "Show Less" to fold again.
function diet_label_buttons($count)
{
    $html = "";

    // The phone's button counts the labels after the first one.
    if ($count > DIET_LABELS_SHOWN_PHONE) {
        $html .= diet_label_button("+ " . ($count - DIET_LABELS_SHOWN_PHONE) . " more", "more", "d-lg-none", "d-none");
    }

    // The desktop's button counts the labels after the 1st line's 2.
    if ($count > DIET_LABELS_SHOWN_DESKTOP) {
        $html .= diet_label_button("+ " . ($count - DIET_LABELS_SHOWN_DESKTOP) . " more", "more", "d-none d-lg-inline-block", "d-none");
    }

    // Show Less folds the labels again: on a phone always, on a desktop only when it has labels to fold.
    $openClass = $count > DIET_LABELS_SHOWN_DESKTOP ? "" : "d-lg-none";   // The classes that show the button while unfolded.
    return $html . diet_label_button("Show Less", "less", "d-none", $openClass);
}

// On call with a button's text, its action ("more" or "less"), & its classes while folded & while open, builds one button: Returns it hidden, as the script shows it.
function diet_label_button($text, $action, $foldedClass, $openClass)
{
    return '<button type="button" class="btn btn-outline-secondary btn-sm" data-diet-action="' . $action . '" data-folded-class="' . $foldedClass . '" data-open-class="' . $openClass . '" hidden>' . $text . '</button>';
}
