<?php
require_once __DIR__ . "/user_checks.php";   // Loads like_pattern(), which turns a typed filter into a pattern for LIKE, with * & ? as wildcards.
require_once __DIR__ . "/date_filter.php";   // Loads date_filter_bounds(), the first & last day of the Date filter.

// On the Meal Plans page, reads the meal plans on the days of the Date filter that match the other filters: returns one row per recipe of a meal, by date, then meal time, then recipe title.
function read_meal_plans($connect, $filters)
{
    // The filters are the ? marks. Each ? gets its value below, so typed text is never part of the SQL itself.
    $sql = "SELECT users.first_name, users.last_name, recipes.title, meals.meal_date, meals.meal_time, meals_recipes.servings
            FROM meals_recipes
            INNER JOIN meals ON meals_recipes.meal_id = meals.id
            INNER JOIN users ON meals.user_id = users.id
            INNER JOIN recipes ON meals_recipes.recipe_id = recipes.id
            WHERE CONCAT(users.first_name, ' ', users.last_name) LIKE ?
            AND recipes.title LIKE ?
            AND meals.meal_date BETWEEN ? AND ?
            AND meals.meal_time LIKE ?
            AND (? = 0 OR meals_recipes.servings = ?)
            ORDER BY meals.meal_date, meals.meal_time, recipes.title, users.last_name, users.first_name, meals_recipes.position";

    $userPattern = like_pattern($filters["user_name"]);        // "%Daniel%", or "%%" (everything) when nothing is typed.
    $recipePattern = like_pattern($filters["recipe_name"]);    // The same for the recipe's title.
    $timePattern = $filters["meal_time"] === "" ? "%" : $filters["meal_time"];   // One exact meal time, or "%" for every meal time.
    $days = date_filter_bounds($filters["date"]);                                // The first & last day of the Date filter.

    $stmt = mysqli_prepare($connect, $sql);   // Prepares the query with its 7 placeholders.
    mysqli_stmt_bind_param($stmt, "sssssii", $userPattern, $recipePattern, $days[0], $days[1], $timePattern, $filters["serves"], $filters["serves"]);   // Puts the 7 values in: the servings as whole numbers, the rest as text.
    mysqli_stmt_execute($stmt);               // Runs the query.
    $result = mysqli_stmt_get_result($stmt);  // The rows the query found.

    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// On the Meal Plans page, counts every meal plan row on the days of the Date filter with no other filter: returns the total for the "3 of 120 meal plans" line.
function count_meal_plans($connect, $filters)
{
    $stmt = mysqli_prepare($connect, "SELECT COUNT(*) AS total FROM meals_recipes INNER JOIN meals ON meals_recipes.meal_id = meals.id WHERE meals.meal_date BETWEEN ? AND ?");   // Prepared like every query, with the 2 days as placeholders.
    $days = date_filter_bounds($filters["date"]);                // The first & last day of the Date filter.
    mysqli_stmt_bind_param($stmt, "ss", $days[0], $days[1]);   // Puts the 2 days in.
    mysqli_stmt_execute($stmt);                  // Runs the query.
    $result = mysqli_stmt_get_result($stmt);     // One row with the count.
    $row = mysqli_fetch_assoc($result);

    return (int) $row["total"];
}

// On the Meal Plans page, writes a date the way the wireframes show it: returns "14 Dec 2026" for "2026-12-14".
function format_meal_date($date)
{
    return date("d M Y", strtotime($date));
}
