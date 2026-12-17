<?php
/* ========== Foods: the admin's list of the foods an ingredient can be, with a search, Add (an empty row in edit mode, with its diet menu), Save, Edit, & Delete, which opens a popup ========== */

require_once "../includes/db_connect.php";     // Opens the database connection.
require_once "../includes/access_check.php";   // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";         // The header & footer of every page.
require_once "../includes/edit_icon.php";      // Builds the pencil of the Edit Food buttons.
require_once "../includes/admin_links.php";    // Builds the summary boxes.
require_once "../includes/admin_counts.php";   // Reads the counts for the summary boxes.
require_once "../includes/popup.php";          // Builds the confirm popup & the refused popup.
require_once "../includes/table.php";          // Builds the start & the end of an admin list's table, & Apply & Clear for the filter row.
require_once "../includes/food_read.php";      // Reads the foods with their counts, & the food an id points to.
require_once "../includes/food_checks.php";    // Reads the values sent, & the address of the list.
require_once "../includes/food_save.php";      // Adds & saves a food.
require_once "../includes/food_diets.php";     // Reads the diet ticks sent & builds the diet menu of a row in edit mode.
require_once "../includes/food_filter.php";    // Reads the Excluded By filter & builds the filters of the list's header.
require_once "../includes/food_labels.php";    // Reads the diets that exclude each food & builds their labels.
require_once "../includes/admin_names.php";      // Builds the lists of names for the text filters.
require_once "../includes/name_menu.php";         // Builds the text filters with their menus of names.
require_once "../includes/escape.php";         // Loads esc_html(), which makes every printed value safe.
require_once "../includes/flash_messages.php";   // Keeps & takes the messages shown once on the next page load.
require_once "../includes/form_checks.php";    // Reads the typed text of a filter.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.

$search = read_filter_text($_GET["search"] ?? "", FOOD_NAME_MAX_LENGTH);   // The search text, or an empty text for every food.
$diets = read_diets($connect);                       // The diets of the row's diet menu & of the filter, by name.
$filter = read_food_filter($_GET, $diets);           // The Excluded By filter, or the filter of no diet set.

// On call with a saved category, a label for screen readers, the id of the food's form, & true for the Add row, builds the Category menu of a food's edit row: Returns a "select" that belongs to that form, with the 14 categories A to Z & the saved one chosen (the Add row starts on "Choose a Category", so a category is always chosen on purpose).
function category_select($selected, $label, $formId, $isAddRow = false)
{
    $html = '<select class="form-select" name="category" form="' . esc_html($formId) . '" required aria-label="' . esc_html($label) . '">';
    if ($isAddRow) {
        $html .= '<option value=""' . ($selected === "" ? " selected" : "") . '>Choose a Category</option>';   // The empty choice that the required menu refuses.
    }
    foreach (food_categories_a_to_z() as $category) {
        $chosen = $category === $selected ? " selected" : "";   // Marks the saved category as the chosen one.
        $html .= '<option value="' . esc_html($category) . '"' . $chosen . '>' . esc_html($category) . '</option>';
    }
    return $html . '</select>';
}

