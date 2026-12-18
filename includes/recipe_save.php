<?php
/* ========== Recipe save: saving, editing, & deleting a recipe ========== */

/* ========== Settings ========== */

const RECIPE_IMAGE_FOLDER = __DIR__ . "/../images/recipes/";    // The folder for uploaded recipe images, from any page.
const SHARED_IMAGE = "default.jpg";                             // The picture many recipes share: never deleted, since other recipes still show it.
const IMAGE_NAME_BYTES = 16;                                    // Random bytes in a new image name: 32 hex characters.

/* ========== The image ========== */

// On call with a checked image, saves it under a new random name in the recipe image folder: Returns the new name, null when no image was chosen, or false when the save fails.
function save_image($image)
{
    if ($image["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (!is_dir(RECIPE_IMAGE_FOLDER) || !is_writable(RECIPE_IMAGE_FOLDER)) {
        error_log("Recipe image folder is missing or not writable: " . RECIPE_IMAGE_FOLDER);   // Keeps the reason in the server's log, never on the page.
        return false;
    }

    // The ending comes from the real type & the name from random bytes, so no sent file name reaches the server's folder.
    $ending = IMAGE_TYPES[getimagesize($image["tmp_name"])["mime"]];
    $imageName = bin2hex(random_bytes(IMAGE_NAME_BYTES)) . "." . $ending;
    if (!move_uploaded_file($image["tmp_name"], RECIPE_IMAGE_FOLDER . $imageName)) {
        return false;
    }
    return $imageName;
}

// On call with an image name, removes the image from the recipe image folder: Does nothing for no image, the shared picture, or a file already gone.
function delete_image($imageName)
{
    $imagePath = RECIPE_IMAGE_FOLDER . $imageName;                           // Where the image file sits.
    $isOwnImage = $imageName !== null && $imageName !== "" && $imageName !== SHARED_IMAGE;   // Null or "" is no image.
    if ($isOwnImage && is_file($imagePath)) {                                 // A missing file would print a warning & stop the page's redirect.
        unlink($imagePath);
    }
}

/* ========== The recipe ========== */

// On call with a connection, the author's user id, & the checked basics, adds the recipe's row: Returns its new id.
function insert_recipe($connect, $userId, $recipe)
{
    $sql = "INSERT INTO recipes (user_id, title, servings, minutes, image) VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "isiis", $userId, $recipe["title"], $recipe["servings"], $recipe["minutes"], $recipe["image"]);
    mysqli_stmt_execute($stmt);
    return mysqli_insert_id($connect);
}

// On call with a connection, a recipe id, & the checked ingredient rows, adds one row each, in the form's order: an empty state is saved as null.
function insert_ingredients($connect, $recipeId, $ingredients)
{
    $sql = "INSERT INTO ingredients (recipe_id, food_id, unit_id, quantity, state) VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($connect, $sql);
    foreach ($ingredients as $ingredient) {
        $foodId = (int) $ingredient["food_id"];
        $unitId = (int) $ingredient["unit_id"];
        $quantity = $ingredient["quantity"];                                   // Sent as text, so the column keeps the exact decimals.
        $state = $ingredient["state"] === "" ? null : $ingredient["state"];
        mysqli_stmt_bind_param($stmt, "iiiss", $recipeId, $foodId, $unitId, $quantity, $state);
        mysqli_stmt_execute($stmt);
    }
}

// On call with a connection, a recipe id, & the checked steps, adds one row each: the first step gets number 1, the next 2, & so on.
function insert_instructions($connect, $recipeId, $instructions)
{
    $sql = "INSERT INTO instructions (recipe_id, sort_order, description) VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($connect, $sql);
    foreach ($instructions as $index => $instruction) {
        $sortOrder = $index + 1;
        mysqli_stmt_bind_param($stmt, "iis", $recipeId, $sortOrder, $instruction);
        mysqli_stmt_execute($stmt);
    }
}

// On call with a connection, the author's user id, the checked basics, ingredient rows, & steps, saves the whole recipe in one go: Returns its new id, or false when any part fails, & then nothing is saved.
function save_recipe($connect, $userId, $recipe, $ingredients, $instructions)
{
    // One transaction: the database keeps all the rows together, or none of them.
    mysqli_begin_transaction($connect);
    try {
        $recipeId = insert_recipe($connect, $userId, $recipe);
        insert_ingredients($connect, $recipeId, $ingredients);
        insert_instructions($connect, $recipeId, $instructions);
        mysqli_commit($connect);
        return $recipeId;
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($connect);                                     // Takes back every row this save added.
        error_log("Recipe save failed: " . $error->getMessage());     // Keeps the reason for the team in the server's log, never on the page.
        return false;
    }
}

// On call with a connection, the creator's user id, the checked basics (without the image), ingredient rows, steps, & the checked image, saves the image & the recipe together: Returns the new recipe's id, or false when any part fails, & then no row & no image file is left.
function save_new_recipe($connect, $userId, $recipe, $ingredients, $instructions, $image)
{
    $imageName = save_image($image);   // The new name, null for no image, or false when the file could not be saved.
    if ($imageName === false) {
        return false;
    }

    $recipeId = save_recipe($connect, $userId, array_merge($recipe, ["image" => $imageName]), $ingredients, $instructions);
    if ($recipeId === false) {
        delete_image($imageName);   // A recipe that wasn't saved leaves no image behind.
    }
    return $recipeId;
}

/* ========== Editing the recipe ========== */

// On call with a connection, a recipe id, & the checked basics, changes the recipe's row: The author stays as saved.
function update_recipe_row($connect, $recipeId, $recipe)
{
    $sql = "UPDATE recipes SET title = ?, servings = ?, minutes = ?, image = ? WHERE id = ?";
    $stmt = mysqli_prepare($connect, $sql);                                                                                     // Prepares the query, with a placeholder (?) for each value.
    mysqli_stmt_bind_param($stmt, "siisi", $recipe["title"], $recipe["servings"], $recipe["minutes"], $recipe["image"], $recipeId);   // Puts the values into the placeholders.
    mysqli_stmt_execute($stmt);                                                                                                 // Runs the query.
}

// On call with a connection & a recipe id, deletes the recipe's ingredient rows & steps, so the form's rows can take their place.
function delete_recipe_rows($connect, $recipeId)
{
    $stmt = mysqli_prepare($connect, "DELETE FROM ingredients WHERE recipe_id = ?");    // Prepares the query, with a placeholder (?) for the recipe id.
    mysqli_stmt_bind_param($stmt, "i", $recipeId);                                      // Puts the recipe id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                                                         // Runs the query.

    $stmt = mysqli_prepare($connect, "DELETE FROM instructions WHERE recipe_id = ?");   // Prepares the query, with a placeholder (?) for the recipe id.
    mysqli_stmt_bind_param($stmt, "i", $recipeId);                                      // Puts the recipe id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                                                         // Runs the query.
}

// On call with a connection, a recipe id, the checked basics, ingredient rows, & steps, saves the edited recipe in one go: Returns true, or false when any part fails, & then nothing changes.
function update_recipe($connect, $recipeId, $recipe, $ingredients, $instructions)
{
    // One transaction: the database keeps all the changes together, or none of them.
    mysqli_begin_transaction($connect);
    try {
        update_recipe_row($connect, $recipeId, $recipe);                 // The new basics, with the same author.
        delete_recipe_rows($connect, $recipeId);                         // The old rows go.
        insert_ingredients($connect, $recipeId, $ingredients);           // The form's ingredient rows, in the form's order.
        insert_instructions($connect, $recipeId, $instructions);         // The form's steps, numbered 1, 2, 3...
        mysqli_commit($connect);                                         // Keeps every change.
        return true;
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($connect);                                       // Takes back every change, so the recipe stays as it was.
        error_log("Recipe edit failed: " . $error->getMessage());       // Keeps the reason for the team in the server's log, never on the page.
        return false;
    }
}

/* ========== Deleting the recipe ========== */

// On call with a connection & a recipe id, deletes every planned meal that holds this recipe & no other: The meal's row in meals_recipes goes with it.
function delete_meals_of_recipe_only($connect, $recipeId)
{
    // A meal always holds at least 1 recipe, so a meal whose only recipe is deleted goes too.
    $sql = "DELETE FROM meals
            WHERE id IN (SELECT meal_id FROM meals_recipes WHERE recipe_id = ?)
            AND id NOT IN (SELECT meal_id FROM meals_recipes WHERE recipe_id <> ?)";
    $stmt = mysqli_prepare($connect, $sql);                       // Prepares the query, with 2 placeholders (?) for the recipe id.
    mysqli_stmt_bind_param($stmt, "ii", $recipeId, $recipeId);    // Puts the recipe id into both placeholders, as a whole number.
    mysqli_stmt_execute($stmt);                                   // Runs the query.
}

// On call with a connection & a recipe id, deletes the recipe's row: Its ingredient rows, steps, & rows in meals_recipes go with it (ON DELETE CASCADE).
function delete_recipe_row($connect, $recipeId)
{
    $stmt = mysqli_prepare($connect, "DELETE FROM recipes WHERE id = ?");   // Prepares the query, with a placeholder (?) for the recipe id.
    mysqli_stmt_bind_param($stmt, "i", $recipeId);                          // Puts the recipe id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                                             // Runs the query.
}

// On call with a connection & a recipe id, deletes the recipe & the meals left with no recipe, in one go: Returns true, or false when any part fails, & then nothing is deleted.
function delete_recipe($connect, $recipeId)
{
    // One transaction: no meal is deleted unless its recipe is deleted too.
    mysqli_begin_transaction($connect);
    try {
        delete_meals_of_recipe_only($connect, $recipeId);                // The meals that would be left with no recipe.
        delete_recipe_row($connect, $recipeId);                          // The recipe, with its rows & its place in the other meals.
        mysqli_commit($connect);                                         // Keeps every delete.
        return true;
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($connect);                                       // Takes back every delete.
        error_log("Recipe delete failed: " . $error->getMessage());     // Keeps the reason for the team in the server's log, never on the page.
        return false;
    }
}
