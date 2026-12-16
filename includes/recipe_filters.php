<?php
/* ========== Recipe filters: the Time & Foods filters of the recipe lists ========== */

// The Time choices: the value sent in the address, the words in the menu, & the words of the closed field.
const TIME_CHOICES = [
    "15" => ["menu" => "Up To 15 Minutes", "closed" => "Max 15m"],
    "30" => ["menu" => "Up To 30 Minutes", "closed" => "Max 30m"],
    "45" => ["menu" => "Up To 45 Minutes", "closed" => "Max 45m"],
    "60" => ["menu" => "Up To 1 Hour", "closed" => "Max 1h"],
    "120" => ["menu" => "Up To 2 Hours", "closed" => "Max 2h"],
    "over120" => ["menu" => "Over 2 Hours", "closed" => "Over 2h"],
];

const TIME_ANY_WORD = "Any";   // The words of the closed Time field when no time is chosen.

/* ========== The values sent in the address ========== */

// On call with the value sent as the time, reads it: Returns one of the keys of TIME_CHOICES, or an empty text for Any Time (any other text, or a list).
function read_time_choice($sent)
{
    return is_string($sent) && array_key_exists($sent, TIME_CHOICES) ? $sent : "";
}

// On call with the time choice, gives its limits in minutes: Returns the most minutes (0 for no upper limit) & the fewest minutes plus 1 (0 for no lower limit).
function time_choice_limits($choice)
{
    if ($choice === "over120") {
        return ["max" => 0, "over" => 120];   // Over 2 Hours: more than 120 minutes.
    }
    return ["max" => (int) $choice, "over" => 0];   // Up To: at most that many minutes, or no limit for Any Time.
}

// On call with the ids sent for one food box & every food, keeps the ids of foods that exist: Returns them as whole numbers, each once.
function read_food_ids($sent, $allFoods)
{
    return recipe_list_read_diet_ids($sent, $allFoods);   // The diets' check works for any rows with an id, so the foods use it too.
}

// On call with the address's values ($_GET) & every food, reads the Time & Foods filters: Returns the time choice, the included & excluded food ids, & the mode ("any" or "every"). A food sent both ways counts as excluded only.
function read_time_and_food_filters($sent, $allFoods)
{
    $excluded = read_food_ids($sent["food_out"] ?? [], $allFoods);                                       // The crossed foods.
    $included = array_values(array_diff(read_food_ids($sent["food_in"] ?? [], $allFoods), $excluded));   // The ticked foods that are not also crossed.
    return [
        "time" => read_time_choice($sent["time"] ?? ""),                       // The Time choice, or "" for Any Time.
        "food_in" => $included,                                                // The foods a recipe holds.
        "food_out" => $excluded,                                               // The foods a recipe leaves out.
        "food_mode" => ($sent["food_mode"] ?? "") === "every" && count($included) >= 2 ? "every" : "any",   // Any Food, unless Every Food was sent with 2 or more included foods.
    ];
}

/* ========== The closed fields ========== */

// On call with the time choice, words the closed Time field: Returns "Any", or the choice's short words like "Max 30m" (no "Time": the title above the field says it).
function time_filter_label($choice)
{
    return $choice === "" ? TIME_ANY_WORD : TIME_CHOICES[$choice]["closed"];
}

// On call with the included & excluded food ids, words the closed Foods field: Returns "Foods" when none is set, else the counts like "2 In, 1 Out".
function foods_filter_label($included, $excluded)
{
    $parts = [];   // The words of the counts that are not 0.
    if (count($included) > 0) {
        $parts[] = count($included) . " In";
    }
    if (count($excluded) > 0) {
        $parts[] = count($excluded) . " Out";
    }
    return count($parts) === 0 ? "Foods" : implode(", ", $parts);
}

/* ========== The Time menu ========== */

