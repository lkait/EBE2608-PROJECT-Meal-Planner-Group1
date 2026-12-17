<?php
/* ========== Recipe cards: the Cards view of Search Recipes, its Cards & List buttons, & the labels of the filters in use ========== */

require_once __DIR__ . "/escape.php";             // Loads esc_html(), which makes every recipe value safe to print.
require_once __DIR__ . "/recipe_list_view.php";   // Loads the picture, the creator, & the chips of the recipe list, so a card shows them the same way.
require_once __DIR__ . "/recipe_filters.php";     // Loads time_filter_label(), the words of the Time filter's label.

/* ========== Settings ========== */

const CARD_FOODS_SHOWN = 5;   // How many food chips a card shows before "+ N": about 2 lines on a card.
const LABELS_SHOWN = 4;       // How many labels of the filters in use show before "+ N more".

// The 2 views of Search Recipes: the value sent by each button, its word, & its icon.
const RECIPE_VIEWS = [
    "cards" => ["word" => "Cards", "icon" => "cards.svg"],
    "list" => ["word" => "List", "icon" => "list.svg"],
];

/* ========== The chosen view ========== */

// On Search Recipes, reads the view kept in the login session: returns "cards" or "list", & "list" when none was chosen yet.
function read_recipe_view()
{
    return ($_SESSION["recipe_view"] ?? "") === "cards" ? "cards" : "list";
}

// On a press of Cards or List, keeps the chosen view in the login session: any value other than "cards" keeps the List.
function save_recipe_view($sent)
{
    $_SESSION["recipe_view"] = $sent === "cards" ? "cards" : "list";
}

/* ========== The Cards & List buttons ========== */

// On Search Recipes, builds the empty form that Cards & List send: returns a POST form to $action, the page with its filters, so the filters stay after the switch.
function recipe_view_form($action)
{
    return '<form id="recipe_view" method="post" action="' . esc_html($action) . '"></form>';
}

// On the line above the filters & on the phone's count line, builds Cards & List: returns 2 buttons, each an icon & its word, the chosen view light grey & bold, the other white & grey ($root is "../" in php/).
function recipe_view_buttons($root, $view)
{
    $html = '<div class="d-flex gap-2 flex-shrink-0" role="group" aria-label="Show the recipes as">';
    foreach (RECIPE_VIEWS as $value => $parts) {
        $chosen = $value === $view;                                                    // True for the view on screen.
        $classes = $chosen ? "btn view-button view-chosen" : "btn view-button";       // The chosen view gets its own look.
        $html .= '<button type="submit" form="recipe_view" name="view" value="' . esc_html($value) . '" class="' . $classes . '">';

        // Empty alt: the word names the button.
        $html .= '<img src="' . esc_html($root) . 'images/site/' . esc_html($parts["icon"]) . '" class="view-icon" alt=""> ' . esc_html($parts["word"]);
        $html .= '</button>';
    }
    return $html . '</div>';
}

/* ========== The labels of the filters in use ========== */

// On every label's ✕, builds the address of the page with the given filters: returns $pageUrl, followed by each filter in use as an address value.
function recipe_filter_address($pageUrl, $filters)
{
    $parts = [];   // The address values, like "time=30", filled below.

    // The typed filters, each only when a word is typed.
    foreach (["search", "creator", "serves"] as $name) {
        if ($filters[$name] !== "") {
            $parts[] = $name . "=" . urlencode($filters[$name]);
        }
    }

    // The ticked diets, as diet[]=3 (the square brackets written as %5B%5D, as a form sends them).
    foreach ($filters["diets"] as $dietId) {
        $parts[] = "diet%5B%5D=" . urlencode($dietId);
    }

    // The Time choice, only when one is chosen.
    if ($filters["time"] !== "") {
        $parts[] = "time=" . urlencode($filters["time"]);
    }

    // The included & the excluded foods.
    foreach ($filters["food_in"] as $foodId) {
        $parts[] = "food_in%5B%5D=" . urlencode($foodId);
    }
    foreach ($filters["food_out"] as $foodId) {
        $parts[] = "food_out%5B%5D=" . urlencode($foodId);
    }

    // Every Food, only when chosen: Any Food is the default. Any Diet the same way: Every Diet is the default.
    if ($filters["food_mode"] === "every") {
        $parts[] = "food_mode=every";
    }
    if ($filters["diet_mode"] === "any") {
        $parts[] = "diet_mode=any";
    }

    return count($parts) === 0 ? $pageUrl : $pageUrl . "?" . implode("&", $parts);
}

// On every label, builds one label of a filter in use: returns $mark ("✓ ", "✗ ", or "") & its words in the look of $kind ("time", "diet", "food-in", or "food-out"), & a ✕ that opens $removeAddress, the page without that filter. A $hidden label starts hidden: "+ N more" shows it.
function recipe_filter_label($words, $kind, $removeAddress, $mark, $hidden)
{
    $classes = "filter-label filter-label-" . $kind . ($hidden ? " label-extra d-none" : "");   // The extra labels get the class that hides them.
    $html = '<span class="' . esc_html($classes) . '">' . esc_html($mark . $words);
    $html .= '<a class="filter-label-remove" href="' . esc_html($removeAddress) . '" title="Remove ' . esc_html($words) . '" aria-label="Remove ' . esc_html($words) . '">&#10005;</a>';
    return $html . '</span>';
}

