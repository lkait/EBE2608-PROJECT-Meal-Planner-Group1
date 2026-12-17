<?php
/* ========== Adjust Servings: the label with the - & + buttons around a number field, used by the Meal page & the Recipe page ========== */

require_once __DIR__ . "/escape.php";          // Loads esc_html(), which makes every printed value safe.
require_once __DIR__ . "/recipe_checks.php";   // Loads SERVINGS_MIN & SERVINGS_MAX, the limits of the servings field.

// On call with a recipe's id, its title, the servings to show, the server's message (or ""), the field's own name (or "" for "servings_" & the id), & whether the label shows, returns the Adjust Servings part as HTML: the label, the - & + buttons around the field, & the message.
// The buttons run by servings_stepper.js, which the page loads. The field takes 1 to 255, & the page saves it through the same name.
function servings_stepper($recipeId, $title, $value, $error, string $fieldName = "", bool $showLabel = true)
{
    $fieldId = $fieldName === "" ? "servings_" . $recipeId : $fieldName;   // The field's id & name, which the Meal page reads when saving: each row of a table has its own.
    $invalid = $error !== "";             // True when the server refused the servings.

    $html = '<label for="' . esc_html($fieldId) . '" class="form-label mb-1' . ($showLabel ? "" : " visually-hidden") . '">Adjust Servings</label>';   // A hidden label is still read by a screen reader.
    $html .= '<div class="input-group servings-stepper" data-servings-stepper>';
    $html .= '<button type="button" class="btn btn-outline-secondary" data-step="-1" title="Fewer Servings" aria-label="Fewer servings of ' . esc_html($title) . '">-</button>';
    $html .= '<input type="number" class="form-control text-center' . ($invalid ? " is-invalid" : "") . '" id="' . esc_html($fieldId) . '" name="' . esc_html($fieldId) . '" value="' . esc_html($value) . '" min="' . SERVINGS_MIN . '" max="' . SERVINGS_MAX . '"' . ($invalid ? ' aria-describedby="' . esc_html($fieldId) . '_error"' : "") . '>';
    $html .= '<button type="button" class="btn btn-outline-secondary" data-step="1" title="More Servings" aria-label="More servings of ' . esc_html($title) . '">+</button>';
    $html .= '</div>';

    // The server's message under the buttons, with the warning sign before it.
    if ($invalid) {
        $html .= '<div id="' . esc_html($fieldId) . '_error" class="invalid-feedback d-block">&#9888; ' . esc_html($error) . '</div>';
    }

    return $html;
}
