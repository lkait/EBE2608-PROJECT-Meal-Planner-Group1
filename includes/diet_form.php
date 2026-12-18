<?php
/* ========== Diet form: the foods table of Add & Edit Diet, with its Foods menu, its Category select, its Show filter, & its counts ========== */

require_once __DIR__ . "/escape.php";      // Loads esc_html(), which makes every printed value safe.
require_once __DIR__ . "/diet_read.php";        // Counts the foods by category.
require_once __DIR__ . "/recipe_filters.php";   // Loads foods_filter_menu(), the Foods menu of Search Recipes.
require_once __DIR__ . "/table.php";            // Builds the shaded box of an admin table, with its header & its end.

/* ========== The counts ========== */

// On call with the number of foods ticked & the number of foods, returns the total's words: "Excludes 74 of 631 foods".
function diet_total_text($ticked, $total)
{
    return "Excludes " . $ticked . " of " . $total . ($total === 1 ? " food" : " foods");   // The noun is in the singular for 1 food.
}

/* ========== The foods field ========== */

// On call with the foods read by read_diet_foods(), the same foods by name for the Foods menu, the ids ticked, & the message for the ticks (or an empty text), builds the field "Foods It Excludes": Returns the title, the message, & the shaded box with the hint, the total, the filters in the table's header, & a tick for each food.
function diet_foods_field($foods, $foodsByName, $tickedIds, $error)
{
    $counts = count_diet_categories($foods, $tickedIds);   // The foods & the ticked foods of each category.

    $categories = '<option value="">Category: All</option>';   // "All" comes first, then each category A to Z, worded as on Foods.
    ksort($counts);
    foreach (array_keys($counts) as $category) {
        $categories .= '<option value="' . esc_html($category) . '">' . esc_html("Category: " . $category) . '</option>';
    }

    // The filters of the header, by column: the Foods menu of Search Recipes without Any & Every, the Category menu, & the Show menu. No filter is sent with the diet.
    $filters = [
        foods_filter_menu(["food_in" => [], "food_out" => [], "food_mode" => "any"], $foodsByName, "dietFoodsFilter", "dietFoods", false, false),
        '<select class="form-select" id="dietCategory" aria-label="Filter by category" data-diet-category>' . $categories . '</select>',
        '<select class="form-select" id="dietShow" aria-label="Show the ticked foods, the foods not ticked, or all" data-diet-show><option value="all">Show: All</option><option value="checked">Show: Checked</option><option value="unchecked">Show: Unchecked</option></select>',
    ];
    $hint = "Tick each food this diet excludes. Filter by Foods, Category, or Show.";

    $html = '<div class="mb-3">';
    $html .= '<span class="form-label fw-semibold d-block">Foods It Excludes *</span>';
    $html .= '<div class="form-text mb-2 d-lg-none">' . esc_html($hint) . '</div>';   // The phone's hint, since the box shows its hint from 992 px up only.

    // The message for the ticks sits above the box, so it shows on the first screen: it has the look of every field message, & the box gets the red edge.
    if ($error !== "") {
        $html .= '<div class="invalid-feedback d-block mb-2" role="alert">&#9888; ' . esc_html($error) . '</div>';
    }

    // The box keeps a fixed height inside the form, so the Save line stays under the table.
    $html .= admin_table_start($hint, diet_total_text(count($tickedIds), count($foods)), ["Food", "Category", "Excludes"], $filters, ["class" => "diet-foods" . ($error !== "" ? " is-invalid" : ""), "fillWindow" => false]);
    $html .= diet_food_rows($foods, $tickedIds) . diet_no_food_row();
    $html .= admin_table_end();
    return $html . '</div>';
}

// On call with the foods & the ids ticked, builds the table's rows: Returns a row for each food with its name, its category, & its tick (a box named foods[] with the food's id as its value).
function diet_food_rows($foods, $tickedIds)
{
    $html = "";
    foreach ($foods as $food) {
        $checked = in_array((int) $food["id"], $tickedIds, true) ? " checked" : "";   // Marks a food the diet excludes.
        $html .= '<tr data-diet-row data-category="' . esc_html($food["category"]) . '">';
        $boxId = "foodTick" . $food["id"];   // Links the food's name & the box's label to the box.
        $html .= '<td data-label="Food" class="fw-bold"><label for="' . esc_html($boxId) . '">' . esc_html($food["name"]) . '</label></td>';
        $html .= '<td data-label="Category">' . esc_html($food["category"]) . '</td>';
        $html .= '<td data-label="Excludes" class="diet-tick-column"><label class="diet-tick-hit"><input type="checkbox" class="form-check-input" id="' . esc_html($boxId) . '" name="foods[]" value="' . esc_html($food["id"]) . '"' . $checked . ' aria-label="Excludes ' . esc_html($food["name"]) . '"></label></td>';
        $html .= '</tr>';
    }
    return $html;
}

// On call, builds the row that says no food matches the filters: Returns a row that stays hidden until the filters hide every food.
function diet_no_food_row()
{
    return '<tr data-diet-empty hidden><td colspan="3">No food found.</td></tr>';
}