// On call with the time choice, the id of the filter form, & a text that starts each id, builds the Time filter: Returns a field that opens the menu of Any Time & the 6 choices, the chosen one marked. Picking one closes the menu.
function time_filter_menu($choice, $formId, $idStart)
{
    $html = '<div class="dropdown" data-time-dropdown>';
    $html .= '<button type="button" class="form-select text-start text-truncate" data-bs-toggle="dropdown" data-bs-popper-config="{&quot;strategy&quot;:&quot;fixed&quot;}" aria-expanded="false" aria-label="Filter by time" data-time-label>' . esc_html(time_filter_label($choice)) . '</button>';
    $html .= '<div class="dropdown-menu" data-time-menu>';
    $html .= time_filter_item("", "Any Time", TIME_ANY_WORD, $choice, $formId, $idStart);
    foreach (TIME_CHOICES as $value => $words) {
        $html .= time_filter_item((string) $value, $words["menu"], $words["closed"], $choice, $formId, $idStart);
    }
    return $html . '</div></div>';
}

// On call with one choice's value, its menu & closed words, the chosen value, the form's id, & the start of the ids, builds one item of the Time menu: Returns a radio button that looks like a menu line.
function time_filter_item($value, $menuWords, $closedWords, $choice, $formId, $idStart)
{
    $itemId = $idStart . "Time" . ($value === "" ? "Any" : $value);   // The item's id, so its label points to it.
    $checked = $value === $choice ? " checked" : "";                 // Marks the chosen time.
    $html = '<input type="radio" class="btn-check" name="time" id="' . esc_html($itemId) . '" value="' . esc_html($value) . '" data-closed="' . esc_html($closedWords) . '" form="' . esc_html($formId) . '"' . $checked . '>';
    return $html . '<label class="dropdown-item" for="' . esc_html($itemId) . '">' . esc_html($menuWords) . '</label>';
}

// On call with the time choice, builds the phone's Time field: Returns a list with Any Time & the 6 choices, the chosen one selected, sent with the phone's form.
function time_filter_phone($choice)
{
    $html = '<select class="form-select" id="phone_time" name="time"><option value="">Any Time</option>';
    foreach (TIME_CHOICES as $value => $words) {
        $selected = (string) $value === $choice ? " selected" : "";   // Marks the chosen time.
        $html .= '<option value="' . esc_html($value) . '"' . $selected . '>' . esc_html($words["menu"]) . '</option>';
    }
    return $html . '</select>';
}

/* ========== The Foods menu ========== */

// On call with the filters, every food, the id of the filter form ("" inside it), & a text that starts each id, builds the Foods filter: Returns a field that opens the menu (Any Food or Every Food, Show Included, Excluded, & Unchecked, a search that is not sent, & a tick box & a cross box for each food), which stays open while ticking.
function foods_filter_menu($filters, $allFoods, $formId, $idStart)
{
    $html = '<div class="dropdown" data-foods-dropdown>';
    $html .= '<button type="button" class="form-select text-start text-truncate" data-bs-toggle="dropdown" data-bs-auto-close="outside" data-bs-popper-config="{&quot;strategy&quot;:&quot;fixed&quot;}" aria-expanded="false" aria-label="Filter by foods" data-foods-label>' . esc_html(foods_filter_label($filters["food_in"], $filters["food_out"])) . '</button>';
    $html .= '<div class="dropdown-menu p-3 fw-normal foods-menu" data-foods-menu>';
    $html .= foods_filter_mode_buttons($filters["food_mode"], $formId, $idStart) . foods_filter_show_buttons($idStart);
    $html .= '<input type="search" class="form-control form-control-sm mb-2" placeholder="Search Foods" aria-label="Search Foods" data-menu-search>';
    $html .= '<div class="d-flex justify-content-between small text-body-secondary"><span>In</span><span>Out</span></div>';   // The titles of the 2 box columns.
    $html .= foods_filter_rows($filters, $allFoods, $formId, $idStart);
    return $html . '</div></div>';
}

