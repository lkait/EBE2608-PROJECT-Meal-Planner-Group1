<?php
/* ========== Recipe search: the search, the Creator & Serves filters, the Diets filter, & the Time & Foods filters ========== */

require_once __DIR__ . "/user_checks.php";      // Loads like_pattern(), which turns a typed filter into a pattern for LIKE.
require_once __DIR__ . "/recipe_filters.php";   // Loads time_choice_limits(), which turns the Time choice into minutes.

/* ========== The values sent in the address ========== */

// On call with a value sent in the address, checks it: returns the text without spaces around it, or an empty text when none or no text was sent.
function read_filter_text($sent)
{
    return is_string($sent) ? trim($sent) : "";   // A list or other value counts as no text.
}

/* ========== The diets ========== */

// On call with a connection, reads every diet for the tick boxes: returns a list of rows with the id & name, A to Z.
function read_diets($connect)
{
    $stmt = mysqli_prepare($connect, "SELECT id, name FROM diets ORDER BY name");   // Prepares the query.
    mysqli_stmt_execute($stmt);                                                   // Runs the query.
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);         // Every diet, as a list of rows.
}

/* ========== The foods ========== */

// On call with a connection, reads every food for the Foods filter: returns a list of rows with the id & name, A to Z.
function read_filter_foods($connect)
{
    $stmt = mysqli_prepare($connect, "SELECT id, name FROM foods ORDER BY name");   // Prepares the query.
    mysqli_stmt_execute($stmt);                                                   // Runs the query.
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);         // Every food, as a list of rows.
}

/* ========== The diets' names ========== */

// On call with every diet & the ticked ids, finds the ticked diets' names: returns them in the diets' table order.
// It works for any rows with an id & a name, so the Foods filter uses it for the included foods too.
function ticked_diet_names($allDiets, $tickedIds)
{
    $names = [];   // The ticked diets' names, filled below.
    foreach ($allDiets as $diet) {
        if (in_array((int) $diet["id"], $tickedIds, true)) {
            $names[] = $diet["name"];   // Keeps the name of a ticked diet.
        }
    }
    return $names;
}

// On call with the ticked diets' names, builds the line that says what was checked: returns "Every ingredient fits Vegan & Gluten-free.", or an empty text when no diet is ticked.
function diets_checked_sentence($dietNames)
{
    if (count($dietNames) === 0) {
        return "";   // No diet ticked, so nothing was checked.
    }
    if (count($dietNames) <= 2) {
        $names = implode(" & ", $dietNames);   // 1 name alone, or 2 names with "&".
    } else {
        $names = implode(", ", array_slice($dietNames, 0, -1)) . ", & " . end($dietNames);   // 3 or more: commas, then "&" before the last.
    }
    return "Every ingredient fits " . $names . ".";
}

/* ========== The recipe list ========== */

