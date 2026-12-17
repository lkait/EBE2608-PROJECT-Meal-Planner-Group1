<?php
require_once __DIR__ . "/recipe_checks.php";      // Loads recipe_delete_text(), the text of the delete popup.
require_once __DIR__ . "/popup.php";              // Loads confirm_popup(), the site's popup.

/* ========== The admin's recipe list: the planned-meal counts & the delete popups of the bins ========== */

// On Admin Recipes, reads how many planned meals hold each recipe: returns the counts by recipe id, so the delete popups say what the delete changes.
function read_planned_meal_counts($connect)
{
    $stmt = mysqli_prepare($connect, "SELECT recipe_id, COUNT(*) AS meals FROM meals_recipes GROUP BY recipe_id");   // Prepares the query.
    mysqli_stmt_execute($stmt);                                              // Runs the query.
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // One row for each recipe that is in a meal.

    $counts = [];   // The meal counts by recipe id: a recipe in no meal gets no entry.
    foreach ($rows as $row) {
        $counts[$row["recipe_id"]] = (int) $row["meals"];
    }
    return $counts;
}

// On Admin Recipes, builds one delete popup for each recipe of the list: returns them as HTML, each asking for the admin's password & sending to the delete action.
// $mealCounts comes from read_planned_meal_counts(). from=admin_recipes lets the action know which page to come back to.
// $reopenId is the id of the recipe whose popup opens again after a wrong password, with $passwordError under its password field, or null & "" for none.
function admin_recipe_popups($recipes, $mealCounts, $reopenId = null, $passwordError = "")
{
    $html = "";
    foreach ($recipes as $recipe) {
        $text = recipe_delete_text($recipe, $mealCounts[$recipe["id"]] ?? 0);   // What goes with the recipe & what the planner does.
        $action = "recipe_delete.php?id=" . urlencode($recipe["id"]) . "&from=admin_recipes";
        $error = (string) $recipe["id"] === $reopenId ? $passwordError : "";   // The message for this recipe's popup only.
        $html .= confirm_popup("deleteRecipe" . $recipe["id"], "Confirmation: Delete This Recipe?", $text, "Delete Recipe", "delete", $action, true, $error);
    }
    return $html;
}
