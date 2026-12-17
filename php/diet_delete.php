<?php
/* ========== Delete Diet: the action behind the Delete popups on Diets & Edit Diet, which deletes a diet only after Delete Diet & the admin's password ========== */

require_once "../includes/db_connect.php";     // Opens the database connection.
require_once "../includes/access_check.php";   // The access check: who is logged in, checked against the database.
require_once "../includes/diet_read.php";      // Reads the diet an id points to, with the number of foods it excludes.
require_once "../includes/diet_checks.php";    // Reads the id sent & the filter, & checks the password.
require_once "../includes/diet_save.php";      // Deletes the diet.
require_once "../includes/password_checks.php";   // Checks the own password typed in the delete popup.
require_once "../includes/flash_messages.php";   // Keeps & takes the messages shown once on the next page load.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.

$filter = read_diet_filter($_GET);       // The filter of the list the popup came from, so the delete goes back to it.
$from = read_diet_delete_from($_GET);   // The page the popup was opened on: "edit" for Edit Diet, else "list" for Diets.

// On call with a kind of problem, a diet's id (or null), the text, & the page to go back to, keeps the problem for that page & goes back there: Nothing else runs.
function go_back_with_problem($kind, $dietId, $text, $page)
{
    keep_flash("diet_delete_problem", ["kind" => $kind, "id" => $dietId, "text" => $text]);
    header("Location: " . $page);
    exit;
}

// Anything but the popup's form with Delete Diet (a GET, or a POST without Delete Diet) deletes nothing & goes back to Diets.
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST["confirm"])) {
    header("Location: " . diets_list_address($filter));
    exit;
}

// The id comes in the address (?id=), so the popup's form, sent to the same address, keeps it.
$diet = read_diet($connect, read_diet_id($_GET["id"] ?? ""));   // The diet with its count, or null for a wrong or deleted id.

// A wrong or already deleted diet: the reason is kept for Diets, & nothing is deleted.
if ($diet === null) {
    go_back_with_problem("refused", null, diet_missing_message(), diets_list_address($filter));
}

// A missing or wrong password: the message is kept for the page that holds the popup (Edit Diet or Diets), which opens this diet's popup again, & nothing is deleted.
$passwordProblem = check_password($connect, $account["id"], $_POST["password"] ?? "");   // The message for the password, or an empty text.
if ($passwordProblem !== "") {
    $popupPage = $from === "edit" ? diet_edit_address($diet["id"], $filter) : diets_list_address($filter);   // The page the popup was opened on.
    go_back_with_problem("password", $diet["id"], $passwordProblem, $popupPage);
}

// Delete Diet was pressed (POST) with the right password: deletes the diet & its foods_diets rows (the foods stay), keeps the message for the next page load, & goes back to Diets.
$result = delete_diet($connect, $diet);   // The message to show, with its type.
keep_message($result["type"], $result["text"]);
header("Location: " . diets_list_address($filter));
exit;
