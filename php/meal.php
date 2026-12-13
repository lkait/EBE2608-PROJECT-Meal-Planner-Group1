<?php
/* ========== Meal page: plans a new meal, or changes & deletes a meal that exists ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";          // The header & footer of every page.
require_once "../includes/form_field.php";      // Builds one form row: label, field, & message.
require_once "../includes/popup.php";           // The confirm popup (delete a meal) & the refused popup.
require_once "../includes/meal_checks.php";     // Checks the date, meal time, servings, & picked recipes.
require_once "../includes/meal_read.php";       // Reads the slot & the recipes.
require_once "../includes/meal_save.php";       // Saves a new meal & its recipe rows together.
require_once "../includes/meal_change.php";     // Reads, changes, & deletes a meal that exists.

date_default_timezone_set("Europe/Vienna");   // Makes "today" the day in Austria, whatever the server's clock zone is.

$connect = connect_database();
$account = check_access($connect, "../", "user");   // Sends a Visitor to Log In: returns the logged-in account's id, name, & role.
$userId = $account["id"];                           // Every meal read, saved, changed, or deleted below belongs to this user only.

$today = date("Y-m-d");
$isPost = $_SERVER["REQUEST_METHOD"] === "POST";   // True when a button of the form was pressed.

/* ----- Which meal is this? Add mode has none, edit mode has the user's own meal ----- */

$meal = null;   // The meal's row when the page edits a meal, & null when it adds one.

if (isset($_GET["id"])) {
    // The address names a meal (?id=5). read_meal() finds it only when it is this user's own.
    $mealId = read_record_id($_GET["id"]);
    $meal = $mealId === null ? null : read_meal($connect, $userId, $mealId);

    // A meal that doesn't exist or belongs to someone else: a refused popup & a way back, not an error page. Nothing else on the page runs.
    if ($meal === null) {
        show_header("../", "Meal", "planner", true, $account["is_admin"], $account["first_name"]);
        echo refused_popup("mealRefused", "Meal Not Available", "This meal can't be opened. Please go back to the Planner.");
        echo '<a href="planner.php" class="d-inline-block mb-3 fw-semibold text-decoration-none">&larr; Planner</a>';
        show_footer();
        exit;
    }
} elseif (!$isPost) {
    // The address names a slot (?date=...&time=...), like a click in the Planner. A slot with a meal opens that meal for editing.
    $slotDate = read_date($_GET["date"] ?? "");
    $slotTime = read_meal_time($_GET["time"] ?? "");
    if ($slotDate !== null && $slotTime !== null) {
        $foundId = read_meal_id($connect, $userId, $slotDate, $slotTime);
        if ($foundId !== null) {
            $meal = read_meal($connect, $userId, $foundId);
        }
    }
}

$isEdit = $meal !== null;                      // True in edit mode.
$mealId = $isEdit ? (int) $meal["id"] : null;   // The meal's id in edit mode.

/* ----- Delete the whole meal: the confirm popup's button ----- */

// The popup's form was sent. The meal was loaded above only because it is the user's own, & delete_meal() checks the owner again.
if ($isEdit && $isPost && isset($_POST["confirm"])) {
    if (delete_meal($connect, $userId, $mealId)) {
        $_SESSION["message"] = ["type" => "success", "text" => "The meal was deleted."];   // Shown once on the Planner.
        header("Location: planner.php?week=" . urlencode(find_monday($meal["meal_date"])));
    } else {
        $_SESSION["message"] = ["type" => "danger", "text" => "Nothing was deleted. Please try again."];
        header("Location: meal.php?id=" . $mealId);
    }
    exit;
}

/* ----- The values of the form ----- */

$action = "";                // "save" or "search" after a button, & empty on the first visit.
$savedServings = [];         // Edit mode, first visit: the servings saved for each recipe, as [recipe id => servings].

