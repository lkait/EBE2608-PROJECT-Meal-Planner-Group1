<?php
/* ========== Meal change: reads, changes, & deletes a meal that already exists ========== */

// On call with a value sent as a meal id (from the address), checks it: Returns a whole number, or null for anything else (empty, letters, 0, -1, 1.5).
function read_record_id($sent)
{
    if (!is_string($sent) || !ctype_digit($sent) || strlen($sent) > 10 || (int) $sent === 0) {
        return null;
    }
    return (int) $sent;
}

// On call with a connection, a user id, & a meal id, reads the meal: Returns its row (id, meal_date, meal_time), or null when there is no such meal OR it belongs to someone else.
function read_meal($connect, $userId, $mealId)
{
    // "user_id = ?" is what keeps other people's meals out, even when the id in the address is changed.
    $sql = "SELECT id, meal_date, meal_time FROM meals WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($connect, $sql);                          // Prepares the query, with a placeholder (?) for each value.
    mysqli_stmt_bind_param($stmt, "ii", $mealId, $userId);           // Puts the 2 whole numbers into the placeholders.
    mysqli_stmt_execute($stmt);                                      // Runs the query.
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));        // The meal's row, or null.
}

// On call with a connection & a meal id, reads the planned servings of the meal's recipes: Returns a list of ["recipe_id", "planned"] in the saved order (position, then title, then id).
// The caller has already checked that the meal is the user's own.
function read_meal_recipes($connect, $mealId)
{
    $sql = "SELECT meals_recipes.recipe_id, meals_recipes.servings AS planned
            FROM meals_recipes
            JOIN recipes ON recipes.id = meals_recipes.recipe_id
            WHERE meals_recipes.meal_id = ?
            ORDER BY meals_recipes.position, recipes.title, recipes.id";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "i", $mealId);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // The rows found, as a list.
}

// On call with a connection, a user id, a meal id, the new date & meal time, & the recipes as [recipe id => servings] in the shown order, changes the meal in one go.
// Returns true when everything is saved, or false when any part failed: then the meal stays as it was.
function update_meal($connect, $userId, $mealId, $date, $mealTime, $picked)
{
    mysqli_begin_transaction($connect);   // Starts the transaction: the changes below count only after the commit.

    try {
        // Changes the day & meal time. "user_id = ?" makes sure only the owner's meal changes.
        $sql = "UPDATE meals SET meal_date = ?, meal_time = ? WHERE id = ? AND user_id = ?";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "ssii", $date, $mealTime, $mealId, $userId);
        mysqli_stmt_execute($stmt);

        // Takes out the old recipe rows, & puts the new list in their place: the simplest way to cover a changed, added, & removed recipe at once.
        $sql = "DELETE FROM meals_recipes WHERE meal_id = ?";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "i", $mealId);
        mysqli_stmt_execute($stmt);

        // The position is 1, 2, 3 in the order of the list, so the order shown is the order kept.
        $sql = "INSERT INTO meals_recipes (meal_id, recipe_id, servings, position) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($connect, $sql);
        $position = 0;
        foreach ($picked as $recipeId => $servings) {
            $position++;
            mysqli_stmt_bind_param($stmt, "iiii", $mealId, $recipeId, $servings, $position);
            mysqli_stmt_execute($stmt);
        }

        mysqli_commit($connect);   // Every part worked: keeps all changes.
        return true;
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($connect);   // One part failed (a taken slot, a deleted recipe): the meal stays as it was.
        return false;
    }
}

// On call with a connection, a user id, & a meal id, deletes the meal: its recipe rows go with it (the database does that), & the recipes themselves stay.
// Returns true when a meal of this user was deleted, or false when none was (someone else's meal, or already gone).
function delete_meal($connect, $userId, $mealId)
{
    $sql = "DELETE FROM meals WHERE id = ? AND user_id = ?";   // "user_id = ?": someone else's meal is never deleted.
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $mealId, $userId);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_affected_rows($stmt) === 1;   // 1 row deleted means it worked.
}
