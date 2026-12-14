<?php
/* ========== Search Recipes: the list with the search, the Creator & Serves filters, & the Diets filter ========== */

require_once "../includes/db_connect.php";         // Opens the database connection.
require_once "../includes/access_check.php";       // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";             // The header & footer of every page.
require_once "../includes/recipe_list_view.php";   // Builds the filters & the rows of the recipe list.
require_once "../includes/recipe_search.php";      // Checks the address values & reads the recipes that fit them.

$connect = connect_database();
$account = check_access($connect, "../", "user");   // Sends a Visitor to Log In: returns the logged-in account's id, name, & role.

$allDiets = read_diets($connect);   // Every diet, for the tick boxes.

// The filters sent in the address: texts are trimmed, & the ticked diets are only whole numbers of diets that exist.
$filters = [
    "search" => read_filter_text($_GET["search"] ?? ""),                       // Text typed in Recipe Name.
    "creator" => read_filter_text($_GET["creator"] ?? ""),                     // Text typed in Creator.
    "serves" => read_filter_text($_GET["serves"] ?? ""),                       // Text typed in Serves.
    "diets" => recipe_list_read_diet_ids($_GET["diet"] ?? [], $allDiets),      // The ticked diets' ids.
];

$recipes = read_recipe_search($connect, $filters, $allDiets);   // The recipes that fit every filter, newest first.

$tickedNames = ticked_diet_names($allDiets, $filters["diets"]);   // The ticked diets' names, to say what was checked.

// The hint beside the count: what was checked when a diet is ticked, otherwise the wildcards of the typed filters.
$hint = count($tickedNames) > 0 ? diets_checked_sentence($tickedNames) : "* matches any letters, ? matches one letter.";

show_header("../", "Search Recipes", "recipes", true, $account["is_admin"], $account["first_name"]);
?>

<!-- The filters above the list, then the rows or the note when nothing is found. -->
<?= recipe_list_header("recipes.php", $filters, $allDiets, count($recipes), $hint) ?>
<?= recipe_list_rows("../", $recipes, "recipes.php", $filters) ?>

<?php
show_footer();
