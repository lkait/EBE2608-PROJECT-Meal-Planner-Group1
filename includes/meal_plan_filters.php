<?php
require_once __DIR__ . "/escape.php";        // Loads esc_html(), which makes every typed filter value safe to print.
require_once __DIR__ . "/date_filter.php";   // Loads the Date filter: reading it from the address & its first & last day.
require_once __DIR__ . "/meal_checks.php";   // Loads read_servings(), which checks the Servings filter.
require_once __DIR__ . "/user_checks.php";   // Loads read_filter_text(), which reads one typed filter text.

/* ========== Reading the filters from the address ========== */

// On every Meal Plans load, turns the address (GET) into the filters the page and the query use: returns an array with the typed values and the Date filter.
function read_meal_plan_filters($get)
{
    $today = date("Y-m-d");   // Today's date, which the Date filter starts from.

    $filters = [];
    $filters["user_name"] = read_filter_text($get["user_name"] ?? "");       // Part of "First Last", or empty for every user.
    $filters["recipe_name"] = read_filter_text($get["recipe_name"] ?? "");   // Part of the recipe's title, or empty for every recipe.

    // The meal time: only the 3 real values count, anything else means every meal time.
    $mealTime = $get["meal_time"] ?? "";
    $filters["meal_time"] = in_array($mealTime, MEAL_TIMES, true) ? $mealTime : "";

    $filters["serves"] = read_serves_filter($get["serves"] ?? "");   // A whole number 1 to 255, or 0 for every servings.

    // The Date filter from the address: it starts on "From" today, as no or a wrong date gives the start filter.
    $filters["date"] = read_date_filter($get, ["mode" => "from", "date" => $today, "date_to" => ""]);

    return $filters;
}

/* ========== The filter fields, printed on the desktop table and on the phone ========== */

// On the Meal Plans page & the Recipe page, builds the Meal Time filter: returns a choice list as HTML, with the chosen value marked. $id makes the field id different on the table and on the phone.
/** @param array<string, mixed> $filters */
function meal_time_field(array $filters, string $id, string $formId = "", string $allLabel = "Any Meal Time"): string
{
    $choices = ["" => $allLabel] + array_combine(MEAL_TIMES, MEAL_TIMES);   // Value => label: the "all" choice, then each meal time as its own label.

    $html = '<select class="form-select filter-menu-wide" id="' . esc_html($id) . '_time" name="meal_time" aria-label="Meal Time"' . ($formId === "" ? "" : ' form="' . esc_html($formId) . '"') . '>';
    foreach ($choices as $value => $label) {
        // The saved choice gets the word "selected".
        if ($value === $filters["meal_time"]) {
            $html .= '<option value="' . esc_html($value) . '" selected>' . esc_html($label) . '</option>';
        } else {
            $html .= '<option value="' . esc_html($value) . '">' . esc_html($label) . '</option>';
        }
    }
    return $html . '</select>';
}

// On call with a value sent as the Servings filter, checks it: returns a whole number from 1 to 255, or 0 for every servings, which is also what anything else means (no warning).
function read_serves_filter(mixed $sent): int
{
    return read_servings($sent) ?? 0;
}

// On call with the Servings filter (0 for none), the id of its form, & the field's id, builds the Servings filter of a table's header: a number field, "Any" while empty, sent with that form.
function serves_filter_field(int $value, string $formId, string $id): string
{
    return '<input type="text" inputmode="numeric" class="form-control" id="' . esc_html($id) . '" name="serves" form="' . esc_html($formId) . '" maxlength="3" placeholder="Any" value="' . ($value === 0 ? "" : esc_html($value)) . '" aria-label="Filter by servings">';
}
