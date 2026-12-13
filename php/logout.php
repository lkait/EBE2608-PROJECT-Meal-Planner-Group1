<?php
/* ========== Log Out: ends the login & goes to Log In ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: opens the session & sends a Visitor to Log In.

// Only a form (POST) ends a login, since a change is never made by a link: any other request just goes to Log In.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");     // Sends the browser to Log In, & nothing is changed.
    exit;                              // Stops the page, so nothing below runs.
}

$connect = connect_database();
check_access($connect, "../", "user");   // Opens the session, & sends a Visitor to Log In with a message (Admins pass too).

session_unset();                       // Empties the session, so no login stays in it.
session_destroy();                     // Deletes the session on the server, so its id can't be used again.
header("Location: login.php");         // Sends the browser to Log In.
exit;                                  // Stops the page, so nothing below runs.
