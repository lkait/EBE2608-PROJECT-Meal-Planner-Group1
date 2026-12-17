<?php
/* ========== Plan This Recipe: the form of the recipe page ========== */

require_once __DIR__ . "/escape.php";             // Loads esc_html(), which makes every value safe to print.
require_once __DIR__ . "/form_field.php";         // Builds one form row: label, field, & message.
require_once __DIR__ . "/servings_stepper.php";   // Builds Adjust Servings, the - & + buttons around the servings field.
require_once __DIR__ . "/meal_checks.php";        // Loads MEAL_TIMES, the choices of the Meal Time menu.

// On call with the recipe's row (id, title, servings), the slot to start on (date, time, & the servings to show), the address that shows today's week without the script, & today's date as text, builds the Plan This Recipe form.
// Returns it as HTML: a date, a meal time, Adjust Servings (the recipe's own servings filled in), & the Add button, each only as wide as its text needs.
// The form posts to the Recipe page itself, which checks everything again, plans the recipe in the slot, lets it join a meal the slot has already, & refuses a meal that holds the recipe.
// A slot clicked in the calendar sends the same form with its "+ Add" button.
function add_to_planner_form($recipe, $slot, $todayLink, $todayText)
{
    $recipeId = (int) $recipe["id"];

    // The title with the Today button opposite it: the button shows today's week in the calendar again. A phone has no calendar, so no button.
    $html = '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">';
    $html .= '<h2 class="h4 mb-0">Plan This Recipe</h2>';
    $html .= '<a href="' . esc_html($todayLink) . '" class="btn btn-outline-secondary d-none d-lg-inline-flex text-nowrap" data-week-reset>Today: ' . esc_html($todayText) . '</a>';
    $html .= '</div>';
    $html .= '<form method="POST" action="details.php?id=' . esc_html(urlencode((string) $recipeId)) . '" id="addToMeal">';
    $html .= '<input type="hidden" name="action" value="add_to_meal">';   // Tells the page which send this is.
    $html .= '<div class="d-flex flex-wrap align-items-end column-gap-3 planner-fields">';                   // The fields side by side, wrapping onto a 2nd line when the column is narrow.
    $html .= '<div>' . form_field("Date *", "date", "date", $slot["date"], "required", "", "") . '</div>';
    $html .= '<div>' . form_field("Meal Time *", "meal_time", "select", $slot["time"], "required", "", "", array_combine(MEAL_TIMES, MEAL_TIMES)) . '</div>';
    $html .= '<div class="mb-3 planner-servings">' . servings_stepper($recipeId, $recipe["title"], $slot["servings"], "") . '</div>';
    $html .= '<div class="mb-3"><button type="submit" name="do" value="save" class="btn btn-primary">Add To Meal</button></div>';
    $html .= '</div>';
    $html .= '</form>';

    return $html;
}
