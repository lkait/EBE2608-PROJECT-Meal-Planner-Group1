<?php
// On page load, verifies logged-in against the database: Sends Visitors to Log In from every page that needs a login.
function check_access(mysqli $connect, string $root, string $access): ?array
{
    // Opens the session, unless the page has opened the session already.
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $accountId = $_SESSION["user"] ?? $_SESSION["adm"] ?? null;   // The account id saved at Log In, or null for a Visitor.
    $accountId = is_int($accountId) ? $accountId : null;          // Only a whole number counts as an account id, so a wrong value logs nobody in.
    $account = null;                                              // The logged-in account's details, or null for a Visitor.
    $isLoggedIn = false;                                          // True only after the database confirms an account.

    if ($accountId !== null) {
        // Reads the account's status, name, & role: the account's row in users, with the role user or admin.
        $sql = "SELECT id, status, first_name, last_name, role FROM users WHERE id = ?";
        $stmt = mysqli_prepare($connect, $sql);            // Prepares the query, with a placeholder (?) for the id.
        mysqli_stmt_bind_param($stmt, "i", $accountId);    // Puts the id into the placeholder, as a whole number.
        mysqli_stmt_execute($stmt);                        // Runs the query.
        $result = mysqli_stmt_get_result($stmt);           // The rows the query found.
        $row = mysqli_fetch_assoc($result);                // The account's row, or null when the account no longer exists.

        // Account found: the database confirms the login.
        if ($row !== null) {
            $isLoggedIn = true;                                  // The database confirms an account.
            // The details the page needs: the account's id & the account's name.
            $account = ["id" => $row["id"], "first_name" => $row["first_name"], "last_name" => $row["last_name"]];
        }
    }

    // Visitor, or deleted account, on a page that needs a login: sends the person to Log In.
    if (!$isLoggedIn && $access !== "visitor") {
        header("Location: " . $root . "php/login.php");
        exit;
    }

    return $account;
}
