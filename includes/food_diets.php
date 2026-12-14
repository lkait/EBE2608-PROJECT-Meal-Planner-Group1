<?php
/* ========== Food diets: the diet ticks of a food, read from the form, checked, shown, & written ========== */

require_once __DIR__ . "/escape.php";      // Loads esc_html(), which makes every printed value safe.
require_once __DIR__ . "/food_read.php";        // Reads the diets & the diets a food is the only food of.
require_once __DIR__ . "/food_filter.php";      // Builds the Show buttons, which the edit row's diet menu shares with the filter.

// A row of foods_diets means the diet EXCLUDES the food. A tick on a food's form is a row, & no tick is no row.

/* ========== The ticks sent ========== */

// On call with the value sent as "diets" (the ticked boxes), reads it: Returns the ids as a list of whole numbers (no repeats), an empty list when no box is ticked, or null when the value is not a list of whole numbers (a text, a list in a list, "abc", "-1", "1.5", or an empty id).
function read_diet_ids_sent($sent)
{
    if ($sent === null) {
        return [];   // A browser sends nothing when no box is ticked.
    }
    if (!is_array($sent)) {
        return null;   // "diets=2" is not what the form sends.
    }

    $ids = [];   // The diet ids read so far.
    foreach ($sent as $id) {
        if (!is_string($id) || !ctype_digit($id)) {
            return null;   // One wrong value refuses the whole send, so nothing is half saved.
        }
        $ids[] = (int) $id;   // A huge number becomes the biggest whole number, which no diet has, so it is refused later.
    }
    return array_values(array_unique($ids));
}

/* ========== The checks ========== */

// On call with a connection, the ids read by read_diet_ids_sent() (or null), & the food as read by read_food() (or null for a new food), checks the ticks: Returns a message for a wrong value, a diet that doesn't exist, or a diet that would be left with no excluded food, or an empty text.
function check_food_diets($connect, $dietIds, $food)
{
    if ($dietIds === null) {
        return food_diets_wrong_message();
    }

    $problem = check_diet_ids_exist(read_diets($connect), $dietIds);   // A message for an id no diet has, or an empty text.
    if ($problem === "" && $food !== null) {
        $problem = check_diets_not_emptied($connect, $food, $dietIds);   // A message for a diet that would have no food left, or an empty text.
    }
    return $problem;
}

// On call with the diets read by read_diets() & the ids ticked, checks that each id is a diet: Returns a message for an id no diet has, or an empty text.
function check_diet_ids_exist($diets, $dietIds)
{
    $known = array_map("intval", array_column($diets, "id"));   // The ids of the 22 diets, as whole numbers.

    if (array_diff($dietIds, $known) !== []) {
        return food_diets_wrong_message();
    }
    return "";
}

// On call with a connection, a food read by read_food(), & the ids ticked, checks that no diet loses its last food: Returns a message naming each diet that this food is the only excluded food of & that is not ticked, or an empty text. This is the rule of Delete, as unticking takes the food out of the diet the same way.
function check_diets_not_emptied($connect, $food, $dietIds)
{
    $emptied = [];   // The names of the diets that would be left empty.
    foreach (read_diets_only_food($connect, $food["id"]) as $diet) {
        if (!in_array((int) $diet["id"], $dietIds, true)) {
            $emptied[] = $diet["name"];
        }
    }
    return $emptied === [] ? "" : food_untick_message($food["name"], $emptied);
}

/* ========== The messages ========== */

// Returns the message for a diet value that the form can't send: a diet that doesn't exist, or a value that is not a list of whole numbers.
function food_diets_wrong_message()
{
    return "Please choose the diets from the list.";
}

// On call with a food's name & the names of the diets it is the only excluded food of, returns the message for an untick that is refused.
function food_untick_message($name, $dietNames)
{
    if (count($dietNames) === 1) {
        return "Nothing was saved. " . $name . " is the only food that the diet \"" . $dietNames[0] . "\" excludes, so it can't be taken out of that diet. Please add another food to the diet or delete the diet first.";
    }
    return "Nothing was saved. " . $name . " is the only food that these diets exclude: \"" . implode("\", \"", $dietNames) . "\", so it can't be taken out of them. Please add another food to each diet or delete the diets first.";
}

/* ========== The ticks shown ========== */

