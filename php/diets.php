<?php
/* ========== Diets: the admin's list of the diets, with each one's description, a link to Edit Diet (Add Diet is the summary box), & Delete, which opens a popup ========== */

require_once "../includes/db_connect.php";     // Opens the database connection.
require_once "../includes/access_check.php";   // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";         // The header & footer of every page.
require_once "../includes/admin_links.php";    // Builds the summary boxes.
require_once "../includes/admin_counts.php";   // Reads the counts for the summary boxes.
require_once "../includes/popup.php";          // Builds the confirm popup & the refused popup.
require_once "../includes/table.php";          // Builds the start & the end of an admin list's table, & Apply & Clear for the filter row.
require_once "../includes/diet_read.php";      // Reads the diets with their counts.
require_once "../includes/diet_checks.php";    // Reads the filter sent, builds the addresses, & reads the delete's kept problem.
require_once "../includes/admin_names.php";      // Builds the lists of names for the text filters.
require_once "../includes/name_menu.php";         // Builds the text filters with their menus of names.
require_once "../includes/escape.php";         // Loads esc_html(), which makes every printed value safe.
require_once "../includes/flash_messages.php";   // Keeps & takes the messages shown once on the next page load.
require_once "../includes/form_checks.php";    // Loads FILTER_MAX_LENGTH, the most characters of a typed filter.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.

$filter = read_diet_filter($_GET);            // The typed filter, or the filter of no text.
$diets = read_diet_list($connect, $filter);   // The diets that match the filter, with the number of foods each excludes.
$allCount = count_all_diets($connect);        // Every diet, for the count line.
$dietNames = distinct_names(array_column(read_diet_list($connect, array_merge($filter, ["name" => ""])), "name"));                  // The diets the Description filter leaves.
$descriptions = distinct_names(array_column(read_diet_list($connect, array_merge($filter, ["description" => ""])), "description"));   // The descriptions the Diet filter leaves.
$problem = take_flash("diet_delete_problem");        // The refused delete or wrong password that diet_delete.php kept, or null: shown once.
$counts = read_admin_counts($connect);        // The counts of the summary boxes.

$message = take_message();   // The message after a change, shown in the list's message place instead of the hint.

$buttons = table_filter_buttons("dietFilters", "diets.php");   // Clear (left) & Apply (right) of the wide filter row, the same on every table.

show_header("../", "Diets", "dashboard", true, $account["is_admin"], $account["first_name"]);

echo admin_boxes($counts, "diets", "", "diet_edit.php");   // The summary boxes with Diets marked: the "+ Add Diet" box opens Edit Diet empty.
?>
<link href="../css/diets.css" rel="stylesheet">   <!-- The style of the description's cut line. -->

<?php if ($problem !== null && $problem["kind"] === "refused"): ?>
    <?= refused_popup("refusedDiet", "Can't Delete This Diet", $problem["text"]) ?>
<?php endif; ?>

<!-- The filters read the list only, so they are one GET form: the Diet & Description boxes & Apply & Clear sit in the table's header & belong to it, & Apply or Enter in a filter box sends it. -->
<form method="GET" action="diets.php" id="dietFilters"></form>

<!-- The message after a change, on every screen. The hint is in the table's box. -->
<?php if ($message !== null): ?>
    <?php show_message($message); ?>
<?php endif; ?>

<!-- The phone view's filters: one search box for the names & a Filters button that opens the Description box, with Apply & Clear under it. -->
<form method="GET" action="diets.php" id="dietPhoneFilters" class="d-lg-none mb-3">
    <div class="row g-2 mb-1">
        <div class="col"><input type="search" class="form-control" name="diet" value="<?= esc_html($filter["name"]) ?>" maxlength="<?= FILTER_MAX_LENGTH ?>" placeholder="Search Diets" aria-label="Search Diets"></div>
        <div class="col-auto"><?= phone_filters_button("phoneFilters") ?></div>
    </div>
    <p class="text-body-secondary small">* matches any letters, ? one letter.</p>
    <?= phone_filters_start("phoneFilters", "Diets") ?>
    <span class="form-label d-block">Description</span>
    <div class="mb-3"><input type="search" class="form-control" name="description" value="<?= esc_html($filter["description"]) ?>" maxlength="<?= FILTER_MAX_LENGTH ?>" placeholder="Description" aria-label="Filter by Description"></div>
    <?= phone_filters_end(table_filter_buttons("dietPhoneFilters", "diets.php")) ?>
</form>

<?php
// The filter row: the Diet box (Clear is at its left), the Description box, & Apply above the bin column, written from fixed text & escaped values.
$filterBoxes = [
    name_menu_field("diet", "Diet", $filter["name"], "dietFilters", $dietNames),
    name_menu_field("description", "Description", $filter["description"], "dietFilters", $descriptions),
    $buttons["apply"],
];
?>

<!-- The diets: each row has the diet's name (a link to Edit Diet), its description cut after one line, & Delete (a button that opens the popup). A phone shows each row as a card. -->
<?= admin_table_start("Type in a column's box, then press Apply. * matches any letters, ? matches one letter.", admin_total_text(count($diets), (int) $allCount, "diet", "diets"), ["Diet", "Description", ""], $filterBoxes, ["clear" => $buttons["clear"], "class" => "diet-list"]) ?>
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
<?= admin_table_end() ?>

<!-- Under the list: a note when nothing matches. -->
<?php if ($diets === []): ?>
    <p>No diet found.</p>
<?php endif; ?>

<script src="../js/name_menu.js" defer></script>   <!-- Runs the menus of the names in the text filters. -->

<?php
show_footer();
