<?php
/* ========== Food filter: the Excluded By filter of the Foods list, read from the address, put into the query, & shown as a menu ========== */

require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every printed value safe.

// The filter is a list of diets & a mode: Any Diet lists the foods that any ticked diet excludes, Every Diet the foods that every ticked diet excludes. No Diets alone lists the foods that no diet excludes.

const FOOD_NO_FILTER = ["mode" => "any", "ids" => [], "none" => false];   // The filter of a list with nothing set: every food.

/* ========== The filter read ========== */

// On call with the address's values ($_GET) & the diets read by read_diets(), reads the filter: Returns the mode ("any" or "every"), the ids of the diets ticked (whole numbers of existing diets, no repeats, from the lowest), & whether No Diets is ticked. Anything odd is read as not sent.
function read_food_filter($sent, $diets)
{
    $mode = ($sent["mode"] ?? "") === "every" ? "every" : "any";                // Any other text, or a list, reads as Any Diet.
    $known = array_map("intval", array_column($diets, "id"));                   // The ids of the diets that exist.
    $ids = [];                                                                  // The ticked diets read so far.
    $values = is_array($sent["excl"] ?? null) ? $sent["excl"] : [];             // A text sent as the list reads as no diet.

    foreach ($values as $value) {
        if (is_string($value) && ctype_digit($value) && in_array((int) $value, $known, true)) {
            $ids[] = (int) $value;   // Only a whole number that is a diet's id is kept.
        }
    }
    $ids = array_values(array_unique($ids));
    sort($ids);

    // No Diets counts only alone: a ticked diet wins over it.
    $none = ($sent["excl_none"] ?? "") === "1" && $ids === [];
    return ["mode" => $mode, "ids" => $ids, "none" => $none];
}

// On call with a filter, builds its part of an address: Returns the values the address carries (the mode only for Every Diet), or an empty list for a filter with nothing set.
function food_filter_query_parts($filter)
{
    $parts = [];   // The values the address carries.

    if ($filter["ids"] !== []) {
        if ($filter["mode"] === "every") {
            $parts["mode"] = "every";
        }
        $parts["excl"] = $filter["ids"];
    } elseif ($filter["none"]) {
        $parts["excl_none"] = "1";
    }
    return $parts;
}

/* ========== The filter in the query ========== */

// On call with a filter, builds the part of the list's WHERE that applies it: Returns the SQL (empty for no filter, else starting with AND), the types of its placeholders, & their values. The SQL holds only fixed text & question marks.
function food_filter_sql($filter)
{
    $ids = $filter["ids"];   // The ticked diets' ids.

    if ($ids === []) {
        $sql = $filter["none"] ? " AND NOT EXISTS (SELECT 1 FROM foods_diets AS any_row WHERE any_row.food_id = foods.id)" : "";
        return ["sql" => $sql, "types" => "", "values" => []];
    }

    $marks = implode(", ", array_fill(0, count($ids), "?"));   // One question mark for each ticked diet.
    $picked = "FROM foods_diets AS picked WHERE picked.food_id = foods.id AND picked.diet_id IN (" . $marks . ")";   // The ticked diets that exclude the food.

    if ($filter["mode"] === "every") {
        return ["sql" => " AND (SELECT COUNT(DISTINCT picked.diet_id) " . $picked . ") = ?", "types" => str_repeat("i", count($ids) + 1), "values" => array_merge($ids, [count($ids)])];
    }
    return ["sql" => " AND EXISTS (SELECT 1 " . $picked . ")", "types" => str_repeat("i", count($ids)), "values" => $ids];
}

/* ========== The filter shown ========== */

// On call with a filter & the diets read by read_diets(), words the closed field: Returns "All" for no filter, "No Diets", or the ticked names joined with "or" (Any Diet) or "and" (Every Diet).
function food_filter_label($filter, $diets)
{
    if ($filter["none"]) {
        return "No Diets";
    }
    $names = [];   // The names of the ticked diets, in the menu's order.
    foreach ($diets as $diet) {
        if (in_array((int) $diet["id"], $filter["ids"], true)) {
            $names[] = $diet["name"];
        }
    }
    return $names === [] ? "All" : implode($filter["mode"] === "every" ? " and " : " or ", $names);
}

