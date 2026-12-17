<?php
/* ========== Delete Recipe: the action behind the Delete popups on Edit Recipe & Admin Recipes, which deletes the recipe only after Delete Recipe & the account's password ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/recipe_read.php";     // Reads the recipe to delete, & the password hash.
require_once "../includes/recipe_checks.php";   // Checks the recipe id sent in the address, who may change the recipe, & the password.
require_once "../includes/recipe_save.php";     // Deletes the recipe & its image.
require_once "../includes/password_checks.php";   // Checks the own password typed in the delete popup.
require_once "../includes/flash_messages.php";   // Keeps & takes the messages shown once on the next page load.

$connect = connect_database();
$account = check_access($connect, "../", "user");   // Sends a Visitor to Log In: returns the logged-in account's id, name, & role.

// On call with the page to go back to, goes there: Nothing else runs.
function go_back($page)
{
    header("Location: " . $page);
    exit;
}

// On call with a kind of problem, the text, & the page that holds the popup, keeps the problem for that page & goes back there: Nothing else runs.
function go_back_with_problem($kind, $text, $popupPage)
{
    keep_flash("recipe_delete_problem", ["kind" => $kind, "text" => $text]);
    go_back($popupPage);
}

// The id comes in the address (?id=), so the popup's form, sent to the same address, keeps it.
$recipe = read_recipe($connect, read_recipe_id($_GET["id"] ?? ""));   // The recipe with its author, or null for a wrong or deleted id.

// An admin who deletes from Admin Recipes (?from=admin_recipes) goes back there: anyone else goes to Recipes.
$fromAdminRecipes = $account["is_admin"] && ($_GET["from"] ?? "") === "admin_recipes";
$listPage = $fromAdminRecipes ? "admin_recipes.php" : "recipes.php";   // Where a delete or a missing recipe leads.

// Anything but the popup's form with Delete Recipe (a GET, or a POST without Delete Recipe) deletes nothing & goes back.
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST["confirm"])) {
    go_back($recipe === null ? $listPage : "details.php?id=" . $recipe["id"]);
}

// A wrong or already deleted recipe: the reason is kept as the page message for the list, & nothing is deleted ("Not Found", 404).
if ($recipe === null) {
    keep_message("error", "This recipe doesn't exist.");
    go_back($listPage);
}

$recipePage = "details.php?id=" . $recipe["id"];   // Where a refused delete leads: the recipe page.

// Where a wrong password or a failed delete leads: the page that holds the popup, which opens it again.
$popupPage = $fromAdminRecipes ? "admin_recipes.php?reopen=" . $recipe["id"] : "recipe_form.php?id=" . $recipe["id"];

// Someone else's recipe, for a user who is not an admin: the reason is kept as the page message for the recipe page, & nothing is deleted ("Forbidden", 403).
if (!can_change_recipe($account, $recipe)) {
    keep_message("error", "You can only delete your own recipes.");
    go_back($recipePage);
}

// A missing or wrong password: the message is kept for the page that holds the popup, which opens it again, & nothing is deleted.
$passwordProblem = check_password($connect, $account["id"], $_POST["password"] ?? "");   // The message for the password, or an empty text.
if ($passwordProblem !== "") {
    go_back_with_problem("password", $passwordProblem, $popupPage);
}

// Delete Recipe was pressed (POST): deletes the recipe, then its image file, which can't be taken back, so it goes only after the database delete.
// Goes to the list, or back to the page that holds the popup when the delete fails.
if (delete_recipe($connect, $recipe["id"])) {
    delete_image($recipe["image"]);
    keep_message("success", "✓ Recipe deleted.");
    go_back($listPage);
}
keep_message("error", "The recipe could not be deleted. Please try again.");
go_back($popupPage);
