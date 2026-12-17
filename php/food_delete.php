<?php
/* ========== Delete Food: the action behind the Delete popup on Foods, which deletes a food that no recipe needs only after Delete Food & the admin's password ========== */

require_once "../includes/db_connect.php";     // Opens the database connection.
require_once "../includes/access_check.php";   // The access check: who is logged in, checked against the database.
require_once "../includes/food_read.php";      // Reads the food an id points to, with the number of recipes that use it.
require_once "../includes/food_checks.php";    // Reads the id sent, checks that the food can go, & checks the password.
require_once "../includes/food_save.php";      // Deletes the food.
require_once "../includes/food_filter.php";    // Reads the Excluded By filter of the list the popup came from.
require_once "../includes/password_checks.php";   // Checks the own password typed in the delete popup.
require_once "../includes/flash_messages.php";   // Keeps & takes the messages shown once on the next page load.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.

$search = read_food_search($_GET["search"] ?? "");   // The search text of the list the popup came from, so the delete goes back to it.
$filter = read_food_filter($_GET, read_diets($connect));   // The Excluded By filter of the list the popup came from.

// On call with a kind of problem, a food's id (or null), & the text, keeps them for Foods & goes back there: Nothing else runs.
function go_back_with_problem($kind, $foodId, $text, $search, $filter)
{
    keep_flash("food_delete_problem", ["kind" => $kind, "id" => $foodId, "text" => $text]);
    header("Location: " . foods_list_address($search, $filter));
    exit;
}

// Anything but the popup's form with Delete Food (a GET, or a POST without Delete Food) deletes nothing & goes back to Foods.
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST["confirm"])) {
    header("Location: " . foods_list_address($search, $filter));
    exit;
}

// The id comes in the address (?id=), so the popup's form, sent to the same address, keeps it.
$food = read_food($connect, read_food_id($_GET["id"] ?? ""));   // The food with its counts, or null for a wrong or deleted id.

// A wrong or already deleted food: the reason is kept for Foods, & nothing is deleted.
if ($food === null) {
    go_back_with_problem("refused", null, food_missing_message(), $search, $filter);
}

// A food that a recipe uses, or that is the only food of a diet, can't be deleted: the reason is kept for Foods, & nothing is deleted.
$problem = check_food_deletable($connect, $food);   // The message when a recipe uses the food or a diet has no other, or an empty text.
if ($problem !== "") {
    go_back_with_problem("refused", $food["id"], $problem, $search, $filter);
}

// A missing or wrong password: the message is kept for Foods, which opens this food's popup again, & nothing is deleted.
$passwordProblem = check_password($connect, $account["id"], $_POST["password"] ?? "");   // The message for the password, or an empty text.
if ($passwordProblem !== "") {
    go_back_with_problem("password", $food["id"], $passwordProblem, $search, $filter);
}

// Delete Food was pressed (POST): deletes the food, keeps the message for the next page load, & goes back to Foods.
// delete_food() checks again, for a recipe that began to use the food after Foods was read.
$result = delete_food($connect, $food);   // The message to show, with its type.
keep_message($result["type"], $result["text"]);
header("Location: " . foods_list_address($search, $filter));
exit;
