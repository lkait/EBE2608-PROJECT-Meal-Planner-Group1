<?php
/* ========== Food labels: the names of the diets that exclude each food of the list, shown as labels ========== */

require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every printed value safe.

const FOOD_LABELS_SHOWN = 3;   // The labels a row shows before the "+ N" button.

// On call with a connection & the ids of the foods on the page, reads the diets that exclude them: Returns each food id with the names of its diets, A to Z, in one query. A food no diet excludes has no entry.
function read_food_diet_names($connect, $foodIds)
{
    if ($foodIds === []) {
        return [];
    }

    $marks = implode(", ", array_fill(0, count($foodIds), "?"));   // One question mark for each food of the page.
    $sql = "SELECT foods_diets.food_id, diets.name
            FROM foods_diets
            JOIN diets ON diets.id = foods_diets.diet_id
            WHERE foods_diets.food_id IN (" . $marks . ")
            ORDER BY diets.name";
    $stmt = mysqli_prepare($connect, $sql);                                  // Prepares the query, with a placeholder (?) for each food id.
    mysqli_stmt_bind_param($stmt, str_repeat("i", count($foodIds)), ...$foodIds);   // Puts the food ids in as whole numbers.
    mysqli_stmt_execute($stmt);                                              // Runs the query.
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // One row for each food & a diet that excludes it.

    $namesByFood = [];   // The diets' names by food id.
    foreach ($rows as $row) {
        $namesByFood[(int) $row["food_id"]][] = $row["name"];
    }
    return $namesByFood;
}

// On call with the names of the diets that exclude a food, builds the labels cell: Returns the labels (all in the page, those after the first 3 marked as folded for the script), or "No Diets" for a food no diet excludes.
function food_diet_labels($names)
{
    if ($names === []) {
        return '<span class="text-body-secondary">No Diets</span>';
    }

    $html = '<div class="food-labels d-flex flex-wrap align-items-center gap-1" data-fold="' . FOOD_LABELS_SHOWN . '">';
    foreach ($names as $position => $name) {
        $folded = $position >= FOOD_LABELS_SHOWN ? " data-extra" : "";   // Marks a label that the script can fold.
        $html .= '<span class="badge rounded-pill text-bg-light border fw-normal"' . $folded . '>' . esc_html($name) . '</span>';
    }
    return $html . '</div>';
}