if ($isPost) {
    $action = is_string($_POST["do"] ?? null) ? $_POST["do"] : "";
    $dateValue = is_string($_POST["date"] ?? null) ? $_POST["date"] : "";
    $timeValue = is_string($_POST["meal_time"] ?? null) ? $_POST["meal_time"] : "";
    $searchWord = read_search_word($_POST["search"] ?? "");
    $pickedIds = read_recipe_ids($_POST["picked"] ?? []);   // The recipes in the meal so far, kept in hidden fields.
} elseif ($isEdit) {
    $dateValue = $meal["meal_date"];       // The saved values fill the form the first time.
    $timeValue = $meal["meal_time"];
    $searchWord = "";
    $pickedIds = [];
    foreach (read_meal_recipes($connect, $mealId) as $row) {
        $pickedIds[] = (int) $row["recipe_id"];
        $savedServings[(int) $row["recipe_id"]] = (int) $row["planned"];
    }
} else {
    $dateValue = read_date($_GET["date"] ?? "") ?? $today;            // A missing or wrong date in the address becomes today.
    $timeValue = read_meal_time($_GET["time"] ?? "") ?? "Breakfast";   // A missing or wrong meal time becomes Breakfast.
    $searchWord = "";
    $pickedIds = [];
}

$date = read_date($dateValue);           // The checked date, or null.
$mealTime = read_meal_time($timeValue);   // The checked meal time, or null.

$errors = ["date" => "", "meal_time" => "", "recipes" => "", "find" => "", "save" => ""];   // The messages under the fields, empty when there is none.
$servingsErrors = [];                                                                         // The servings message of each recipe, by recipe id.
$askDelete = false;                                                                           // True when the delete popup must open by itself.

/* ----- Remove a recipe from the meal (no popup: the change is kept only with Save) ----- */

$removeId = read_record_id($_POST["remove"] ?? null);
if ($isPost && $removeId !== null && in_array($removeId, $pickedIds, true)) {
    if ($isEdit && count($pickedIds) === 1) {
        // The last recipe: a meal can't stay with none, so the meal's confirm popup opens & the recipe stays in the list until the user confirms.
        $askDelete = true;
    } else {
        $pickedIds = array_values(array_diff($pickedIds, [$removeId]));
    }
}

/* ----- Add a recipe to the meal ----- */

$addId = read_record_id($_POST["add"] ?? null);
if ($isPost && $addId !== null) {
    if (in_array($addId, $pickedIds, true)) {
        $errors["find"] = "This recipe is already in this meal.";   // A recipe can be in a meal once only.
    } elseif (read_recipe_row($connect, $addId) !== null) {
        $pickedIds[] = $addId;   // A real recipe: it joins the meal, with its own servings until the user changes them.
    }
}

/* ----- The recipes of the meal, read from the database, so only real recipes are used (one deleted meanwhile drops out) ----- */

$pickedRecipes = [];   // The rows of the meal's recipes, in the order they were added.
foreach ($pickedIds as $recipeId) {
    $recipe = read_recipe_row($connect, $recipeId);
    if ($recipe !== null) {
        $pickedRecipes[] = $recipe;
    }
}
$pickedIds = array_column($pickedRecipes, "id");   // The ids that are left.

// The servings shown for a recipe: the typed text after a button, the saved servings the first time an edit opens, or the recipe's own servings for a new recipe.
function typed_servings($recipe, $isPost, $savedServings)
{
    if ($isPost && isset($_POST["servings_" . $recipe["id"]]) && is_string($_POST["servings_" . $recipe["id"]])) {
        return $_POST["servings_" . $recipe["id"]];
    }
    return (string) ($savedServings[(int) $recipe["id"]] ?? $recipe["servings"]);
}

/* ----- The Save button: checks everything, then saves ----- */

// A date or meal time that is not allowed gets its message, but only after Save.
if ($action === "save") {
    if ($date === null) {
        $errors["date"] = "Please enter a real date.";
    }
    if ($mealTime === null) {
        $errors["meal_time"] = "Please choose Breakfast, Lunch, or Dinner.";
    }
}

// Does the user already have ANOTHER meal in the chosen slot? The meal being changed doesn't count against itself.
$slotTaken = false;
if ($action === "save" && $date !== null && $mealTime !== null) {
    $otherId = read_meal_id($connect, $userId, $date, $mealTime);
    $slotTaken = $otherId !== null && $otherId !== $mealId;
}

