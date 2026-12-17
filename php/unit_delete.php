<?php
/* ========== Delete Unit: the action behind the Delete popup on Units, which deletes an unused unit only after Delete Unit & the admin's password ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/unit_read.php";       // Reads the unit an id points to, with the number of recipes that use it.
require_once "../includes/unit_checks.php";     // Reads the id sent, checks that no recipe uses the unit, & checks the password.
require_once "../includes/unit_save.php";       // Deletes the unit.
require_once "../includes/password_checks.php";   // Checks the own password typed in the delete popup.
require_once "../includes/flash_messages.php";   // Keeps & takes the messages shown once on the next page load.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.

$search = read_unit_search($_GET["search"] ?? "");   // The search text of the list the popup came from, so the delete goes back to it.

// On call with a kind of problem, a unit's id (or null), the text, & the search text, keeps them for Units & goes back there: Nothing else runs.
function go_back_with_problem($kind, $unitId, $text, $search)
{
    keep_flash("unit_delete_problem", ["kind" => $kind, "id" => $unitId, "text" => $text]);
    header("Location: " . units_list_address($search));
    exit;
}

// Anything but the popup's form with Delete Unit (a GET, or a POST without Delete Unit) deletes nothing & goes back to Units.
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST["confirm"])) {
    header("Location: " . units_list_address($search));
    exit;
}

// The id comes in the address (?id=), so the popup's form, sent to the same address, keeps it.
$unit = read_unit($connect, read_unit_id($_GET["id"] ?? ""));   // The unit with the number of recipes that use it, or null for a wrong or deleted id.

// A wrong or already deleted unit: the reason is kept for Units, & nothing is deleted ("Not Found", 404).
if ($unit === null) {
    go_back_with_problem("refused", null, unit_missing_message(), $search);
}

// A unit that recipes use can't be deleted: the reason with the count is kept for Units, & nothing is deleted ("Conflict", 409).
$problem = check_unit_unused($unit);   // The message when a recipe uses the unit, or an empty text.
if ($problem !== "") {
    go_back_with_problem("refused", $unit["id"], $problem, $search);
}

// A missing or wrong password: the message is kept for Units, which opens this unit's popup again, & nothing is deleted.
$passwordProblem = check_password($connect, $account["id"], $_POST["password"] ?? "");   // The message for the password, or an empty text.
if ($passwordProblem !== "") {
    go_back_with_problem("password", $unit["id"], $passwordProblem, $search);
}

// Delete Unit was pressed (POST): deletes the unit, keeps the message for the next page load, & goes back to Units.
// delete_unit() checks again, for a recipe that began to use the unit after Units was read.
$result = delete_unit($connect, $unit);   // The message to show, with its type.
keep_message($result["type"], $result["text"]);
header("Location: " . units_list_address($search));
exit;
