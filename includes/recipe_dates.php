<?php
/* ========== Recipe dates: the user's own meals that hold a recipe, for the table of the Recipe page ========== */

require_once __DIR__ . "/escape.php";        // Loads esc_html(), which makes every printed value safe.
require_once __DIR__ . "/date_filter.php";   // Loads the Date filter's reading, its bounds, & its address values.
require_once __DIR__ . "/meal_change.php";   // Loads read_meal(), read_meal_recipes(), & update_meal(), which the Meal page uses too.
require_once __DIR__ . "/week_view.php";     // Loads DAY_NAMES, the weekday names of the Day filter.

// On call with a value sent as the Day filter, checks it: returns 1 (Monday) to 7 (Sunday), or 0 for every day, which is also what anything else means.
function read_day_filter($sent)
{
    if (!is_string($sent) || !ctype_digit($sent) || (int) $sent < 1 || (int) $sent > 7) {
        return 0;
    }
    return (int) $sent;
}

// On call with a connection, the user's id, a recipe id, & the Day, Meal Time, Servings, & Date filters, returns one row per meal of that user (never another person's, an admin's too) that holds the recipe, oldest first.
function read_recipe_dates($connect, $userId, $recipeId, $day, string $mealTime, int $servings, $bounds)
{
    $sql = "SELECT meals.id AS meal_id, meals.meal_date, meals.meal_time, meals_recipes.servings,
                   (SELECT COUNT(*) FROM meals_recipes AS in_meal WHERE in_meal.meal_id = meals.id) AS recipe_count
            FROM meals_recipes
            INNER JOIN meals ON meals.id = meals_recipes.meal_id
            WHERE meals.user_id = ?
            AND meals_recipes.recipe_id = ?
            AND (? = 0 OR WEEKDAY(meals.meal_date) + 1 = ?)
            AND (? = '' OR meals.meal_time = ?)
            AND (? = 0 OR meals_recipes.servings = ?)
            AND meals.meal_date BETWEEN ? AND ?
            ORDER BY meals.meal_date, FIELD(meals.meal_time, 'Breakfast', 'Lunch', 'Dinner')";
    $stmt = mysqli_prepare($connect, $sql);                                                                                        // Prepares the query, with a ? for each value.
    mysqli_stmt_bind_param($stmt, "iiiissiiss", $userId, $recipeId, $day, $day, $mealTime, $mealTime, $servings, $servings, $bounds[0], $bounds[1]);   // Puts the 10 values in: the numbers as whole numbers, the days as text.
    mysqli_stmt_execute($stmt);                                                                                                    // Runs the query.
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);                                                          // The rows found, as a list.
}

// On call with a connection, the user's id, & a recipe id, counts the user's meals that hold the recipe, with no filter: returns the number for the empty note.
function count_recipe_dates($connect, $userId, $recipeId)
{
    $sql = "SELECT COUNT(*) AS total FROM meals_recipes INNER JOIN meals ON meals.id = meals_recipes.meal_id WHERE meals.user_id = ? AND meals_recipes.recipe_id = ?";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $userId, $recipeId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return (int) $row["total"];
}

// On call with a recipe id, the Day filter, the Meal Time filter, the Date filter, a meal id the table should open on (0 for none), & the Servings filter (0 for none), returns the address of the Recipe page with them, at the dates table: like "details.php?id=15&day=1&meal_time=Lunch#meal-dates".
function recipe_dates_address($recipeId, $day, string $mealTime, $dateFilter, int $openRow = 0, int $serves = 0)
{
    $query = ["id" => $recipeId];
    if ($day !== 0) {
        $query["day"] = $day;
    }
    if ($mealTime !== "") {
        $query["meal_time"] = $mealTime;
    }
    if ($serves !== 0) {
        $query["serves"] = $serves;
    }
    if ($openRow !== 0) {
        $query["row"] = $openRow;
    }
    return "details.php?" . http_build_query($query + date_filter_values($dateFilter)) . "#meal-dates";
}

