<?php
/* ========== User popups: the popups of the Users list & of the own account's delete ========== */

require_once __DIR__ . "/escape.php";          // Loads esc_html(), which makes every name safe to print.
require_once __DIR__ . "/popup.php";           // Loads the popup parts & the confirm & refused popups.
require_once __DIR__ . "/form_field.php";      // Loads form_field(), which builds the Add User form's rows.
require_once __DIR__ . "/account_checks.php";  // Loads the Sign Up limits, rules, & password rule, which the Add User form uses.

/* ========== A row's popups ========== */

// On every row of the Users list, builds the popup that asks before the role changes: returns the popup with the admin's own password field, & open again after a wrong password.
function role_popup($user, $passwordError)
{
    $name = $user["first_name"] . " " . $user["last_name"];   // The user's full name for the popup's text.
    $newRole = $user["role"] === "admin" ? "user" : "admin";   // The only other role.

    if ($newRole === "admin") {
        $text = $name . " becomes an Admin. An admin can open every admin page and change every user, recipe, and food.";
    } else {
        $text = $name . " becomes a User and can no longer open the admin pages.";
    }

    $action = "dashboard.php?change=role&user=" . $user["id"] . "&to=" . $newRole;   // The form sends to the Users list, naming the user & the new role.

    return confirm_popup("role_" . $user["id"], "Change Role?", $text, "Change Role", "keep", $action, true, $passwordError);
}

// On every row of the Users list that can be blocked or unblocked, builds the popup that asks first: returns the popup with no password field.
function status_popup($user)
{
    $name = $user["first_name"] . " " . $user["last_name"];   // The user's full name for the popup's title.

    if ($user["status"] === "active") {
        $title = "Block " . $name . "?";
        $text = $user["first_name"] . " can't log in until an admin unblocks the account. If logged in now, " . $user["first_name"] . " is logged out on the next page. The recipes and plans stay.";
        $actionLabel = "Block";
        $newStatus = "blocked";
    } else {
        $title = "Unblock " . $name . "?";
        $text = $user["first_name"] . " can log in again with the same password, as " . ($user["role"] === "admin" ? "an Admin" : "a User") . ", the role before the block. Nothing else changes.";
        $actionLabel = "Unblock";
        $newStatus = "active";
    }

    $action = "dashboard.php?change=status&user=" . $user["id"] . "&to=" . $newStatus;   // The form sends to the Users list, naming the user & the new status.

    return confirm_popup("status_" . $user["id"], $title, $text, $actionLabel, "keep", $action);
}

// On every row of the Users list but the own, builds the popup that asks before the account is deleted: returns the popup with the admin's own password field, & open again after a wrong password.
function delete_user_popup($user, $passwordError)
{
    $name = $user["first_name"] . " " . $user["last_name"];   // The user's full name for the popup's text.
    $first = $user["first_name"];                              // The first name, which takes the place of "he" or "she".

    $text = $name . " and " . $first . "'s planned meals are deleted for good. " . $first . "'s recipes stay, with no creator. If " . $first . " is logged in now, " . $first . " is logged out. This can't be undone.";
    $action = "dashboard.php?change=delete&user=" . $user["id"];   // The form sends to the Users list, naming the user.

    return confirm_popup("delete_" . $user["id"], "Confirmation: Delete This User?", $text, "Delete User", "delete", $action, true, $passwordError);
}

/* ========== The own account ========== */

// On the own Profile, builds the popup that asks before the own account is deleted: returns the popup with the own password field, & open again after a wrong password.
function delete_account_popup($passwordError)
{
    $text = "Your account and your planned meals are deleted for good. Your recipes stay, with no creator. This can't be undone.";

    return confirm_popup("deleteAccount", "Confirmation: Delete Your Account?", $text, "Delete Account", "delete", "profile.php", true, $passwordError);
}

/* ========== Add User ========== */

// On the Users list, builds the Add User popup: returns the form with the Sign Up fields & the role, each with its message, & open again when $isOpen is true (after a refused form).
function add_user_popup($values, $errors, $isOpen)
{
    $nameHint = "Up to " . NAME_MAX_LENGTH . " characters.";
    $emailHint = "Up to " . EMAIL_MAX_LENGTH . " characters.";
    $roles = ["user" => "User", "admin" => "Admin"];   // The 2 roles & their labels in the menu.

    $html = '<div class="modal fade" id="addUser" tabindex="-1" aria-labelledby="addUser_title" aria-hidden="true">';
    $html .= '<div class="modal-dialog">';
    $html .= '<form method="POST" action="dashboard.php?change=add" class="modal-content needs-validation" novalidate>';
    $html .= popup_top("addUser", "Add User");
    $html .= '<div class="modal-body">';
    $html .= '<div class="row">';
    $html .= '<div class="col-md-6">' . form_field("First Name *", "first_name", "text", $values["first_name"], name_rules("first name") . ' autocomplete="off"', $nameHint, $errors["first_name"]) . '</div>';
    $html .= '<div class="col-md-6">' . form_field("Last Name *", "last_name", "text", $values["last_name"], name_rules("last name") . ' autocomplete="off"', $nameHint, $errors["last_name"]) . '</div>';
    $html .= '</div>';
    $html .= form_field("Email *", "email", "email", $values["email"], email_rules() . ' autocomplete="off"', $emailHint, $errors["email"]);
    $html .= form_field("Password *", "password", "password", "", new_password_rules("password") . ' autocomplete="new-password"', password_rule_message(), $errors["password"]);
    $html .= form_field("Confirm Password *", "password_again", "password", "", password_again_rules("password") . ' autocomplete="new-password"', "", $errors["password_again"]);
    $html .= '<div class="row"><div class="col-md-6">';
    $html .= form_field("Role *", "role", "select", $values["role"], 'required data-name="role"', "User or Admin.", $errors["role"], $roles);
    $html .= '</div></div>';
    $html .= '</div>';

    // The buttons: Add User on the far left in the main color, Cancel in the middle, the right place empty.
    $addButton = '<button type="submit" name="confirm" value="Add User" class="btn btn-primary">Add User</button>';
    $html .= popup_buttons($addButton, "Cancel", "");
    $html .= '</form>';
    $html .= '</div>';
    $html .= '</div>';

    // After a refused form, the page loads with the popup open again.
    if ($isOpen) {
        $html .= popup_open_on_load("addUser");
    }

    return $html;
}
