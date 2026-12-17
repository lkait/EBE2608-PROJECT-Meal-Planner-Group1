<?php
require_once __DIR__ . "/flash_messages.php";   // Loads keep_message(), which keeps the message Log In shows once.

// On page load, verifies logged-in, status, & role against the database: Sends Visitors to Log In with a message, Blocked accounts to Log In with a message, Users on Admin pages to Recipes, & logged-in people on Log In or Sign Up to their first page.
// Note for the type checker: a Visitors-only page gets nothing back, & every other page gets the account's details.
/** @return ($access is "visitor" ? null : array<string, mixed>) */
function check_access(mysqli $connect, string $root, string $access): ?array
{
    // Opens the session, unless the page has opened the session already.
    if (session_status() === PHP_SESSION_NONE) {
        $sessionCookie = $_COOKIE[session_name()] ?? "";   // The session id the browser sent, or empty text when none.

        // Ignores a session cookie that no PHP session id could be (wrong characters or too long), so PHP starts a clean session with no warning.
        if (!is_string($sessionCookie) || preg_match('/^[a-zA-Z0-9,-]{0,128}$/', $sessionCookie) !== 1) {
            unset($_COOKIE[session_name()]);   // Drops the sent id, so PHP makes a new one.
        }

        // Hides the session cookie from page scripts & from forms other sites send.
        session_set_cookie_params(["httponly" => true, "samesite" => "Lax"]);
        session_start();   // Opens the session the browser's cookie names, or a new session.
    }

    $accountId = $_SESSION["user"] ?? $_SESSION["adm"] ?? null;   // The account id saved at Log In, or null for a Visitor.
    $accountId = is_int($accountId) ? $accountId : null;          // Only a whole number counts as an account id, so a wrong value logs nobody in.
    $account = null;                                              // The logged-in account's details, or null for a Visitor.
    $isLoggedIn = false;                                          // True only after the database confirms an active account.
    $isAdmin = false;                                             // True only when the database holds the role value admin now.

    if ($accountId !== null) {
        // Reads the account's status, name, & role: the account's row in users, with the role user or admin.
        $sql = "SELECT id, status, first_name, last_name, role FROM users WHERE id = ?";
        $stmt = mysqli_prepare($connect, $sql);            // Prepares the query, with a placeholder (?) for the id.
        mysqli_stmt_bind_param($stmt, "i", $accountId);    // Puts the id into the placeholder, as a whole number.
        mysqli_stmt_execute($stmt);                        // Runs the query.
        $result = mysqli_stmt_get_result($stmt);           // The rows the query found.
        $row = mysqli_fetch_assoc($result);                // The account's row, or null when the account no longer exists.

        unset($_SESSION["user"]);   // Removes the User id saved at Log In, so the database's role decides below.
        unset($_SESSION["adm"]);    // Removes the Admin id saved at Log In, so the database's role decides below.

        // Blocked, or any status but active: ends the login & sends the person to Log In with a message.
        if ($row !== null && $row["status"] !== "active") {
            session_unset();                                                                     // Empties the session, so nobody stays logged in.
            session_destroy();                                                                   // Deletes the session, so the login ends for good.
            session_start();                                                                     // Opens an emptied session to carry the message.
            keep_message("error", "⚠ This account is blocked.");                                 // The message Log In shows once.
            header("Location: " . $root . "php/login.php");                                      // Sends the browser to Log In.
            exit;                                                                                // Stops the page, so nothing below runs.
        }

        // Active account: saves the id again under the role the database holds now.
        if ($row !== null) {
            $isLoggedIn = true;                                  // The database confirms an active account.
            $isAdmin = $row["role"] === "admin";                 // True when the role value is admin now.
            $_SESSION[$isAdmin ? "adm" : "user"] = $row["id"];   // Saves the id as "adm" for an Admin, or "user" for a User.

            // The details the page needs: the account's id, the account's name, & whether the role value is admin.
            $account = ["id" => $row["id"], "first_name" => $row["first_name"], "last_name" => $row["last_name"], "is_admin" => $isAdmin];
        }
    }

    // Visitor, or deleted account, on a page that needs a login: sends the person to Log In with a message.
    if (!$isLoggedIn && $access !== "visitor") {

        // The message Log In shows once.
        keep_message("error", "⚠ Please log in to see this page.");
        header("Location: " . $root . "php/login.php");   // Sends the browser to Log In.
        exit;                                             // Stops the page, so nothing below runs.
    }

    // Logged-in person on Log In or Sign Up: sends Users to Recipes & Admins to the Admin Panel.
    if ($isLoggedIn && $access === "visitor") {

        // The first page after Log In for the role the database holds.
        $firstPage = $isAdmin ? "dashboard.php" : "recipes.php";
        header("Location: " . $root . "php/" . $firstPage);   // Sends the browser to the role's first page.
        exit;                                                 // Stops the page, so nothing below runs.
    }

    // User on an Admin page, or on a page whose need is neither "visitor" nor "user": sends the User to Recipes.
    if ($isLoggedIn && !$isAdmin && $access !== "user") {
        header("Location: " . $root . "php/recipes.php");   // Sends the browser to Recipes.
        exit;                                               // Stops the page, so nothing below runs.
    }

    return $account;
}