// On call with a connection, the user's id, a meal id, & a recipe id, takes the recipe out of the user's meal, with the other recipes kept as they are (the Meal page's own update).
// Returns "removed" when it worked, "last" when the recipe is the meal's only one (the Meal page's rule: that meal is deleted from the Meal page, with its confirm popup), or "failed" when the meal is not the user's, the recipe is not in it, or the update failed.
function remove_recipe_from_meal($connect, $userId, $mealId, $recipeId)
{
    $meal = read_meal($connect, $userId, $mealId);   // Null for a meal that is someone else's or gone.
    if ($meal === null) {
        return "failed";
    }

    $kept = [];         // The recipes that stay, as [recipe id => servings].
    $isInMeal = false;  // True when the recipe to take out is in the meal.
    foreach (read_meal_recipes($connect, $mealId) as $row) {
        if ((int) $row["recipe_id"] === $recipeId) {
            $isInMeal = true;
        } else {
            $kept[(int) $row["recipe_id"]] = (int) $row["planned"];
        }
    }

    if (!$isInMeal) {
        return "failed";
    }
    if (count($kept) === 0) {
        return "last";
    }
    return update_meal($connect, $userId, $mealId, $meal["meal_date"], $meal["meal_time"], $kept) ? "removed" : "failed";
}

// On call with the rows of the dates table, the day the table opens on, today's day, & a meal id asked for (0 for none), returns the number of the row the table scrolls to, or null for none: the asked meal, else the meal of the day shown (the meal's own day or time when it is in the table), else the first meal from today on.
/** @param array<int, array<string, mixed>> $rows */
function find_start_row(array $rows, ?string $linkDate, ?string $linkTime, string $today, int $asked): ?int
{
    $from = $linkDate ?? $today;   // The first day that counts: a meal's link gives the meal's day, otherwise today.
    foreach ($rows as $number => $row) {
        if ($asked !== 0 && (int) $row["meal_id"] === $asked) {
            return $number;   // The meal that was just saved.
        }
    }
    foreach ($rows as $number => $row) {
        if ($linkDate !== null && $linkTime !== null && $row["meal_date"] === $linkDate && $row["meal_time"] === $linkTime) {
            return $number;   // The meal the page was opened from.
        }
    }
    foreach ($rows as $number => $row) {
        if ($row["meal_date"] >= $from) {
            return $number;   // The first meal on or after the day.
        }
    }
    return null;
}

// On call with a connection, the user's id, a meal id, a recipe id, & new servings, saves the recipe's servings in the user's meal: returns true when it worked, or false when the meal or recipe is not the user's or the update failed.
function set_meal_servings(mysqli $connect, int $userId, int $mealId, int $recipeId, int $servings): bool
{
    $meal = read_meal($connect, $userId, $mealId);   // Null for a meal that is someone else's or gone.
    if ($meal === null) {
        return false;
    }

    $recipes = [];      // Every recipe of the meal in its order, as [recipe id => servings].
    $isInMeal = false;  // True when the recipe is in the meal.
    foreach (read_meal_recipes($connect, $mealId) as $row) {
        $isThis = (int) $row["recipe_id"] === $recipeId;
        $isInMeal = $isInMeal || $isThis;
        $recipes[(int) $row["recipe_id"]] = $isThis ? $servings : (int) $row["planned"];
    }

    return $isInMeal && update_meal($connect, $userId, $mealId, $meal["meal_date"], $meal["meal_time"], $recipes);
}

// On call with the id start of a field, returns the Day filter: a choice list of every day & the 7 days of the week, the chosen one marked, sent with the form of the table.
function day_filter_field($dayFilter, $formId, $idStart)
{
    $html = '<select class="form-select filter-menu" id="' . esc_html($idStart) . 'Day" name="day" form="' . esc_html($formId) . '" aria-label="Filter by day"><option value="0">All Days</option>';
    foreach (DAY_NAMES as $number => $name) {
        $html .= '<option value="' . esc_html($number) . '"' . ($number === $dayFilter ? " selected" : "") . '>' . esc_html($name) . '</option>';
    }
    return $html . '</select>';
}
