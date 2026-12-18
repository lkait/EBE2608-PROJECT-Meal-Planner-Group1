<?php
/* ========== Diet form: the foods table of Add & Edit Diet, with its Category select, its Foods menu, its Show filter, & its counts ========== */

require_once __DIR__ . "/escape.php";      // Loads esc_html(), which makes every printed value safe.
require_once __DIR__ . "/diet_read.php";        // Counts the foods by category.
require_once __DIR__ . "/recipe_filters.php";   // Loads foods_filter_menu(), the Foods menu of Search Recipes.

/* ========== The counts ========== */

// On call with the number of foods ticked & the number of foods, returns the total's words: "Excludes 74 of 631 foods".
function diet_total_text($ticked, $total)
{
    return "Excludes " . $ticked . " of " . $total . ($total === 1 ? " food" : " foods");   // The noun is in the singular for 1 food.
}

/* ========== The foods field ========== */

// On call with the foods read by read_diet_foods(), the same foods by name for the Foods menu, the ids ticked, & the message for the ticks (or an empty text), builds the field "Foods It Excludes": Returns the heading, the hint, the filters in the table's header, the table with a tick for each food, & the message under it.
function diet_foods_field($foods, $foodsByName, $tickedIds, $error)
{
    $counts = count_diet_categories($foods, $tickedIds);   // The foods & the ticked foods of each category.

    $html = '<div class="mb-3">';
    $html .= '<div class="d-flex flex-column flex-sm-row justify-content-between gap-sm-2">';   // On a phone the count sits under the title, on a wider screen at the line's right end.
    $html .= '<span class="form-label fw-semibold mb-0" id="foodsLabel">Foods It Excludes *</span>';
    $html .= '<span class="fw-semibold" data-diet-category-line aria-live="polite">' . esc_html(diet_total_text(count($tickedIds), count($foods))) . '</span>';
    $html .= '</div>';
    $html .= '<div class="form-text mb-2">Tick each food this diet excludes. Filter by Category, Foods, or Show.</div>';

    // The message for the ticks sits above the table, so it shows on the first screen: it has the look of every field message, & the table gets the red edge.
    if ($error !== "") {
        $html .= '<div id="foodsError" class="invalid-feedback d-block mb-2" role="alert">&#9888; ' . esc_html($error) . '</div>';
    }
    $html .= '<div class="table-scroll diet-foods-scroll' . ($error !== "" ? ' is-invalid' : '') . '">';
    $html .= '<table class="table align-middle diet-foods" aria-labelledby="foodsLabel"' . ($error !== "" ? ' aria-describedby="foodsError"' : '') . '>';
    $html .= diet_foods_header($counts, $foodsByName);
    $html .= '<tbody>' . diet_food_rows($foods, $tickedIds) . diet_no_food_row() . '</tbody>';
    $html .= '</table></div>';
    return $html . '</div>';
}

// On call with the counts by category & every food by name, builds the table's header: Returns each column's title above its filter (the Category menu with a choice for each category, the Foods menu of Search Recipes without Any & Every, & the Show menu). No filter is sent with the diet.
function diet_foods_header($counts, $foodsByName)
{
    $categories = '<option value="">Category: All</option>';   // "All" comes first, then each category A to Z, worded as on Foods.
    ksort($counts);
    foreach (array_keys($counts) as $category) {
        $categories .= '<option value="' . esc_html($category) . '">' . esc_html("Category: " . $category) . '</option>';
    }

    $html = '<thead><tr class="align-top">';
    $html .= '<th scope="col" class="diet-category-column"><label class="form-label d-block" for="dietCategory">Category</label>';
    $html .= '<select class="form-select" id="dietCategory" data-diet-category>' . $categories . '</select></th>';
    $html .= '<th scope="col"><span class="form-label d-block">Food</span>';

    // The Foods menu's In & Out boxes belong to the empty form "dietFoodsFilter", so they are never sent with the diet.
    $html .= foods_filter_menu(["food_in" => [], "food_out" => [], "food_mode" => "any"], $foodsByName, "dietFoodsFilter", "dietFoods", false, false) . '</th>';
    $html .= '<th scope="col" class="diet-tick-column"><label class="form-label d-block" for="dietShow">Excludes</label>';
    $html .= '<select class="form-select" id="dietShow" data-diet-show>';
    $html .= '<option value="all">Show: All</option><option value="checked">Show: Checked</option><option value="unchecked">Show: Unchecked</option>';
    $html .= '</select></th>';
    return $html . '</tr></thead>';
}

// On call with the foods & the ids ticked, builds the table's rows: Returns a row for each food with its category, its name, & its tick (a box named foods[] with the food's id as its value).
function diet_food_rows($foods, $tickedIds)
{
    $html = "";
    foreach ($foods as $food) {
        $checked = in_array((int) $food["id"], $tickedIds, true) ? " checked" : "";   // Marks a food the diet excludes.
        $html .= '<tr data-diet-row data-category="' . esc_html($food["category"]) . '">';
        $html .= '<td class="diet-category-column">' . esc_html($food["category"]) . '</td>';
        $boxId = "foodTick" . $food["id"];   // Links the food's name & the box's label to the box.
        $html .= '<th scope="row" class="fw-semibold"><label for="' . esc_html($boxId) . '">' . esc_html($food["name"]) . '</label></th>';
        $html .= '<td class="diet-tick-column"><label class="diet-tick-hit"><input type="checkbox" class="form-check-input" id="' . esc_html($boxId) . '" name="foods[]" value="' . esc_html($food["id"]) . '"' . $checked . ' aria-label="Excludes ' . esc_html($food["name"]) . '"></label></td>';
        $html .= '</tr>';
    }
    return $html;
}

// On call, builds the row that says no food matches the filters: Returns a row that stays hidden until the filters hide every food.
function diet_no_food_row()
{
    return '<tr data-diet-empty hidden><td colspan="3" class="diet-empty">No food found.</td></tr>';
}
