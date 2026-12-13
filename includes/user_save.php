<?php
/* ========== User save: a new user, a changed role or status, & a deleted account ========== */

require_once __DIR__ . "/user_checks.php";   // Loads the rules of a change & of a delete, which run inside each transaction.

// On call with a connection, the checked names, email, & password as typed, & the role, saves a new Active account: Returns its id, or null when another account has the email.
function add_user($connect, $firstName, $lastName, $email, $password, $role)
{
    $hash = password_hash($password, PASSWORD_DEFAULT);   // The password's hash with a random salt, so the password is never saved as typed.

    $sql = "INSERT INTO users (first_name, last_name, email, password, role, status) VALUES (?, ?, ?, ?, ?, 'active')";
    $stmt = mysqli_prepare($connect, $sql);                                                    // Prepares the query, with a placeholder (?) for each typed value.
    mysqli_stmt_bind_param($stmt, "sssss", $firstName, $lastName, $email, $hash, $role);      // Puts the 5 values into the placeholders, as text.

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

// On call with a connection, the user's row, & the new role ("user" or "admin"), saves the role unless the last-admin rule refuses it: Returns the reason for a refusal, or an empty text when the role is saved.
function update_user_role($connect, $user, $role)
{
    mysqli_begin_transaction($connect);   // Starts the transaction, so the active admins stay locked until the role is saved.

    try {
        $reason = check_role_change($connect, $user, $role);   // Locks the active admins & checks the rule with the latest count.

        if ($reason === "") {
            $sql = "UPDATE users SET role = ? WHERE id = ?";
            $stmt = mysqli_prepare($connect, $sql);                       // Prepares the query, with a placeholder (?) for each value.
            mysqli_stmt_bind_param($stmt, "si", $role, $user["id"]);      // Puts the role & the id into the placeholders.
            mysqli_stmt_execute($stmt);                                   // Runs the query: a database error undoes the change below.
            mysqli_commit($connect);                                      // Saves the role & frees the locked rows.
        } else {
            mysqli_rollback($connect);                                    // Ends the transaction at once, since the rule refused.
        }
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($connect);   // A failed write changes nothing.
        throw $e;
    }

    return $reason;
}

// On call with a connection, the user's row, the new status ("active" or "blocked"), & the logged-in admin's id, saves the status unless a rule refuses it: Returns the reason for a refusal, or an empty text when the status is saved.
function update_user_status($connect, $user, $status, $ownId)
{
    mysqli_begin_transaction($connect);   // Starts the transaction, so the active admins stay locked until the status is saved.

    try {
        $reason = check_status_change($connect, $user, $status, $ownId);   // Locks the active admins & checks the rules with the latest count.

        if ($reason === "") {
            $sql = "UPDATE users SET status = ? WHERE id = ?";
            $stmt = mysqli_prepare($connect, $sql);                         // Prepares the query, with a placeholder (?) for each value.
            mysqli_stmt_bind_param($stmt, "si", $status, $user["id"]);      // Puts the status & the id into the placeholders.
            mysqli_stmt_execute($stmt);                                     // Runs the query: a database error undoes the change below.
            mysqli_commit($connect);                                        // Saves the status & frees the locked rows.
        } else {
            mysqli_rollback($connect);                                      // Ends the transaction at once, since a rule refused.
        }
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($connect);   // A failed write changes nothing.
        throw $e;
    }

    return $reason;
}

// On call with a connection, the account's row, the logged-in admin's id, & true for the own account's delete, deletes the account in one query unless a rule refuses it: the database deletes its meals & their menu rows with it, & keeps its recipes with no creator. Returns the reason for a refusal, null when no account was deleted, or an empty text when it was deleted.
function delete_user($connect, $user, $ownId, $isOwnDelete)
{
    mysqli_begin_transaction($connect);   // Starts the transaction, so the active admins stay locked until the account is deleted.

    try {
        $reason = $isOwnDelete ? check_own_delete($connect, $user) : check_user_delete($connect, $user, $ownId);   // Locks the active admins & checks the rules with the latest count.

        if ($reason !== "") {
            mysqli_rollback($connect);                                    // Ends the transaction at once, since a rule refused.
            return $reason;
        }

        $sql = "DELETE FROM users WHERE id = ?";
        $stmt = mysqli_prepare($connect, $sql);                           // Prepares the query, with a placeholder (?) for the id.
        mysqli_stmt_bind_param($stmt, "i", $user["id"]);                  // Puts the id into the placeholder, as a whole number.
        mysqli_stmt_execute($stmt);                                       // Runs the query: a database error undoes the change below.
        $isDeleted = mysqli_stmt_affected_rows($stmt) === 1;              // True when one account was deleted.
        mysqli_commit($connect);                                          // Saves the delete & frees the locked rows.
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($connect);   // A failed delete changes nothing.
        throw $e;
    }

    return $isDeleted ? "" : null;
}
