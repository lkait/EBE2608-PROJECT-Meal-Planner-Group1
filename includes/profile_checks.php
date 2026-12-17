<?php
/* ========== Profile checks: which account the page shows, & the email check for a change ========== */

require_once __DIR__ . "/account_checks.php";   // Loads the Sign Up checks & messages, which the Profile uses too.
require_once __DIR__ . "/account_read.php";     // Loads read_account_by_email(), which finds the account an email belongs to.

// On call with the address values, the logged-in account's id, & whether it is an Admin, picks the account to show: Returns the own id for a User, or for an Admin with no "id" in the address, the id from the address for an Admin, or 0 when that id is not a whole number above 0.
function read_profile_id($get, $ownId, $isAdmin)
{
    if (!$isAdmin || !isset($get["id"])) {
        return $ownId;   // A User never opens another account, whatever the address says.
    }

    $sent = $get["id"];

    // Only digits, no zero at the start, so "abc", "-1", "0", "1.5", & a list (id[]=1) all give 0.
    if (!is_string($sent) || preg_match('/^[1-9][0-9]{0,9}$/', $sent) !== 1) {
        return 0;
    }

    return (int) $sent;
}

// On call with a connection, an email that passed check_email(), & the id of the account being saved, checks the email is free: Returns a message when another account has it, or an empty text (the account's own email is free).
function check_email_free_for($connect, $email, $ownerId)
{
    $account = read_account_by_email($connect, $email);

    if ($account !== null && (int) $account["id"] !== $ownerId) {
        return email_taken_message();
    }
    return "";
}
