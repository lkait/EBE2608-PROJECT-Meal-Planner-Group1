<?php
/* ========== Units: the admin's list of the units a quantity can be in, with Add, Rename, & Delete, which opens a popup ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";          // The header & footer of every page.
require_once "../includes/admin_links.php";     // Builds the summary boxes.
require_once "../includes/admin_counts.php";    // Reads the counts for the summary boxes.
require_once "../includes/popup.php";           // Builds the confirm popup & the refused popup.
require_once "../includes/form_field.php";      // Builds one form row: label, field, server message, & hint.
require_once "../includes/table.php";           // Builds the start & the end of an admin list's table.
require_once "../includes/unit_read.php";       // Reads the units with their counts, & the unit an id points to.
require_once "../includes/unit_checks.php";     // Reads the name & the id sent.
require_once "../includes/unit_save.php";       // Adds & renames a unit.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.

$search = read_unit_search($_GET["search"] ?? "");   // The Unit filter's text, or an empty text for every unit.

// A change comes only as a form (POST): does the action, keeps its message for the next page load, & goes back to the list (a reload then sends nothing again).
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";                                // The button's action: add or rename.
    $name = read_unit_name($_POST["name"] ?? "");                    // The typed name without spaces at both ends, or an empty text.
    $unit = read_unit($connect, read_unit_id($_POST["id"] ?? ""));   // The unit the id points to, or null for no id or a wrong id.

    if ($action === "add") {
        $_SESSION["message"] = add_unit($connect, $name);
    } elseif ($action === "rename") {
        $result = rename_unit($connect, $unit, $name);   // The message to show, with its type.

        // A refused rename goes back to its row in edit mode, with the name sent & the message under it.
        if ($result["type"] !== "success" && $unit !== null) {
            keep_unit_row_problem($unit["id"], $name, $result["text"]);
            header("Location: " . unit_edit_address($unit["id"], $search));
            exit;
        }
        $_SESSION["message"] = $result;
    }

    header("Location: " . units_list_address($search));
    exit;
}

$units = read_units($connect, $search);         // The units the filter finds, with the number of recipes that use each.
$editId = read_unit_id($_GET["edit"] ?? "");    // The id of the unit whose row shows in edit mode, or null for none.
$rowProblem = take_unit_row_problem();          // The refused rename that the row shows again, or null: shown once.
$problem = take_unit_delete_problem();  // The refused delete or wrong password that unit_delete.php kept, or null: shown once.
$counts = read_admin_counts($connect);  // The counts of the summary boxes.
$message = take_message();              // The message after a change, shown in the list's message place instead of the hint.

show_header("../", "Units", "dashboard", true, $account["is_admin"], $account["first_name"]);

echo admin_boxes($counts, "units", "");   // The summary boxes with Units marked.
?>
<link href="../css/units.css" rel="stylesheet">   <!-- The style of the phone's unit cards. -->

<?php if ($problem !== null && $problem["kind"] === "refused"): ?>
    <?= refused_popup("refusedUnit", "Can't Delete This Unit", $problem["text"]) ?>
<?php endif; ?>

<!-- The Add form: one field & its button, sent as a form (POST). -->
<form method="POST" action="units.php" class="mb-4">
    <input type="hidden" name="action" value="add">
    <?= form_field("New Unit", "name", "text", "", 'required maxlength="' . UNIT_NAME_MAX_LENGTH . '"', "", "") ?>
    <button type="submit" class="btn btn-primary">+ Add Unit</button>
</form>

<!-- The filter reads the list only, so it is a GET form: its box sits in the table's header, & Enter sends it. -->
<form method="GET" action="units.php" id="unitFilters">
    <button type="submit" class="visually-hidden" tabindex="-1">Apply</button>   <!-- Lets Enter in the Unit box send the form. -->
</form>

<!-- The message place: the hint for the wide view's filter, or the message after a change on every screen. -->
<?php if ($message === null): ?>
    <p class="text-body-secondary small mb-2 d-none d-lg-block">Type in a column's box to filter the list. * matches any letters, ? matches one letter.</p>
<?php else: ?>
    <?php show_message($message); ?>
<?php endif; ?>

<!-- The phone view's filter: one search box with its short hint, sent by Enter. -->
<form method="GET" action="units.php" class="d-lg-none mb-3">
    <input type="search" class="form-control mb-1" name="search" value="<?= esc_html($search) ?>" maxlength="<?= UNIT_NAME_MAX_LENGTH ?>" placeholder="Search Units" aria-label="Search Units">
    <p class="text-body-secondary small">* matches any letters, ? one letter.</p>
</form>

<!-- The units: each row has the pencil first, which opens the row for editing, then the name, & Delete last. A phone shows each row as a one-line card. -->
<div class="unit-list">
<?php $unitFilter = '<input type="search" class="form-control" name="search" value="' . esc_html($search) . '" maxlength="' . UNIT_NAME_MAX_LENGTH . '" placeholder="Unit" aria-label="Filter by unit" form="unitFilters">'; ?>   <!-- The Unit filter, in the Unit column's header. -->
<?= table_start(["Edit", "Unit", ""], ["", $unitFilter, ""]) ?>
<?php foreach ($units as $unit): ?>
    <?php if ((string) $unit["id"] === $editId): ?>   <!-- The unit whose pencil was pressed shows its edit row. -->
        <?php
        $formId = "saveUnit" . $unit["id"];                                                     // The id of the row's form, which the name box belongs to.
        $isKept = $rowProblem !== null && (string) $rowProblem["id"] === (string) $unit["id"];   // True when the row comes back from a refused rename.
        $rowName = $isKept ? $rowProblem["name"] : $unit["name"];                                // The name the box shows: the one sent, or the saved one.
        ?>
        <!-- The row in edit mode: ✓ saves & ✕ cancels in the Edit column, then the name box, & the bin greyed. -->
        <tr class="align-top" id="unit<?= esc_html($unit["id"]) ?>">
            <td class="text-nowrap">
                <form method="POST" action="<?= esc_html(units_list_address($search)) ?>" id="<?= esc_html($formId) ?>" class="d-flex gap-1">
                    <input type="hidden" name="action" value="rename">
                    <input type="hidden" name="id" value="<?= esc_html($unit["id"]) ?>">
                    <button type="submit" class="btn btn-outline-success touch-target" title="Save" aria-label="Save the unit <?= esc_html($unit["name"]) ?>">&#10003;</button>
                    <a href="<?= esc_html(units_list_address($search)) ?>" class="btn btn-outline-danger touch-target" title="Cancel" aria-label="Cancel the changes">&#10005;</a>
                </form>
            </td>
            <td data-label="Unit">
                <input type="text" class="form-control<?= $isKept ? " is-invalid" : "" ?>" name="name" value="<?= esc_html($rowName) ?>" required maxlength="<?= UNIT_NAME_MAX_LENGTH ?>" form="<?= esc_html($formId) ?>" aria-label="Name of the unit" aria-describedby="<?= esc_html($formId) ?>Hint">
                <?php if ($isKept): ?>
                    <div id="<?= esc_html($formId) ?>Hint" class="invalid-feedback d-block fw-bold">&#9888; <?= esc_html($rowProblem["text"]) ?></div>
                <?php else: ?>
                    <div id="<?= esc_html($formId) ?>Hint" class="form-text">Up to <?= UNIT_NAME_MAX_LENGTH ?> characters.</div>
                <?php endif; ?>
            </td>
            <td class="text-end"><button type="button" class="btn btn-outline-danger" disabled aria-label="Delete Unit"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button></td>
        </tr>
    <?php else: ?>
    <tr class="align-middle" id="unit<?= esc_html($unit["id"]) ?>">
        <td><a href="<?= esc_html(unit_edit_address($unit["id"], $search)) ?>" class="btn btn-outline-secondary touch-target" title="Edit Unit" aria-label="Edit the unit <?= esc_html($unit["name"]) ?>">&#9998;</a></td>
        <td data-label="Unit" class="fw-bold"><?= esc_html($unit["name"]) ?></td>
        <td class="text-end text-nowrap">
            <!-- The bin opens the unit's popup: the refused popup with the reason for a unit in use, else the password popup. -->
            <button type="button" class="btn btn-outline-danger" title="Delete Unit" aria-label="Delete <?= esc_html($unit["name"]) ?>" data-bs-toggle="modal" data-bs-target="#deleteUnit<?= esc_html($unit["id"]) ?>"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
            <?php if ($unit["used_count"] > 0): ?>
                <?= refused_popup("deleteUnit" . $unit["id"], "Can't Delete This Unit", check_unit_unused($unit), false) ?>
            <?php else: ?>
                <?= confirm_popup("deleteUnit" . $unit["id"], "Confirmation: Delete This Unit?", "\"" . $unit["name"] . "\" is deleted. No recipe uses it.", "Delete Unit", "delete", "unit_delete.php?id=" . $unit["id"], true, unit_password_error($problem, $unit["id"])) ?>
            <?php endif; ?>
        </td>
    </tr>
    <?php endif; ?>
<?php endforeach; ?>
<?= table_end() ?>
</div>

<!-- Under the list: the count, or a note when nothing matches. -->
<?php if ($units === []): ?>
    <p>No unit found.</p>
<?php else: ?>
    <p class="text-body-secondary small mt-3"><?= $search !== "" ? esc_html(count($units) . " of " . $counts["units"] . " units match") : esc_html($counts["units"] . " units") ?></p>
<?php endif; ?>

<?php
show_footer();