if ($action === "save" && $date !== null && $mealTime !== null) {
    $toSave = [];   // The recipes to save as [recipe id => servings].

    if (count($pickedRecipes) === 0) {
        if ($isEdit) {
            $askDelete = true;   // An edit left with no recipe deletes the meal, after the confirm popup.
        } else {
            $errors["recipes"] = "Please pick at least 1 recipe.";
        }
    }

    foreach ($pickedRecipes as $recipe) {
        $servings = read_servings($_POST["servings_" . $recipe["id"]] ?? "");
        if ($servings === null) {
            $servingsErrors[$recipe["id"]] = "Please enter a whole number from 1 to 255.";
        } else {
            $toSave[$recipe["id"]] = $servings;
        }
    }

    // Everything is right & the slot is free: saves in one go, then goes to the Planner's week of the meal.
    if (count($pickedRecipes) > 0 && count($servingsErrors) === 0 && !$slotTaken) {
        if ($isEdit) {
            $saved = update_meal($connect, $userId, $mealId, $date, $mealTime, $toSave);
        } else {
            $saved = save_meal($connect, $userId, $date, $mealTime, $toSave);
        }
        if ($saved) {
            $_SESSION["message"] = ["type" => "success", "text" => "The meal was saved."];   // Shown once on the Planner.
            header("Location: planner.php?week=" . urlencode(find_monday($date)));
            exit;
        }
        $errors["save"] = "Nothing was saved. Please try again.";
    }
}

// The recipes to find: a search by title, which never touches the meal's list.
$found = search_recipes($connect, $searchWord);

// The way back & the title: the planner week the meal showed in (edit), or of the chosen date (add).
$backDate = $isEdit ? $meal["meal_date"] : ($date ?? $today);
$weekLink = "planner.php?week=" . urlencode(find_monday($backDate));
$title = "Meal";
if ($date !== null && $mealTime !== null) {
    $title = "Meal: " . date("l d M Y", strtotime($date)) . ", " . $mealTime;
}
$formAction = $isEdit ? "meal.php?id=" . $mealId : "meal.php";   // In edit mode the address keeps the meal's id on every button.

show_header("../", "Meal", "planner", true, $account["is_admin"], $account["first_name"]);
?>

<a href="<?= esc_html($weekLink) ?>" class="d-inline-block mb-3 fw-semibold text-decoration-none">&larr; Planner</a>
<h1 class="h3 mb-4"><?= esc_html($title) ?></h1>

