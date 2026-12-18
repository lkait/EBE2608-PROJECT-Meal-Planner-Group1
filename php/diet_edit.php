<?php
/* ========== Add & Edit Diet: the admin's page for one diet, with its name, its description, & a tick for each food it excludes ========== */

require_once "../includes/db_connect.php";     // Opens the database connection.
require_once "../includes/access_check.php";   // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";         // The header & footer of every page.
require_once "../includes/popup.php";          // Builds the confirm popup.
require_once "../includes/form_field.php";     // Builds one form row: label, field, server message, & hint.
require_once "../includes/diet_read.php";      // Reads the diet an id points to, & the foods.
require_once "../includes/diet_checks.php";    // Reads the values sent, & builds the addresses.
require_once "../includes/diet_save.php";      // Adds & saves a diet with its foods.
require_once "../includes/diet_form.php";      // Builds the foods table of the form.
require_once "../includes/recipe_search.php";  // Reads every food by name, for the Foods menu.
require_once "../includes/escape.php";         // Loads esc_html(), which makes every printed value safe.
require_once "../includes/flash_messages.php";   // Keeps & takes the messages shown once on the next page load.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.

$filter = read_diet_filter($_GET);                                        // The filter of the list the page came from, so Save & Cancel go back to it.
$problem = take_flash("diet_delete_problem");                                    // The wrong password that diet_delete.php kept, or null: shown once, in this page's popup.
$hasId = array_key_exists("id", $_GET);                                   // True for Edit Diet, false for Add Diet.
$diet = $hasId ? read_diet($connect, read_diet_id($_GET["id"])) : null;   // The diet the id points to, or null for Add Diet, no id, a wrong id, or a deleted diet.

// A diet that is not there (a wrong address, or deleted since the list was opened): the message is kept, & the admin goes back to the list.
if ($hasId && $diet === null) {
    keep_message("error", diet_missing_message());
    header("Location: " . diets_list_address($filter));
    exit;
}

$name = $diet["name"] ?? "";   // The values the form starts with: the saved ones, or empty for Add Diet.
$description = $diet["description"] ?? "";
$tickedIds = $diet === null ? [] : read_diet_food_ids($connect, (int) $diet["id"]);
$errors = [];   // The messages by field after a refused save.

// A change comes only as a form (POST): saves the diet with its foods, then goes to the list when it worked or shows this page again with the sent values & the messages when it did not.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = read_diet_name($_POST["name"] ?? "");                            // The typed name without spaces at both ends, or an empty text.
    $sentDescription = read_diet_description($_POST["description"] ?? "");   // The typed description, or null for a wrong value.
    $sentFoods = read_diet_food_ids_sent($_POST["foods"] ?? null);           // The ticked foods, an empty list for none, or null for a wrong value.
    $answer = $diet === null ? add_diet($connect, $name, $sentDescription, $sentFoods) : save_diet($connect, $diet, $name, $sentDescription, $sentFoods);

    if ($answer["type"] === "success") {
        keep_message("success", $answer["text"]);
        header("Location: " . diets_list_address($filter));
        exit;
    }

    keep_message("error", $answer["text"]);   // Shown under the title on this page load.
    $errors = $answer["errors"];
    $description = $sentDescription ?? "";
    $tickedIds = $sentFoods ?? [];
}

$foods = read_diet_foods($connect);                   // Every food, with its category.
$foodsByName = read_filter_foods($connect);           // The same foods by name, for the Foods menu.
$title = $diet === null ? "Add Diet" : "Edit Diet";   // The page's title & its heading.
$message = take_message();                            // The message of a refused save, shown under the title only when there is one.

show_header("../", $title, "dashboard", true, $account["is_admin"], $account["first_name"]);
?>
<link href="../css/diets.css" rel="stylesheet">            <!-- The style of the foods table & the Save line. -->
<link href="../css/recipe_filters.css" rel="stylesheet">   <!-- The look of the Foods menu. -->

<!-- The heading line: the way back on the left, the page's name in the middle, & the total on the right (on its own line on a phone). -->
<div class="diet-heading page-first-line">
    <a href="<?= esc_html(diets_list_address($filter)) ?>" class="fw-bold text-decoration-none">&larr; Diets</a>
    <h1 class="h3 m-0"><?= esc_html($title) ?></h1>
    <strong data-diet-total><?= esc_html(diet_total_text(count($tickedIds), count($foods))) ?></strong>
</div>

<!-- The message of a refused save: shown only when there is one. -->
<?php show_message($message); ?>

<!-- The Foods menu's own form: empty & never sent, so its In & Out boxes don't change the diet. -->
<form id="dietFoodsFilter"></form>

<form method="POST" action="<?= esc_html(diet_edit_address($diet === null ? null : $diet["id"], $filter)) ?>" class="needs-validation" novalidate data-diet-form>
    <div class="row">
        <div class="col-lg-4">
            <?= form_field("Diet Name *", "name", "text", $name, 'required maxlength="' . DIET_NAME_MAX_LENGTH . '" data-name="diet name" data-empty-message="' . esc_html(diet_name_missing_message()) . '"', "Up to " . DIET_NAME_MAX_LENGTH . " characters.", $errors["name"] ?? "") ?>
        </div>
        <div class="col-lg-8">
            <?= form_field("Description", "description", "textarea", $description, 'maxlength="' . DIET_DESCRIPTION_MAX_LENGTH . '"', "Optional. Up to " . DIET_DESCRIPTION_MAX_LENGTH . " characters.", $errors["description"] ?? "") ?>
        </div>
    </div>

    <?= diet_foods_field($foods, $foodsByName, $tickedIds, $errors["foods"] ?? "") ?>

    <!-- The Save line of every form: Save Diet on the left, Cancel in the middle, & the bin on the right, which opens the delete popup (switched off on Add Diet). -->
    <div class="diet-save-line mt-4">
        <div><button type="submit" class="btn btn-primary">Save Diet</button></div>
        <a href="<?= esc_html(diets_list_address($filter)) ?>" class="btn btn-outline-secondary">Cancel</a>
        <div>
            <?php if ($diet === null): ?>
                <button type="button" class="btn btn-outline-danger" disabled title="Delete Diet" aria-label="Delete Diet"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
            <?php else: ?>
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteDiet" title="Delete <?= esc_html($diet["name"]) ?>" aria-label="Delete the diet <?= esc_html($diet["name"]) ?>"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php if ($diet !== null): ?>
    <?= confirm_popup("deleteDiet", "Confirmation: Delete This Diet?", diet_delete_text($diet["name"], (int) $diet["food_count"]), "Delete Diet", "delete", diet_delete_address($diet["id"], $filter, "edit"), true, diet_password_error($problem, $diet["id"])) ?>
<?php endif; ?>

<script src="../js/form_checks.js"></script>   <!-- Checks the name in the browser & shows its message. -->
<script src="../js/recipe_filters.js" defer></script>   <!-- Runs the Foods menu: categories, search, Show, & the closed field's words. -->
<script src="../js/diet_edit.js" defer></script>        <!-- Filters the foods table & keeps the counts. -->

<?php
show_footer();
