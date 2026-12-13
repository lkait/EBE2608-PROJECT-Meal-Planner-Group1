<?php
/* ========== Home page: sends each person to their first page ========== */

require_once "includes/db_connect.php";      // Opens the database connection.
require_once "includes/access_check.php";    // The access check: who is logged in, checked against the database.

$connect = connect_database();
check_access($connect, "", "visitor");   // Sends a User to Recipes & an Admin to the Admin Panel, as after Log In, & a blocked account to Log In.

header("Location: php/login.php");   // A Visitor goes to Log In.
exit;
