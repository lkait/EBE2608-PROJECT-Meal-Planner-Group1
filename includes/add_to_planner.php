<?php
/* ========== Add To Planner: the form of the recipe page ========== */

require_once __DIR__ . "/escape.php";        // Loads esc_html(), which makes every value safe to print.
require_once __DIR__ . "/form_field.php";    // Builds one form row: label, field, & message.
require_once __DIR__ . "/meal_checks.php";   // Loads add_days(), used to find the next free slot.
require_once __DIR__ . "/meal_read.php";     // Loads read_next_free_slot().

// On call with a connection, the recipe's row (id, servings), & the logged-in account (id), builds the Add To Planner form.
// Returns it as HTML: a date, a meal time, & servings (the recipe's own filled in), starting on the user's next free slot.
// The form posts to the Meal page (meal.php), which checks everything again, plans the recipe in the slot, & lets it join a meal the slot has already.
function add_to_planner_form($connect, $recipe, $account)
{
    date_default_timezone_set("Europe/Vienna");   // Makes "today" the day in Austria, whatever the server's clock zone is.
    $slot = read_next_free_slot($connect, (int) $account["id"], date("Y-m-d"), (int) date("G"));   // The next slot with no meal.
    $recipeId = (int) $recipe["id"];

    $html = '<h2 class="h4">Add To Planner</h2>';
    $html .= '<form method="POST" action="meal.php">';
    $html .= '<input type="hidden" name="picked[]" value="' . esc_html($recipeId) . '">';   // The recipe, already picked on the Meal page.
    $html .= '<div class="row">';
    $html .= '<div class="col-md-4">' . form_field("Date *", "date", "date", $slot["date"], "required", "", "") . '</div>';
    $html .= '<div class="col-md-4">' . form_field("Meal Time *", "meal_time", "select", $slot["time"], "required", "", "", ["Breakfast" => "Breakfast", "Lunch" => "Lunch", "Dinner" => "Dinner"]) . '</div>';
    $html .= '<div class="col-md-4">' . form_field("Servings *", "servings_" . $recipeId, "number", $recipe["servings"], 'required min="1" max="255"', "Please adjust the serving size for your meal.", "") . '</div>';
    $html .= '</div>';
    $html .= '<button type="submit" name="do" value="save" class="btn btn-primary">Add To Planner</button>';
    $html .= '</form>';

    return $html;
}
