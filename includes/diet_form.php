<?php
/* ========== Diet form: the foods table of Add & Edit Diet, with its Category, Food, & Show filters & its counts ========== */

require_once __DIR__ . "/escape.php";      // Loads esc_html(), which makes every printed value safe.
require_once __DIR__ . "/diet_read.php";   // Counts the foods by category.

/* ========== The counts ========== */

// On call with the number of foods ticked & the number of foods, returns the total's words: "Excludes 74 of 631 foods".
function diet_total_text($ticked, $total)
{
    return "Excludes " . $ticked . " of " . $total . ($total === 1 ? " food" : " foods");   // The noun is in the singular for 1 food.
}

/* ========== The foods field ========== */

// On call with the foods read by read_diet_foods(), the ids ticked, & the message for the ticks (or an empty text), builds the field "Foods It Excludes": Returns the heading, the hint, the filters in the table's header, the table with a tick for each food, & the message under it.
function diet_foods_field($foods, $tickedIds, $error)
{
    $counts = count_diet_categories($foods, $tickedIds);   // The foods & the ticked foods of each category.

    $html = '<div class="mb-3">';
    $html .= '<div class="d-flex flex-column flex-sm-row justify-content-between gap-sm-2">';   // On a phone the count sits under the title, on a wider screen at the line's right end.
    $html .= '<span class="form-label fw-semibold mb-0" id="foodsLabel">Foods It Excludes *</span>';
    $html .= '<span class="fw-semibold" data-diet-category-line aria-live="polite">' . esc_html(diet_total_text(count($tickedIds), count($foods))) . '</span>';
    $html .= '</div>';
    $html .= '<div class="form-text mb-2">Tick each food this diet excludes. Filter by Category, Food, or Show.</div>';
    $html .= '<div class="table-scroll diet-foods-scroll' . ($error !== "" ? ' is-invalid' : '') . '">';
    $html .= '<table class="table align-middle diet-foods" aria-labelledby="foodsLabel">';
    $html .= diet_foods_header($counts, count($foods), count($tickedIds));
    $html .= '<tbody>' . diet_food_rows($foods, $tickedIds) . '</tbody>';
    $html .= '</table></div>';

    // The message under the table, where the tick problem is: it keeps the red look of every field message.
    if ($error !== "") {
        $html .= '<div class="text-danger small mt-1" role="alert">&#9888; ' . esc_html($error) . '</div>';
    }
    return $html . '</div>';
}

// On call with the counts by category, the number of foods, & the number ticked, builds the table's header: Returns each column's title above its filter (the Category menu with each category's count, the Food search box, & the Show menu). The filters have no name, so they are never sent.
function diet_foods_header($counts, $total, $ticked)
{
    $categories = '<option value="" data-label="All">' . esc_html("All: " . $ticked . " of " . $total) . '</option>';   // "All" comes first, then each category A to Z.
    ksort($counts);
    foreach ($counts as $category => $count) {
        $categories .= '<option value="' . esc_html($category) . '" data-label="' . esc_html($category) . '">' . esc_html($category . ": " . $count["ticked"] . " of " . $count["total"]) . '</option>';
    }

    $html = '<thead><tr class="align-top">';
    $html .= '<th scope="col" class="diet-category-column"><label class="form-label d-block" for="dietCategory">Category</label>';
    $html .= '<select class="form-select" id="dietCategory" data-diet-category>' . $categories . '</select></th>';
    $html .= '<th scope="col"><label class="form-label d-block" for="dietFood">Food</label>';
    $html .= '<input type="search" class="form-control" id="dietFood" placeholder="Food" data-diet-food autocomplete="off"></th>';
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
        $html .= '<tr data-diet-row data-category="' . esc_html($food["category"]) . '" data-name="' . esc_html(mb_strtolower($food["name"])) . '">';
        $html .= '<td class="diet-category-column">' . esc_html($food["category"]) . '</td>';
        $html .= '<th scope="row" class="fw-semibold">' . esc_html($food["name"]) . '</th>';
        $html .= '<td class="diet-tick-column"><input type="checkbox" class="form-check-input" name="foods[]" value="' . esc_html($food["id"]) . '"' . $checked . ' aria-label="Excludes ' . esc_html($food["name"]) . '"></td>';
        $html .= '</tr>';
    }
    return $html;
}
