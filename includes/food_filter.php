<?php
/* ========== Food filter: the Category & Excluded By filters of the Foods list, read from the address, put into the query, & shown in the list's header ========== */

require_once __DIR__ . "/escape.php";           // Loads esc_html(), which makes every printed value safe.
require_once __DIR__ . "/recipe_filters.php";   // Loads foods_filter_categories(), the category checklist of the Foods menu.
require_once __DIR__ . "/name_menu.php";        // Loads name_menu_field(), the Food Name filter with its menu of names.

// The filter is a list of categories & a list of diets with a mode: the ticked categories list only their foods (no category ticked lists no food), Any Diet lists the foods that any ticked diet excludes, Every Diet the foods that every ticked diet excludes. No Diets alone lists the foods that no diet excludes.

const FOOD_NO_FILTER = ["categories" => [], "no_category" => false, "mode" => "any", "ids" => [], "none" => false];   // The filter of a list with nothing set: every food.

/* ========== The filter read ========== */

// On call with the address's values ($_GET) & the diets read by read_diets(), reads the filter: Returns the categories ticked (some of the 14 real ones, no repeats, or an empty list for all), whether no category is ticked, the mode ("any" or "every"), the ids of the diets ticked (whole numbers of existing diets, no repeats, from the lowest), & whether No Diets is ticked. Anything odd is read as not sent.
function read_food_filter($sent, $diets)
{
    $sentCategories = is_array($sent["category"] ?? null) ? $sent["category"] : [];   // A text sent as the list reads as every category.
    $categories = [];                                                                  // The ticked categories read so far.
    foreach (FOOD_CATEGORIES as $name) {
        if (in_array($name, $sentCategories, true)) {
            $categories[] = $name;   // Only a real category is kept, whatever else is sent.
        }
    }
    $categories = count($categories) === count(FOOD_CATEGORIES) ? [] : $categories;   // Every category ticked is the same as no category filter.
    $noCategory = ($sent["category_none"] ?? "") === "1" && $categories === [];       // No category ticked counts only alone: a ticked category wins over it.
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
    return ["categories" => $categories, "no_category" => $noCategory, "mode" => $mode, "ids" => $ids, "none" => $none];
}

// On call with a filter, builds its part of an address: Returns the values the address carries (the ticked categories, or category_none when none is ticked, the mode only for Every Diet), or an empty list for a filter with nothing set.
function food_filter_query_parts($filter)
{
    $parts = [];   // The values the address carries.

    if ($filter["categories"] !== []) {
        $parts["category"] = $filter["categories"];
    } elseif ($filter["no_category"]) {
        $parts["category_none"] = "1";
    }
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
    $part = food_excluded_sql($filter);   // The Excluded By part.

    if ($filter["no_category"]) {
        return ["sql" => " AND 1 = 0" . $part["sql"], "types" => $part["types"], "values" => $part["values"]];   // No category ticked: no food.
    }
    if ($filter["categories"] === []) {
        return $part;
    }
    $marks = implode(", ", array_fill(0, count($filter["categories"]), "?"));   // One question mark for each ticked category.
    return ["sql" => " AND foods.category IN (" . $marks . ")" . $part["sql"], "types" => str_repeat("s", count($filter["categories"])) . $part["types"], "values" => array_merge($filter["categories"], $part["values"])];
}

// On call with a filter, builds the Excluded By part of the list's WHERE: Returns the SQL (empty for no diet ticked & no No Diets), the types of its placeholders, & their values.
function food_excluded_sql($filter)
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

// On call with a filter & the diets read by read_diets(), words the closed field: Returns "Excluded By: All" for no filter, "No Diets", or the ticked names joined with "or" (Any Diet) or "and" (Every Diet).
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
    return $names === [] ? "Excluded By: All" : implode($filter["mode"] === "every" ? " and " : " or ", $names);
}

// On call with the filter, the diets, the search text, the form id, the food names, & every food (for the category counts), returns the HTML of each header filter, all sent with that form.
/**
 * @param list<string> $names
 * @param list<array<string, mixed>> $allFoods
 */
function food_filter_header($filter, $diets, $search, $formId, array $names, array $allFoods)
{
    $searchBox = name_menu_field("search", "Food", $search, $formId, $names);
    return ["", $searchBox, food_category_filter($filter, $formId, "wide", $allFoods), food_filter_menu($filter, $diets, $formId, "wide"), ""];
}

// On call with a filter, words the closed Category field: Returns "Category: All" for no filter, "No Categories", or the ticked categories A to Z, joined with commas.
/** @param array{categories: list<string>, no_category: bool} $filter */
function food_category_label($filter): string
{
    if ($filter["no_category"]) {
        return "No Categories";
    }
    $names = $filter["categories"];   // The ticked categories.
    sort($names);                     // A to Z, as the boxes are.
    return $names === [] ? "Category: All" : implode(", ", $names);
}

// On call with a filter, the id of the filter form, a text that starts each box's id, & every food, builds the Category filter: Returns a field that opens the same checklist as the Foods menu of Search Recipes (an All box, then each category A to Z with its number of foods), sent with the filter form, & stays open while ticking.
/**
 * @param array{categories: list<string>, no_category: bool} $filter
 * @param list<array<string, mixed>> $allFoods
 */
