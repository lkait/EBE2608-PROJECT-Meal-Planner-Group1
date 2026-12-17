<?php
/* ========== Meal read: the meals of a week, the free slots, & the recipes to pick ========== */

require_once __DIR__ . "/meal_checks.php";      // Loads MEAL_TIMES, the 3 meal times in the order of a day.
require_once __DIR__ . "/dates.php";            // Loads add_days(), which counts days forward from a date.
require_once __DIR__ . "/search_pattern.php";   // Loads escape_like(), which makes % & _ in the search word plain characters.

// On call with a connection, a user id, & a Monday, reads the user's meals of that week: Returns recipes by day & meal time, like $week["2026-12-07"]["Lunch"] = list of ["title", "servings"].
function read_week_meals($connect, $userId, $monday)
{
    $sunday = add_days($monday, 6);   // The last day of the week.

    // Every recipe of the user's meals from Monday to Sunday, in each meal's saved order (position, then title, then recipe id when titles differ only by case), so the order never changes between loads. "user_id = ?" is what keeps other people's meals out.
    $sql = "SELECT meals.meal_date, meals.meal_time, recipes.title, meals_recipes.servings
            FROM meals
            JOIN meals_recipes ON meals_recipes.meal_id = meals.id
            JOIN recipes ON recipes.id = meals_recipes.recipe_id
            WHERE meals.user_id = ? AND meals.meal_date BETWEEN ? AND ?
            ORDER BY meals.meal_date, meals_recipes.position, recipes.title, recipes.id";
    $stmt = mysqli_prepare($connect, $sql);                                     // Prepares the query, with a placeholder (?) for each value.
    mysqli_stmt_bind_param($stmt, "iss", $userId, $monday, $sunday);            // Puts the values into the placeholders: a whole number & 2 texts.
    mysqli_stmt_execute($stmt);                                                 // Runs the query.
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);      // The rows found, as a list.

    $week = [];   // The result, filled below.
    foreach ($rows as $row) {
        $week[$row["meal_date"]][$row["meal_time"]][] = ["title" => $row["title"], "servings" => $row["servings"]];
    }
    return $week;
}

// On call with a connection, a user id, a date, & a meal time, looks for the user's meal in that slot: Returns the meal's id, or null when the slot is free.
function read_meal_id($connect, $userId, $date, $mealTime)
{
    $sql = "SELECT id FROM meals WHERE user_id = ? AND meal_date = ? AND meal_time = ?";
    $stmt = mysqli_prepare($connect, $sql);                                // Prepares the query.
    mysqli_stmt_bind_param($stmt, "iss", $userId, $date, $mealTime);       // Puts the values into the placeholders.
    mysqli_stmt_execute($stmt);                                            // Runs the query.
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));              // The meal's row, or null.

    return $row === null ? null : (int) $row["id"];
}

// On call with a connection, a user id, today's date, & the hour, finds the next slot with no meal: Returns ["date" => ..., "time" => ...]. Looks 60 days ahead.
function read_next_free_slot($connect, $userId, $today, $hour)
{
    $lastDay = add_days($today, 60);   // The last day that is searched.

    // The slots the user has already filled, from today on.
    $sql = "SELECT meal_date, meal_time FROM meals WHERE user_id = ? AND meal_date BETWEEN ? AND ?";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "iss", $userId, $today, $lastDay);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    $taken = [];   // The filled slots as "date|time" keys, so one look tells if a slot is taken.
    foreach ($rows as $row) {
        $taken[$row["meal_date"] . "|" . $row["meal_time"]] = true;
    }

    $firstSlot = $hour < 11 ? 0 : ($hour < 16 ? 1 : 2);   // Today's search starts at the meal time the clock is in.

    for ($day = 0; $day <= 60; $day++) {
        $date = add_days($today, $day);
        for ($slot = ($day === 0 ? $firstSlot : 0); $slot < 3; $slot++) {
            if (!isset($taken[$date . "|" . MEAL_TIMES[$slot]])) {
                return ["date" => $date, "time" => MEAL_TIMES[$slot]];
            }
        }
    }
    return ["date" => $today, "time" => MEAL_TIMES[$firstSlot]];   // Every slot is full: today's slot, which the Meal page then calls taken.
}

// On call with a connection & a search word, reads up to 20 recipes whose title holds the word, in title order. An empty word finds every recipe.
function search_recipes($connect, $word)
{
    $sql = "SELECT id, title, servings, minutes FROM recipes WHERE title LIKE ? ESCAPE '|' ORDER BY title LIMIT 20";
    $pattern = "%" . escape_like($word) . "%";                              // The word inside 2 wildcards, with a | before %, _, & | so they are searched as typed.
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "s", $pattern);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // The recipes found, as a list of rows.
}

// On call with a connection & a recipe id, reads that recipe, with its picture's file name: Returns its row, or null when no recipe has the id.
function read_recipe_row($connect, $recipeId)
{
    $sql = "SELECT id, title, servings, minutes, image FROM recipes WHERE id = ?";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "i", $recipeId);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));   // The recipe's row, or null.
}

// On call with the diets each recipe fits (by recipe id, from read_diet_names_by_recipe) & the ids of the meal's recipes, finds the diets that every one of the recipes fits: Returns their names, or an empty list for no recipe or no shared diet.
function find_meal_diets($dietsByRecipe, $recipeIds)
{
    if (count($recipeIds) === 0) {
        return [];   // A meal with no recipe fits no diet yet.
    }

    $shared = null;   // The diets every recipe so far fits, A to Z as the reads give them.
    foreach ($recipeIds as $recipeId) {
        $names = $dietsByRecipe[$recipeId] ?? [];   // A recipe that fits no diet has no entry.
        $shared = $shared === null ? $names : array_values(array_intersect($shared, $names));
    }
    return $shared;
}
