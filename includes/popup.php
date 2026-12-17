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
    // The action button: a delete has a red outline & a red bin before its word, solid red with a white bin under the mouse or keyboard focus, any other action is its word in the main color.
    if ($kind === "delete") {
        $actionButton = '<button type="submit" name="confirm" value="' . esc_html($actionLabel) . '" class="btn btn-outline-danger"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""> ' . esc_html($actionLabel) . '</button>';
    } else {
        $actionButton = '<button type="submit" name="confirm" value="' . esc_html($actionLabel) . '" class="btn btn-primary">' . esc_html($actionLabel) . '</button>';
    }

    $html = '<div class="modal fade" id="' . esc_html($id) . '" tabindex="-1" aria-labelledby="' . esc_html($id) . '_title" aria-hidden="true">';
    $html .= '<div class="modal-dialog">';
    $html .= '<form method="POST" action="' . esc_html($formAction) . '" class="modal-content">';
    $html .= popup_top($id, $title);
    $html .= '<div class="modal-body">';
    $html .= '<p>' . esc_html($text) . '</p>';

    // The password field, for a delete with a major impact: it always comes back empty.
    if ($askPassword) {
        $fieldClass = $passwordError !== "" ? "form-control is-invalid" : "form-control";   // A wrong password gets the red edge.
        $describedBy = $passwordError !== "" ? esc_html($id) . '_hint ' . esc_html($id) . '_password_error' : esc_html($id) . '_hint';   // Links the field to its hint & to its message, so a screen reader reads both.
        $html .= '<label for="' . esc_html($id) . '_password" class="form-label">Your Password *</label>';
        $html .= '<input type="password" class="' . $fieldClass . '" id="' . esc_html($id) . '_password" name="password" autocomplete="current-password" required aria-describedby="' . $describedBy . '">';
        if ($passwordError !== "") {
            $html .= '<div id="' . esc_html($id) . '_password_error" class="invalid-feedback">&#9888; ' . esc_html($passwordError) . '</div>';   // The warning sign before the message, as on every field.
        }
        $html .= '<div id="' . esc_html($id) . '_hint" class="form-text">Please enter your password to confirm.</div>';   // The page's styles hide the hint while the message shows.
    }

    $html .= '</div>';

    // The buttons in 3 fixed places: a keeping action on the left, Cancel in the middle, a delete on the right. An empty place keeps the others at their ends.
    $html .= popup_buttons($kind === "delete" ? "" : $actionButton, "Cancel", $kind === "delete" ? $actionButton : "");
    $html .= '</form>';
    $html .= '</div>';
    $html .= '</div>';

    // After a wrong password, the page loads with the popup open again & the cursor in the password field.
    if ($passwordError !== "") {
        $html .= popup_open_on_load($id, $id . "_password");
    }

    return $html;
}

/* ========== Refused popup ========== */

// When an action can't be done, says why: returns a popup with the reason and only Close, in Cancel's place. It is open when the page loads, or with $opensOnLoad false it stays closed until a control of the page opens it.
function refused_popup($id, $title, $reason, $opensOnLoad = true)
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

    if ($opensOnLoad) {
        $html .= popup_open_on_load($id);
    }

    return $html;
}

/* ========== Labels popup ========== */

// On every "+ N" label, builds the button that opens the labels popup: returns it with the count $hiddenCount & all $names, the $group ("Diets" or "Foods") & the $subject they belong to in its data attributes, & $extraClass for a screen size.
function label_more_button($hiddenCount, $names, $group, $subject, $extraClass = "")
{
    $label = "Show All " . count($names) . " " . $group . " Of " . $subject;   // What a screen reader says for the button.
    $classes = trim("diet-chip chip-more " . $extraClass);                      // The chip look, plus the classes for a screen size.
    return '<button type="button" class="' . esc_html($classes) . '" data-bs-toggle="modal" data-bs-target="#labelsPopup" title="Show All ' . esc_html($group) . '" aria-label="' . esc_html($label) . '" data-group="' . esc_html($group) . '" data-subject="' . esc_html($subject) . '" data-labels="' . esc_html(json_encode($names)) . '">+ ' . esc_html($hiddenCount) . '</button>';
}

