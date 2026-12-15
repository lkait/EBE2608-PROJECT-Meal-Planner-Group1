<?php
/* ========== Password checks: the current password of a change ========== */

require_once __DIR__ . "/account_checks.php";    // Loads the Sign Up checks, which check the new password.
require_once __DIR__ . "/user_read.php";         // Loads read_password_hash(), which reads the saved hash.

// On call with a connection, the logged-in account's id, & the current password typed, checks it against the saved hash: Returns a message for an empty or wrong password, or an empty text when it is right.
function check_current_password($connect, $accountId, $typed)
{
    if ($typed === "") {
        return "Please enter your current password.";
    }

    $hash = read_password_hash($connect, $accountId);   // The saved hash, or null when no account has the id.

    if ($hash === null || !password_verify($typed, $hash)) {
        return "Incorrect current password. Please try again.";
    }
    return "";
}