// On call with a connection, the filters, every diet, every food, & a user id (0 for every user), reads the recipes that fit all filters: returns a list of rows, newest first, each with "diets" & "foods" (names) added.
// $filters holds "search", "creator", & "serves" (texts), "diets" (the ticked diets' ids as whole numbers), & the Time & Foods filters read by read_time_and_food_filters(). $allDiets & $allFoods list every diet & food with "id" & "name".
function read_recipe_search($connect, $filters, $allDiets, $allFoods, $userId)
{
    // Serves is a whole number of up to 3 digits: any other text matches no recipe. 0 means no Serves filter.
    $serves = 0;
    if ($filters["serves"] !== "") {
        if (preg_match('/^[0-9]{1,3}$/', $filters["serves"]) !== 1) {
            return [];   // Text like "abc" or "4x" is no number of servings, so no recipe fits it.
        }
        $serves = (int) $filters["serves"];
    }

    $titlePattern = like_pattern($filters["search"]);      // The typed word as a pattern: * any letters, ? one letter, % & _ as typed. An empty word finds every recipe.
    $creatorPattern = like_pattern($filters["creator"]);   // The creator's word the same way.
    $dietIds = implode(",", $filters["diets"]);                              // The ticked ids as one text like "3,4", empty when none is ticked.
    $limits = time_choice_limits($filters["time"]);                          // The most minutes & the minutes to go over, 0 for no limit.
    $includedIds = implode(",", $filters["food_in"]);                        // The included foods' ids as one text, empty when none is ticked.
    $excludedIds = implode(",", $filters["food_out"]);                       // The excluded foods' ids as one text, empty when none is crossed.
    $neededCount = $filters["food_mode"] === "every" ? count($filters["food_in"]) : 1;   // Every Food needs all included foods, Any Food 1 of them.

    // Every recipe that fits all filters, with its creator's name (empty once that user is deleted), the higher id first for 2 saved in the same second.
    // A diet filter keeps a recipe only when it has ingredients & none of its foods is excluded by any ticked diet (FIND_IN_SET looks for the diet's id in the text of ticked ids).
    // The Foods filter counts the included foods a recipe holds against the number needed, & drops a recipe that holds an excluded food.
    $sql = "SELECT recipes.id, recipes.title, recipes.servings, recipes.minutes, recipes.image, users.first_name, users.last_name
            FROM recipes
            LEFT JOIN users ON users.id = recipes.user_id
            WHERE recipes.title LIKE ?
            AND CONCAT_WS(' ', users.first_name, users.last_name) LIKE ?
            AND (? = 0 OR recipes.servings = ?)
            AND (? = 0 OR recipes.user_id = ?)
            AND (? = '' OR (
                EXISTS (SELECT 1 FROM ingredients WHERE ingredients.recipe_id = recipes.id)
                AND NOT EXISTS (
                    SELECT 1 FROM ingredients
                    JOIN foods_diets ON foods_diets.food_id = ingredients.food_id
                    WHERE ingredients.recipe_id = recipes.id AND FIND_IN_SET(foods_diets.diet_id, ?) > 0
                )
            ))
            AND (? = 0 OR recipes.minutes <= ?)
            AND (? = 0 OR recipes.minutes > ?)
            AND (? = '' OR (
                SELECT COUNT(DISTINCT ingredients.food_id) FROM ingredients
                WHERE ingredients.recipe_id = recipes.id AND FIND_IN_SET(ingredients.food_id, ?) > 0
            ) >= ?)
            AND NOT EXISTS (
                SELECT 1 FROM ingredients
                WHERE ingredients.recipe_id = recipes.id AND FIND_IN_SET(ingredients.food_id, ?) > 0
            )
            ORDER BY recipes.created_at DESC, recipes.id DESC";
    $stmt = mysqli_prepare($connect, $sql);   // Prepares the query, with a placeholder (?) for each value.

    // Puts the values into the placeholders: 2 patterns, the number twice, the user id twice, the diet ids twice, the 2 time limits twice each, the included ids twice & the number needed, & the excluded ids.
    mysqli_stmt_bind_param($stmt, "ssiiiissiiiissis", $titlePattern, $creatorPattern, $serves, $serves, $userId, $userId, $dietIds, $dietIds, $limits["max"], $limits["max"], $limits["over"], $limits["over"], $includedIds, $includedIds, $neededCount, $excludedIds);
    mysqli_stmt_execute($stmt);                                                 // Runs the query.
    $recipes = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // The recipes found, as a list of rows.

    $tickedNames = ticked_diet_names($allDiets, $filters["diets"]);       // The ticked diets' names, to show them first on a row.
    $includedNames = ticked_diet_names($allFoods, $filters["food_in"]);   // The included foods' names, to show them first on a row.

    $dietsByRecipe = read_diet_names_by_recipe($connect);   // The names of the diets each recipe fits, by recipe id.
    $foodsByRecipe = read_food_names_by_recipe($connect);   // The names of the foods each recipe uses, by recipe id.
    $rows = [];                                             // The rows for the list, filled below.
    foreach ($recipes as $recipe) {
        $recipeDiets = $dietsByRecipe[$recipe["id"]] ?? [];                                   // This recipe's diets, or none.
        $rowDiets = array_merge($tickedNames, array_diff($recipeDiets, $tickedNames));        // The ticked diets first, as a row shows few chips.
        $recipeFoods = $foodsByRecipe[$recipe["id"]] ?? [];                                   // This recipe's foods, or none.
        $rowFoods = array_merge(array_intersect($includedNames, $recipeFoods), array_diff($recipeFoods, $includedNames));   // The included foods the recipe holds first.
        $rows[] = array_merge($recipe, [
            "diets" => $rowDiets,                                 // The diets of the recipe, the ticked ones first.
            "foods" => array_values($rowFoods),                   // The foods of the recipe, the included ones first.
        ]);   // A new row with the diets & foods added.
    }
    return $rows;
}

// On call with a connection, reads the diets each recipe fits: returns their names A to Z, by recipe id.
function read_diet_names_by_recipe($connect)
{
    // A diet fits when the recipe has ingredients & none of their foods is one the diet excludes in foods_diets.
    $sql = "SELECT recipes.id AS recipe_id, diets.name
            FROM recipes
            CROSS JOIN diets
            WHERE EXISTS (SELECT 1 FROM ingredients WHERE ingredients.recipe_id = recipes.id)
            AND NOT EXISTS (
                SELECT 1 FROM ingredients
                JOIN foods_diets ON foods_diets.food_id = ingredients.food_id
                WHERE ingredients.recipe_id = recipes.id AND foods_diets.diet_id = diets.id
            )
            ORDER BY diets.name";
    $stmt = mysqli_prepare($connect, $sql);                                  // Prepares the query.
    mysqli_stmt_execute($stmt);                                              // Runs the query.
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // One row for each recipe & a diet it fits.

    $dietsByRecipe = [];   // The diets' names by recipe id: a recipe that fits no diet gets no entry.
    foreach ($rows as $row) {
        $dietsByRecipe[$row["recipe_id"]][] = $row["name"];   // Adds the diet's name to its recipe's list.
    }
    return $dietsByRecipe;
}

// On call with a connection, reads the foods each recipe uses: returns their names in the order of the recipe's ingredient rows, each food once, by recipe id.
function read_food_names_by_recipe($connect)
{
    // One row for each recipe & food, so a food used in 2 ingredient rows counts once, in the place of its first row.
    $sql = "SELECT ingredients.recipe_id, foods.name
            FROM ingredients
            JOIN foods ON foods.id = ingredients.food_id
            GROUP BY ingredients.recipe_id, foods.id, foods.name
            ORDER BY ingredients.recipe_id, MIN(ingredients.id)";
    $stmt = mysqli_prepare($connect, $sql);                                  // Prepares the query.
    mysqli_stmt_execute($stmt);                                              // Runs the query.
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // One row for each recipe & a food it uses.

    $foodsByRecipe = [];   // The foods' names by recipe id: a recipe with no ingredients gets no entry.
    foreach ($rows as $row) {
        $foodsByRecipe[$row["recipe_id"]][] = $row["name"];   // Adds the food's name to its recipe's list.
    }
    return $foodsByRecipe;
}
