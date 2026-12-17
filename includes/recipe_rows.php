<?php
/* ========== Recipe rows: ingredients & instructions ========== */

require_once __DIR__ . "/escape.php";          // Loads esc_html(), which makes every printed value safe.
require_once __DIR__ . "/recipe_checks.php";   // Loads remove_thousands_commas() & join_line_breaks(), which tidy the typed quantities & steps.

// Each row's fields are sent as lists (food_id[], quantity[], instruction[]…), in the order the rows stand in the form. form_rows.js adds, moves, & removes the rows.

const INGREDIENT_FIELDS = ["food_name", "food_id", "quantity", "unit_id", "state"];   // The fields of one ingredient row. food_name is only shown, never saved.

/* ========== Reading the rows ========== */

// On call with a field name, returns the list sent in that field, each value trimmed: an empty list on the first visit, & an empty text for a value that is not a text.
function read_sent_list($fieldName)
{
    $values = $_POST[$fieldName] ?? [];
    if (!is_array($values)) {
        return [];
    }
    $texts = [];
    foreach ($values as $value) {
        $texts[] = is_string($value) ? trim($value) : "";
    }
    return $texts;
}

// On call, returns the sent ingredient rows, each with all its fields: a field missing from a row counts as empty, & at most 1 row more than a recipe can have, so that the check can refuse too many.
function read_ingredient_rows()
{
    $lists = [];
    foreach (INGREDIENT_FIELDS as $field) {
        $lists[$field] = read_sent_list($field);
    }
    $lists["quantity"] = array_map("remove_thousands_commas", $lists["quantity"]);   // "1,000" is read as 1000.
    $rowCount = min(max(array_map("count", $lists)), INGREDIENTS_MAX + 1);   // The longest list decides how many rows were sent.

    $rows = [];
    for ($index = 0; $index < $rowCount; $index++) {
        $row = [];
        foreach (INGREDIENT_FIELDS as $field) {
            $row[$field] = $lists[$field][$index] ?? "";
        }
        $rows[] = $row;
    }
    return $rows;
}

// On call, returns the sent steps, each with its line breaks counted as 1 character, at most 1 more than a recipe can have, so that the check can refuse too many.
function read_instruction_rows()
{
    $steps = array_slice(read_sent_list("instruction"), 0, INSTRUCTIONS_MAX + 1);
    return array_map("join_line_breaks", $steps);
}

/* ========== The units ========== */

// On call with a connection, returns every unit for the unit list, by id, in the order of their ids: gram, kilogram, milliliter…
function load_units($connect)
{
    $result = mysqli_query($connect, "SELECT id, name FROM units ORDER BY id");
    $units = [];
    while ($unit = mysqli_fetch_assoc($result)) {
        $units[$unit["id"]] = $unit["name"];
    }
    return $units;
}

// On a send of the recipe form, reads the ids of the foods that exist: Returns them as keys, so the check finds a sent id at once.
function load_food_ids($connect)
{
    $result = mysqli_query($connect, "SELECT id FROM foods");
    $foodIds = [];   // The ids of the foods, filled below.
    while ($food = mysqli_fetch_assoc($result)) {
        $foodIds[(int) $food["id"]] = true;
    }
    return $foodIds;
}

