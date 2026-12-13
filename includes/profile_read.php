<?php
/* ========== Profile read: the details of one account ========== */

// On call with a connection & an account's id, reads the account: Returns its id, names, email, role, & status, or null when no account has this id.
function read_profile($connect, $id)
{
    $sql = "SELECT id, first_name, last_name, email, role, status FROM users WHERE id = ?";
    $stmt = mysqli_prepare($connect, $sql);       // Prepares the query, with a placeholder (?) for the id.
    mysqli_stmt_bind_param($stmt, "i", $id);      // Puts the id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                   // Runs the query.
    $result = mysqli_stmt_get_result($stmt);      // The rows the query found.

    return mysqli_fetch_assoc($result);           // The account's row, or null when no account has the id.
}