// A change comes only as a form (POST): does the action, keeps its message for the next page load, & goes back to the list (a reload then sends nothing again).
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";                                // The button's action: add or save.
    $name = read_food_name($_POST["name"] ?? "");                    // The typed name without spaces at both ends, or an empty text.
    $category = read_food_category($_POST["category"] ?? "");        // The chosen category, or an empty text.
    $food = read_food($connect, read_food_id($_POST["id"] ?? ""));   // The food the id points to, or null for no id or a wrong id.

    if ($action === "add") {
        $dietIds = read_diet_ids_sent($_POST["diets"] ?? null);                    // The ticked diets, an empty list for none, or null for a wrong value.
        $result = add_food($connect, $name, $category, $dietIds);                  // The message to show, with its type.

        // A refused add goes back to the Add row, with the values sent & the message under the name.
        if ($result["type"] !== "success") {
            keep_flash("food_row_problem", ["id" => "add", "name" => $name, "category" => $category, "diets" => $dietIds ?? [], "text" => $result["text"]]);
            header("Location: " . food_add_address($search, $filter));
            exit;
        }
        keep_message($result["type"], $result["text"]);
    } elseif ($action === "save") {
        $dietIds = read_diet_ids_sent($_POST["diets"] ?? null);                        // The ticked diets, an empty list for none, or null for a wrong value.
        $result = save_food_with_diets($connect, $food, $name, $category, $dietIds);   // The message to show, with its type.

        // A refused save goes back to its row in edit mode, with the values sent & the message under the name.
        if ($result["type"] !== "success" && $food !== null) {
            keep_flash("food_row_problem", ["id" => $food["id"], "name" => $name, "category" => $category, "diets" => $dietIds ?? [], "text" => $result["text"]]);
            header("Location: " . food_edit_address($food["id"], $search, $filter));
            exit;
        }
        keep_message($result["type"], $result["text"]);
    }

    header("Location: " . foods_list_address($search, $filter));
    exit;
}

$isAdding = read_food_add($_GET["add"] ?? null);                        // True when the empty Add row shows at the top of the list.

// The id of the food whose row shows in edit mode, or null for none (the Add row is the only row in edit mode while it is open).
$editId = $isAdding ? null : read_food_id($_GET["edit"] ?? "");
$rowProblem = take_flash("food_row_problem");                                  // The refused add or save that the row shows again, or null: shown once.

$foodNames = distinct_names(array_column(read_foods($connect, "", $filter), "name"));   // The foods the Category & Excluded By filters leave, for the Food menu.
$allFoods = read_foods($connect, "", FOOD_NO_FILTER);   // Every food with no filter, for the number of foods of each category in the Category menu.
$foods = read_foods($connect, $search, $filter);                                        // Every food the search & the filter find, with their counts, on one page.
$dietNames = read_food_diet_names($connect, array_map("intval", array_column($foods, "id")));   // The names of the diets that exclude each food of the list.
$problem = take_flash("food_delete_problem");                                                    // The refused delete or wrong password that food_delete.php kept, or null: shown once.
$counts = read_admin_counts($connect);                                                    // The counts of the summary boxes.
$isFiltered = $search !== "" || $filter !== FOOD_NO_FILTER;                               // True when the search or the filter holds a value.

$buttons = table_filter_buttons("foodFilters", "foods.php");             // Clear (left) & Apply (right) of the wide filter row, the same on every table.

// The filter row's ends: Clear in the Edit column & Apply in the bin column.
$headerFilters = array_replace(food_filter_header($filter, $diets, $search, "foodFilters", $foodNames, $allFoods), [
    0 => $buttons["clear"],
    4 => $buttons["apply"],
]);

$message = take_message();   // The message after a change, shown in the list's message place instead of the hint.

show_header("../", "Foods", "dashboard", true, $account["is_admin"], $account["first_name"]);

echo admin_boxes($counts, "foods", "", food_add_address($search, $filter));   // The summary boxes with Foods marked: the "+ Add Food" box opens the Add row & keeps the typed search & filters.
?>
<link href="../css/food_diets.css" rel="stylesheet">   <!-- The style of the Excluded By menu's list. -->

<?php if ($problem !== null && $problem["kind"] === "refused"): ?>
    <?= refused_popup("refusedFood", "Can't Delete This Food", $problem["text"]) ?>
<?php endif; ?>

<!-- The filters read the list only, so they are one GET form: its controls & its Apply & Clear sit in the table's header, & Apply or Enter in the Food box sends it. -->
<form method="GET" action="foods.php" id="foodFilters"></form>

<!-- The message after a change, on every screen. The hint is in the table's box. -->
<?php if ($message !== null): ?>
    <?php show_message($message); ?>
<?php endif; ?>

