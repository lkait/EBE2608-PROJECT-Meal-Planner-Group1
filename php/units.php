<?php
/* ========== Units: the admin's list of the units a quantity can be in, with Add (an empty row in edit mode), Rename, & Delete, which opens a popup ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";          // The header & footer of every page.
require_once "../includes/edit_icon.php";       // Builds the pencil of the Edit Unit buttons.
require_once "../includes/admin_links.php";     // Builds the summary boxes.
require_once "../includes/admin_counts.php";    // Reads the counts for the summary boxes.
require_once "../includes/popup.php";           // Builds the confirm popup & the refused popup.
require_once "../includes/table.php";           // Builds the start & the end of an admin list's table, & Apply & Clear for the filter row.
require_once "../includes/unit_read.php";       // Reads the units with their counts, & the unit an id points to.
require_once "../includes/unit_checks.php";     // Reads the name & the id sent.
require_once "../includes/unit_save.php";       // Adds & renames a unit.
require_once "../includes/admin_names.php";      // Builds the lists of names for the text filters.
require_once "../includes/name_menu.php";         // Builds the text filters with their menus of names.
require_once "../includes/escape.php";          // Loads esc_html(), which makes every printed value safe.
require_once "../includes/flash_messages.php";   // Keeps & takes the messages shown once on the next page load.
require_once "../includes/form_checks.php";     // Reads the typed text of a filter.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.

$search = read_filter_text($_GET["search"] ?? "", UNIT_NAME_MAX_LENGTH);   // The Unit filter's text, or an empty text for every unit.

// A change comes only as a form (POST): does the action, keeps its message for the next page load, & goes back to the list (a reload then sends nothing again).
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";                                // The button's action: add or rename.
    $name = read_unit_name($_POST["name"] ?? "");                    // The typed name without spaces at both ends, or an empty text.
    $unit = read_unit($connect, read_unit_id($_POST["id"] ?? ""));   // The unit the id points to, or null for no id or a wrong id.

    if ($action === "add") {
        $result = add_unit($connect, $name);   // The message to show, with its type.

        // A refused add goes back to the Add row, with the name sent & the message under it.
        if ($result["type"] !== "success") {
            keep_flash("unit_row_problem", ["id" => "add", "name" => $name, "text" => $result["text"]]);
            header("Location: " . unit_add_address($search));
            exit;
        }
        keep_message($result["type"], $result["text"]);
    } elseif ($action === "rename") {
        $result = rename_unit($connect, $unit, $name);   // The message to show, with its type.

        // A refused rename goes back to its row in edit mode, with the name sent & the message under it.
        if ($result["type"] !== "success" && $unit !== null) {
            keep_flash("unit_row_problem", ["id" => $unit["id"], "name" => $name, "text" => $result["text"]]);
            header("Location: " . unit_edit_address($unit["id"], $search));
            exit;
        }
        keep_message($result["type"], $result["text"]);
    }

    header("Location: " . units_list_address($search));
    exit;
}

$unitNames = distinct_names(array_column(read_units($connect, ""), "name"));   // Every unit, for the Unit menu.
$units = read_units($connect, $search);         // The units the filter finds, with the number of recipes that use each.
$isAdding = read_unit_add($_GET["add"] ?? null);                                  // True when the empty Add row shows at the top of the list.

// The id of the unit whose row shows in edit mode, or null for none (the Add row is the only row in edit mode while it is open).
$editId = $isAdding ? null : read_unit_id($_GET["edit"] ?? "");
$rowProblem = take_flash("unit_row_problem");          // The refused add or rename that the row shows again, or null: shown once.
$problem = take_flash("unit_delete_problem");  // The refused delete or wrong password that unit_delete.php kept, or null: shown once.
$counts = read_admin_counts($connect);  // The counts of the summary boxes.
$message = take_message();              // The message after a change, shown in the list's message place instead of the hint.

$buttons = table_filter_buttons("unitFilters", "units.php");   // Clear (left) & Apply (right) of the wide filter row, the same on every table.

show_header("../", "Units", "dashboard", true, $account["is_admin"], $account["first_name"]);

echo admin_boxes($counts, "units", "", "units.php?add=1");   // The summary boxes with Units marked: the "+ Add Unit" box opens the Add row.
?>
<link href="../css/units.css" rel="stylesheet">   <!-- The style of the phone's unit cards. -->

<?php if ($problem !== null && $problem["kind"] === "refused"): ?>
    <?= refused_popup("refusedUnit", "Can't Delete This Unit", $problem["text"]) ?>
<?php endif; ?>

<!-- The filter reads the list only, so it is a GET form: its box & its Apply & Clear sit in the table's header, & Apply or Enter in the Unit box sends it. -->
<form method="GET" action="units.php" id="unitFilters"></form>

<!-- The message after a change, on every screen. The hint is in the table's box. -->
<?php if ($message !== null): ?>
    <?php show_message($message); ?>
<?php endif; ?>

<!-- The phone view's filter: one search box with its short hint, sent by Enter. -->
<form method="GET" action="units.php" class="d-lg-none mb-3">
    <input type="search" class="form-control mb-1" name="search" value="<?= esc_html($search) ?>" maxlength="<?= UNIT_NAME_MAX_LENGTH ?>" placeholder="Search Units" aria-label="Search Units">
    <p class="text-body-secondary small">* matches any letters, ? one letter.</p>
</form>

<!-- The units: each row has the pencil first, which opens the row for editing, then the name, & Delete last. The empty Add row, when open, comes first. A phone shows each row as a one-line card. -->
<?php $unitFilter = name_menu_field("search", "Unit", $search, "unitFilters", $unitNames); ?>   <!-- The Unit filter, in the Unit column's header, with its menu of units. -->

<!-- Clear in the Edit column & Apply in the bin column: the filter row's ends. -->
<?= admin_table_start("Type in a column's box, then press Apply. * matches any letters, ? matches one letter.", admin_total_text(count($units), (int) $counts["units"], "unit", "units"), ["", "Unit", ""], [$buttons["clear"], $unitFilter, $buttons["apply"]], ["emptyNames" => [0 => "Edit"], "class" => "unit-list"]) ?>
<?php
// The empty Add row, when open, comes before the units.
$rows = $isAdding ? array_merge([["id" => null, "name" => ""]], $units) : $units;
?>
<?php foreach ($rows as $unit): ?>
    <?php $isAddRow = $unit["id"] === null; ?>   <!-- True for the empty Add row. -->
    <?php if ($isAddRow || (string) $unit["id"] === $editId): ?>   <!-- The Add row, or the unit whose pencil was pressed, shows its edit row. -->
        <?php
        $rowKey = $isAddRow ? "add" : (string) $unit["id"];                                      // The key of the row: "add" for the Add row, else the unit's id.
        $formId = $isAddRow ? "addUnit" : "saveUnit" . $unit["id"];                              // The id of the row's form, which the name box belongs to.
        $isKept = $rowProblem !== null && (string) $rowProblem["id"] === $rowKey;                // True when the row comes back from a refused add or rename.
        $rowName = $isKept ? $rowProblem["name"] : $unit["name"];                                // The name the box shows: the one sent, or the saved one (empty for the Add row).
        ?>
        <!-- The row in edit mode: ✓ saves & ✕ cancels in the Edit column, then the name box, & the bin greyed. -->
        <tr class="align-top" id="unit<?= esc_html($rowKey) ?>">
            <td class="text-nowrap">
                <form method="POST" action="<?= esc_html(units_list_address($search)) ?>" id="<?= esc_html($formId) ?>" class="d-flex gap-1">
                    <input type="hidden" name="action" value="<?= $isAddRow ? "add" : "rename" ?>">
                    <?php if (!$isAddRow): ?>
                        <input type="hidden" name="id" value="<?= esc_html($unit["id"]) ?>">
                    <?php endif; ?>
                    <button type="submit" class="btn btn-outline-success touch-target" title="Save" aria-label="<?= $isAddRow ? "Save the new unit" : "Save the unit " . esc_html($unit["name"]) ?>">&#10003;</button>
                    <a href="<?= esc_html(units_list_address($search)) ?>" class="btn btn-outline-danger touch-target" title="Cancel" aria-label="<?= $isAddRow ? "Cancel the new unit" : "Cancel the changes" ?>">&#10005;</a>
                </form>
            </td>
            <td data-label="Unit">
                <input type="text" class="form-control<?= $isKept ? " is-invalid" : "" ?>"<?= $isAddRow ? " autofocus" : "" ?> name="name" value="<?= esc_html($rowName) ?>" required maxlength="<?= UNIT_NAME_MAX_LENGTH ?>" form="<?= esc_html($formId) ?>" aria-label="Name of the unit" aria-describedby="<?= esc_html($formId) ?>Hint">
                <?php if ($isKept): ?>
                    <div id="<?= esc_html($formId) ?>Hint" class="invalid-feedback d-block fw-bold">&#9888; <?= esc_html($rowProblem["text"]) ?></div>
                <?php else: ?>
                    <div id="<?= esc_html($formId) ?>Hint" class="form-text">Up to <?= UNIT_NAME_MAX_LENGTH ?> characters.</div>
                <?php endif; ?>
            </td>
            <td class="text-end"><button type="button" class="btn btn-outline-danger touch-target" disabled aria-label="Delete Unit"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button></td>
        </tr>
    <?php else: ?>
    <tr class="align-middle" id="unit<?= esc_html($unit["id"]) ?>">
        <td><a href="<?= esc_html(unit_edit_address($unit["id"], $search)) ?>" class="btn btn-outline-secondary touch-target" title="Edit Unit" aria-label="Edit the unit <?= esc_html($unit["name"]) ?>"><?= edit_icon("../") ?></a></td>
        <td data-label="Unit" class="fw-bold"><?= esc_html($unit["name"]) ?></td>
        <td class="text-end text-nowrap">
            <!-- The bin opens the unit's popup: the refused popup with the reason for a unit in use, else the password popup. -->
            <button type="button" class="btn btn-outline-danger touch-target" title="Delete Unit" aria-label="Delete <?= esc_html($unit["name"]) ?>" data-bs-toggle="modal" data-bs-target="#deleteUnit<?= esc_html($unit["id"]) ?>"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
            <?php if ($unit["used_count"] > 0): ?>
                <?= refused_popup("deleteUnit" . $unit["id"], "Can't Delete This Unit", check_unit_unused($unit), false) ?>
            <?php else: ?>
                <?= confirm_popup("deleteUnit" . $unit["id"], "Confirmation: Delete This Unit?", "\"" . $unit["name"] . "\" is deleted. No recipe uses it.", "Delete Unit", "delete", unit_delete_address($unit["id"], $search), true, unit_password_error($problem, $unit["id"])) ?>
            <?php endif; ?>
        </td>
    </tr>
    <?php endif; ?>
<?php endforeach; ?>
<?= admin_table_end() ?>

<!-- Under the list: a note when nothing matches. -->
<?php if ($units === []): ?>
    <p>No unit found.</p>
<?php endif; ?>

<script src="../js/name_menu.js" defer></script>   <!-- Runs the menus of the names in the text filters. -->

<?php
show_footer();
