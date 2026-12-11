<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every name and text safe to print.

// A page opens a popup with a button that names the popup's id, like the Navbar's menu button names its menu:
// <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteRecipe">Delete Recipe</button>

/* ========== Confirm popup ========== */

// On every delete, block, and unblock, asks first: returns a popup with the question, what goes and what stays, and the buttons in their fixed places.
// $kind "delete" puts the action on the far right in red, and any other $kind ("keep") puts it on the far left in the main color. Cancel sits in the middle.
// The form sends POST to $formAction, and the page runs the action only when isset($_POST["confirm"]) is true, after checking again that it is allowed.
// $askPassword adds "Your Password" for a delete with a major impact. $passwordError is the server's message after a wrong password, and opens the popup again.
function confirm_popup($id, $title, $text, $actionLabel, $kind, $formAction, $askPassword = false, $passwordError = "")
{
    $actionButton = '<input type="submit" name="confirm" value="' . esc_html($actionLabel) . '" class="btn ' . ($kind === "delete" ? "btn-danger" : "btn-primary") . '">';

    $html = '<div class="modal fade" id="' . esc_html($id) . '" tabindex="-1" aria-labelledby="' . esc_html($id) . '_title" aria-hidden="true">';
    $html .= '<div class="modal-dialog">';
    $html .= '<form method="POST" action="' . esc_html($formAction) . '" class="modal-content">';
    $html .= popup_top($id, $title);
    $html .= '<div class="modal-body">';
    $html .= '<p>' . esc_html($text) . '</p>';

    // The password field, for a delete with a major impact: it always comes back empty.
    if ($askPassword) {
        $fieldClass = $passwordError !== "" ? "form-control is-invalid" : "form-control";   // A wrong password gets the red edge.
        $html .= '<label for="' . esc_html($id) . '_password" class="form-label">Your Password *</label>';
        $html .= '<input type="password" class="' . $fieldClass . '" id="' . esc_html($id) . '_password" name="password" required aria-describedby="' . esc_html($id) . '_hint">';
        if ($passwordError !== "") {
            $html .= '<div class="invalid-feedback">' . esc_html($passwordError) . '</div>';
        }
        $html .= '<div id="' . esc_html($id) . '_hint" class="form-text">Please enter your password to confirm.</div>';
    }

    $html .= '</div>';

    // The buttons in 3 fixed places: a keeping action on the left, Cancel in the middle, a delete on the right. An empty place keeps the others at their ends.
    $html .= popup_buttons($kind === "delete" ? "" : $actionButton, "Cancel", $kind === "delete" ? $actionButton : "");
    $html .= '</form>';
    $html .= '</div>';
    $html .= '</div>';

    // After a wrong password, the page loads with the popup open again.
    if ($passwordError !== "") {
        $html .= popup_open_on_load($id);
    }

    return $html;
}

/* ========== Refused popup ========== */

// When the server refuses an action, says why: returns a popup that is open when the page loads, with the reason and only Close, in Cancel's place.
function refused_popup($id, $title, $reason)
{
    $html = '<div class="modal fade" id="' . esc_html($id) . '" tabindex="-1" aria-labelledby="' . esc_html($id) . '_title" aria-hidden="true">';
    $html .= '<div class="modal-dialog">';
    $html .= '<div class="modal-content">';
    $html .= popup_top($id, $title);
    $html .= '<div class="modal-body"><p>' . esc_html($reason) . '</p></div>';
    $html .= popup_buttons("", "Close", "");
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= popup_open_on_load($id);

    return $html;
}

/* ========== Parts of every popup ========== */

// On every popup, builds the top line: returns the title and the ✕, which closes the popup like Cancel.
function popup_top($id, $title)
{
    $html = '<div class="modal-header">';
    $html .= '<h2 class="modal-title h5" id="' . esc_html($id) . '_title">' . esc_html($title) . '</h2>';
    $html .= '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cancel"></button>';
    $html .= '</div>';

    return $html;
}

// On every popup, builds the button line: returns the left button, Cancel or Close in the middle, and the right button, each in its own place.
function popup_buttons($leftButton, $closeLabel, $rightButton)
{
    $html = '<div class="modal-footer d-flex justify-content-between">';
    $html .= '<div>' . $leftButton . '</div>';
    $html .= '<div><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">' . esc_html($closeLabel) . '</button></div>';
    $html .= '<div>' . $rightButton . '</div>';
    $html .= '</div>';

    return $html;
}

// Opens a popup as soon as the page has loaded: returns a short script, run after Bootstrap's script at the end of the page.
function popup_open_on_load($id)
{
    return '<script>window.addEventListener("load", function () { new bootstrap.Modal(document.getElementById("' . esc_html($id) . '")).show(); });</script>';
}
