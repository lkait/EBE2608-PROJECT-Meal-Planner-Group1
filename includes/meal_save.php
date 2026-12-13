<?php
/* ========== Meal save: a new meal with its recipes ========== */

// On call with a connection, a user id, a date, a meal time, & the picked recipes as [recipe id => servings], saves the meal & its recipe rows in one go.
// Returns true when everything is saved, or false when any part failed: then nothing is kept.
function save_meal($connect, $userId, $date, $mealTime, $picked)
{
    mysqli_begin_transaction($connect);   // Starts the transaction: the changes below count only after the commit.

    try {
        // Saves the meal itself: who, which day, & which meal time.
        $sql = "INSERT INTO meals (user_id, meal_date, meal_time) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "iss", $userId, $date, $mealTime);
        mysqli_stmt_execute($stmt);
        $mealId = mysqli_insert_id($connect);   // The number the database gave the new meal.

        // Saves one row for each picked recipe, with its servings.
        $sql = "INSERT INTO meals_recipes (meal_id, recipe_id, servings) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($connect, $sql);
        foreach ($picked as $recipeId => $servings) {
            mysqli_stmt_bind_param($stmt, "iii", $mealId, $recipeId, $servings);
            mysqli_stmt_execute($stmt);
        }

        mysqli_commit($connect);   // Every row was saved: keeps them all.
        return true;
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($connect);   // One row failed (a taken slot, a deleted recipe): undoes the rows saved so far.
        return false;
    }
}