// On every list of labels, builds the list: returns a "chip-list" with every name as a chip, then the "+ N" button hidden. The script js/label_fit.js shows only the chips that fit $lines lines (1 for a row, 2 for a card) & writes N, so no list has a fixed count. $chipClass is the look of the chips.
function fit_chips($names, $group, $subject, $chipClass = "diet-chip", $lines = 1)
{
    $html = '<div class="chip-list" data-fit-chips data-fit-lines="' . esc_html((int) $lines) . '">';
    foreach ($names as $name) {
        $html .= '<span class="' . esc_html($chipClass) . ' chip-item" title="' . esc_html($name) . '">' . esc_html($name) . '</span>';   // The title shows the whole name when the chip is cut.
    }

    // The button starts hidden: with the script off every chip shows, so no "+ N" is needed.
    if (count($names) > 0) {
        $html .= label_more_button(count($names), $names, $group, $subject, "d-none");
    }
    return $html . '</div>';
}

// On every page with "+ N" labels, returns the one popup that lists all labels of a group & the script that fills it from the button that opened it ($root is "" at the root & "../" in php/), or an empty text when the page has them already.
function label_popup($root)
{
    static $written = false;   // True once the popup is on the page, so a page that asks twice still gets 1 popup.
    if ($written) {
        return "";
    }
    $written = true;

    $html = '<div class="modal fade" id="labelsPopup" tabindex="-1" aria-labelledby="labelsPopup_title" aria-hidden="true">';
    $html .= '<div class="modal-dialog modal-dialog-scrollable">';
    $html .= '<div class="modal-content">';
    $html .= popup_top("labelsPopup", "All Labels");
    $html .= '<div class="modal-body"><p class="fw-semibold" data-labels-subject></p><div class="chip-wrap" data-labels-list></div></div>';
    $html .= popup_buttons("", "Close", "");
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= '<script src="' . esc_html($root) . 'js/label_popup.js" defer></script>   <!-- Fills the popup with the labels of the "+ N" button that opened it. -->';
    $html .= '<script src="' . esc_html($root) . 'js/label_fit.js" defer></script>   <!-- Shows the labels that fit each list & writes the count on its "+ N" button. -->';

    return $html;
}

/* ========== Picture popup ========== */

// On every enlargeable recipe picture, builds a button with the picture inside that opens the picture popup on a single click, like a link: the title is its alt text & the popup's title, the link ($link, or "" for none) is where the popup leads.
function picture_button(string $title, string $src, string $classes = "", string $link = "", bool $newTab = false): string
{
    $html = '<button type="button" class="' . esc_html(trim("picture-button " . $classes)) . '" data-bs-target="#picturePopup" data-bs-toggle="modal" title="Show Larger Picture" aria-label="Show Larger Picture Of ' . esc_html($title) . '" data-title="' . esc_html($title) . '" data-src="' . esc_html($src) . '" data-link="' . esc_html($link) . '"' . ($newTab ? " data-new-tab" : "") . '>';
    $html .= '<img src="' . esc_html($src) . '" alt="' . esc_html($title) . '">';
    $html .= '</button>';
    return $html;
}

