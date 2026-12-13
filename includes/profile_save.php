<?php
/* ========== Profile save: the new details of one account ========== */

// On call with a connection, an account's id, & the checked names & email, saves them: Returns true when saved, or false when another account got the email since the check.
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
            return false;
        }
        throw $e;
    }

    return true;
}
