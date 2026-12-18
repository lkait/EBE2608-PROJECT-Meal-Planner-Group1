<?php
/* ========== Recipe form: Add Recipe & Edit Recipe ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";          // The header & footer of every page.
require_once "../includes/popup.php";           // Builds the confirm popup of the Delete button.
require_once "../includes/form_field.php";      // Builds one form row: label, field, server message, & hint.
require_once "../includes/recipe_checks.php";   // The server checks of the recipe's values, & their limits.
require_once "../includes/recipe_save.php";     // Saves the image & the whole recipe.
require_once "../includes/recipe_rows.php";     // Reads & shows the ingredient rows & the steps.
require_once "../includes/recipe_read.php";     // Reads the recipe to edit, its ingredient rows, & its steps.
require_once "../includes/escape.php";          // Loads esc_html(), which makes every printed value safe.
require_once "../includes/flash_messages.php";   // Keeps & takes the messages shown once on the next page load.
require_once "../includes/recipe_filters.php";   // Builds the Foods menu of the ingredient rows.
require_once "../includes/recipe_search.php";    // Reads every food with its category for the Foods menu.

$connect = connect_database();
$account = check_access($connect, "../", "user");                                 // Sends a Visitor to Log In: returns the logged-in account's id, name, & role.

/* ========== Add Recipe or Edit Recipe ========== */

$isEdit = isset($_GET["id"]);   // An id in the address opens Edit Recipe, & no id opens Add Recipe.
$recipe = null;                 // The recipe to edit, or null for Add Recipe.

// Edit Recipe, on every visit & every send: reads the recipe & checks that the account may change it.
if ($isEdit) {
    $recipe = read_recipe($connect, read_recipe_id($_GET["id"]));   // The recipe with its author, or null for a wrong or deleted id.

    // A wrong or deleted recipe address: back to Recipes with the message, & nothing else runs.
    if ($recipe === null) {
        keep_message("error", "This recipe doesn't exist.");
        header("Location: recipes.php");
        exit;
    }

    // Someone else's recipe, for a user who is not an admin: back to the recipe page with the message, & nothing changes.
    if (!can_change_recipe($account, $recipe)) {
        keep_message("error", "You can only edit your own recipes.");
        header("Location: details.php?id=" . $recipe["id"]);
        exit;
    }
}

// Edit Recipe: the planned meals that hold the recipe, for the Delete popup's text, & the problem kept by a refused delete, which opens the popup again after a wrong password.
$mealCount = 0;
$passwordProblem = null;
if ($isEdit) {
    $mealCount = (int) read_planned_meal_count($connect, $recipe["id"]);   // How many planned meals hold the recipe.
    $passwordProblem = take_flash("recipe_delete_problem");                       // The kept problem, or null: taken once, so it shows once.
}

// The name shown as the recipe's creator: the logged-in account for a new recipe, the saved creator for Edit Recipe, or "Creator removed" once that account is deleted.
if (!$isEdit) {
    $creatorName = $account["first_name"] . " " . $account["last_name"];
} elseif ($recipe["first_name"] === null) {
    $creatorName = "Creator removed";
} else {
    $creatorName = $recipe["first_name"] . " " . $recipe["last_name"];
}

/* ========== Reading the form ========== */

// On call with a field name, returns the text sent in that field: an empty text on the first visit, or when the value sent is not a text.
function read_sent_text($fieldName)
{
    $value = $_POST[$fieldName] ?? "";
    return is_string($value) ? $value : "";
}

// On call with a file field name, returns the file sent in that field: "no file" on the first visit, or when what was sent is not 1 file.
function read_sent_file($fieldName)
{
    $file = $_FILES[$fieldName] ?? null;
    if (!is_array($file) || !is_int($file["error"] ?? null)) {
        return ["error" => UPLOAD_ERR_NO_FILE];
    }
    return $file;
}

