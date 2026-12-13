<?php
/* ========== Food read: the foods the lookup & the Foods page show, the food a name or an id points to, & the diets a delete would empty ========== */

require_once __DIR__ . "/food_filter.php";   // Puts the Excluded By filter into the list's queries.

/* ========== The lookup ========== */

// On call with a text, makes its % & _ plain characters for LIKE: Returns the text with a | in front of each |, %, & _ (the query's ESCAPE '|' reads them as themselves).
function escape_like($text)
{
    return str_replace(["|", "%", "_"], ["||", "|%", "|_"], $text);
}

// On call with a connection & a typed text, finds the foods the ingredient row offers: Returns every matching row with the id & the name, the names that start with the text first, then the names that hold it, each from A to Z.
function find_foods($connect, $text)
{
    $plain = escape_like($text);   // The text with no character LIKE would read as "any text".
    $holds = "%" . $plain . "%";   // A name that holds the text.
    $starts = $plain . "%";        // A name that starts with the text.

    // A name that starts with the text sorts as 0 in the first ORDER BY part, so it comes first.
    $sql = "SELECT id, name
            FROM foods
            WHERE name LIKE ? ESCAPE '|'
            ORDER BY name NOT LIKE ? ESCAPE '|', name";
    $stmt = mysqli_prepare($connect, $sql);                                 // Prepares the query, with placeholders (?) for the 2 patterns.
    mysqli_stmt_bind_param($stmt, "ss", $holds, $starts);                   // Puts the patterns in as text.
    mysqli_stmt_execute($stmt);                                             // Runs the query.
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // The foods, as a list of rows.
}

/* ========== The Foods page ========== */

// The columns of a food on the Foods page: its recipes' count, & the count of diets whose only excluded food it is (the same for the list & for one food).
function food_select_sql()
{
    return "SELECT foods.id, foods.name, foods.category,
                   COUNT(DISTINCT ingredients.recipe_id) AS used_count,
                   (SELECT COUNT(*)
                    FROM foods_diets AS own
                    WHERE own.food_id = foods.id
                      AND (SELECT COUNT(*) FROM foods_diets AS others WHERE others.diet_id = own.diet_id) = 1) AS only_diets
            FROM foods
            LEFT JOIN ingredients ON ingredients.food_id = foods.id";
}

// On call with a connection, a search text, & the filter read by read_food_filter(), counts the foods whose name holds the text & that the filter lists: Returns the number (every food for an empty text & no filter).
function count_foods($connect, $search, $filter)
{
    $holds = "%" . escape_like($search) . "%";   // A name that holds the text.
    $part = food_filter_sql($filter);            // The filter's SQL, its types, & its values.

    $stmt = mysqli_prepare($connect, "SELECT COUNT(*) AS total FROM foods WHERE name LIKE ? ESCAPE '|'" . $part["sql"]);   // Prepares the query, with a placeholder (?) for the pattern & one for each filter value.
    mysqli_stmt_bind_param($stmt, "s" . $part["types"], $holds, ...$part["values"]);                                     // Puts the pattern in as text & the filter values in as whole numbers.
    mysqli_stmt_execute($stmt);                                                                                          // Runs the query.
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));                                                            // The row with the count.
    return (int) $row["total"];
}

// On call with a connection, a search text, the filter read by read_food_filter(), & the rows to skip & to read, reads one page of foods: Returns rows with the id, name, category, recipe count, & diet count, by name.
function read_foods($connect, $search, $filter, $skip, $limit)
{
    $holds = "%" . escape_like($search) . "%";   // A name that holds the text.
    $part = food_filter_sql($filter);            // The filter's SQL, its types, & its values.

    // A food that no ingredient uses still comes back, with a count of 0 (LEFT JOIN).
    $sql = food_select_sql() . "
            WHERE foods.name LIKE ? ESCAPE '|'" . $part["sql"] . "
            GROUP BY foods.id, foods.name, foods.category
            ORDER BY foods.name
            LIMIT ? OFFSET ?";
    $stmt = mysqli_prepare($connect, $sql);                                                       // Prepares the query, with placeholders (?) for the pattern, the filter values, the limit, & the skip.
    mysqli_stmt_bind_param($stmt, "s" . $part["types"] . "ii", $holds, ...$part["values"], ...[$limit, $skip]);   // Puts the pattern in as text & the filter values, the limit, & the skip in as whole numbers.
    mysqli_stmt_execute($stmt);                                                                   // Runs the query.
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // The foods, as a list of rows.
}