// On every page with enlargeable pictures, returns the one popup that shows the larger picture & the script that fills it from the button that opened it ($root is "" at the root & "../" in php/), or an empty text when the page has them already.
function picture_popup($root)
{
    static $written = false;   // True once the popup is on the page, so a page that asks twice still gets 1 popup.
    if ($written) {
        return "";
    }
    $written = true;

    $html = '<div class="modal fade" id="picturePopup" tabindex="-1" aria-labelledby="picturePopup_title" aria-hidden="true">';
    $html .= '<div class="modal-dialog modal-lg modal-dialog-centered">';
    $html .= '<div class="modal-content">';
    $html .= popup_top("picturePopup", "Picture");
    $html .= '<div class="modal-body text-center"><a data-picture-link tabindex="-1" aria-hidden="true"><img src="" alt="" class="img-fluid rounded" data-picture-large></a></div>';   // A link only when the button gives an address: the title's link is the one a keyboard reaches.
    $html .= popup_buttons("", "Close", "");
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= '<script src="' . esc_html($root) . 'js/picture_popup.js" defer></script>   <!-- Fills the popup with the picture of the button that opened it. -->';

    return $html;
}

/* ========== Phone filters popup ========== */

// On every list's phone view, opens the full screen that the Filters button opens: returns the popup's start, with "← $backLabel" at the top, & the arrow closes the popup like the ✕.
// The page puts the filters after the start & closes the popup with phone_filters_end(). The popup sits inside the form of the filters, & is full screen below 992 px (modal-fullscreen-lg-down).
// A button opens it with data-bs-toggle="modal" & data-bs-target="#$id".
function phone_filters_start($id, $backLabel)
{
    $html = '<div class="modal fade" id="' . esc_html($id) . '" tabindex="-1" aria-labelledby="' . esc_html($id) . '_title" aria-hidden="true">';
    $html .= '<div class="modal-dialog modal-fullscreen-lg-down modal-dialog-scrollable">';
    $html .= '<div class="modal-content">';
    $html .= '<div class="modal-header">';
    $html .= '<h2 class="modal-title h5" id="' . esc_html($id) . '_title"><button type="button" class="btn btn-link text-body text-decoration-none p-0 fw-semibold" data-bs-dismiss="modal">&larr; ' . esc_html($backLabel) . '</button></h2>';
    $html .= '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cancel"></button>';
    $html .= '</div>';
    $html .= '<div class="modal-body">';

    return $html;
}

// On every list's phone view, closes what phone_filters_start() opened: returns the end of the filters, then Apply above Clear, each full width ($buttons is the pair from table_filter_buttons()).
function phone_filters_end($buttons)
{
    $html = '</div>';
    $html .= '<div class="modal-footer filters-footer">' . $buttons["apply"] . $buttons["clear"] . '</div>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';

    return $html;
}

// On every list's phone view, builds the Filters button: returns the button that opens the popup $id.
function phone_filters_button($id)
{
    return '<button type="button" class="btn btn-outline-secondary flex-shrink-0 px-3 text-nowrap" data-bs-toggle="modal" data-bs-target="#' . esc_html($id) . '">Filters</button>';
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

// On every popup, builds the button line: returns the left button, Cancel or Close in the middle, and the right button, each in its own place (3 columns in the page's styles).
function popup_buttons($leftButton, $closeLabel, $rightButton)
{
    $html = '<div class="modal-footer">';
    $html .= '<div>' . $leftButton . '</div>';
    $html .= '<div><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">' . esc_html($closeLabel) . '</button></div>';
    $html .= '<div>' . $rightButton . '</div>';
    $html .= '</div>';

    return $html;
}

// Opens a popup as soon as the page has loaded: returns a short script, run after Bootstrap's script at the end of the page.
// $focusId names a field inside the popup that gets the cursor once the popup is open, or "" for none. Both ids hold only letters, numbers, & underscores, since they sit in the script's quotes.
function popup_open_on_load($id, $focusId = "")
{
    $focusScript = "";   // The step that moves the cursor into the field, or nothing.
    if ($focusId !== "") {
        $focusScript = 'popup.addEventListener("shown.bs.modal", function () { document.getElementById("' . esc_html($focusId) . '").focus(); }); ';
    }

    return '<script>window.addEventListener("load", function () { var popup = document.getElementById("' . esc_html($id) . '"); ' . $focusScript . 'new bootstrap.Modal(popup).show(); });</script>';
}
