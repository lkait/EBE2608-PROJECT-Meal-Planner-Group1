<?php
require_once __DIR__ . "/escape.php";             // Loads esc_html(), which makes every printed value safe.
require_once __DIR__ . "/recipe_list_view.php";   // Loads the chips, the picture address, & the filter check of the shared recipe list.
require_once __DIR__ . "/recipe_checks.php";      // Loads recipe_delete_text(), the text of the delete popup.
require_once __DIR__ . "/popup.php";              // Loads confirm_popup(), the site's popup.

/* ========== The admin's recipe list: the shared list with the full creator name & a bin on each row ========== */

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

// On every row & box, builds the creator's full name, like "Aylin Kaya": returns the name as HTML, or "Creator removed" in grey italics once the account is deleted.
function admin_recipe_creator($recipe)
{
    if ($recipe["first_name"] === null) {
        return '<em class="text-body-secondary">Creator removed</em>';
    }
    return esc_html($recipe["first_name"] . " " . ($recipe["last_name"] ?? ""));
}

// On every row & box, builds the bin: returns a button that opens the recipe's own delete popup.
// $sizeClass is "btn-sm" for the wide list's smaller button, or "" for the phone's.
function admin_recipe_bin($recipe, $sizeClass = "")
{
    $html = '<button type="button" class="btn btn-outline-danger ' . $sizeClass . '" title="Delete Recipe" aria-label="Delete ' . esc_html($recipe["title"]) . '" data-bs-toggle="modal" data-bs-target="#deleteRecipe' . esc_html($recipe["id"]) . '">';
    $html .= '<img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt="">';
    $html .= '</button>';
    return $html;
}

// On the list's header, makes the bin column: takes the header that recipe_list_header() built & returns it with its last column (Apply's) marked as the bin column.
function admin_recipe_header($headerHtml)
{
    return str_replace('<th scope="col" class="last-cell">', '<th scope="col" class="last-cell bin-cell">', $headerHtml);
}

// On Admin Recipes, builds the rows under the header & closes the table: returns the table rows for a wide screen & the boxes for a phone, or a grey box when there is no recipe.
// $recipes lists the recipes as the shared list reads them. $filters tells whether a filter is in use, for the empty box.
function admin_recipe_rows($root, $recipes, $pageUrl, $filters)
{
    // Nothing to show: the grey box says why, in place of rows.
    if (count($recipes) === 0) {
        $html = recipe_list_table_end();
        $html .= '<div class="bg-body-tertiary border rounded p-4 text-center">';
        if (recipe_list_is_filtered($filters)) {
            $html .= '<p class="fw-semibold">No recipe matches these filters.</p>';
            $html .= '<a href="' . esc_html($pageUrl) . '" class="btn btn-outline-secondary">Show Every Recipe</a>';
        } else {
            $html .= '<p class="fw-semibold mb-0">No recipes yet.</p>';
        }
        return $html . '</div>';
    }

    // One table row for each recipe, for a wide screen: the picture, the name that opens the recipe page, the creator, the time, the servings, the diets, the foods, & the bin.
    $html = "";
    foreach ($recipes as $recipe) {
        $link = $root . "php/details.php?id=" . urlencode($recipe["id"]);   // The address of the recipe page.

        $html .= '<tr>';
        $html .= '<td><img src="' . esc_html(recipe_list_image($root, $recipe)) . '" class="rounded recipe-thumb" width="64" alt=""></td>';
        $html .= '<td><a class="fw-bold text-body text-decoration-none" href="' . esc_html($link) . '">' . esc_html($recipe["title"]) . '</a></td>';
        $html .= '<td class="text-nowrap">' . admin_recipe_creator($recipe) . '</td>';
        $html .= '<td class="text-nowrap">' . esc_html($recipe["minutes"]) . ' min</td>';
        $html .= '<td>' . esc_html($recipe["servings"]) . '</td>';
        $html .= '<td class="text-nowrap">' . recipe_list_chips($recipe["diets"], LIST_DIETS_SHOWN, "Diets", $recipe["title"]) . '</td>';
        $html .= '<td class="text-nowrap">' . recipe_list_chips($recipe["foods"], LIST_FOODS_SHOWN, "Foods", $recipe["title"]) . '</td>';
        $html .= '<td class="text-end bin-cell">' . admin_recipe_bin($recipe, "btn-sm") . '</td>';
        $html .= '</tr>';
    }
    $html .= recipe_list_table_end();

    // One box for each recipe, for a phone (d-lg-none): the bin at the top right.
    $html .= '<div class="d-lg-none">';
    foreach ($recipes as $recipe) {
        $link = $root . "php/details.php?id=" . urlencode($recipe["id"]);

        $html .= '<div class="border rounded p-3 mb-3">';
        $html .= '<div class="d-flex gap-3 mb-1">';
        $html .= '<img src="' . esc_html(recipe_list_image($root, $recipe)) . '" class="rounded align-self-start" width="64" alt="">';
        $html .= '<div class="flex-grow-1">';
        $html .= '<a class="fw-bold text-body text-decoration-none d-inline-flex align-items-center touch-link text-break" href="' . esc_html($link) . '">' . esc_html($recipe["title"]) . '</a>';
        $html .= '<p class="mb-1">Creator: ' . admin_recipe_creator($recipe) . '</p>';
        $html .= '<p class="mb-0">' . esc_html($recipe["minutes"]) . ' min &middot; Serves ' . esc_html($recipe["servings"]) . '</p>';
        $html .= '</div>';
        $html .= '<div class="align-self-start">' . admin_recipe_bin($recipe) . '</div>';
        $html .= '</div>';
        $html .= '<p class="mb-1"><strong>Diets:</strong> ' . recipe_list_chips($recipe["diets"], LIST_DIETS_SHOWN, "Diets", $recipe["title"]) . '</p>';
        $html .= '<p class="mb-0"><strong>Foods:</strong> ' . recipe_list_chips($recipe["foods"], LIST_FOODS_SHOWN, "Foods", $recipe["title"]) . '</p>';
        $html .= '</div>';
    }
    $html .= '</div>';

    return $html . label_popup("../");   // The one popup that every "+ N" label of the page opens.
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