// On call with the diets read by read_diets(), the ids ticked, & a text that starts each box's id, builds the diet ticks of a food form: Returns a fieldset with a checkbox for each diet, the ticked ones checked.
function diet_ticks($diets, $tickedIds, $idStart)
{
    $html = '<fieldset class="mb-3">';
    $html .= '<legend class="form-label fs-6">Diets That Exclude This Food</legend>';
    $html .= '<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3">';
    foreach ($diets as $diet) {
        $boxId = $idStart . $diet["id"];                                              // The box's id, so its label points to it.
        $checked = in_array((int) $diet["id"], $tickedIds, true) ? " checked" : "";   // Marks a diet that excludes the food.
        $html .= '<div class="col"><div class="form-check">';
        $html .= '<input type="checkbox" class="form-check-input" id="' . esc_html($boxId) . '" name="diets[]" value="' . esc_html($diet["id"]) . '"' . $checked . '>';
        $html .= '<label for="' . esc_html($boxId) . '" class="form-check-label">' . esc_html($diet["name"]) . '</label>';
        $html .= '</div></div>';
    }
    $html .= '</div>';
    $html .= '<div class="form-text">Tick each diet that excludes this food.</div>';
    return $html . '</fieldset>';
}

// On call with the diets read by read_diets(), the ids ticked, & the id of the row's form, builds the Excluded By field of a food's edit row: Returns a field with the ticked names that opens the diet menu (Show Checked & Unchecked, a search that is not sent, & a box for each diet, with no Any or Every switch), each box sent with that form.
function diet_menu($diets, $tickedIds, $formId)
{
    $names = [];   // The names of the ticked diets, A to Z.
    foreach ($diets as $diet) {
        if (in_array((int) $diet["id"], $tickedIds, true)) {
            $names[] = $diet["name"];
        }
    }

    $html = '<div class="dropdown">';
    $html .= '<button class="form-select text-start text-truncate" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" data-bs-popper-config="{&quot;strategy&quot;:&quot;fixed&quot;}" aria-expanded="false" aria-label="Diets that exclude this food" data-names-label>' . esc_html($names === [] ? "No Diets" : implode(", ", $names)) . '</button>';
    $html .= '<div class="dropdown-menu p-3 fw-normal" data-excluded-menu>';
    $html .= food_filter_show_buttons($formId);
    $html .= '<input type="search" class="form-control form-control-sm mb-2" placeholder="Search Diets" aria-label="Search Diets" data-menu-search>';
    $html .= '<div class="excluded-menu-list">';
    foreach ($diets as $diet) {
        $boxId = $formId . "Diet" . $diet["id"];                                      // The box's id, so its label points to it.
        $checked = in_array((int) $diet["id"], $tickedIds, true) ? " checked" : "";   // Marks a diet that excludes the food.
        $html .= '<div class="form-check text-nowrap" data-diet-row><input type="checkbox" class="form-check-input" id="' . esc_html($boxId) . '" name="diets[]" value="' . esc_html($diet["id"]) . '" form="' . esc_html($formId) . '"' . $checked . '>';
        $html .= '<label for="' . esc_html($boxId) . '" class="form-check-label">' . esc_html($diet["name"]) . '</label></div>';
    }
    return $html . '</div></div></div>';
}

/* ========== The ticks written ========== */

// On call with a connection, a food id, & the checked diet ids, replaces the food's rows in foods_diets: Returns an empty text, or a message when a diet is gone since the check (the database refuses the row) or the write fails. Call it inside a transaction, so a failed write leaves the food's old rows.
function write_food_diets($connect, $foodId, $dietIds)
{
    try {
        $stmt = mysqli_prepare($connect, "DELETE FROM foods_diets WHERE food_id = ?");   // Prepares the query, with a placeholder (?) for the food id.
        mysqli_stmt_bind_param($stmt, "i", $foodId);                                     // Puts the food id in as a whole number.
        mysqli_stmt_execute($stmt);                                                      // Runs the query: takes out every old row of the food.

        $stmt = mysqli_prepare($connect, "INSERT INTO foods_diets (diet_id, food_id) VALUES (?, ?)");   // Prepares the query, with placeholders (?) for the diet & the food.
        foreach ($dietIds as $dietId) {
            mysqli_stmt_bind_param($stmt, "ii", $dietId, $foodId);   // Puts both ids in as whole numbers.
            mysqli_stmt_execute($stmt);                              // Runs the query: one row for each ticked diet.
        }
        return "";
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() === 1452) {
            return food_diets_wrong_message();   // The database's refusal of a diet that doesn't exist (error 1452).
        }
        error_log("Food diets write failed: " . $error->getMessage());   // Keeps the reason for the team in the server's log, never on the page.
        return "The diets of the food could not be saved. Please try again.";
    }
}