// The typed values after a send, so the form keeps them when the save fails. Spaces around each value & thousands commas are dropped, as the browser's checks drop them.
$title = trim(read_sent_text("title"));
$servings = remove_thousands_commas(trim(read_sent_text("servings")));
$minutes = remove_thousands_commas(trim(read_sent_text("minutes")));
$image = read_sent_file("image");
$ingredients = read_ingredient_rows();          // The ingredient rows, in the form's order.
$instructions = read_instruction_rows();        // The steps' texts, in the form's order.
$units = load_units($connect);                  // The choices of every unit list, by id.
$allFoods = read_filter_foods($connect);        // Every food with its category, for the Foods menu.
$foodNames = array_column($allFoods, "name", "id");   // Every food's name by id, so a row shows the food its id points to.
$removeImage = isset($_POST["remove_image"]);   // True when Remove Image is ticked in Edit Recipe.

// Edit Recipe before a send with Save Recipe: the saved values, ingredient rows, & steps fill the form.
if ($isEdit && !isset($_POST["save"])) {
    $title = $recipe["title"];
    $servings = (string) $recipe["servings"];
    $minutes = (string) $recipe["minutes"];
    $ingredients = read_form_ingredients($connect, $recipe["id"]);
    $instructions = array_column(read_steps($connect, $recipe["id"]), "description");
}

/* ========== Saving ========== */

$messages = [];               // The message for each wrong basic field, by field name: empty on the first visit & when every field is right.
$ingredientMessages = [];     // The messages of each wrong ingredient row, by the row's place.
$listMessages = [];           // The message under each wrong list, by list name: "ingredients" or "instructions".
$instructionMessages = [];    // The message of each wrong step, by the step's place.

// PHP drops a whole send over its own size limit, so a send that arrives empty held an image far over the limit.
if ($_SERVER["REQUEST_METHOD"] === "POST" && $_POST === []) {
    if ($isEdit) {
        keep_message("error", "The image was too large to send, so nothing was saved. Please choose an image up to " . IMAGE_MAX_MB . " MB.");
    } else {
        keep_message("error", "The image was too large to send, so the form is empty again. Please fill in the form again and choose an image up to " . IMAGE_MAX_MB . " MB.");
    }
}

// On a send with Save Recipe, checks every field & row, then saves the image & the whole recipe: Goes to the recipe list after a new recipe, to the recipe page after an edit, or shows the form again with its messages.
if (isset($_POST["save"])) {
    $messages = check_recipe_basics($title, $servings, $minutes);   // Keeps only the fields that have a message.
    $imageCheck = check_image($image);
    if ($imageCheck !== "") {
        $messages["image"] = $imageCheck;
    }
    $ingredientMessages = check_ingredient_rows($ingredients, $units, load_food_ids($connect));
    $instructionMessages = check_instruction_rows($instructions);
    $listMessages = check_row_counts(count($ingredients), count($instructions));
    $isAllRight = $messages === [] && $ingredientMessages === [] && $instructionMessages === [] && $listMessages === [];

    if (!$isAllRight) {
        // The browser can't keep a chosen file when the form shows again, so a right image must be chosen once more.
        if ($image["error"] === UPLOAD_ERR_OK && !isset($messages["image"])) {
            $messages["image"] = "Please choose the image again.";
        }
        // The message at the top, since a wrong row can sit far below.
        keep_message("error", "Nothing was saved. Please correct the values marked below. Every value stays in the form.");
    }

    // A new recipe: saves the image & the recipe in one go, with the logged-in account as its creator (never a value from the form).
    if ($isAllRight && !$isEdit) {
        $basics = ["title" => $title, "servings" => read_whole_number($servings), "minutes" => read_whole_number($minutes)];
        $recipeId = save_new_recipe($connect, $account["id"], $basics, $ingredients, $instructions, $image);

        if ($recipeId !== false) {
            keep_message("success", "The recipe \"" . $title . "\" has been saved.");
            header("Location: recipes.php");
            exit;
        }
        keep_message("error", "The recipe could not be saved. Please try again.");
        if ($image["error"] === UPLOAD_ERR_OK) {
            $messages["image"] = "Please choose the image again.";
        }
    }

    // An edited recipe: saves a new image, then the changes, & the author stays as saved.
    if ($isAllRight && $isEdit) {
        $newImage = save_image($image);   // The new image's name, null when none was chosen, or false when the save fails.

        // The image the recipe keeps: the new one, none when Remove Image is ticked, or the saved one.
        if ($newImage !== null) {
            $imageName = $newImage;
        } elseif ($removeImage) {
            $imageName = null;
        } else {
            $imageName = $recipe["image"];
        }
        $values = ["title" => $title, "servings" => read_whole_number($servings), "minutes" => read_whole_number($minutes), "image" => $imageName];
        $isSaved = $newImage !== false && update_recipe($connect, $recipe["id"], $values, $ingredients, $instructions);

        if ($isSaved) {
            // The old image file goes once the recipe no longer uses it.
            if ($imageName !== $recipe["image"]) {
                delete_image($recipe["image"]);
            }
            keep_message("success", "The recipe \"" . $title . "\" has been saved.");
            header("Location: details.php?id=" . $recipe["id"]);
            exit;
        }

        // An edit that wasn't saved leaves no new image behind, & the saved image stays.
        if ($newImage !== false) {
            delete_image($newImage);
        }
        keep_message("error", "The recipe could not be saved. Please try again.");
        if ($image["error"] === UPLOAD_ERR_OK) {
            $messages["image"] = "Please choose the image again.";
        }
    }
}

