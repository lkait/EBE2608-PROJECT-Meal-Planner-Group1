<?php
/* ========== Delete Diet: the action behind the Delete popups on Diets & Edit Diet, which deletes a diet only after Delete Diet & the admin's password ========== */

require_once "../includes/db_connect.php";     // Opens the database connection.
require_once "../includes/access_check.php";   // The access check: who is logged in, checked against the database.
require_once "../includes/diet_read.php";      // Reads the diet an id points to, with the number of foods it excludes.
require_once "../includes/diet_checks.php";    // Reads the id sent & the filter, & checks the password.
require_once "../includes/diet_save.php";      // Deletes the diet.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.

$filter = read_diet_filter($_GET);   // The filter of the list the popup came from, so the delete goes back to it.

// On call with a kind of problem, a diet's id (or null), & the text, keeps them for Diets & goes back there: Nothing else runs.
function go_back_with_problem($kind, $dietId, $text, $filter)
{
    keep_diet_delete_problem($kind, $dietId, $text);
    header("Location: " . diets_list_address($filter));
    exit;
}

// Anything but the popup's form with Delete Diet (a GET, or a POST without Delete Diet) deletes nothing & goes back to Diets (rule 7.7).
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST["confirm"])) {
    header("Location: " . diets_list_address($filter));
    exit;
}

// The id comes in the address (?id=), so the popup's form, sent to the same address, keeps it.
$diet = read_diet($connect, read_diet_id($_GET["id"] ?? ""));   // The diet with its count, or null for a wrong or deleted id.

// A wrong or already deleted diet: the reason is kept for Diets, & nothing is deleted.
if ($diet === null) {
    go_back_with_problem("refused", null, diet_missing_message(), $filter);
}

// A missing or wrong password: the message is kept for Diets, which opens this diet's popup again, & nothing is deleted.
$passwordProblem = check_diet_delete_password($connect, $account["id"], $_POST["password"] ?? "");   // The message for the password, or an empty text.
if ($passwordProblem !== "") {
    go_back_with_problem("password", $diet["id"], $passwordProblem, $filter);
}

// Delete Diet was pressed (POST) with the right password: deletes the diet & its foods_diets rows (the foods stay), keeps the message for the next page load, & goes back to Diets.
$_SESSION["message"] = delete_diet($connect, $diet);
header("Location: " . diets_list_address($filter));
exit;
