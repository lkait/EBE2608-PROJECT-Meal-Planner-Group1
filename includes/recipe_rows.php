<?php
/* ========== Recipe rows: ingredients & instructions ========== */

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

// On call, prints a row's buttons: ↑ & ↓ on the left, Remove at the right end (W5). form_rows.js turns off the ones a row can't use.
function show_row_buttons()
{
    ?>
    <div class="col-12 d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-row-action="up" aria-label="Move up">&uarr;</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-row-action="down" aria-label="Move down">&darr;</button>
        <button type="button" class="btn btn-outline-secondary btn-sm ms-auto" data-row-action="remove">Remove</button>
    </div>
    <?php
}

// On call with a row's number, its values, its messages, & the units, prints one ingredient row: food, quantity, unit, & state.
function show_ingredient_row($number, $row, $messages, $units)
{
    $foodMessage = $messages["food_name"] ?? "";
    $quantityMessage = $messages["quantity"] ?? "";
    $unitMessage = $messages["unit_id"] ?? "";
    $stateMessage = $messages["state"] ?? "";
    ?>
    <!-- The line under the row sits on this wrapper, since a Bootstrap row reaches a little past the page's edges. -->
    <div class="border-bottom pb-3 mb-3" data-row><div class="row g-2">

        <!-- The food: typed, then picked from the list under the field, which fills the hidden food id. -->
        <div class="col-12 col-md-5">
            <label for="food_name_<?= esc_html($number) ?>" class="form-label">Food *</label>
            <div class="position-relative">
                <input type="text" class="form-control<?= esc_html(invalid_class($foodMessage)) ?>" id="food_name_<?= esc_html($number) ?>" name="food_name[]" value="<?= esc_html($row["food_name"]) ?>" required data-name="food" autocomplete="off" data-food-search="food_search.php">
                <?php show_row_message($foodMessage); ?>
                <div class="list-group position-absolute w-100 z-3 shadow-sm overflow-auto" style="max-height: 16rem;" data-food-matches></div>
            </div>
            <input type="hidden" id="food_id_<?= esc_html($number) ?>" name="food_id[]" value="<?= esc_html($row["food_id"]) ?>">
        </div>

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

        <!-- The state, optional: how the food is used, like chopped. -->
        <div class="col-12 col-md-3">
            <label for="state_<?= esc_html($number) ?>" class="form-label">State</label>
            <input type="text" class="form-control<?= esc_html(invalid_class($stateMessage)) ?>" id="state_<?= esc_html($number) ?>" name="state[]" value="<?= esc_html($row["state"]) ?>" maxlength="<?= esc_html(STATE_MAX_LENGTH) ?>" data-name="state" placeholder="Like chopped">
            <?php show_row_message($stateMessage); ?>
        </div>

        <?php show_row_buttons(); ?>
    </div></div>
    <?php
}

// On call with a step's number, its text, & its message, prints one instruction row.
function show_instruction_row($number, $instruction, $message)
{
    ?>
    <!-- The line under the row sits on this wrapper, since a Bootstrap row reaches a little past the page's edges. -->
    <div class="border-bottom pb-3 mb-3" data-row><div class="row g-2">
        <div class="col-12">
            <label for="instruction_<?= esc_html($number) ?>" class="form-label">Step <span data-row-number><?= esc_html($number) ?></span> *</label>
            <textarea class="form-control<?= esc_html(invalid_class($message)) ?>" id="instruction_<?= esc_html($number) ?>" name="instruction[]" rows="2" required maxlength="<?= esc_html(INSTRUCTION_MAX_LENGTH) ?>" data-name="instruction"><?= esc_html($instruction) ?></textarea>
            <?php show_row_message($message); ?>
        </div>
        <?php show_row_buttons(); ?>
    </div></div>
    <?php
}
