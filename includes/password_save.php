<?php
/* ========== Password save: the new password of an account ========== */

// On call with a connection, an account's id, & the new password as typed, saves its hash: The password is never saved as typed. Returns true when saved, or false when the account was deleted since the page loaded.
function update_password($connect, $accountId, $newPassword)
{
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);   // The hash with a random salt.

    $sql = "UPDATE users SET password = ? WHERE id = ?";
    $stmt = mysqli_prepare($connect, $sql);                       // Prepares the query, with a placeholder (?) for each value.
    mysqli_stmt_bind_param($stmt, "si", $hash, $accountId);       // Puts the hash & the id into the placeholders.
    mysqli_stmt_execute($stmt);                                   // Runs the query: a database error stops the page.

    // A new hash always differs from the old one (random salt), so no changed row means the account is gone.
    return mysqli_stmt_affected_rows($stmt) === 1;
}