// In the Cards view, builds the labels of the filters in use, in the filters' order: returns Time, each ticked diet, each included food (✓), & each excluded food (✗), each with its ✕, the first 4 shown & the rest hidden behind "+ N more", or an empty text when none of these filters is in use.
// A typed Recipe Name, Creator, or Serves gets no label, since the filter's title says what it filters.
function recipe_filter_labels($pageUrl, $filters, $allDiets, $allFoods)
{
    $found = [];   // Each label in use as [words, kind, address, mark], filled below.

    // Time: its short words, like "Max 30m".
    if ($filters["time"] !== "") {
        $found[] = [time_filter_label($filters["time"]), "time", recipe_filter_address($pageUrl, array_merge($filters, ["time" => ""])), ""];
    }

    // Each ticked diet, in the diets' A to Z order.
    foreach ($allDiets as $diet) {
        $dietId = (int) $diet["id"];   // The diet's id, as a whole number like the ticked ids.
        if (in_array($dietId, $filters["diets"], true)) {
            $withoutDiet = array_values(array_diff($filters["diets"], [$dietId]));   // The other ticked diets.
            $found[] = [$diet["name"], "diet", recipe_filter_address($pageUrl, array_merge($filters, ["diets" => $withoutDiet])), ""];
        }
    }

    // Each included food with ✓, then each excluded food with ✗, in the foods' A to Z order.
    foreach (["food_in" => "✓ ", "food_out" => "✗ "] as $group => $mark) {
        foreach ($allFoods as $food) {
            $foodId = (int) $food["id"];   // The food's id, as a whole number like the set ids.
            if (in_array($foodId, $filters[$group], true)) {
                $withoutFood = array_values(array_diff($filters[$group], [$foodId]));   // The other foods of the same group.
                $kind = $group === "food_in" ? "food-in" : "food-out";                 // Green for an included food, red for an excluded one.
                $found[] = [$food["name"], $kind, recipe_filter_address($pageUrl, array_merge($filters, [$group => $withoutFood])), $mark];
            }
        }
    }

    // No label: no line under the filters.
    if (count($found) === 0) {
        return "";
    }

    // The first 4 labels show, & the others start hidden.
    $html = '<div class="filter-labels">';
    foreach ($found as $position => $label) {
        $html .= recipe_filter_label($label[0], $label[1], $label[2], $label[3], $position >= LABELS_SHOWN);
    }

    // With hidden labels, "+ N more" shows them & "Show Less" hides them again: "Show Less" starts hidden.
    $extra = count($found) - LABELS_SHOWN;   // How many labels start hidden.
    if ($extra > 0) {
        $html .= '<button type="button" class="btn btn-outline-secondary btn-sm labels-more">+ ' . $extra . ' more</button>';
        $html .= '<button type="button" class="btn btn-outline-secondary btn-sm labels-less d-none">Show Less</button>';
    }
    return $html . '</div>';
}

/* ========== The cards ========== */

// In the Cards view, builds one recipe card: returns the title linked to the recipe page, the picture, the byline, the time & servings, & up to 5 foods then "+ N".
// $recipe holds "id", "title", "servings", "minutes", "image", "first_name", "last_name", & "foods" (names, the included ones first).
function recipe_card($root, $recipe)
{
    $link = $root . "php/details.php?id=" . urlencode($recipe["id"]);   // The address of the recipe page.

    // The byline: "By Petra N.", or "Creator removed" in italics once the account is deleted.
    if ($recipe["first_name"] === null) {
        $byline = '<span class="fst-italic">' . esc_html(recipe_list_creator($recipe)) . '</span>';
    } else {
        $byline = '<span>' . esc_html("By " . recipe_list_creator($recipe)) . '</span>';
    }

    $html = '<div class="col">';
    $html .= '<div class="card recipe-card h-100">';
    $html .= '<div class="card-body">';
    // The title stays on one line, cut with "…" when too long: the whole title shows as a tooltip under the mouse.
    $html .= '<h3 class="card-title h6"><a href="' . esc_html($link) . '" title="' . esc_html($recipe["title"]) . '">' . esc_html($recipe["title"]) . '</a></h3>';

    // The picture opens the recipe page like the title. The title's link is the one a keyboard & a screen reader use, so the picture's link is skipped by both (empty alt: the title above already names the picture).
    $html .= '<a href="' . esc_html($link) . '" class="card-img-link d-block mb-2" tabindex="-1" aria-hidden="true">';
    $html .= '<img src="' . esc_html(recipe_list_image($root, $recipe)) . '" class="card-picture rounded" alt=""></a>';

    // The byline on the left, the time & servings on the right, each after its icon.
    $html .= '<div class="d-flex justify-content-between gap-2 card-meta mb-2">' . $byline;
    $html .= '<span class="card-facts">';
    $html .= '<span class="card-fact"><img src="' . esc_html($root) . 'images/site/clock.svg" class="card-icon" alt="Time"> ' . esc_html($recipe["minutes"]) . ' min</span>';
    $html .= '<span class="card-fact"><img src="' . esc_html($root) . 'images/site/person.svg" class="card-icon" alt="Serves"> ' . esc_html($recipe["servings"]) . '</span>';
    $html .= '</span>';
    $html .= '</div>';

    // The foods wrap onto about 2 lines, then "+ N" opens the popup with every food.
    $html .= '<div class="chip-wrap card-chips">' . recipe_list_chips($recipe["foods"], CARD_FOODS_SHOWN, "Foods", $recipe["title"]) . '</div>';

    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';

    return $html;
}

// In the Cards view, builds the cards of every recipe found: returns them 4 to a row on a wide screen, 3 on a narrower one, 2 on a tablet, & 1 on a phone.
function recipe_cards($root, $recipes)
{
    $html = '<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-3">';
    foreach ($recipes as $recipe) {
        $html .= recipe_card($root, $recipe);
    }
    return $html . '</div>';
}
