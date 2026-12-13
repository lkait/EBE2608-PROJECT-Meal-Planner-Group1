<?php
/* ========== Password checks: the current password of a change ========== */

require_once __DIR__ . "/account_checks.php";    // Loads the Sign Up checks, which check the new password.

// On call with a connection, the logged-in account's id, & the current password typed, checks it against the saved hash: Returns a message for an empty or wrong password, or an empty text when it is right.
function check_current_password($connect, $accountId, $typed)
{
    if ($typed === "") {
        return "Please enter your current password.";
    }

    $sql = "SELECT password FROM users WHERE id = ?";
    $stmt = mysqli_prepare($connect, $sql);            // Prepares the query, with a placeholder (?) for the id.
    mysqli_stmt_bind_param($stmt, "i", $accountId);    // Puts the id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                        // Runs the query.
    $result = mysqli_stmt_get_result($stmt);           // The rows the query found.
    $row = mysqli_fetch_assoc($result);                // The account's row, holding the saved hash.

    if ($row === null || !password_verify($typed, $row["password"])) {
        return "Incorrect current password. Please try again.";
    }
    return "";
}
