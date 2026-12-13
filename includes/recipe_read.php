<?php
/* ========== Recipe read: the recipes the pages show, the diets' names as one text, & the password hash for a delete ========== */

/* ========== The recipe list ========== */

// On call with a connection, a search word, & the ticked diets' names, reads the recipes for their cards, newest first: Returns a list of rows, each with "diets" added.
function read_recipe_cards($connect, $search, $dietNames)
{
    // Every recipe whose title holds the word, in capital or small letters, with its author's name, empty once that user is deleted. The higher id comes first for 2 saved in the same second.
    $sql = "SELECT recipes.id, recipes.title, recipes.minutes, recipes.image, users.first_name, users.last_name
            FROM recipes
            LEFT JOIN users ON users.id = recipes.user_id
            WHERE recipes.title LIKE ?
            ORDER BY recipes.created_at DESC, recipes.id DESC";
    $pattern = "%" . addcslashes($search, "\\%_") . "%";                        // The word inside 2 wildcards, with a backslash before %, _, & \ so LIKE matches them as typed. An empty word finds every recipe.
    $stmt = mysqli_prepare($connect, $sql);                                     // Prepares the query, with a placeholder (?) for the pattern.
    mysqli_stmt_bind_param($stmt, "s", $pattern);                               // Puts the pattern into the placeholder, as text.
    mysqli_stmt_execute($stmt);                                                 // Runs the query.
    $recipes = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // The recipes found, as a list of rows.

    $dietsByRecipe = read_diets_by_recipe($connect);   // The names of the diets each recipe fits, by recipe id.
    $cards = [];                                       // The rows for the cards, filled below.
    foreach ($recipes as $recipe) {
        $recipeDiets = $dietsByRecipe[$recipe["id"]] ?? [];                                  // This recipe's diets, or none.
        if (count(array_diff($dietNames, $recipeDiets)) === 0) {                             // Keeps only a recipe that fits every ticked diet: every recipe when none is ticked.
            $cardDiets = array_merge($dietNames, array_diff($recipeDiets, $dietNames));      // The ticked diets first, as the card shows only its first 2 chips.
            $cards[] = array_merge($recipe, ["diets" => $cardDiets]);                        // A new row with the diets added, so the row read is never changed.
        }
    }
    return $cards;
}

// On call with a connection, reads the diets each recipe fits: Returns their names in the diets' table order, by recipe id.
function read_diets_by_recipe($connect)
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
            ORDER BY diets.id";
    $stmt = mysqli_prepare($connect, $sql);                                  // Prepares the query.
    mysqli_stmt_execute($stmt);                                              // Runs the query.
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // One row for each recipe & a diet it fits.

    $dietsByRecipe = [];   // The diets' names by recipe id: a recipe that fits no diet gets no entry.
    foreach ($rows as $row) {
        $dietsByRecipe[$row["recipe_id"]][] = $row["name"];   // Adds the diet's name to its recipe's list.
    }
    return $dietsByRecipe;
}

/* ========== The diets ========== */

// On call with a connection, reads every diet for the tick boxes: Returns a list of rows with the id & name, in the diets' table order.
function read_diets($connect)
{
    $stmt = mysqli_prepare($connect, "SELECT id, name FROM diets ORDER BY id");   // Prepares the query.
    mysqli_stmt_execute($stmt);                                                   // Runs the query.
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);         // Every diet, as a list of rows.
}

// On call with a list of names, returns them as one text, like "Vegan", "Vegan & Halal", or "Vegan, Vegetarian, & Halal".
function join_names($names)
{
    if (count($names) <= 2) {
        return implode(" & ", $names);   // 1 name alone, or 2 names with "&".
    }
    return implode(", ", array_slice($names, 0, -1)) . ", & " . end($names);   // 3 or more: commas, then "&" before the last.
}

/* ========== One recipe ========== */

// On call with a connection & a checked recipe id (or null), reads the recipe with its author's id & name: Returns the row, or null for no id or no such recipe.
function read_recipe($connect, $id)
{
    if ($id === null) {
        return null;   // No id to look up, so no recipe.
    }
    // The recipe with its author's id & name, empty once that user is deleted.
    $sql = "SELECT recipes.id, recipes.user_id, recipes.title, recipes.servings, recipes.minutes, recipes.image, users.first_name, users.last_name
            FROM recipes
            LEFT JOIN users ON users.id = recipes.user_id
            WHERE recipes.id = ?";
    $stmt = mysqli_prepare($connect, $sql);                     // Prepares the query, with a placeholder (?) for the id.
    mysqli_stmt_bind_param($stmt, "i", $id);                    // Puts the id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                                 // Runs the query.
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));   // The recipe as one row, or null when no recipe has this id.
}

