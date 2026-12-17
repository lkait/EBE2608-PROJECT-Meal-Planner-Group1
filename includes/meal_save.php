<?php
/* ========== Meal save: a new meal with its recipes, or recipes that join a meal ========== */

// On call with a connection, a user id, a date, a meal time, & the picked recipes as [recipe id => servings] in the shown order, saves the meal & its recipe rows in one go.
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

        // Saves one row for each picked recipe, with its servings & its position: 1, 2, 3 in the order of the list.
        $sql = "INSERT INTO meals_recipes (meal_id, recipe_id, servings, position) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($connect, $sql);
        $position = 0;
        foreach ($picked as $recipeId => $servings) {
            $position++;
            mysqli_stmt_bind_param($stmt, "iiii", $mealId, $recipeId, $servings, $position);
            mysqli_stmt_execute($stmt);
        }

        mysqli_commit($connect);   // Every row was saved: keeps them all.
        return true;
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($connect);   // One row failed (a taken slot, a deleted recipe): undoes the rows saved so far.
        return false;
    }
}

// On call with a connection, a user id, the id of a meal of that user, & the recipes as [recipe id => servings], adds the recipes to that meal in one go.
// The page checks first that none of the recipes is in the meal yet.
// Returns true when everything is saved, or false when the meal isn't the user's or any part failed: then nothing is kept.
function join_meal($connect, $userId, $mealId, $picked)
{
    mysqli_begin_transaction($connect);   // Starts the transaction: the changes below count only after the commit.

    try {
        // Checks that the meal is the user's own, & holds it until the commit.
        $sql = "SELECT id FROM meals WHERE id = ? AND user_id = ? FOR UPDATE";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $mealId, $userId);
        mysqli_stmt_execute($stmt);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) === null) {
            mysqli_rollback($connect);   // Not this user's meal: nothing is written.
            return false;
        }

        // The last position the meal holds, so each new recipe goes after the recipes already there.
        $sql = "SELECT COALESCE(MAX(position), 0) AS last FROM meals_recipes WHERE meal_id = ?";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "i", $mealId);
        mysqli_stmt_execute($stmt);
        $position = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))["last"];

        // One row for each recipe. A recipe in the meal already breaks the key (meal, recipe), so nothing is kept.
        $sql = "INSERT INTO meals_recipes (meal_id, recipe_id, servings, position) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($connect, $sql);
        foreach ($picked as $recipeId => $servings) {
            $position++;
            mysqli_stmt_bind_param($stmt, "iiii", $mealId, $recipeId, $servings, $position);
            mysqli_stmt_execute($stmt);
        }

        mysqli_commit($connect);   // Every row was saved: keeps them all.
        return true;
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($connect);   // One row failed (a deleted recipe): undoes the rows saved so far.
        return false;
    }
}
