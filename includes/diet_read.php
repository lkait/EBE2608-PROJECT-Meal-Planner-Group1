<?php
/* ========== Diet read: the diets the Diets page shows, the diet a name or an id points to, the foods a diet can exclude, & the foods it excludes ========== */

require_once __DIR__ . "/food_read.php";     // Loads escape_like(), which makes the filter's % & _ plain characters.
require_once __DIR__ . "/diet_checks.php";   // Loads diet_like_pattern(), which turns the typed filter into a pattern for LIKE.

// A row of foods_diets means the diet EXCLUDES the food. Deleting a diet takes its rows, & the foods stay (ON DELETE CASCADE).

/* ========== The list ========== */

// On call with a connection & the filter (the name part & the description part, each an empty text for none), reads the diets: Returns rows with the id, name, description, & the number of foods the diet excludes, A to Z.
function read_diet_list($connect, $filter)
{
    $nameHolds = diet_like_pattern($filter["name"]);                 // The pattern of the name filter, "%%" for none.
    $descriptionHolds = diet_like_pattern($filter["description"]);   // The pattern of the description filter, "%%" for none.

    // A diet with no description holds an empty text for the filter, & a diet that excludes no food still comes back with a count of 0 (LEFT JOIN).
    $sql = "SELECT diets.id, diets.name, diets.description, COUNT(foods_diets.food_id) AS food_count
            FROM diets
            LEFT JOIN foods_diets ON foods_diets.diet_id = diets.id
            WHERE diets.name LIKE ? ESCAPE '|' AND IFNULL(diets.description, '') LIKE ? ESCAPE '|'
            GROUP BY diets.id, diets.name, diets.description
            ORDER BY diets.name";
    $stmt = mysqli_prepare($connect, $sql);                                 // Prepares the query, with placeholders (?) for the 2 patterns.
    mysqli_stmt_bind_param($stmt, "ss", $nameHolds, $descriptionHolds);     // Puts the patterns in as text.
    mysqli_stmt_execute($stmt);                                             // Runs the query.
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // The diets, as a list of rows.
}

// On call with a connection, counts every diet: Returns the number, whatever the filter.
function count_all_diets($connect)
{
    $result = mysqli_query($connect, "SELECT COUNT(*) AS total FROM diets");   // The one row with the count (a query with no typed value).
    $row = mysqli_fetch_assoc($result);                                        // The row with the count.
    return (int) $row["total"];
}

/* ========== One diet ========== */

// On call with a connection & a diet id, reads the diet with the number of foods it excludes: Returns the row, or null for no id or an id no diet has.
function read_diet($connect, $id)
{
    if ($id === null) {
        return null;
    }

    $sql = "SELECT diets.id, diets.name, diets.description, COUNT(foods_diets.food_id) AS food_count
            FROM diets
            LEFT JOIN foods_diets ON foods_diets.diet_id = diets.id
            WHERE diets.id = ?
            GROUP BY diets.id, diets.name, diets.description";
    $stmt = mysqli_prepare($connect, $sql);                     // Prepares the query, with a placeholder (?) for the diet id.
    mysqli_stmt_bind_param($stmt, "i", $id);                    // Puts the diet id in as a whole number.
    mysqli_stmt_execute($stmt);                                 // Runs the query.
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));   // The diet's row, or null when no diet has this id.
}

// On call with a connection & a name, reads the diet with that name: Returns the row, or null for no diet. Capital & small letters, accents, & spaces at the end count the same, as the database's own check does.
function read_diet_by_name($connect, $name)
{
    $stmt = mysqli_prepare($connect, "SELECT id, name FROM diets WHERE name = ?");   // Prepares the query, with a placeholder (?) for the name.
    mysqli_stmt_bind_param($stmt, "s", $name);                                       // Puts the name in as text.
    mysqli_stmt_execute($stmt);                                                      // Runs the query.
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));                        // The diet's row, or null when no diet has this name.
}

// On call with a connection & a diet id, reads the foods the diet excludes: Returns their ids as whole numbers, or an empty list for a diet that excludes none.
function read_diet_food_ids($connect, $dietId)
{
    $stmt = mysqli_prepare($connect, "SELECT food_id FROM foods_diets WHERE diet_id = ? ORDER BY food_id");   // Prepares the query, with a placeholder (?) for the diet id.
    mysqli_stmt_bind_param($stmt, "i", $dietId);                                                              // Puts the diet id in as a whole number.
    mysqli_stmt_execute($stmt);                                                                               // Runs the query.
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);                                    // The rows, each with a food id.
    return array_map("intval", array_column($rows, "food_id"));
}

/* ========== The foods ========== */

// On call with a connection, reads every food a diet can exclude: Returns rows with the id, name, & category, by category & then by name (the rows of the Edit Diet table).
function read_diet_foods($connect)
{
    // The foods by category A to Z, then by name: CAST sorts the category by its letters, not by its place in the column's list (a query with no typed value).
    $result = mysqli_query($connect, "SELECT id, name, category FROM foods ORDER BY CAST(category AS CHAR), name");
    return mysqli_fetch_all($result, MYSQLI_ASSOC);   // The foods, as a list of rows.
}

// On call with the foods read by read_diet_foods() & the ids ticked, counts the foods by category: Returns a list by category name with the number of foods & the number ticked, in the order of the foods.
function count_diet_categories($foods, $tickedIds)
{
    $counts = [];   // The counts so far, by category.
    foreach ($foods as $food) {
        $category = $food["category"];
        $counts[$category] = $counts[$category] ?? ["total" => 0, "ticked" => 0];
        $counts[$category]["total"]++;
        if (in_array((int) $food["id"], $tickedIds, true)) {
            $counts[$category]["ticked"]++;
        }
    }
    return $counts;
}