// On call with a connection & a recipe id, reads its ingredient rows in the order they were saved: Returns rows with the quantity (without zeros at the end, 480.000 as 480), unit, food, & state.
function read_ingredients($connect, $recipeId)
{
    $sql = "SELECT TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM ingredients.quantity)) AS quantity,
                   units.name AS unit, foods.name AS food, ingredients.state
            FROM ingredients
            JOIN units ON units.id = ingredients.unit_id
            JOIN foods ON foods.id = ingredients.food_id
            WHERE ingredients.recipe_id = ?
            ORDER BY ingredients.id";
    $stmt = mysqli_prepare($connect, $sql);                                 // Prepares the query, with a placeholder (?) for the recipe id.
    mysqli_stmt_bind_param($stmt, "i", $recipeId);                          // Puts the recipe id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                                             // Runs the query.
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // The ingredient rows, as a list.
}

// On call with a connection & a recipe id, reads its ingredient rows for the Edit Recipe form, in the order they were saved: Returns rows with the form's fields, each as text.
function read_form_ingredients($connect, $recipeId)
{
    // The fields as the form sends them: the ids as text, the quantity without zeros at the end (400.000 as 400), & no state as an empty text.
    $sql = "SELECT foods.name AS food_name,
                   CAST(ingredients.food_id AS CHAR) AS food_id,
                   TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM ingredients.quantity)) AS quantity,
                   CAST(ingredients.unit_id AS CHAR) AS unit_id,
                   IFNULL(ingredients.state, '') AS state
            FROM ingredients
            JOIN foods ON foods.id = ingredients.food_id
            WHERE ingredients.recipe_id = ?
            ORDER BY ingredients.id";
    $stmt = mysqli_prepare($connect, $sql);                                 // Prepares the query, with a placeholder (?) for the recipe id.
    mysqli_stmt_bind_param($stmt, "i", $recipeId);                          // Puts the recipe id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                                             // Runs the query.
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // The ingredient rows, as a list.
}

// On call with a connection & a recipe id, reads its steps by their number, with 1 first: Returns rows with the number & the text.
function read_steps($connect, $recipeId)
{
    $sql = "SELECT sort_order, description FROM instructions WHERE recipe_id = ? ORDER BY sort_order";
    $stmt = mysqli_prepare($connect, $sql);                                 // Prepares the query, with a placeholder (?) for the recipe id.
    mysqli_stmt_bind_param($stmt, "i", $recipeId);                          // Puts the recipe id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                                             // Runs the query.
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // The steps, as a list.
}

// On call with a connection & a recipe id, counts the planned meals that hold the recipe: Returns a whole number (US12 AC6).
function read_planned_meal_count($connect, $recipeId)
{
    $sql = "SELECT COUNT(*) AS meals FROM meals_recipes WHERE recipe_id = ?";
    $stmt = mysqli_prepare($connect, $sql);                                // Prepares the query, with a placeholder (?) for the recipe id.
    mysqli_stmt_bind_param($stmt, "i", $recipeId);                         // Puts the recipe id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                                            // Runs the query.
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))["meals"];     // The count: a recipe is in a meal once only, so one row per meal.
}

// On call with a connection & a recipe id, reads the diets the recipe fits: Returns their names in the diets' table order.
function read_recipe_diets($connect, $recipeId)
{
    // A diet fits when the recipe has ingredients & none of their foods is one the diet excludes in foods_diets.
    $sql = "SELECT diets.name
            FROM diets
            WHERE EXISTS (SELECT 1 FROM ingredients WHERE ingredients.recipe_id = ?)
            AND NOT EXISTS (
                SELECT 1 FROM ingredients
                JOIN foods_diets ON foods_diets.food_id = ingredients.food_id
                WHERE ingredients.recipe_id = ? AND foods_diets.diet_id = diets.id
            )
            ORDER BY diets.id";
    $stmt = mysqli_prepare($connect, $sql);                                  // Prepares the query, with 2 placeholders (?) for the recipe id.
    mysqli_stmt_bind_param($stmt, "ii", $recipeId, $recipeId);               // Puts the recipe id into both placeholders, as a whole number.
    mysqli_stmt_execute($stmt);                                              // Runs the query.
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // One row for each diet the recipe fits.
    return array_column($rows, "name");                                      // The diets' names only.
}

// On call with a connection & an account id, reads the hash of the account's password: Returns the hash, or null when no account has this id.
function read_account_password_hash($connect, $accountId)
{
    $stmt = mysqli_prepare($connect, "SELECT password FROM users WHERE id = ?");   // Prepares the query, with a placeholder (?) for the account id.
    mysqli_stmt_bind_param($stmt, "i", $accountId);                                // Puts the account id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                                                    // Runs the query.
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));                      // The account's row, or null when no account has this id.
    return $row === null ? null : $row["password"];                                // The hash, never the password as typed.
}
