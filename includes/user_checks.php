<?php
/* ========== User checks: the filters, the ids in the address, & the rules of an admin's changes & of a delete ========== */

require_once __DIR__ . "/account_checks.php";   // Loads read_text() & the Sign Up checks, which the Add User form uses.
require_once __DIR__ . "/user_read.php";        // Loads count_active_admins() & read_password_hash().

const FILTER_MAX_LENGTH = 100;   // The most characters of a typed filter.

/* ========== The filters ========== */

// On call with the address values, reads the filters of the Users list: Returns the typed texts cut to 100 characters, & the role & status only when they are real values, else an empty text for every one.
function read_user_filters($get)
{
    $filters = [];
    $filters["first_name"] = mb_substr(read_text($get["first_name"] ?? ""), 0, FILTER_MAX_LENGTH);   // Part of a first name, or empty.
    $filters["last_name"] = mb_substr(read_text($get["last_name"] ?? ""), 0, FILTER_MAX_LENGTH);     // Part of a last name, or empty.
    $filters["email"] = mb_substr(read_text($get["email"] ?? ""), 0, FILTER_MAX_LENGTH);             // Part of an email, or empty.
    $filters["name"] = mb_substr(read_text($get["name"] ?? ""), 0, FILTER_MAX_LENGTH);               // Part of "First Last", the phone's one search box.

    $role = $get["role"] ?? "";
    $filters["role"] = in_array($role, ["user", "admin"], true) ? $role : "";             // Only the 2 real roles count.

    $status = $get["status"] ?? "";
    $filters["status"] = in_array($status, ["active", "blocked"], true) ? $status : "";   // Only the 2 real statuses count.

    return $filters;
}

// On call with a value sent in the address, checks it: returns the text without spaces around it, cut to 100 characters, or an empty text when none or no text was sent.
function read_filter_text($sent)
{
    return is_string($sent) ? mb_substr(trim($sent), 0, 100) : "";   // A list or other value counts as no text.
}

// On call with a typed filter text, builds the pattern for LIKE: Returns the text with "%" & "_" made plain letters, "*" turned into any letters, "?" into one letter, & a "%" at both ends.
function like_pattern($text)
{
    $plain = str_replace(["\\", "%", "_"], ["\\\\", "\\%", "\\_"], $text);   // Makes the characters that mean something in LIKE plain letters.
    $pattern = str_replace(["*", "?"], ["%", "_"], $plain);                  // The filter's own wildcards.

    return "%" . $pattern . "%";
}

/* ========== The ids in the address ========== */

// On call with a value from the address, reads a user's id: Returns the whole number above 0, or 0 for anything else ("abc", "-1", "0", "1.5", a list, nothing).
function read_user_id($sent)
{
    if (!is_string($sent) || preg_match('/^[1-9][0-9]{0,9}$/', $sent) !== 1) {
        return 0;
    }

    return (int) $sent;
}

/* ========== The rules of a change ========== */

// On call with a connection, the user's row, & the new role, checks the change is allowed: Returns the reason for a refusal, or an empty text. The last active admin can't lose the Admin role.
function check_role_change($connect, $user, $newRole)
{
    $losesAdmin = $user["role"] === "admin" && $newRole === "user";   // True when an Admin becomes a User.

    if ($losesAdmin && $user["status"] === "active" && count_active_admins($connect) <= 1) {
        return "This is the last active admin account, so it can't lose the Admin role.";
    }
    return "";
}

// On call with a connection, the user's row, the new status, & the logged-in admin's id, checks the change is allowed: Returns the reason for a refusal, or an empty text. The last active admin & the own account can't be blocked.
function check_status_change($connect, $user, $newStatus, $ownId)
{
    if ($newStatus !== "blocked") {
        return "";   // Unblocking is always allowed.
    }

    if ($user["role"] === "admin" && $user["status"] === "active" && count_active_admins($connect) <= 1) {
        return "This is the last active admin account, so it can't be blocked.";
    }
    if ((int) $user["id"] === $ownId) {
        return "Your own account can't be blocked.";
    }
    return "";
}

// On call with a connection, the user's row, & the logged-in admin's id, checks an admin's delete in the Users list: Returns the reason for a refusal, or an empty text. The own account & the last active admin can't be deleted there.
function check_user_delete($connect, $user, $ownId)
{
    if ((int) $user["id"] === $ownId) {
        return "Your own account is deleted on your Profile.";
    }
    if ($user["role"] === "admin" && $user["status"] === "active" && count_active_admins($connect) <= 1) {
        return "This is the last active admin account, so it can't be deleted.";
    }
    return "";
}

// On call with a connection & the logged-in account's row, checks the delete of the own account on the Profile: Returns the reason for a refusal, or an empty text. The last active admin can't delete the own account.
function check_own_delete($connect, $account)
{
    if ($account["role"] === "admin" && $account["status"] === "active" && count_active_admins($connect) <= 1) {
        return "You are the last active admin, so your account can't be deleted. Please make another user an admin first.";
    }
    return "";
}

// On call with a connection, the logged-in account's id, & the password typed in a popup, checks it against the saved hash: Returns a message for an empty or wrong password, or an empty text.
function check_own_password($connect, $accountId, $typed)
{
    $hash = read_password_hash($connect, $accountId);   // The logged-in account's saved hash.

    if (!is_string($typed) || $hash === null || !password_verify($typed, $hash)) {
        return "Incorrect password. Please try again.";
    }
    return "";
}
