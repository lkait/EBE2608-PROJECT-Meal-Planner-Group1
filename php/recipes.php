<?php
/* ========== Search Recipes: the list with the search, the Creator & Serves filters, the Diets filter, & the Time & Foods filters ========== */

require_once "../includes/db_connect.php";         // Opens the database connection.
require_once "../includes/access_check.php";       // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";             // The header & footer of every page.
require_once "../includes/recipe_list_view.php";   // Builds the filters & the rows of the recipe list.
require_once "../includes/recipe_search.php";      // Checks the address values & reads the recipes that fit them.

$connect = connect_database();
$account = check_access($connect, "../", "user");   // Sends a Visitor to Log In: returns the logged-in account's id, name, & role.

$allDiets = read_diets($connect);          // Every diet, for the tick boxes.
$allFoods = read_filter_foods($connect);   // Every food, for the Foods filter.

// The filters sent in the address: texts are trimmed, the ticked diets & foods are only whole numbers of ones that exist, & the time is one of its choices.
$filters = array_merge([
    "search" => read_filter_text($_GET["search"] ?? ""),                       // Text typed in Recipe Name.
    "creator" => read_filter_text($_GET["creator"] ?? ""),                     // Text typed in Creator.
    "serves" => read_filter_text($_GET["serves"] ?? ""),                       // Text typed in Serves.
    "diets" => recipe_list_read_diet_ids($_GET["diet"] ?? [], $allDiets),      // The ticked diets' ids.
], read_time_and_food_filters($_GET, $allFoods));                              // The Time choice, the included & excluded foods, & Any or Every Food.

$recipes = read_recipe_search($connect, $filters, $allDiets, $allFoods, 0);   // The recipes of every user that fit every filter, newest first.

$tickedNames = ticked_diet_names($allDiets, $filters["diets"]);   // The ticked diets' names, to say what was checked.

// The hint beside the count: what was checked when a diet is ticked, otherwise the wildcards of the typed filters.
$hint = count($tickedNames) > 0 ? diets_checked_sentence($tickedNames) : "* matches any letters, ? matches one letter.";

show_header("../", "Search Recipes", "recipes", true, $account["is_admin"], $account["first_name"]);
?>

<!-- The filters above the list, then the rows or the note when nothing is found. -->
<link href="../css/recipe_filters.css" rel="stylesheet">   <!-- The look of the Time & Foods menus. -->
<?= recipe_list_header("recipes.php", $filters, $allDiets, $allFoods, count($recipes), $hint, [], "fill") ?>
<?= recipe_list_rows("../", $recipes, "recipes.php", $filters) ?>
<script src="../js/recipe_filters.js" defer></script>   <!-- Runs the Time & Foods menus. -->

<?php
show_footer();
