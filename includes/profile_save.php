<?php
/* ========== Profile save: the new details of one account ========== */

require_once __DIR__ . "/profile_read.php";   // Loads read_profile(), which tells whether the account still exists.

// On call with a connection, an account's id, & the checked names & email, saves them: Returns "saved", "taken" when another account got the email since the check, or "gone" when the account was deleted since the page loaded.
function update_profile($connect, $id, $firstName, $lastName, $email)
{
    $sql = "UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?";
    $stmt = mysqli_prepare($connect, $sql);                                          // Prepares the query, with a placeholder (?) for each value.
    mysqli_stmt_bind_param($stmt, "sssi", $firstName, $lastName, $email, $id);       // Puts the 3 texts & the id into the placeholders.

    // Runs the query: error 1062 means another account has the email, any other error stops the page.
    try {
        mysqli_stmt_execute($stmt);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            return "taken";
        }
        throw $e;
    }

    // No row changed: a save of the same values also changes none, so the account is read to tell it from a deleted one.
    if (mysqli_stmt_affected_rows($stmt) === 0 && read_profile($connect, $id) === null) {
        return "gone";
    }

    return "saved";
}
