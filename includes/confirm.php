<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every name and text safe to print.

// On every delete, remove, block, and unblock page, asks first: returns a card that says what goes and what stays, with the action button on the left, then Cancel.
// The form sends POST to the same page, so the page keeps its "?id=" and runs the action only when isset($_POST["confirm"]) is true.
// $actionLabel is the button's text, like "Delete Recipe". $cancelUrl is the page the user came from.
function confirm_box($title, $whatGoes, $whatStays, $actionLabel, $cancelUrl)
{
    $html = '<div class="card mx-auto my-4 confirm-box">';
    $html .= '<div class="card-body">';
    $html .= '<h1 class="card-title h4">' . esc_html($title) . '</h1>';
    $html .= '<p class="card-text">' . esc_html($whatGoes) . '</p>';

    // The line about what stays shows only when the page gives one.
    if ($whatStays !== "") {
        $html .= '<p class="card-text">' . esc_html($whatStays) . '</p>';
    }

    $html .= '<form method="POST">';
    $html .= '<input type="submit" name="confirm" value="' . esc_html($actionLabel) . '" class="btn btn-danger me-2">';
    $html .= '<a href="' . esc_html($cancelUrl) . '" class="btn btn-outline-secondary">Cancel</a>';
    $html .= '</form>';
    $html .= '</div>';
    $html .= '</div>';

    return $html;
}

// When the server refuses an action, says why: returns a card with the reason and only one way back, with no action button.
// $backLabel names the page the link goes to, like "Back To Users".
function refused_box($title, $reason, $backLabel, $backUrl)
{
    $html = '<div class="card mx-auto my-4 confirm-box">';
    $html .= '<div class="card-body">';
    $html .= '<h1 class="card-title h4">' . esc_html($title) . '</h1>';
    $html .= '<p class="card-text">' . esc_html($reason) . '</p>';
    $html .= '<a href="' . esc_html($backUrl) . '" class="btn btn-outline-secondary">' . esc_html($backLabel) . '</a>';
    $html .= '</div>';
    $html .= '</div>';

    return $html;
}