// On call with a filter, the diets read by read_diets(), & the search text, builds the filter form of the Foods list: Returns a GET form with the search, the Excluded By menu (Any Diet or Every Diet, Show Checked & Unchecked, No Diets, & a box for each diet), Apply, & Clear.
function food_filter_form($filter, $diets, $search)
{
    $html = '<form method="GET" action="foods.php" class="mb-3" id="foodsFilters">';
    $html .= form_field("Search Foods", "search", "text", $search, 'maxlength="' . FOOD_NAME_MAX_LENGTH . '"', "", "");
    $html .= '<div class="mb-3"><span class="form-label d-block">Excluded By</span>';
    $html .= '<div class="dropdown">';
    $html .= '<button class="btn btn-outline-secondary dropdown-toggle w-100 text-start" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">Excluded By: ' . esc_html(food_filter_label($filter, $diets)) . '</button>';
    $html .= '<div class="dropdown-menu p-3 w-100" data-excluded-menu>' . food_filter_mode_buttons($filter) . food_filter_show_buttons() . food_filter_diet_boxes($filter, $diets) . '</div>';
    $html .= '</div></div>';
    $html .= '<button type="submit" class="btn btn-primary">Apply</button> ';
    $html .= '<a href="foods.php" class="btn btn-outline-secondary">Clear</a>';
    return $html . '</form>';
}

// On call with a filter, builds the Any Diet & Every Diet buttons: Returns a button group of 2 radio buttons, the mode of the filter chosen.
function food_filter_mode_buttons($filter)
{
    $anyChecked = $filter["mode"] === "any" ? " checked" : "";       // Marks Any Diet as the chosen mode.
    $everyChecked = $filter["mode"] === "every" ? " checked" : "";   // Marks Every Diet as the chosen mode.

    $html = '<div class="btn-group w-100 mb-3" role="group" aria-label="Match any diet or every diet">';
    $html .= '<input type="radio" class="btn-check" name="mode" id="modeAny" value="any"' . $anyChecked . '><label class="btn btn-outline-secondary" for="modeAny">Any Diet</label>';
    $html .= '<input type="radio" class="btn-check" name="mode" id="modeEvery" value="every"' . $everyChecked . '><label class="btn btn-outline-secondary" for="modeEvery">Every Diet</label>';
    return $html . '</div>';
}

// Builds the Show buttons: Returns the row with the Checked & Unchecked toggle buttons, both on, which the script uses to show or hide the diets of the menu. They are not sent with the form.
function food_filter_show_buttons()
{
    $html = '<div class="d-flex align-items-center gap-2 mb-3"><span class="fw-semibold">Show:</span>';
    $html .= '<input type="checkbox" class="btn-check" id="showChecked" data-show="checked" checked autocomplete="off"><label class="btn btn-outline-secondary btn-sm" for="showChecked">Checked</label>';
    $html .= '<input type="checkbox" class="btn-check" id="showUnchecked" data-show="unchecked" checked autocomplete="off"><label class="btn btn-outline-secondary btn-sm" for="showUnchecked">Unchecked</label>';
    return $html . '</div>';
}

// On call with a filter & the diets read by read_diets(), builds the boxes of the menu: Returns No Diets & a box for each diet (name "excl[]", the ticked ones checked), in a list that scrolls.
function food_filter_diet_boxes($filter, $diets)
{
    $noneChecked = $filter["none"] ? " checked" : "";   // Marks No Diets as ticked.
    $html = '<div class="form-check mb-2"><input type="checkbox" class="form-check-input" id="exclNone" name="excl_none" value="1" data-excl-none' . $noneChecked . '>';
    $html .= '<label for="exclNone" class="form-check-label">No Diets</label></div>';
    $html .= '<div class="excluded-menu-list">';
    foreach ($diets as $diet) {
        $boxId = "excl" . $diet["id"];                                                          // The box's id, so its label points to it.
        $checked = in_array((int) $diet["id"], $filter["ids"], true) ? " checked" : "";   // Marks a ticked diet.
        $html .= '<div class="form-check" data-diet-row><input type="checkbox" class="form-check-input" id="' . esc_html($boxId) . '" name="excl[]" value="' . esc_html($diet["id"]) . '"' . $checked . '>';
        $html .= '<label for="' . esc_html($boxId) . '" class="form-check-label">' . esc_html($diet["name"]) . '</label></div>';
    }
    return $html . '</div>';
}