<!-- The phone view's filters: one search box & a Filters button that opens the Category & Excluded By filters, with Apply & Clear under them. -->
<form method="GET" action="foods.php" id="foodPhoneFilters" class="d-lg-none mb-3">
    <div class="row g-2 mb-1">
        <div class="col"><input type="search" class="form-control" name="search" value="<?= esc_html($search) ?>" maxlength="<?= FOOD_NAME_MAX_LENGTH ?>" placeholder="Search Foods" aria-label="Search Foods"></div>
        <div class="col-auto"><?= phone_filters_button("phoneFilters") ?></div>
    </div>
    <p class="text-body-secondary small">* matches any letters, ? one letter.</p>
    <?= phone_filters_start("phoneFilters", "Foods") ?>
    <span class="form-label d-block">Category</span>
    <div class="mb-2"><?= food_category_filter($filter, "foodPhoneFilters", "phone", $allFoods) ?></div>
    <span class="form-label d-block">Excluded By</span>
    <div class="mb-3"><?= food_filter_menu($filter, $diets, "foodPhoneFilters", "phone") ?></div>
    <?= phone_filters_end(table_filter_buttons("foodPhoneFilters", "foods.php")) ?>
</form>

<!-- The foods: the filters are the header, each under its column's title. Each row has the pencil first, which opens the food for editing, then the name, the category, the diets that exclude the food, & Delete last. The empty Add row, when open, comes first. A phone shows each row as a card. -->
<?= admin_table_start("Type in a column's box or choose a value, then press Apply. * matches any letters, ? matches one letter.", admin_total_text(count($foods), (int) $counts["foods"], "food", "foods"), ["", "Food", "Category", "Excluded By", ""], $headerFilters, ["emptyNames" => [0 => "Edit"], "class" => "food-list"]) ?>
<?php
// The empty Add row, when open, comes before the foods.
$rows = $isAdding ? array_merge([["id" => null, "name" => "", "category" => ""]], $foods) : $foods;
?>
<?php foreach ($rows as $food): ?>
    <?php $isAddRow = $food["id"] === null; ?>   <!-- True for the empty Add row. -->
    <?php if ($isAddRow || (string) $food["id"] === $editId): ?>   <!-- The Add row, or the food whose pencil was pressed, shows its edit row. -->
        <?php
        $rowKey = $isAddRow ? "add" : (string) $food["id"];                                      // The key of the row: "add" for the Add row, else the food's id.
        $formId = $isAddRow ? "addFood" : "saveFood" . $food["id"];                              // The id of the row's form, which every field of the row belongs to.
        $isKept = $rowProblem !== null && (string) $rowProblem["id"] === $rowKey;                // True when the row comes back from a refused add or save.
        $rowName = $isKept ? $rowProblem["name"] : $food["name"];                                // The name the box shows: the one sent, or the saved one (empty for the Add row).
        $rowCategory = $isKept ? $rowProblem["category"] : $food["category"];                    // The category the menu shows.

        // The diets ticked in the menu: none for a new food.
        $rowDiets = $isKept ? $rowProblem["diets"] : ($isAddRow ? [] : read_food_diet_ids($connect, $food["id"]));
        ?>
        <!-- The row in edit mode: ✓ saves & ✕ cancels in the Edit column, then the name, the Category menu, the diet menu, & the bin greyed. -->
        <tr class="align-top" id="food<?= esc_html($rowKey) ?>" data-edit-row>
            <td class="text-nowrap">
                <form method="POST" action="<?= esc_html(foods_list_address($search, $filter)) ?>" id="<?= esc_html($formId) ?>" class="d-flex gap-1">
                    <input type="hidden" name="action" value="<?= $isAddRow ? "add" : "save" ?>">
                    <?php if (!$isAddRow): ?>
                        <input type="hidden" name="id" value="<?= esc_html($food["id"]) ?>">
                    <?php endif; ?>
                    <button type="submit" class="btn btn-outline-success touch-target" title="Save" aria-label="<?= $isAddRow ? "Save the new food" : "Save the food " . esc_html($food["name"]) ?>">&#10003;</button>
                    <a href="<?= esc_html(foods_list_address($search, $filter)) ?>" class="btn btn-outline-danger touch-target" title="Cancel" aria-label="<?= $isAddRow ? "Cancel the new food" : "Cancel the changes" ?>">&#10005;</a>
                </form>
            </td>
            <td data-label="Food">
                <input type="text" class="form-control<?= $isKept ? " is-invalid" : "" ?>"<?= $isAddRow ? " autofocus" : "" ?> name="name" value="<?= esc_html($rowName) ?>" required maxlength="<?= FOOD_NAME_MAX_LENGTH ?>" form="<?= esc_html($formId) ?>" aria-label="Name of the food" aria-describedby="<?= esc_html($formId) ?>Hint">
                <?php if ($isKept): ?>
                    <div id="<?= esc_html($formId) ?>Hint" class="invalid-feedback d-block fw-bold">&#9888; <?= esc_html($rowProblem["text"]) ?></div>
                <?php else: ?>
                    <div id="<?= esc_html($formId) ?>Hint" class="form-text">Up to <?= FOOD_NAME_MAX_LENGTH ?> characters.</div>
                <?php endif; ?>
            </td>
            <td data-label="Category"><?= category_select($rowCategory, "Category of the food", $formId, $isAddRow) ?></td>
            <td data-label="Excluded By"><?= diet_menu($diets, $rowDiets, $formId) ?></td>
            <td class="text-end"><button type="button" class="btn btn-outline-danger touch-target" disabled aria-label="Delete Food"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button></td>
        </tr>
    <?php else: ?>
    <tr class="align-middle" id="food<?= esc_html($food["id"]) ?>">
        <td><a href="<?= esc_html(food_edit_address($food["id"], $search, $filter)) ?>" class="btn btn-outline-secondary touch-target" title="Edit Food" aria-label="Edit the food <?= esc_html($food["name"]) ?> and its diets"><?= edit_icon("../") ?></a></td>
        <td data-label="Food" class="fw-bold"><?= esc_html($food["name"]) ?></td>
        <td data-label="Category"><?= esc_html($food["category"]) ?></td>
        <td data-label="Excluded By" class="labels-cell"><?= food_diet_labels($dietNames[(int) $food["id"]] ?? [], $food["name"]) ?></td>
        <td class="text-end">
            <?php $deleteReason = check_food_deletable($connect, $food); ?>   <!-- The reason the food can't be deleted (a recipe uses it, or a diet has no other food), or an empty text. -->
            <button type="button" class="btn btn-outline-danger touch-target" title="Delete Food" aria-label="Delete <?= esc_html($food["name"]) ?>" data-bs-toggle="modal" data-bs-target="#deleteFood<?= esc_html($food["id"]) ?>"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
            <?php if ($deleteReason !== ""): ?>
                <?= refused_popup("deleteFood" . $food["id"], "Can't Delete This Food", $deleteReason, false) ?>
            <?php else: ?>
                <?= confirm_popup("deleteFood" . $food["id"], "Confirmation: Delete This Food?", "\"" . $food["name"] . "\" is deleted and taken out of the diets that exclude it. No recipe uses it.", "Delete Food", "delete", food_delete_address($food["id"], $search, $filter), true, food_password_error($problem, $food["id"])) ?>
            <?php endif; ?>
        </td>
    </tr>
    <?php endif; ?>
<?php endforeach; ?>
<?= admin_table_end() ?>

<!-- Under the list: a note when nothing matches. -->
<?php if ($foods === []): ?>
    <p>No food found.</p>
<?php endif; ?>

<?= label_popup("../") ?>   <!-- The popup that a "+ N" button opens. -->
<script src="../js/name_menu.js" defer></script>   <!-- Runs the menus of the names in the text filters. -->
<script src="../js/food_diets.js" defer></script>   <!-- Runs the Excluded By menu. -->
<script src="../js/recipe_filters.js" defer></script>   <!-- Runs the Category menu, the same checklist as the Foods menu of Search Recipes. -->

<?php
show_footer();