function food_category_filter($filter, $formId, string $idStart, array $allFoods)
{
    $label = food_category_label($filter);   // The closed field's words, which the script writes again after each tick.
    $html = '<div class="dropdown" data-category-dropdown>';
    $html .= '<button class="form-select text-start text-truncate" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" data-bs-popper-config="{&quot;strategy&quot;:&quot;fixed&quot;}" aria-expanded="false" aria-label="Filter by category" title="' . esc_html($label) . '" data-category-label>' . esc_html($label) . '</button>';
    $html .= '<div class="dropdown-menu p-3 fw-normal">' . foods_filter_categories($allFoods, $idStart, ["form" => $formId, "categories" => $filter["categories"], "none" => $filter["no_category"]]) . '</div>';
    return $html . '</div>';
}

// On call with a filter, the diets read by read_diets(), the id of the filter form, & a text that starts each box's id, builds the Excluded By menu: Returns a field that opens the menu (Any Diet or Every Diet, Show Checked & Unchecked, a search that is not sent, No Diets, & a box for each diet), which stays open while ticking.
function food_filter_menu($filter, $diets, $formId, $idStart)
{
    $html = '<div class="dropdown" data-excluded-dropdown>';
    $html .= '<button class="form-select text-start text-truncate" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" data-bs-popper-config="{&quot;strategy&quot;:&quot;fixed&quot;}" aria-expanded="false">' . esc_html(food_filter_label($filter, $diets)) . '</button>';
    $html .= '<div class="dropdown-menu p-3 fw-normal" data-excluded-menu>' . food_filter_mode_buttons($filter, $formId, $idStart) . food_filter_show_buttons($idStart) . '<input type="search" class="form-control form-control-sm mb-2" placeholder="Search Diets" aria-label="Search Diets" data-menu-search>' . food_filter_diet_boxes($filter, $diets, $formId, $idStart) . '</div>';
    return $html . '</div>';
}

// On call with a filter, the id of the filter form, & a text that starts each button's id, builds the Any Diet & Every Diet buttons: Returns a button group of 2 radio buttons, the mode of the filter chosen.
function food_filter_mode_buttons($filter, $formId, $idStart)
{
    $anyChecked = $filter["mode"] === "any" ? " checked" : "";       // Marks Any Diet as the chosen mode.
    $everyChecked = $filter["mode"] === "every" ? " checked" : "";   // Marks Every Diet as the chosen mode.
    $form = ' form="' . esc_html($formId) . '"';                      // Sends the button with the filter form.

    $html = '<div class="btn-group w-100 mb-3" role="group" aria-label="Match any diet or every diet">';
    $html .= '<input type="radio" class="btn-check" name="mode" id="' . esc_html($idStart) . 'ModeAny" value="any"' . $anyChecked . $form . '><label class="btn btn-outline-secondary" for="' . esc_html($idStart) . 'ModeAny">Any Diet</label>';
    $html .= '<input type="radio" class="btn-check" name="mode" id="' . esc_html($idStart) . 'ModeEvery" value="every"' . $everyChecked . $form . '><label class="btn btn-outline-secondary" for="' . esc_html($idStart) . 'ModeEvery">Every Diet</label>';
    return $html . '</div>';
}

// On call with a text that starts each button's id, builds the Show buttons: Returns the row with the Checked & Unchecked toggle buttons, both on, which the script uses to show or hide the diets of the menu. They are not sent with the form.
function food_filter_show_buttons($idStart)
{
    $html = '<div class="d-flex align-items-center gap-2 mb-3"><span class="fw-semibold">Show:</span>';
    $html .= '<input type="checkbox" class="btn-check" id="' . esc_html($idStart) . 'ShowChecked" data-show="checked" checked autocomplete="off"><label class="btn btn-outline-secondary btn-sm" for="' . esc_html($idStart) . 'ShowChecked">Checked</label>';
    $html .= '<input type="checkbox" class="btn-check" id="' . esc_html($idStart) . 'ShowUnchecked" data-show="unchecked" checked autocomplete="off"><label class="btn btn-outline-secondary btn-sm" for="' . esc_html($idStart) . 'ShowUnchecked">Unchecked</label>';
    return $html . '</div>';
}

// On call with a filter, the diets read by read_diets(), the id of the filter form, & a text that starts each box's id, builds the boxes of the menu: Returns No Diets & a box for each diet (name "excl[]", the ticked ones checked), in a list that scrolls.
function food_filter_diet_boxes($filter, $diets, $formId, $idStart)
{
    $noneChecked = $filter["none"] ? " checked" : "";   // Marks No Diets as ticked.
    $form = ' form="' . esc_html($formId) . '"';         // Sends the box with the filter form.
    $html = '<div class="form-check mb-2"><input type="checkbox" class="form-check-input" id="' . esc_html($idStart) . 'ExclNone" name="excl_none" value="1" data-excl-none' . $noneChecked . $form . '>';
    $html .= '<label for="' . esc_html($idStart) . 'ExclNone" class="form-check-label">No Diets</label></div>';
    $html .= '<div class="excluded-menu-list">';
    foreach ($diets as $diet) {
        $boxId = $idStart . "Excl" . $diet["id"];                                       // The box's id, so its label points to it.
        $checked = in_array((int) $diet["id"], $filter["ids"], true) ? " checked" : "";   // Marks a ticked diet.
        $html .= '<div class="form-check text-nowrap" data-diet-row><input type="checkbox" class="form-check-input" id="' . esc_html($boxId) . '" name="excl[]" value="' . esc_html($diet["id"]) . '"' . $checked . $form . '>';
        $html .= '<label for="' . esc_html($boxId) . '" class="form-check-label">' . esc_html($diet["name"]) . '</label></div>';
    }
    return $html . '</div>';
}
