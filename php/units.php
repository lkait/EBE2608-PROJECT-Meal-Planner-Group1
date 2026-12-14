<?php
/* ========== Units: the admin's list of the units a quantity can be in, with Add, Rename, & Delete, which opens a popup ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";          // The header & footer of every page.
require_once "../includes/popup.php";           // Builds the confirm popup & the refused popup.
require_once "../includes/form_field.php";      // Builds one form row: label, field, server message, & hint.
require_once "../includes/table.php";           // Builds the start & the end of an admin list's table.
require_once "../includes/unit_read.php";       // Reads the units with their counts, & the unit an id points to.
require_once "../includes/unit_checks.php";     // Reads the name & the id sent.
require_once "../includes/unit_save.php";       // Adds & renames a unit.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.

// A change comes only as a form (POST): does the action, keeps its message for the next page load, & goes back to the list (a reload then sends nothing again).
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";                                // The button's action: add or rename.
    $name = read_unit_name($_POST["name"] ?? "");                    // The typed name without spaces at both ends, or an empty text.
    $unit = read_unit($connect, read_unit_id($_POST["id"] ?? ""));   // The unit the id points to, or null for no id or a wrong id.

    if ($action === "add") {
        $_SESSION["message"] = add_unit($connect, $name);
    } elseif ($action === "rename") {
        $_SESSION["message"] = rename_unit($connect, $unit, $name);
    }

    header("Location: units.php");
    exit;
}

$units = read_units($connect);          // Every unit with the number of recipes that use it.
$problem = take_unit_delete_problem();  // The refused delete or wrong password that unit_delete.php kept, or null: shown once.

show_header("../", "Units", "dashboard", true, $account["is_admin"], $account["first_name"], true);
?>

<?php if ($problem !== null && $problem["kind"] === "refused"): ?>
    <?= refused_popup("refusedUnit", "Can't Delete This Unit", $problem["text"]) ?>
<?php endif; ?>

<h1>Units</h1>
<p class="text-body-secondary">Add, rename, and delete the units a quantity can be in. A unit in use can't be deleted.</p>

<!-- The Add form: one field & its button, sent as a form (POST). -->
<form method="POST" action="units.php" class="mb-4">
    <input type="hidden" name="action" value="add">
    <?= form_field("New Unit", "name", "text", "", 'required maxlength="' . UNIT_NAME_MAX_LENGTH . '"', "", "") ?>
    <button type="submit" class="btn btn-primary">+ Add Unit</button>
</form>

<!-- The units: each row has its own small form for Rename, the number of recipes that use the unit, & Delete (a button that opens the popup) or "In use". -->
<?= table_start(["Unit", "Used In", ""]) ?>
<?php foreach ($units as $unit): ?>
    <tr class="align-middle">
        <td data-label="Unit">
            <form method="POST" action="units.php" class="d-flex gap-2">
                <input type="hidden" name="action" value="rename">
                <input type="hidden" name="id" value="<?= esc_html($unit["id"]) ?>">
                <input type="text" class="form-control" name="name" value="<?= esc_html($unit["name"]) ?>" required maxlength="<?= UNIT_NAME_MAX_LENGTH ?>" aria-label="Name of the unit <?= esc_html($unit["name"]) ?>">
                <button type="submit" class="btn btn-outline-primary">Rename</button>
            </form>
        </td>
        <td data-label="Used In"><?= esc_html($unit["used_count"]) ?></td>
        <td class="text-end text-nowrap">
            <?php if ($unit["used_count"] > 0): ?>
                <span class="text-body-secondary me-2">In use</span>
                <button type="button" class="btn btn-danger" disabled>Delete</button>
            <?php else: ?>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteUnit<?= esc_html($unit["id"]) ?>">Delete</button>
                <?= confirm_popup("deleteUnit" . $unit["id"], "Confirmation: Delete This Unit?", "\"" . $unit["name"] . "\" is deleted. No recipe uses it.", "Delete Unit", "delete", "unit_delete.php?id=" . $unit["id"], true, unit_password_error($problem, $unit["id"])) ?>
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>
<?= table_end() ?>

<?php
show_footer();
