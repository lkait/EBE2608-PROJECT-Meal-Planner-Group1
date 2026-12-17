<?php
/* ========== Password checks: the own password typed to confirm a change or a delete ========== */

require_once __DIR__ . "/account_checks.php";    // Loads the Sign Up checks, which check the new password.
require_once __DIR__ . "/user_read.php";         // Loads read_password_hash(), which reads the saved hash.

// On call with a connection, the logged-in account's id, the value sent as the password, & the 2 messages (or none for the delete popups' words), checks it against the saved hash: Returns the first message for no password, the second for a wrong one, or an empty text when it is right.
function check_password($connect, $accountId, $sent, $emptyMessage = "Please enter your password.", $wrongMessage = "Incorrect password.")
{
    if (!is_string($sent) || $sent === "") {
        return $emptyMessage;   // A list sent as the password (password[]=x) counts as none.
    }

    $hash = read_password_hash($connect, $accountId);   // The saved hash, or null when no account has the id.

    if ($hash === null || !password_verify($sent, $hash)) {
        return $wrongMessage;
    }
    return "";
}
