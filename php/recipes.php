<?php
/* ========== Search Recipes: the list or the cards with the search, the Creator & Serves filters, the Diets filter, & the Time & Foods filters ========== */

require_once "../includes/db_connect.php";         // Opens the database connection.
require_once "../includes/access_check.php";       // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";             // The header & footer of every page.
require_once "../includes/recipe_list_view.php";   // Builds the filters & the rows of the recipe list.
require_once "../includes/recipe_search.php";      // Checks the address values & reads the recipes that fit them.
require_once "../includes/recipe_card.php";        // Builds the cards, the Cards & List buttons, & the labels of the filters in use.
require_once "../includes/food_read.php";          // Reads every diet for the Diets filter.
require_once "../includes/user_checks.php";        // Reads the typed text of a filter.
require_once "../includes/recipe_filters.php";     // Reads the Time & Foods filters sent.

$connect = connect_database();
$account = check_access($connect, "../", "user");   // Sends a Visitor to Log In: returns the logged-in account's id, name, & role.

// On a press of Cards or List, keeps the chosen view in the login session & opens the page again with the same filters, so a reload doesn't send the form again.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["view"])) {
    save_recipe_view($_POST["view"]);
    header("Location: recipes.php" . ($_SERVER["QUERY_STRING"] !== "" ? "?" . $_SERVER["QUERY_STRING"] : ""));
    exit;
}

$view = read_recipe_view();   // "cards" or "list", the List until Cards is chosen.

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

$names = read_filter_names($connect, $filters, $allDiets, $allFoods, 0);   // The titles & creators that still fit the other filters, for the Recipe Name & Creator menus.

$tickedNames = ticked_diet_names($allDiets, $filters["diets"]);   // The ticked diets' names, to say what was checked.

// The hint beside the count: what was checked when a diet is ticked, otherwise the wildcards of the typed filters.
$hint = count($tickedNames) > 0 ? diets_checked_sentence($tickedNames, $filters["diet_mode"]) : "* matches any letters, ? matches one letter.";

$pageAddress = recipe_filter_address("recipes.php", $filters);   // The page with its filters, which Cards & List send their form to.

// The Cards view puts the labels of the filters in use & the cards in place of the rows. Its list ends at the filters, so the page scrolls as usual ("tall").
$height = "fill";       // The List's rows reach down to the footer.
$cardOptions = [];      // No labels & no cards in the List.
if ($view === "cards") {
    $height = "tall";
    $cardOptions = ["labels" => recipe_filter_labels("recipes.php", $filters, $allDiets, $allFoods), "cards" => recipe_cards("../", $recipes)];
}

show_header("../", "Search Recipes", "recipes", true, $account["is_admin"], $account["first_name"]);
?>

<!-- The filters above the list, then the rows, the cards, or the note when nothing is found. -->
<link href="../css/recipe_filters.css" rel="stylesheet">   <!-- The look of the Time & Foods menus. -->
<?= recipe_view_form($pageAddress) ?>
<?= recipe_list_header("recipes.php", $filters, $allDiets, $allFoods, count($recipes), $hint, [], $height, ["views" => recipe_view_buttons("../", $view), "names" => $names]) ?>
<?= recipe_list_rows("../", $recipes, "recipes.php", $filters, true, $cardOptions) ?>
<script src="../js/recipe_filters.js" defer></script>   <!-- Runs the Time & Foods menus. -->
<script src="../js/name_menu.js" defer></script>   <!-- Runs the menus of the Recipe Name & Creator fields. -->
<?php if ($view === "cards") { ?>
    <script src="../js/filter_labels.js"></script>   <!-- Shows & hides the extra labels of the filters in use. -->
<?php } ?>

<?php
show_footer();
