<?php
/* ========== Admin Recipes: every user's recipes with the filters of Search Recipes, the creators' full names, & a bin on each row that deletes the recipe after the admin's password ========== */

require_once "../includes/db_connect.php";         // Opens the database connection.
require_once "../includes/access_check.php";       // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";             // The header & footer of every page.
require_once "../includes/admin_links.php";        // Builds the summary boxes.
require_once "../includes/admin_counts.php";       // Reads the counts for the summary boxes.
require_once "../includes/recipe_list_view.php";   // Builds the filters of the recipe list.
require_once "../includes/recipe_search.php";      // Checks the address values & reads the recipes that fit them.
require_once "../includes/admin_recipe_rows.php";  // Reads the planned-meal counts & builds the delete popups.
require_once "../includes/food_read.php";          // Reads every diet for the Diets filter.
require_once "../includes/form_checks.php";        // Reads the typed text of a filter.
require_once "../includes/recipe_filters.php";     // Reads the Time & Foods filters sent.
require_once "../includes/recipe_checks.php";      // Reads the recipe id sent, & the delete's kept problem.
require_once "../includes/flash_messages.php";     // Keeps & takes the messages shown once on the next page load.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.

$allDiets = read_diets($connect);          // Every diet, for the tick boxes.
$allFoods = read_filter_foods($connect);   // Every food, for the Foods filter.

// The filters sent in the address: texts are trimmed, the ticked diets & foods are only whole numbers of ones that exist, & the time is one of its choices.
$filters = array_merge([
    "search" => read_filter_text($_GET["search"] ?? ""),                       // Text typed in Recipe Name.
    "creator" => read_filter_text($_GET["creator"] ?? ""),                     // Text typed in Creator.
    "serves" => read_filter_text($_GET["serves"] ?? ""),                       // Text typed in Serves.
    "diets" => recipe_list_read_diet_ids($_GET["diet"] ?? [], $allDiets),      // The ticked diets' ids.
], read_time_and_food_filters($_GET, $allFoods));   // The Time choice, the included & excluded foods, & Any or Every Food & Diet.

$recipes = read_recipe_search($connect, $filters, $allDiets, $allFoods, 0);   // The recipes of every user that fit every filter, newest first.
$counts = read_admin_counts($connect);                                        // The counts of the summary boxes.
$mealCounts = read_planned_meal_counts($connect);                             // How many planned meals hold each recipe, for the delete popups.

// The count: "19 of 58 recipes." when a filter is in use (the header adds the word "recipes."), otherwise the number of every recipe.
$count = recipe_list_is_filtered($filters) ? count($recipes) . " of " . $counts["recipes"] : count($recipes);

// After a wrong password, the delete action sends the admin back with ?reopen=the recipe's id: that recipe's popup opens again with the kept message.
$reopenId = read_recipe_id($_GET["reopen"] ?? "");                                                       // The id to reopen, or null.
$passwordError = $reopenId !== null ? recipe_problem_text(take_flash("recipe_delete_problem"), "password") : "";   // The kept message, or an empty text.

$tickedNames = ticked_diet_names($allDiets, $filters["diets"]);   // The ticked diets' names, to say what was checked.

// The hint beside the count: what was checked when a diet is ticked, otherwise the wildcards of the typed filters.
$hint = count($tickedNames) > 0 ? diets_checked_sentence($tickedNames, $filters["diet_mode"]) : "* matches any letters, ? matches one letter.";

$listOptions = ["bin" => true, "names" => read_filter_names($connect, $filters, $allDiets, $allFoods, 0)];   // The list's last column holds each recipe's bin, & the creators show their full names. The names fill the Recipe Name & Creator menus.

show_header("../", "Admin Recipes", "dashboard", true, $account["is_admin"], $account["first_name"]);

echo admin_boxes($counts, "recipes", "", "recipe_form.php");   // The summary boxes with Recipes marked: the "+ Add Recipe" box opens the recipe form.
?>

<!-- The filters above the list, then the rows with their bins or the note when nothing is found, then the delete popups. -->
<link href="../css/recipe_filters.css" rel="stylesheet">   <!-- The look of the Time & Foods menus. -->
<?= recipe_list_header("admin_recipes.php", $filters, $allDiets, $allFoods, $count, $hint, [], "fill", $listOptions) ?>
<?= recipe_list_rows("../", $recipes, "admin_recipes.php", $filters, false, $listOptions) ?>
<?= admin_recipe_popups($recipes, $mealCounts, $reopenId, $passwordError) ?>
<script src="../js/recipe_filters.js" defer></script>   <!-- Runs the Time & Foods menus. -->
<script src="../js/name_menu.js" defer></script>   <!-- Runs the menus of the Recipe Name & Creator fields. -->

<?php
show_footer();
