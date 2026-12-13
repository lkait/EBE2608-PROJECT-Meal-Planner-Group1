<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every typed value safe to print.

// On every form, builds one form row: returns the label, the field, its server message, and its hint as HTML, in one "mb-3" wrapper.
// $type is an input type ("text", "email", "password", "number", "date"), "textarea", or "select". $choices lists a select's values and labels.
// $rules is fixed HTML from the page, like 'required maxlength="100"'. $error is the server's message for a wrong value, or "" for none.
function form_field($label, $name, $type, $value, $rules, $hint, $error, $choices = [])
{
    $fieldClass = $type === "select" ? "form-select" : "form-control";   // Bootstrap's look for a choice list, or for every other field.

    // A password field always comes back empty, whatever value the page passes, so a password is never printed into a page.
    if ($type === "password") {
        $value = "";
    }

    // A wrong value from the server gets the red edge, so the field matches the browser's own checks.
    if ($error !== "") {
        $fieldClass .= " is-invalid";
    }

    // Links the field to its hint and to its message, so a screen reader reads both with the field.
    $describedBy = [];
    if ($hint !== "") {
        $describedBy[] = $name . "_hint";
    }
    if ($error !== "") {
        $describedBy[] = $name . "_error";
    }
    $hintLink = $describedBy === [] ? "" : ' aria-describedby="' . esc_html(implode(" ", $describedBy)) . '"';

    $html = '<div class="mb-3">';
    $html .= '<label for="' . esc_html($name) . '" class="form-label">' . esc_html($label) . '</label>';

    // The field itself: a text box, a choice list with the saved value chosen, or a one-line field.
    if ($type === "textarea") {
        $html .= '<textarea class="' . $fieldClass . '" id="' . esc_html($name) . '" name="' . esc_html($name) . '" rows="4" ' . $rules . $hintLink . '>' . esc_html($value) . '</textarea>';
    } elseif ($type === "select") {
        $html .= '<select class="' . $fieldClass . '" id="' . esc_html($name) . '" name="' . esc_html($name) . '" ' . $rules . $hintLink . '>';
        foreach ($choices as $choiceValue => $choiceLabel) {
            $selected = (string) $choiceValue === (string) $value ? " selected" : "";   // Marks the saved value as the chosen one.
            $html .= '<option value="' . esc_html($choiceValue) . '"' . $selected . '>' . esc_html($choiceLabel) . '</option>';
        }
        $html .= '</select>';
    } else {
        $html .= '<input type="' . esc_html($type) . '" class="' . $fieldClass . '" id="' . esc_html($name) . '" name="' . esc_html($name) . '" value="' . esc_html($value) . '" ' . $rules . $hintLink . '>';
    }

    // The server's message sits right after the field, where the browser's checks also put theirs.
    if ($error !== "") {
        $html .= '<div id="' . esc_html($name) . '_error" class="invalid-feedback">&#9888; ' . esc_html($error) . '</div>';   // The warning sign before the message, as on every field.
    }

    // The hint under the field, like "At least 8 characters.". The page's styles hide the hint while the field shows a message, so one line holds either.
    if ($hint !== "") {
        $html .= '<div id="' . esc_html($name) . '_hint" class="form-text">' . esc_html($hint) . '</div>';
    }

    $html .= '</div>';

    return $html;
}
