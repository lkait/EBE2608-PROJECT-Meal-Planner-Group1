<?php
/* ========== Account read: the account that an email points to ========== */

// On call with a connection & an email, reads the account: Returns its id, password hash, role, & status, or null when no account has this email.
function read_account_by_email($connect, $email)
{
    $sql = "SELECT id, password, role, status FROM users WHERE email = ?";
    $stmt = mysqli_prepare($connect, $sql);         // Prepares the query, with a placeholder (?) for the email.
    mysqli_stmt_bind_param($stmt, "s", $email);     // Puts the email into the placeholder, as text.
    mysqli_stmt_execute($stmt);                     // Runs the query.
    $result = mysqli_stmt_get_result($stmt);        // The rows the query found.

    return mysqli_fetch_assoc($result);             // The account's row, or null when no account has the email (the database ignores capitals).
}
