<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every typed filter value safe to print.

/* ========== Reading the filters from the address ========== */

// On every Meal Plans load, reads one typed filter text: returns the text without spaces at both ends, cut to 100 characters, or an empty text when the value is not plain text (like ?user_name[]=1).
function read_filter_text($value)
{
    if (!is_string($value)) {
        return "";
    }

    return mb_substr(trim($value), 0, 100);
}

// On every Meal Plans load, checks one typed date: returns the date as "2026-12-14" when it is a real day, or null for anything else.
function read_filter_date($value)
{
    // A date from the date field always has the shape year-month-day.
    if (!is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) !== 1) {
        return null;
    }

    // Refuses days that do not exist, like 2026-02-31.
    if (!checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
        return null;
    }

    return $value;
}

// On every Meal Plans load, finds the Monday of a date's week: returns that Monday as "2026-12-07". A Sunday belongs to the week that ends on it.
function find_week_monday($date)
{
    return date("Y-m-d", strtotime("monday this week", strtotime($date)));
}

// On every Meal Plans load, moves a date by whole days (a negative number goes back): returns the new date as "2026-12-14".
function move_days($date, $days)
{
    return date("Y-m-d", strtotime($date . " " . $days . " days"));
}

// On every Meal Plans load, turns the address (GET) into the filters the page and the query use: returns an array with the typed values and the week's first and last day.
function read_meal_plan_filters($get)
{
    $today = date("Y-m-d");   // Today's date, which picks the default week.

    $filters = [];
    $filters["user_name"] = read_filter_text($get["user_name"] ?? "");       // Part of "First Last", or empty for every user.
    $filters["recipe_name"] = read_filter_text($get["recipe_name"] ?? "");   // Part of the recipe's title, or empty for every recipe.

    // The meal time: only the 3 real values count, anything else means every meal time.
    $mealTime = $get["meal_time"] ?? "";
    $filters["meal_time"] = in_array($mealTime, ["Breakfast", "Lunch", "Dinner"], true) ? $mealTime : "";

    // The week from the address (?week=2026-12-07): any real date picks its week, and no or a wrong date shows the current week.
    $weekDate = read_filter_date($get["week"] ?? "") ?? $today;
    $filters["week_start"] = find_week_monday($weekDate);          // The Monday of the week.
    $filters["week_end"] = move_days($filters["week_start"], 6);   // The Sunday of the week.

    return $filters;
}

// On every Meal Plans load, builds the address of the page for one week: returns "meal_plans.php?week=...", with the typed filters kept when $keepFilters is true.
function meal_plan_link($filters, $monday, $keepFilters)
{
    $query = ["week" => $monday];
    if ($keepFilters) {
        // Only the filters that hold a value go into the address.
        foreach (["user_name", "recipe_name", "meal_time"] as $name) {
            if ($filters[$name] !== "") {
                $query[$name] = $filters[$name];
            }
        }
    }

    return "meal_plans.php?" . http_build_query($query);
}

/* ========== The filter fields, printed on the desktop table and on the phone ========== */

// On the Meal Plans page, prints the Meal Time filter: a choice list, with the chosen value marked. $id makes the field id different on the table and on the phone.
function show_meal_time_field($filters, $id)
{
    $choices = ["" => "Any Meal Time", "Breakfast" => "Breakfast", "Lunch" => "Lunch", "Dinner" => "Dinner"];   // Value => label.

    echo '<select class="form-select filter-menu-wide" id="' . esc_html($id) . '_time" name="meal_time" aria-label="Meal Time">';
    foreach ($choices as $value => $label) {
        // The saved choice gets the word "selected".
        if ($value === $filters["meal_time"]) {
            echo '<option value="' . esc_html($value) . '" selected>' . esc_html($label) . '</option>';
        } else {
            echo '<option value="' . esc_html($value) . '">' . esc_html($label) . '</option>';
        }
    }
    echo '</select>';
}