$imageMessage = $messages["image"] ?? "";                     // The server's message for the image, or an empty text.
$imageInvalid = $imageMessage === "" ? "" : " is-invalid";    // The red edge for an image with a message.
$hasSavedImage = $isEdit && $recipe["image"] !== null && $recipe["image"] !== "";   // True in Edit Recipe when the recipe has an image.

// The rows to show: the sent ones, or 1 empty row of each on the first visit, since a list always keeps 1 row.
$shownIngredients = $ingredients !== [] ? $ingredients : [array_fill_keys(INGREDIENT_FIELDS, "")];
$shownInstructions = $instructions !== [] ? $instructions : [""];

// On call with an element id & a message, prints the message under a list of rows: Prints nothing for an empty message.
function show_list_message($elementId, $message)
{
    if ($message !== "") {
        echo '<div id="' . esc_html($elementId) . '" class="invalid-feedback d-block mb-2" role="alert">' . esc_html($message) . '</div>';
    }
}

// The page's name, Navbar link, & way back: Add Recipe goes back to the recipe list, Edit Recipe to the recipe page.
if ($isEdit) {
    show_header("../", "Edit Recipe", "recipes", true, $account["is_admin"], $account["first_name"]);
    $cancelAddress = "details.php?id=" . $recipe["id"];
} else {
    show_header("../", "Add Recipe", "recipe_form", true, $account["is_admin"], $account["first_name"]);
    $cancelAddress = "recipes.php";
}
?>

<link href="../css/recipe_filters.css" rel="stylesheet">   <!-- The look of the Foods menu. -->

<!-- Edit Recipe's way back to the recipe page, with the page's name on the same line: the Navbar names Add Recipe only. -->
<?php if ($isEdit) { ?>
    <div class="d-flex justify-content-between align-items-center gap-3 page-first-line">

        <!-- The link shows the saved recipe name, also while a refused save shows the typed one. -->
        <a href="details.php?id=<?= esc_html($recipe["id"]) ?>" class="fw-semibold text-decoration-none text-break">&larr; <?= esc_html($recipe["title"]) ?></a>
        <span class="fw-semibold text-nowrap">Edit Recipe</span>
    </div>
<?php } ?>

<!-- The key to the stars after the labels. -->
<p class="text-body-secondary page-first-line">* required.</p>

