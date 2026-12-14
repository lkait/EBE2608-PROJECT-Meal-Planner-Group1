<?php
/* ========== Diets: the admin's list of the diets, with each one's description, a link to Add & Edit Diet, & Delete, which opens a popup ========== */

require_once "../includes/db_connect.php";     // Opens the database connection.
require_once "../includes/access_check.php";   // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";         // The header & footer of every page.
require_once "../includes/admin_links.php";    // Builds the summary boxes.
require_once "../includes/admin_counts.php";   // Reads the counts for the summary boxes.
require_once "../includes/popup.php";          // Builds the confirm popup & the refused popup.
require_once "../includes/table.php";          // Builds the start & the end of an admin list's table.
require_once "../includes/diet_read.php";      // Reads the diets with their counts.
require_once "../includes/diet_checks.php";    // Reads the filter sent, builds the addresses, & reads the delete's kept problem.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.

$filter = read_diet_filter($_GET);            // The typed filter, or the filter of no text.
$diets = read_diet_list($connect, $filter);   // The diets that match the filter, with the number of foods each excludes.
$allCount = count_all_diets($connect);        // Every diet, for the count line.
$problem = take_diet_delete_problem();        // The refused delete or wrong password that diet_delete.php kept, or null: shown once.
$counts = read_admin_counts($connect);        // The counts of the summary boxes.

$message = take_message();   // The message after a change, shown in the list's message place instead of the hint.

show_header("../", "Diets", "dashboard", true, $account["is_admin"], $account["first_name"]);

echo admin_boxes($counts, "diets", "");   // The summary boxes with Diets marked.
?>
<link href="../css/diets.css" rel="stylesheet">   <!-- The style of the description's cut line. -->

<?php if ($problem !== null && $problem["kind"] === "refused"): ?>
    <?= refused_popup("refusedDiet", "Can't Delete This Diet", $problem["text"]) ?>
<?php endif; ?>

<p><a href="<?= esc_html(diet_edit_address(null, ["name" => "", "description" => ""])) ?>" class="btn btn-primary">+ Add Diet</a></p>

<!-- The wide screen's filters: the Diet & Description boxes sit in the table's header & belong to this form (GET), which Apply & Enter send. -->
<form method="GET" action="diets.php" id="dietFilters" class="d-none d-lg-flex justify-content-between align-items-center mb-2">
    <!-- The message place: the hint for the filters, or the message after a change. -->
    <?php if ($message === null): ?>
        <span class="text-body-secondary small">Type in a column's box to filter the list. * matches any letters, ? matches one letter.</span>
    <?php else: ?>
        <div class="flex-grow-1 me-2"><?php show_message($message); ?></div>
    <?php endif; ?>
    <span class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Apply</button>
        <a href="diets.php" class="btn btn-outline-secondary">Clear</a>
    </span>
</form>

<!-- The phone's filter: one search box for the names, with Apply & Clear. -->
<form method="GET" action="diets.php" class="d-lg-none mb-3">
    <?php show_message($message); ?>
    <input type="search" class="form-control mb-1" name="search" value="<?= esc_html($filter["name"]) ?>" maxlength="<?= DIET_FILTER_MAX_LENGTH ?>" placeholder="Search Diets" aria-label="Search Diets">
    <p class="text-body-secondary small">* matches any letters, ? one letter.</p>
    <button type="submit" class="btn btn-primary">Apply</button>
    <a href="diets.php" class="btn btn-outline-secondary">Clear</a>
</form>

<?php
$filterBoxes = [
    '<input type="text" class="form-control" form="dietFilters" name="diet" value="' . esc_html($filter["name"]) . '" maxlength="' . DIET_FILTER_MAX_LENGTH . '" placeholder="Diet" aria-label="Filter by Diet">',
    '<input type="text" class="form-control" form="dietFilters" name="description" value="' . esc_html($filter["description"]) . '" maxlength="' . DIET_FILTER_MAX_LENGTH . '" placeholder="Description" aria-label="Filter by Description">',
];   // The filter boxes of the 2 text columns, written from fixed text & escaped values.
?>

<!-- The diets: each row has the diet's name (a link to Edit Diet), its description cut after one line, & Delete (a button that opens the popup). A phone shows each row as a card. -->
<div class="diet-list">
<?= table_start(["Diet", "Description", ""], $filterBoxes) ?>
<?php foreach ($diets as $diet): ?>
    <tr class="align-middle">
        <td data-label="Diet"><a href="<?= esc_html(diet_edit_address($diet["id"], $filter)) ?>" class="fw-bold text-body text-decoration-none"><?= esc_html($diet["name"]) ?></a></td>
        <td data-label="Description"><span class="diet-description"><?= esc_html($diet["description"]) ?></span></td>
        <td class="action-cell">
            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteDiet<?= esc_html($diet["id"]) ?>" title="Delete <?= esc_html($diet["name"]) ?>" aria-label="Delete the diet <?= esc_html($diet["name"]) ?>"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
            <?= confirm_popup("deleteDiet" . $diet["id"], "Confirmation: Delete This Diet?", diet_delete_text($diet["name"], (int) $diet["food_count"]), "Delete Diet", "delete", diet_delete_address($diet["id"], $filter), true, diet_password_error($problem, $diet["id"])) ?>
        </td>
    </tr>
<?php endforeach; ?>
<?= table_end() ?>
</div>

<?php if ($diets === []): ?>
    <p>No diet found.</p>
<?php endif; ?>

<p class="mt-3"><?= count($diets) === $allCount ? esc_html($allCount) . " diets, alphabetical." : esc_html(count($diets)) . " of " . esc_html($allCount) . " diets, alphabetical." ?></p>

<?php
show_footer();
