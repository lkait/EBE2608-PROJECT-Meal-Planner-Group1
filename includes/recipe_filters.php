<?php
/* ========== Recipe filters: the Time & Foods filters of the recipe lists ========== */

require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every printed value safe.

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

// On a page that reads the diet ids from the address, keeps only the ticked ids that are whole numbers & belong to a known diet: returns them as a list of whole numbers, each once.
// Anything else (letters, a list inside the list, an id no diet has) is left out, so the page never prints a warning for it.
function recipe_list_read_diet_ids($sent, $allDiets)
{
    if (!is_array($sent)) {
        return [];
    }
    $knownIds = array_map("intval", array_column($allDiets, "id"));   // The ids of the diets that exist, as whole numbers (the database may give them as text).
    $ids = [];                                   // The ids kept, filled below.
    foreach ($sent as $value) {
        if (is_string($value) && ctype_digit($value) && in_array((int) $value, $knownIds, true)) {
            $ids[] = (int) $value;
        }
    }
    return array_values(array_unique($ids));
}

// On call with the ids sent for one food box & every food, keeps the ids of foods that exist: Returns them as whole numbers, each once.
function read_food_ids($sent, $allFoods)
{
    return recipe_list_read_diet_ids($sent, $allFoods);   // The diets' check works for any rows with an id, so the foods use it too.
}

// On call with the address's values ($_GET) & every food, reads the Time, Foods, & Diets mode filters: Returns the time choice, the included & excluded food ids, the Foods mode ("any" or "every"), & the Diets mode ("any" or "every"). A food sent both ways counts as excluded only.
function read_time_and_food_filters($sent, $allFoods)
{
    $excluded = read_food_ids($sent["food_out"] ?? [], $allFoods);                                       // The crossed foods.
    $included = array_values(array_diff(read_food_ids($sent["food_in"] ?? [], $allFoods), $excluded));   // The ticked foods that are not also crossed.
    return [
        "time" => read_time_choice($sent["time"] ?? ""),                       // The Time choice, or "" for Any Time.
        "food_in" => $included,                                                // The foods a recipe holds.
        "food_out" => $excluded,                                               // The foods a recipe leaves out.
        "food_mode" => ($sent["food_mode"] ?? "") === "every" ? "every" : "any",   // Any Food, unless Every Food was sent: it only changes the result from 2 included foods on.
        "diet_mode" => ($sent["diet_mode"] ?? "") === "any" ? "any" : "every",     // Every Diet, unless Any Diet was sent: it only changes the result from 2 ticked diets on.
    ];
}

/* ========== The closed fields ========== */

// On call with the time choice, words the closed Time field: Returns "Any", or the choice's short words like "Max 30m" (no "Time": the title above the field says it).
function time_filter_label($choice)
{
    return $choice === "" ? TIME_ANY_WORD : TIME_CHOICES[$choice]["closed"];
}

// On call with the included & excluded food ids & the mode, words the closed Foods field: Returns "Foods" when none is set, else the counts like "2 In, 1 Out", with "Any: " or "Every: " in front from 2 included foods on (below that the mode changes nothing).
function foods_filter_label($included, $excluded, $mode)
{
    $parts = [];   // The words of the counts that are not 0.
    if (count($included) > 0) {
        $parts[] = count($included) . " In";
    }
    if (count($excluded) > 0) {
        $parts[] = count($excluded) . " Out";
    }
    $modeWords = count($included) >= 2 ? ($mode === "every" ? "Every: " : "Any: ") : "";   // The mode in front, only where it matters.
    return count($parts) === 0 ? "Foods" : $modeWords . implode(", ", $parts);
}