<!-- The form sends to this page, checked by the shared form checks first. "multipart/form-data" lets the image file go along. -->
<form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>

    <!-- How to type a number, as the browser & the server read it. -->
    <p class="small text-body-secondary bg-body-secondary rounded p-2">Numbers use a point for decimals, like 0.5. A comma is allowed in thousands, like 1,000.</p>

    <!-- The first part: the recipe name, servings, cooking time, & image. -->
    <h2 class="h4">1 Details</h2>
    <p class="small text-body-secondary">By <?= esc_html($creatorName) ?></p>

    <!-- 2 columns on a wide screen, 1 on a phone, with a gap between them. -->
    <div class="row g-4">

        <!-- Right on a wide screen, on top on a phone: the recipe name, serves, time, & the image field. -->
        <div class="col-lg-6 order-lg-2">
            <?= form_field("Recipe Name *", "title", "text", $title, 'required maxlength="' . TITLE_MAX_LENGTH . '" data-name="recipe name"', "Up to " . TITLE_MAX_LENGTH . " characters.", $messages["title"] ?? "") ?>

            <!-- Serves & time side by side from a small screen up, since both are short numbers. -->
            <div class="row">
                <div class="col-sm-6">
                    <?= form_field("Serves *", "servings", "text", $servings, 'required inputmode="numeric" data-min="' . SERVINGS_MIN . '" data-max="' . SERVINGS_MAX . '" data-step="1" data-name="servings"', "A whole number from " . number_format(SERVINGS_MIN) . " to " . number_format(SERVINGS_MAX) . ".", $messages["servings"] ?? "") ?>
                </div>
                <div class="col-sm-6">
                    <?= form_field("Time (Minutes) *", "minutes", "text", $minutes, 'required inputmode="numeric" data-min="' . MINUTES_MIN . '" data-max="' . MINUTES_MAX . '" data-step="1" data-name="cooking time"', "A whole number from " . number_format(MINUTES_MIN) . " to " . number_format(MINUTES_MAX) . ".", $messages["minutes"] ?? "") ?>
                </div>
            </div>

            <!-- The image field with its bin. Its message box is always there, so the browser's message has its place. -->
            <div class="mb-3">
                <label for="image" class="form-label">Image</label>

                <!-- Edit Recipe with a saved image: the image, kept unless a new image is chosen or Remove Image is ticked. -->
                <?php if ($hasSavedImage) { ?>
                    <div class="ratio ratio-4x3 w-50 mb-2">
                        <img src="../images/recipes/<?= esc_html($recipe["image"]) ?>" class="object-fit-cover rounded" alt="The saved image">
                    </div>
                    <div class="form-check mb-2">
                        <input type="checkbox" class="form-check-input" id="remove_image" name="remove_image" value="1"<?= esc_html($removeImage ? " checked" : "") ?>>
                        <label for="remove_image" class="form-check-label">Remove Image</label>
                    </div>
                <?php } ?>

                <div class="d-flex gap-2 align-items-start">
                    <div class="flex-grow-1">
                        <input type="file" class="form-control<?= esc_html($imageInvalid) ?>" id="image" name="image" accept="<?= implode(",", array_keys(IMAGE_TYPES)) ?>" data-max-mb="<?= IMAGE_MAX_MB ?>" data-preview="image_preview" aria-describedby="image_hint">
                        <div class="invalid-feedback"><?= esc_html($imageMessage) ?></div>
                    </div>
                    <button type="button" class="btn btn-outline-danger" data-clear-image="image" title="Delete Image" aria-label="Delete Image"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
                </div>
                <div id="image_hint" class="form-text">JPG, PNG, or WebP, up to <?= IMAGE_MAX_MB ?> MB. <?= esc_html($hasSavedImage ? "A new image takes the saved one's place." : "No image: the default picture.") ?></div>
            </div>

            <!-- The uploader's duty for the image's rights, shown before saving. -->
            <p class="fw-semibold">It is my responsibility to ensure that the image is my own or free to use.</p>

            <!-- The hints of the ingredient rows & the steps, shown once for both lists. -->
            <p class="small text-body-secondary mb-1">Type 2 letters of a food & pick it from the list. Ask an admin if a food is missing. State is optional, like chopped or melted.</p>
            <p class="small text-body-secondary mb-0">&uarr; and &darr; move a row. Dragging comes later.</p>
        </div>

        <!-- Left on a wide screen, below on a phone: the chosen image, shown before saving. -->
        <div class="col-lg-6 order-lg-1">
            <p class="form-label">Image Preview</p>
            <div id="image_preview" class="ratio ratio-4x3 border rounded bg-body-secondary">
                <div class="d-flex align-items-center justify-content-center">
                    <span class="text-body-secondary" data-preview-empty>Preview</span>
                    <img class="object-fit-cover w-100 h-100 rounded" alt="The chosen image" hidden>
                </div>
            </div>
        </div>
    </div>

    <!-- The second part: the ingredients, each a food from the list, a quantity, a unit, & an optional state. -->
    <h2 class="h4 border-top pt-3 mt-3">2 Ingredients</h2>
    <div id="ingredient_rows" data-rows data-max-rows="<?= INGREDIENTS_MAX ?>" data-row-name="ingredients">
        <?php foreach ($shownIngredients as $index => $ingredient) {
            show_ingredient_row($index + 1, $ingredient, $ingredientMessages[$index] ?? [], $units, $foodNames);
        } ?>
    </div>
    <?php show_list_message("ingredient_rows_message", $listMessages["ingredients"] ?? ""); ?>
    <button type="button" class="btn btn-outline-secondary" data-row-action="add" data-list="ingredient_rows">+ Add Ingredient</button>
    <span class="small text-body-secondary ms-2" data-row-count="ingredient_rows" aria-live="polite"></span>   <!-- form_rows.js writes the count, like "3 of 99 ingredients". -->

    <!-- The third part: the steps, in order. -->
    <h2 class="h4 border-top pt-3 mt-4">3 Instructions</h2>
    <p class="small text-body-secondary">In order, one step per box.</p>
    <div id="instruction_rows" data-rows data-max-rows="<?= INSTRUCTIONS_MAX ?>" data-row-name="steps">
        <?php foreach ($shownInstructions as $index => $instruction) {
            show_instruction_row($index + 1, $instruction, $instructionMessages[$index] ?? "");
        } ?>
    </div>
    <?php show_list_message("instruction_rows_message", $listMessages["instructions"] ?? ""); ?>
    <button type="button" class="btn btn-outline-secondary" data-row-action="add" data-list="instruction_rows">+ Add Instruction</button>
    <span class="small text-body-secondary ms-2" data-row-count="instruction_rows" aria-live="polite"></span>   <!-- form_rows.js writes the count, like "3 of 250 steps". -->

    <!-- Save Recipe sends the form, Cancel goes back without saving: to the recipe list, or to the recipe page in Edit Recipe. -->
    <!-- The line has 3 fixed places: Save Recipe left, Cancel in the middle, & the bin right, so none is pressed by mistake. -->
    <!-- The line above sits on this wrapper, since a Bootstrap row reaches a little past the page's edges. -->
    <div class="border-top pt-3 mt-3"><div class="row align-items-center">
        <div class="col text-start"><button type="submit" name="save" class="btn btn-primary text-nowrap">Save Recipe</button></div>
        <div class="col text-center"><a href="<?= esc_html($cancelAddress) ?>" class="btn btn-outline-secondary">Cancel</a></div>
        <div class="col text-end">
            <?php if (!$isEdit) { ?>   <!-- Add Recipe has nothing to delete yet, so its bin is greyed. -->
                <button type="button" class="btn btn-outline-danger" disabled aria-label="Delete Recipe"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
            <?php } else { ?>   <!-- Edit Recipe: the bin opens the Delete popup, for the author & for an admin. -->
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteRecipe" title="Delete Recipe" aria-label="Delete the recipe <?= esc_html($recipe["title"]) ?>"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
            <?php } ?>
        </div>
    </div></div>
</form>

<!-- The one Foods menu of the ingredient rows: it waits here, outside the form, & opens under the Food field that is pressed. -->
<div><?= foods_filter_menu(["food_in" => [], "food_out" => []], $allFoods, "", "pick", true) ?></div>

<!-- Edit Recipe: the Delete popup, outside the form since a form can't hold a form. It says how many planned meals hold the recipe & asks for the password. -->
<?php if ($isEdit) {
    echo confirm_popup("deleteRecipe", "Confirmation: Delete This Recipe?", recipe_delete_text($recipe, $mealCount), "Delete Recipe", "delete", "recipe_delete.php?id=" . $recipe["id"], true, recipe_problem_text($passwordProblem, "password"));
} ?>

<script src="../js/form_checks.js"></script>     <!-- Checks each field in the browser & shows its message. -->
<script src="../js/image_preview.js"></script>   <!-- Shows the chosen image before saving, & empties the image field. -->
<script src="../js/form_rows.js"></script>       <!-- Adds, moves, & removes the ingredient rows & the steps. -->
<script src="../js/recipe_filters.js" defer></script>   <!-- Runs the Foods menu, fills the row of a picked food, & checks that each row has a food. -->

<?php
show_footer();