<form method="POST" action="<?= esc_html($formAction) ?>">

    <!-- The button Enter presses in a field. It is the first button on purpose, so Enter searches & never removes a recipe. -->
    <button type="submit" name="do" value="search" class="d-none" tabindex="-1" aria-hidden="true">Search</button>

    <!-- The date & the meal time: filled from the meal or the slot, & changeable. -->
    <div class="row">
        <div class="col-md-6">
            <?= form_field("Date *", "date", "date", $dateValue, "required", "", $errors["date"]) ?>
        </div>
        <div class="col-md-6">
            <?= form_field("Meal Time *", "meal_time", "select", $timeValue, "required", "", $errors["meal_time"], ["Breakfast" => "Breakfast", "Lunch" => "Lunch", "Dinner" => "Dinner"]) ?>
        </div>
    </div>

    <!-- The recipes of the meal: each with its servings & a Remove. A Remove changes the list at once, but only Save keeps it. -->
    <h2 class="h5 mt-3">Recipes In This Meal</h2>
    <p class="small text-body-secondary">Please adjust the serving size for your meal.</p>
    <?php if (count($pickedRecipes) === 0): ?>
        <p>No recipes yet. Please add one from Find Recipe below.</p>
    <?php endif; ?>
    <?php foreach ($pickedRecipes as $recipe): ?>
        <?php
        $servingsValue = typed_servings($recipe, $isPost, $savedServings);   // The typed servings, the saved ones, or the recipe's own.
        $servingsError = $servingsErrors[$recipe["id"]] ?? "";               // This recipe's servings message, or empty.
        ?>
        <div class="border rounded p-3 mb-2">
            <input type="hidden" name="picked[]" value="<?= esc_html($recipe["id"]) ?>">
            <div class="row align-items-start">
                <div class="col-md-6">
                    <div class="fw-semibold"><?= esc_html($recipe["title"]) ?></div>
                    <div class="small text-body-secondary"><?= esc_html($recipe["minutes"]) ?> min &middot; serves <?= esc_html($recipe["servings"]) ?></div>
                </div>
                <div class="col-8 col-md-4">
                    <?= form_field("Servings", "servings_" . $recipe["id"], "number", $servingsValue, 'min="1" max="255"', "", $servingsError) ?>
                </div>
                <div class="col-4 col-md-2 text-end pt-md-4 mt-md-2">
                    <button type="submit" name="remove" value="<?= esc_html($recipe["id"]) ?>" class="btn btn-outline-danger">Remove</button>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if ($errors["recipes"] !== ""): ?>
        <div class="invalid-feedback d-block mb-2"><?= esc_html($errors["recipes"]) ?></div>
    <?php endif; ?>

    <!-- Find Recipe: a search by title. Search reloads the page & keeps the list above as it is now. -->
    <h2 class="h5 mt-4">Find Recipe</h2>
    <div class="row align-items-start">
        <div class="col-md-8">
            <?= form_field("Recipe Name", "search", "text", $searchWord, 'maxlength="100"', "Part of a title, like cur.", "") ?>
        </div>
        <div class="col-md-4 pt-md-4 mt-md-2">
            <button type="submit" name="do" value="search" class="btn btn-secondary">Search</button>
        </div>
    </div>

    <?php if (count($found) === 0): ?>
        <p>No recipes found.</p>
    <?php endif; ?>
    <?php foreach ($found as $recipe): ?>
        <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-center gap-2">
            <div>
                <div class="fw-semibold"><?= esc_html($recipe["title"]) ?></div>
                <div class="small text-body-secondary"><?= esc_html($recipe["minutes"]) ?> min &middot; serves <?= esc_html($recipe["servings"]) ?></div>
            </div>
            <button type="submit" name="add" value="<?= esc_html($recipe["id"]) ?>" class="btn btn-outline-secondary">+ Add</button>
        </div>
    <?php endforeach; ?>

    <!-- The messages under the list: a recipe that is in the meal already, or a save that failed. -->
    <?php if ($errors["find"] !== ""): ?>
        <div class="invalid-feedback d-block mb-2"><?= esc_html($errors["find"]) ?></div>
    <?php endif; ?>
    <?php if ($errors["save"] !== ""): ?>
        <div class="invalid-feedback d-block mb-2"><?= esc_html($errors["save"]) ?></div>
    <?php endif; ?>

    <!-- The buttons in their fixed places: Save on the left, Cancel in the middle, & Delete Meal on the right (edit mode only). -->
    <div class="d-flex justify-content-between mt-4">
        <div><button type="submit" name="do" value="save" class="btn btn-primary">Save</button></div>
        <div><a href="<?= esc_html($weekLink) ?>" class="btn btn-outline-secondary">Cancel</a></div>
        <div>
            <?php if ($isEdit): ?>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteMeal">Delete Meal</button>
            <?php endif; ?>
        </div>
    </div>
</form>

<!-- The delete popup, outside the form (a form can't sit inside a form). No password: a planned meal is easy to make again (rule 19.12). -->
<?php if ($isEdit): ?>
    <?php
    $deleteText = "This deletes the meal & its servings from your planner. The recipes themselves stay.";
    if ($askDelete) {
        $deleteText = "This is the last recipe of the meal, so the meal is deleted with it. The recipe itself stays.";
    }
    ?>
    <?= confirm_popup("deleteMeal", "Delete Meal", $deleteText, "Delete Meal", "delete", $formAction) ?>
    <?php if ($askDelete): ?>
        <?= popup_open_on_load("deleteMeal") ?>
    <?php endif; ?>
<?php endif; ?>

<!-- A slot that already has another meal of the user: a popup says so, & nothing was saved. -->
<?php if ($slotTaken): ?>
    <?= refused_popup("slotTaken", "Slot Taken", "You already have a meal on this date at this meal time.") ?>
<?php endif; ?>

<?php
show_footer();
