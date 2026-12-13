<?php
/* ========== Account save: a new account, & the login kept in the session ========== */

// On call with a connection, the names, the email, & the password as typed, saves a new User account: Returns its id, or null when another account has the email.
function add_account($connect, $firstName, $lastName, $email, $password)
{
    $hash = password_hash($password, PASSWORD_DEFAULT);   // The password's hash with a random salt, so the password is never saved as typed.

    $sql = "INSERT INTO users (first_name, last_name, email, password, role, status) VALUES (?, ?, ?, ?, 'user', 'active')";
    $stmt = mysqli_prepare($connect, $sql);                                          // Prepares the query, with a placeholder (?) for each typed value.
    mysqli_stmt_bind_param($stmt, "ssss", $firstName, $lastName, $email, $hash);    // Puts the 4 values into the placeholders, as text.

    // Runs the query: error 1062 means another account got the email since the check, any other error stops the page.
    try {
        mysqli_stmt_execute($stmt);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            return null;
        }
        throw $e;
    }

    return (int) mysqli_insert_id($connect);   // The number the database gave the new account.
}

// On call with an account's id & whether it is an admin, logs the account in: Saves the id under "adm" for an Admin or "user" for a User, in a new session id.
function log_in_account($accountId, $isAdmin)
{
    session_regenerate_id(true);                            // Gives the session a new id & deletes the old one, so an id an attacker knew is useless.
    $_SESSION[$isAdmin ? "adm" : "user"] = $accountId;      // The id the access check reads on every page load.
}
