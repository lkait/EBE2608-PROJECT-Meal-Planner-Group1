<?php
/* ========== User read: the Users list & the counts of the admin rules ========== */

require_once __DIR__ . "/search_pattern.php";   // Loads like_pattern(), which turns a typed filter into a pattern for LIKE, with * & ? as wildcards.

// On call with a connection & the filters of read_user_filters(), reads the users that match: Returns each user's id, names, email, role, & status as a list, in the order they signed up.
function read_users($connect, $filters)
{
    $sql = "SELECT id, first_name, last_name, email, role, status FROM users
            WHERE first_name LIKE ? ESCAPE '|' AND last_name LIKE ? ESCAPE '|' AND email LIKE ? ESCAPE '|' AND CONCAT(first_name, ' ', last_name) LIKE ? ESCAPE '|'
            AND (role = ? OR ? = '') AND (status = ? OR ? = '')
            ORDER BY id";
    $stmt = mysqli_prepare($connect, $sql);   // Prepares the query, with a placeholder (?) for each filter value.

    $firstName = like_pattern($filters["first_name"]);   // The first name filter as a pattern for LIKE.
    $lastName = like_pattern($filters["last_name"]);     // The last name filter as a pattern for LIKE.
    $email = like_pattern($filters["email"]);            // The email filter as a pattern for LIKE.
    $name = like_pattern($filters["name"]);              // The phone's one search box as a pattern, matched against "First Last".

    mysqli_stmt_bind_param($stmt, "ssssssss", $firstName, $lastName, $email, $name, $filters["role"], $filters["role"], $filters["status"], $filters["status"]);   // Puts the 8 values into the placeholders, as text (an empty role or status matches every one).
    mysqli_stmt_execute($stmt);                                                                                                                              // Runs the query.
    $result = mysqli_stmt_get_result($stmt);                                                                                                                 // The rows the query found.

    return mysqli_fetch_all($result, MYSQLI_ASSOC);   // Every matching user, as a list of rows.
}

// On call with a connection, counts every user, so the count line can say "3 of 8 users" when a filter is on.
function count_users($connect)
{
    $result = mysqli_query($connect, "SELECT COUNT(*) AS total FROM users");   // The one row with the count, a query with no typed value.
    $row = mysqli_fetch_assoc($result);                                        // The row holding the count.

    return (int) $row["total"];
}

// On call with a connection, counts the admins whose status is active: the last one can neither lose the role nor be blocked. Inside a transaction, the rows read stay locked until it ends.
function count_active_admins($connect)
{
    $result = mysqli_query($connect, "SELECT id FROM users WHERE role = 'admin' AND status = 'active' FOR UPDATE");   // The active admins' rows, locked, so a 2nd change waits & then sees the new count. A query with no typed value.

    return mysqli_num_rows($result);   // The number of rows read.
}

// On call with a connection & an account's id, reads the account's saved password hash: Returns the hash, or null when no account has the id.
function read_password_hash($connect, $id)
{
    $sql = "SELECT password FROM users WHERE id = ?";
    $stmt = mysqli_prepare($connect, $sql);       // Prepares the query, with a placeholder (?) for the id.
    mysqli_stmt_bind_param($stmt, "i", $id);      // Puts the id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                   // Runs the query.
    $result = mysqli_stmt_get_result($stmt);      // The rows the query found.
    $row = mysqli_fetch_assoc($result);           // The account's row, or null when no account has the id.

    return $row === null ? null : $row["password"];
}