// On call with a connection & a food id, reads the food with its counts: Returns the row, or null for no id or an id no food has.
function read_food($connect, $id)
{
    if ($id === null) {
        return null;
    }

    $sql = food_select_sql() . "
            WHERE foods.id = ?
            GROUP BY foods.id, foods.name, foods.category";
    $stmt = mysqli_prepare($connect, $sql);                     // Prepares the query, with a placeholder (?) for the food id.
    mysqli_stmt_bind_param($stmt, "i", $id);                    // Puts the food id in as a whole number.
    mysqli_stmt_execute($stmt);                                 // Runs the query.
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));   // The food's row, or null when no food has this id.
}

// On call with a connection & a name, reads the food with that name: Returns the row, or null for no food. Capital & small letters, accents, & spaces at the end count the same, as the database's own check does.
function read_food_by_name($connect, $name)
{
    $stmt = mysqli_prepare($connect, "SELECT id, name FROM foods WHERE name = ?");   // Prepares the query, with a placeholder (?) for the name.
    mysqli_stmt_bind_param($stmt, "s", $name);                                       // Puts the name in as text.
    mysqli_stmt_execute($stmt);                                                      // Runs the query.
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));                        // The food's row, or null when no food has this name.
}

// On call with a connection & a food id, reads the diets that would have no excluded food left without this food: Returns their names, by name.
function read_diets_left_empty($connect, $foodId)
{
    return array_column(read_diets_only_food($connect, $foodId), "name");   // The diets' names, as a list of texts.
}

// On call with a connection & a food id, reads the diets whose only excluded food is this food: Returns rows with the id & the name, by name.
function read_diets_only_food($connect, $foodId)
{
    $sql = "SELECT diets.id, diets.name
            FROM foods_diets
            JOIN diets ON diets.id = foods_diets.diet_id
            WHERE foods_diets.food_id = ?
              AND (SELECT COUNT(*) FROM foods_diets AS others WHERE others.diet_id = foods_diets.diet_id) = 1
            ORDER BY diets.name";
    $stmt = mysqli_prepare($connect, $sql);                                 // Prepares the query, with a placeholder (?) for the food id.
    mysqli_stmt_bind_param($stmt, "i", $foodId);                            // Puts the food id in as a whole number.
    mysqli_stmt_execute($stmt);                                             // Runs the query.
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // The diets, as a list of rows.
}

/* ========== The diets ========== */

// On call with a connection, reads every diet: Returns rows with the id & the name, by name (the diet ticks of a food are shown in this order).
function read_diets($connect)
{
    $result = mysqli_query($connect, "SELECT id, name FROM diets ORDER BY name");   // The diets, A to Z (a fixed query, no typed value in it).
    return mysqli_fetch_all($result, MYSQLI_ASSOC);                                 // The diets, as a list of rows.
}

// On call with a connection & a food id, reads the diets that exclude the food: Returns their ids as whole numbers, or an empty list for a food no diet excludes.
function read_food_diet_ids($connect, $foodId)
{
    $stmt = mysqli_prepare($connect, "SELECT diet_id FROM foods_diets WHERE food_id = ? ORDER BY diet_id");   // Prepares the query, with a placeholder (?) for the food id.
    mysqli_stmt_bind_param($stmt, "i", $foodId);                                                              // Puts the food id in as a whole number.
    mysqli_stmt_execute($stmt);                                                                               // Runs the query.
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);                                    // The rows, each with a diet id.
    return array_map("intval", array_column($rows, "diet_id"));
}
