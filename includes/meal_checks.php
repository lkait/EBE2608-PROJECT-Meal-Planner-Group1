<?php
/* ========== Meal checks: the dates, the meal time, the servings, & the picked recipes ========== */

require_once __DIR__ . "/recipe_checks.php";   // Loads SERVINGS_MIN & SERVINGS_MAX, the servings limits every form uses.

const MEAL_TIMES = ["Breakfast", "Lunch", "Dinner"];   // The 3 meal times the meals table allows, in the order of a day: the rows of a week's grid & the choices of every Meal Time menu.

// On call with a value sent in the address or a form, checks it as a date: Returns the date as "2026-12-10", or null when it is no text, no "year-month-day" shape, not a real day (like 2026-02-30), or a year before 2000 or after 2100.
function read_date($sent)
{
    if (!is_string($sent) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $sent) !== 1) {
        return null;   // Not text in the shape year-month-day.
    }
    $year = (int) substr($sent, 0, 4);
    $month = (int) substr($sent, 5, 2);
    $day = (int) substr($sent, 8, 2);

    // Only the years 2000 to 2100 are planned: a date outside them is refused like any other wrong date.
    if ($year < 2000 || $year > 2100) {
        return null;
    }

    // checkdate() says whether the day exists in that month, leap years included.
    if (!checkdate($month, $day, $year)) {
        return null;
    }
    return $sent;
}

// On call with a date, finds the Monday of its week: Returns that Monday as "2026-12-07". A Sunday belongs to the week that ends on it.
function find_monday($date)
{
    return date("Y-m-d", strtotime("monday this week", strtotime($date)));
}

// On call with a date & a number of days (negative goes back), returns the date that many days later or earlier.
function add_days($date, $days)
{
    return date("Y-m-d", strtotime($date . " " . $days . " days"));
}

// On call with a value sent for the meal time, returns it when it is Breakfast, Lunch, or Dinner, & null for anything else.
function read_meal_time($sent)
{
    if (is_string($sent) && in_array($sent, MEAL_TIMES, true)) {
        return $sent;
    }
    return null;
}

// On call with a value sent for the servings, checks it: Returns a whole number from 1 to 255, or null for anything else (empty, letters, 0, 1.5, 256). Zeros in front are accepted: "0005" is 5.
function read_servings($sent)
{
    if (!is_string($sent) || !ctype_digit($sent) || strlen($sent) > 10) {
        return null;   // Digits only, & not so long that the number overflows.
    }
    $servings = (int) $sent;   // Zeros in front are dropped: "0005" becomes 5.
    if ($servings < SERVINGS_MIN || $servings > SERVINGS_MAX) {
        return null;
    }
    return $servings;
}

// On call with the value sent as the ticked recipes, returns their ids as whole numbers, each once. Anything that is not a list of digit texts gives no ids.
function read_recipe_ids($sent)
{
    if (!is_array($sent)) {
        return [];
    }
    $ids = [];   // The ids found, filled below.
    foreach ($sent as $value) {
        if (is_string($value) && ctype_digit($value) && strlen($value) <= 10) {
            $ids[] = (int) $value;
        }
    }
    return array_values(array_unique($ids));
}

// On call with the value sent as the search word, returns it without spaces around it, or an empty text when none was sent.
function read_search_word($sent)
{
    return is_string($sent) ? trim($sent) : "";
}