// On call with the number of ticked diets & the mode, words the closed Diets field: Returns "Diets" when none is ticked, else "Diets (2)", with "Any: " or "Every: " in front from 2 ticked diets on (below that the mode changes nothing).
function diets_filter_label($count, $mode)
{
    if ($count === 0) {
        return "Diets";
    }
    $modeWords = $count >= 2 ? ($mode === "any" ? "Any: " : "Every: ") : "";   // The mode in front, only where it matters.
    return $modeWords . "Diets (" . $count . ")";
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

// On call with the filters, every food, the id of the filter form ("" inside it), a text that starts each id, & $pickOne, builds the Foods filter: Returns a field that opens the menu (a Category half, then Any Food or Every Food, Show Included, Excluded, & Unchecked, a search that is not sent, & a tick box & a cross box for each food), which stays open while ticking, or with $pickOne true the one Foods menu of the ingredient rows alone, with a round button for each food & none of the cross boxes, Any & Every, & Show buttons, & with $withMode false the same filter without Any & Every.
function foods_filter_menu($filters, $allFoods, $formId, $idStart, $pickOne = false, $withMode = true)
{
    $offset = $idStart === "wide" ? ' data-bs-offset="84,2"' : "";   // In the table, moves the menu 84 px right (the Apply column's width) to the table's edge, & 2 px below the field.
    $menu = '<div class="dropdown-menu dropdown-menu-end p-3 fw-normal foods-menu" data-foods-menu' . ($pickOne ? ' data-foods-pick' : '') . '>';   // The menu's right edge lines up with the field's, so the menu opens to the left & stays inside the table.
    $menu .= '<div class="d-flex flex-column flex-lg-row gap-3 foods-menu-body">';   // The Category half at the left (above on a phone), the Foods half at the right.
    $menu .= foods_filter_categories($allFoods, $idStart);
    $menu .= '<div class="foods-half">' . ($pickOne || !$withMode ? '' : foods_filter_mode_buttons($filters["food_mode"], $formId, $idStart)) . ($pickOne ? '' : foods_filter_show_buttons($idStart));
    $menu .= '<input type="search" class="form-control form-control-sm mb-2" placeholder="Search Foods" aria-label="Search Foods" data-menu-search>';
    if (!$pickOne) {
        $menu .= '<div class="d-flex justify-content-between small text-body-secondary"><span>In</span><span>Out</span></div>';   // The titles of the 2 box columns.
    }
    $menu .= foods_filter_rows($filters, $allFoods, $formId, $idStart, $pickOne);
    $menu .= '</div></div></div>';
    if ($pickOne) {
        return $menu;
    }

    $html = '<div class="dropdown" data-foods-dropdown>';
    $html .= '<button type="button" class="form-select text-start text-truncate" data-bs-toggle="dropdown" data-bs-auto-close="outside" data-bs-popper-config="{&quot;strategy&quot;:&quot;fixed&quot;}"' . $offset . ' aria-expanded="false" aria-label="Filter by foods" data-foods-label>' . esc_html(foods_filter_label($filters["food_in"], $filters["food_out"], $filters["food_mode"])) . '</button>';
    return $html . $menu . '</div>';
}

// On call with every food, a text that starts each id, & how the boxes are sent, builds the checklist of the categories: Returns an All box that ticks or unticks every category, then a tick box for each category that has foods, A to Z, with its number of foods like "Legumes (32)".
// $send is null for the Foods menu of the recipe lists (all ticked, not sent: the boxes only show or hide the foods, so the half stays hidden until the script runs).
// $send is ["form", "categories" (the ticked ones, empty for all), "none" (true when no box is ticked)] for a filter that sends the ticked boxes with that form as category[], & category_none while none is ticked.
/**
 * @param list<array<string, mixed>> $allFoods
 * @param array{form: string, categories: list<string>, none: bool}|null $send
 */
function foods_filter_categories($allFoods, $idStart, ?array $send = null)
{
    $counts = [];   // The number of foods of each category.
    foreach ($allFoods as $food) {
        $counts[$food["category"]] = ($counts[$food["category"]] ?? 0) + 1;
    }
    ksort($counts);

    $html = $send === null ? '<div class="foods-categories d-none" data-food-categories><p class="fw-semibold mb-2">Category</p>' : '<div data-food-categories>';
    $form = $send === null ? "" : ' form="' . esc_html($send["form"]) . '"';   // Sends the boxes with the filter form.
    $allId = $idStart . "CategoryAll";   // The id of the All box, so its label points to it.
    $allChecked = $send === null || ($send["categories"] === [] && !$send["none"]);   // The All box starts ticked when every category is.
    $html .= '<div class="form-check"><input class="form-check-input" type="checkbox" id="' . esc_html($allId) . '" data-category-all' . ($allChecked ? " checked" : "") . '>';
    $html .= '<label class="form-check-label fw-semibold" for="' . esc_html($allId) . '">All</label></div>';   // Ticks or unticks every category at once.
    $number = 0;   // The box's number, so its label points to it.
    foreach ($counts as $category => $count) {
        $boxId = $idStart . "Category" . $number++;
        $isChecked = $allChecked || in_array($category, $send["categories"], true);   // Every category is ticked unless the filter ticked some or none.
        $sent = $send === null ? "" : ' name="category[]"' . $form;   // The box is sent only for a filter.
        $html .= '<div class="form-check"><input class="form-check-input" type="checkbox" id="' . esc_html($boxId) . '" value="' . esc_html($category) . '"' . $sent . ' data-category-box' . ($isChecked ? " checked" : "") . '>';
        $html .= '<label class="form-check-label text-nowrap" for="' . esc_html($boxId) . '">' . esc_html($category) . ' (' . esc_html($count) . ')</label></div>';
    }
    if ($send !== null) {
        $html .= '<input type="hidden" name="category_none" value="1"' . $form . ' data-category-none' . ($send["none"] ? "" : " disabled") . '>';   // Sent only while no category is ticked.
    }
    return $html . '</div>';
}

// On call with the field's name ("food_mode" or "diet_mode"), the mode, the id of the filter form, a text that starts each id, & the words ("any", "every", & "label" for a screen reader), builds the Any & Every switch: Returns 2 radio buttons with the mode chosen, always free to choose.
function filter_mode_buttons($field, $mode, $formId, $idStart, $words)
{
    $form = $formId !== "" ? ' form="' . esc_html($formId) . '"' : "";   // Sends the button with a form it does not sit inside.

    $html = '<div class="mb-3" data-mode-group="' . esc_html($field) . '">';
    $html .= '<div class="btn-group w-100" role="group" aria-label="' . esc_html($words["label"]) . '">';
    foreach (["any", "every"] as $value) {
        $buttonId = $idStart . ucfirst($value);                    // The button's id, so its label points to it.
        $checked = $mode === $value ? " checked" : "";             // Marks the chosen mode.
        $html .= '<input type="radio" class="btn-check" name="' . esc_html($field) . '" id="' . esc_html($buttonId) . '" value="' . $value . '"' . $checked . $form . '><label class="btn btn-outline-secondary" for="' . esc_html($buttonId) . '">' . esc_html($words[$value]) . '</label>';
    }
    return $html . '</div></div>';
}

// On call with the mode, the id of the filter form, & a text that starts each id, builds the Any Food & Every Food switch of the Foods menu.
function foods_filter_mode_buttons($mode, $formId, $idStart)
{
    return filter_mode_buttons("food_mode", $mode, $formId, $idStart . "Food", [
        "any" => "Any Food",
        "every" => "Every Food",
        "label" => "Match any included food or every included food",
    ]);
}

// On call with the mode, the id of the filter form, & a text that starts each id, builds the Any Diet & Every Diet switch of the Diets menu.
function diets_filter_mode_buttons($mode, $formId, $idStart)
{
    return filter_mode_buttons("diet_mode", $mode, $formId, $idStart . "Diet", [
        "any" => "Any Diet",
        "every" => "Every Diet",
        "label" => "Match any ticked diet or every ticked diet",
    ]);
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

// On call with the filters, every food, the id of the filter form, a text that starts each id, & $pickOne, builds the food rows: Returns a list that scrolls, each row a tick box (include) on the left, the name, & a cross box (exclude) on the right, the set ones checked, or with $pickOne true a round button that is not sent, then the name.
function foods_filter_rows($filters, $allFoods, $formId, $idStart, $pickOne = false)
{
    $form = $formId !== "" ? ' form="' . esc_html($formId) . '"' : "";   // Sends the boxes with a form they do not sit inside.
    $html = '<div class="foods-menu-list">';
    foreach ($allFoods as $food) {
        $id = (int) $food["id"];                                                        // The food's id, as a whole number.
        $inChecked = in_array($id, $filters["food_in"], true) ? " checked" : "";        // Marks an included food.
        $outChecked = in_array($id, $filters["food_out"], true) ? " checked" : "";      // Marks an excluded food.
        $inId = $idStart . "FoodIn" . $id;                                              // The tick box's id, so the name's label points to it.
        $html .= '<div class="d-flex align-items-center gap-2 py-1" data-food-row data-category="' . esc_html($food["category"]) . '">';
        if ($pickOne) {
            $html .= '<input type="radio" class="form-check-input mt-0 flex-shrink-0" id="' . esc_html($inId) . '" value="' . esc_html($id) . '">';
        } else {
            $html .= '<input type="checkbox" class="form-check-input mt-0 flex-shrink-0" id="' . esc_html($inId) . '" name="food_in[]" value="' . esc_html($id) . '"' . $inChecked . $form . '>';
        }
        $html .= '<label class="form-check-label flex-grow-1 text-nowrap" for="' . esc_html($inId) . '">' . esc_html($food["name"]) . '</label>';
        if (!$pickOne) {
            $html .= '<input type="checkbox" class="form-check-input mt-0 flex-shrink-0 exclude-box" name="food_out[]" value="' . esc_html($id) . '" aria-label="Exclude ' . esc_html($food["name"]) . '"' . $outChecked . $form . '>';
        }
        $html .= '</div>';
    }
    return $html . '</div>';
}