// On call with a connection, reads every food for the menu of the Food fields: Returns a list of rows with the id & name, A to Z.
/** @return list<array<string, mixed>> */
function load_foods(mysqli $connect): array
{
    $result = mysqli_query($connect, "SELECT id, name FROM foods ORDER BY name");
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

/* ========== Showing the rows ========== */

// On call with a field's message, returns " is-invalid" for a field with a message, or an empty text, to add to the field's classes.
function invalid_class($message)
{
    return $message === "" ? "" : " is-invalid";
}

// On call with a field's message, prints its message box after the field: only when the server has a message, as form_field() does.
function show_row_message($message)
{
    if ($message !== "") {
        ?>
        <div class="invalid-feedback"><?= esc_html($message) ?></div>
        <?php
    }
}

// On call, returns the 6 dots of the drag part, in the button's own text color, which screen readers skip.
function drag_icon()
{
    return '<svg class="drag-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" focusable="false"><circle cx="6" cy="3.5" r="1.2"/><circle cx="10" cy="3.5" r="1.2"/><circle cx="6" cy="8" r="1.2"/><circle cx="10" cy="8" r="1.2"/><circle cx="6" cy="12.5" r="1.2"/><circle cx="10" cy="12.5" r="1.2"/></svg>';
}

// On call, prints a row's move control at its left end (W6): ↑, the drag part that does nothing yet, & ↓, joined in one line. form_rows.js turns off the ↑ & ↓ a row can't use.
function show_move_control()
{
    ?>
    <div class="btn-group row-controls order-1" role="group" aria-label="Move row">
        <button type="button" class="btn btn-outline-secondary touch-target fs-5" data-row-action="up" aria-label="Move Up" title="Move Up">&uarr;</button>
        <!-- The drag part is for dragging later: greyed, no action, & out of the Tab order. -->
        <span class="btn btn-outline-secondary touch-target drag-part" aria-disabled="true" title="Drag (coming later)"><?= drag_icon() ?></span>
        <button type="button" class="btn btn-outline-secondary touch-target fs-5" data-row-action="down" aria-label="Move Down" title="Move Down">&darr;</button>
    </div>
    <?php
}

// On call, prints a row's bin at its right end (W6): the bin of every delete button, off when only 1 row is left.
function show_row_bin()
{
    ?>
    <button type="button" class="btn btn-outline-danger touch-target row-controls order-2 order-md-3 ms-auto ms-md-0" data-row-action="remove" aria-label="Remove Row" title="Remove Row"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
    <?php
}

// On call with a row's number, its values, its messages, & the units, prints one ingredient row: quantity, unit, food, & state.
function show_ingredient_row($number, $row, $messages, $units)
{
    $foodMessage = $messages["food_name"] ?? "";
    $quantityMessage = $messages["quantity"] ?? "";
    $unitMessage = $messages["unit_id"] ?? "";
    $stateMessage = $messages["state"] ?? "";
    ?>
    <!-- The line under the row sits on this wrapper, since a Bootstrap row reaches a little past the page's edges. -->
    <div class="border-bottom pb-3 mb-3" data-row><div class="d-flex flex-wrap flex-md-nowrap gap-2">
        <?php show_move_control(); ?>

        <!-- The fields sit on the row's first line from a tablet up, & under the move control & the bin on a phone. -->
        <div class="col-12 col-md order-3 order-md-2 px-1"><div class="row g-2">

        <!-- The quantity & its unit, side by side on a phone too, since both are short. -->
        <div class="col-6 col-md-2">
            <label for="quantity_<?= esc_html($number) ?>" class="form-label">Quantity *</label>
            <input type="text" inputmode="decimal" class="form-control<?= esc_html(invalid_class($quantityMessage)) ?>" id="quantity_<?= esc_html($number) ?>" name="quantity[]" value="<?= esc_html($row["quantity"]) ?>" required data-min="<?= esc_html(QUANTITY_MIN) ?>" data-max="<?= esc_html(QUANTITY_MAX) ?>" data-step="<?= esc_html(QUANTITY_MIN) ?>" data-name="quantity">
            <?php show_row_message($quantityMessage); ?>
        </div>
        <div class="col-6 col-md-2">
            <label for="unit_id_<?= esc_html($number) ?>" class="form-label">Unit *</label>
            <select class="form-select<?= esc_html(invalid_class($unitMessage)) ?>" id="unit_id_<?= esc_html($number) ?>" name="unit_id[]" required data-name="unit">
                <option value="">Choose…</option>
                <?php foreach ($units as $unitId => $unitName) { ?>
                    <option value="<?= esc_html($unitId) ?>"<?= esc_html((string) $unitId === $row["unit_id"] ? " selected" : "") ?>><?= esc_html($unitName) ?></option>
                <?php } ?>
            </select>
            <?php show_row_message($unitMessage); ?>
        </div>

        <!-- The food: typed or picked from the menu under the field (every food, narrowed as typed), which fills the hidden food id. -->
        <div class="col-12 col-md-5">
            <label for="food_name_<?= esc_html($number) ?>" class="form-label">Food *</label>
            <div class="position-relative">
                <input type="text" class="form-control<?= esc_html(invalid_class($foodMessage)) ?>" id="food_name_<?= esc_html($number) ?>" name="food_name[]" value="<?= esc_html($row["food_name"]) ?>" required data-name="food" autocomplete="off" data-food-search="food_search.php">
                <?php show_row_message($foodMessage); ?>
                <div class="dropdown-menu fw-normal suggest-menu w-100" data-bs-popper="static" data-food-matches></div>   <!-- The menu element of the name menus, under the field. -->
            </div>
            <input type="hidden" id="food_id_<?= esc_html($number) ?>" name="food_id[]" value="<?= esc_html($row["food_id"]) ?>">
        </div>

        <!-- The state, optional: how the food is used, like chopped. -->
        <div class="col-12 col-md-3">
            <label for="state_<?= esc_html($number) ?>" class="form-label">State</label>
            <input type="text" class="form-control<?= esc_html(invalid_class($stateMessage)) ?>" id="state_<?= esc_html($number) ?>" name="state[]" value="<?= esc_html($row["state"]) ?>" maxlength="<?= esc_html(STATE_MAX_LENGTH) ?>" data-name="state" placeholder="Like chopped">
            <?php show_row_message($stateMessage); ?>
        </div>

        </div></div>
        <?php show_row_bin(); ?>
    </div></div>
    <?php
}

// On call with a step's number, its text, & its message, prints one instruction row.
function show_instruction_row($number, $instruction, $message)
{
    ?>
    <!-- The line under the row sits on this wrapper, since a Bootstrap row reaches a little past the page's edges. -->
    <div class="border-bottom pb-3 mb-3" data-row><div class="d-flex flex-wrap flex-md-nowrap gap-2">
        <?php show_move_control(); ?>
        <div class="col-12 col-md order-3 order-md-2">
            <label for="instruction_<?= esc_html($number) ?>" class="form-label">Step <span data-row-number><?= esc_html($number) ?></span> *</label>
            <textarea class="form-control<?= esc_html(invalid_class($message)) ?>" id="instruction_<?= esc_html($number) ?>" name="instruction[]" rows="2" required maxlength="<?= esc_html(INSTRUCTION_MAX_LENGTH) ?>" data-name="instruction" data-max-message="A step can have up to <?= esc_html(number_format(INSTRUCTION_MAX_LENGTH)) ?> characters."><?= esc_html($instruction) ?></textarea>
            <?php show_row_message($message); ?>
        </div>
        <?php show_row_bin(); ?>
    </div></div>
    <?php
}