// On call with the mode, the id of the filter form, & a text that starts each id, builds the Any Food & Every Food buttons: Returns a button group of 2 radio buttons, the mode chosen.
function foods_filter_mode_buttons($mode, $formId, $idStart)
{
    $form = $formId !== "" ? ' form="' . esc_html($formId) . '"' : "";   // Sends the button with a form it does not sit inside.
    $anyChecked = $mode === "any" ? " checked" : "";                     // Marks Any Food as the mode.
    $everyChecked = $mode === "every" ? " checked" : "";                 // Marks Every Food as the mode.

    $html = '<div class="btn-group w-100 mb-3" role="group" aria-label="Match any included food or every included food">';
    $html .= '<input type="radio" class="btn-check" name="food_mode" id="' . esc_html($idStart) . 'FoodAny" value="any"' . $anyChecked . $form . '><label class="btn btn-outline-secondary" for="' . esc_html($idStart) . 'FoodAny">Any Food</label>';
    $html .= '<input type="radio" class="btn-check" name="food_mode" id="' . esc_html($idStart) . 'FoodEvery" value="every"' . $everyChecked . $form . '><label class="btn btn-outline-secondary" for="' . esc_html($idStart) . 'FoodEvery">Every Food</label>';
    return $html . '</div>';
}

// On call with a text that starts each id, builds the Show buttons: Returns the row with the Included, Excluded, & Unchecked toggle buttons, all on, which the script uses to show or hide the foods of the menu. The Show buttons are not sent with the form.
function foods_filter_show_buttons($idStart)
{
    $html = '<div class="d-flex align-items-center gap-2 mb-3"><span class="fw-semibold">Show:</span>';
    foreach (["included" => "Included", "excluded" => "Excluded", "unchecked" => "Unchecked"] as $state => $words) {
        $buttonId = $idStart . "Show" . $words;   // The button's id, so its label points to it.
        $html .= '<input type="checkbox" class="btn-check" id="' . esc_html($buttonId) . '" data-show="' . $state . '" checked autocomplete="off"><label class="btn btn-outline-secondary btn-sm" for="' . esc_html($buttonId) . '">' . $words . '</label>';
    }
    return $html . '</div>';
}

// On call with the filters, every food, the id of the filter form, & a text that starts each id, builds the food rows: Returns a list that scrolls, each row a tick box (include) on the left, the name, & a cross box (exclude) on the right, the set ones checked.
function foods_filter_rows($filters, $allFoods, $formId, $idStart)
{
    $form = $formId !== "" ? ' form="' . esc_html($formId) . '"' : "";   // Sends the boxes with a form they do not sit inside.
    $html = '<div class="foods-menu-list">';
    foreach ($allFoods as $food) {
        $id = (int) $food["id"];                                                        // The food's id, as a whole number.
        $inChecked = in_array($id, $filters["food_in"], true) ? " checked" : "";        // Marks an included food.
        $outChecked = in_array($id, $filters["food_out"], true) ? " checked" : "";      // Marks an excluded food.
        $inId = $idStart . "FoodIn" . $id;                                              // The tick box's id, so the name's label points to it.
        $html .= '<div class="d-flex align-items-center gap-2 py-1" data-food-row>';
        $html .= '<input type="checkbox" class="form-check-input mt-0 flex-shrink-0" id="' . esc_html($inId) . '" name="food_in[]" value="' . esc_html($id) . '"' . $inChecked . $form . '>';
        $html .= '<label class="form-check-label flex-grow-1 text-nowrap" for="' . esc_html($inId) . '">' . esc_html($food["name"]) . '</label>';
        $html .= '<input type="checkbox" class="form-check-input mt-0 flex-shrink-0 exclude-box" name="food_out[]" value="' . esc_html($id) . '" aria-label="Exclude ' . esc_html($food["name"]) . '"' . $outChecked . $form . '>';
        $html .= '</div>';
    }
    return $html . '</div>';
}
