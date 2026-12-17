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
require_once "../includes/recipe_search.php";   // Reads the diets each recipe fits.
require_once "../includes/recipe_list_view.php";   // Builds the recipe list, which loads the labels with "+ N" for the rest.
require_once "../includes/week_view.php";       // Prints the week line & one week of the user's meals.
require_once "../includes/servings_stepper.php";   // Builds Adjust Servings, the - & + buttons around the servings field.
require_once "../includes/escape.php";          // Loads esc_html(), which makes every printed value safe.
require_once "../includes/food_read.php";       // Reads every diet for the Diets filter.
require_once "../includes/form_checks.php";     // Reads the typed text of a filter.
require_once "../includes/recipe_filters.php";   // Reads the Time & Foods filters sent.
require_once "../includes/recipe_checks.php";    // Loads SERVINGS_MIN & SERVINGS_MAX, the servings limits of the messages.
require_once "../includes/dates.php";           // Finds a week's Monday & counts days.
require_once "../includes/flash_messages.php";   // Keeps & takes the messages shown once on the next page load.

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
        echo '<a href="planner.php" class="d-inline-flex align-items-center touch-link page-first-line fw-semibold text-decoration-none">&larr; Planner</a>';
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
        keep_message("success", "The meal was deleted.");   // Shown once on the Planner.
        header("Location: planner.php?week=" . urlencode(find_monday($meal["meal_date"])));
    } else {
        keep_message("danger", "Nothing was deleted. Please try again.");
        header("Location: meal.php?id=" . $mealId);
    }
    exit;
}

/* ----- The values of the form ----- */

$action = "";                // "save", "move", or "search" after a button, & empty on the first visit.
$savedServings = [];         // Edit mode, first visit: the servings saved for each recipe, as [recipe id => servings].

if ($isPost) {
    $action = is_string($_POST["do"] ?? null) ? $_POST["do"] : "";
    $dateValue = is_string($_POST["date"] ?? null) ? $_POST["date"] : "";
    $timeValue = is_string($_POST["meal_time"] ?? null) ? $_POST["meal_time"] : "";
    $searchWord = read_filter_text($_POST["phone_search"] ?? "", null);   // The phone's own search box, which has its own list, kept whole.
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
    // The Navbar's "+ Add Meal" sends no date & no time: the page opens on the user's next free slot.
    if (!isset($_GET["date"]) && !isset($_GET["time"])) {
        $freeSlot = read_next_free_slot($connect, $userId, $today, (int) date("G"));
        $dateValue = $freeSlot["date"];
        $timeValue = $freeSlot["time"];
    }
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

/* ----- Move a recipe up or down (kept only with Save) ----- */

// The arrow of a row was pressed ("up:5" or "down:5"): the recipe swaps places with its neighbor in the list, so the list below shows the new order.
$shiftWord = is_string($_POST["shift"] ?? null) ? $_POST["shift"] : "";
if ($isPost && preg_match('/^(up|down):(\d+)$/', $shiftWord, $shiftParts) === 1) {
    $from = array_search((int) $shiftParts[2], $pickedIds, true);   // The place of the recipe in the list, or false when it is not in the meal.
    $to = $shiftParts[1] === "up" ? $from - 1 : $from + 1;           // The place of its neighbor.
    if ($from !== false && isset($pickedIds[$to])) {
        [$pickedIds[$from], $pickedIds[$to]] = [$pickedIds[$to], $pickedIds[$from]];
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

// The diets every recipe of the meal fits, for the line under the title. It follows the recipes picked now, saved or not.
$dietsByRecipe = read_diet_names_by_recipe($connect);   // The diets each recipe fits, for the meal's line & for each row.
$foodsByRecipe = read_food_names_by_recipe($connect);   // The foods each recipe uses, for each row.
$mealDiets = find_meal_diets($dietsByRecipe, $pickedIds);

// The servings shown for a recipe: the typed text after a button, the saved servings the first time an edit opens, or the recipe's own servings for a new recipe.
function typed_servings($recipe, $isPost, $savedServings)
{
    if ($isPost && isset($_POST["servings_" . $recipe["id"]]) && is_string($_POST["servings_" . $recipe["id"]])) {
        return $_POST["servings_" . $recipe["id"]];
    }
    return (string) ($savedServings[(int) $recipe["id"]] ?? $recipe["servings"]);
}

/* ----- The Save button: checks everything, then saves ----- */

// Save & Move both check the slot: Move sets the slot without saving, so the page shows the same messages Save would.
$checksSlot = in_array($action, ["save", "move"], true);

// A date or meal time that is not allowed gets its message, but only after Save or Move.
if ($checksSlot) {
    if ($date === null) {
        $errors["date"] = "Please enter a real date.";
    }
    if ($mealTime === null) {
        $errors["meal_time"] = "Please choose Breakfast, Lunch, or Dinner.";
    }
}

// Does the user already have ANOTHER meal in the chosen slot? The meal being changed doesn't count against itself.
// In add mode that meal is the one the recipes join, so it is kept in $joinId.
$slotTaken = false;   // True when an edit asks for a slot that holds another meal: refused.
$joinId = null;       // The user's meal in the chosen slot, when a new meal would land on it.
if ($checksSlot && $date !== null && $mealTime !== null) {
    $otherId = read_meal_id($connect, $userId, $date, $mealTime);
    if ($isEdit) {
        $slotTaken = $otherId !== null && $otherId !== $mealId;
    } else {
        $joinId = $otherId;
    }
}

// A recipe the slot's meal holds already is refused, not added twice: nothing is saved.
$alreadyIn = false;
if ($joinId !== null) {
    foreach (read_meal_recipes($connect, $joinId) as $row) {
        if (in_array((int) $row["recipe_id"], $pickedIds, true)) {
            $alreadyIn = true;
        }
    }
    if ($alreadyIn) {
        $errors["save"] = "This recipe is already in this meal.";
    }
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
            $servingsErrors[$recipe["id"]] = "Please enter a whole number from " . SERVINGS_MIN . " to " . SERVINGS_MAX . ".";
        } else {
            $toSave[$recipe["id"]] = $servings;
        }
    }

    // Everything is right & the slot is free or joined: saves in one go, then goes to the Planner's week of the meal.
    if (count($pickedRecipes) > 0 && count($servingsErrors) === 0 && !$slotTaken && !$alreadyIn) {
        $savedText = "The meal was saved.";
        if ($isEdit) {
            $saved = update_meal($connect, $userId, $mealId, $date, $mealTime, $toSave);
        } elseif ($joinId !== null) {
            // The slot has a meal already: the recipes join it (none of them is in it yet, checked above).
            $saved = join_meal($connect, $userId, $joinId, $toSave);
            $savedText = "The recipe was added to your meal.";
        } else {
            $saved = save_meal($connect, $userId, $date, $mealTime, $toSave);
        }
        if ($saved) {
            keep_message("success", $savedText);   // Shown once on the Planner.
            header("Location: planner.php?week=" . urlencode(find_monday($date)));
            exit;
        }
        $errors["save"] = "Nothing was saved. Please try again.";
    }
}

// The recipes to find on a phone: a search by title, which never touches the meal's list.
$found = search_recipes($connect, $searchWord);

// The recipes to find on a wide screen: the list of Search Recipes, with the same filters & the same read. The filters are sent with this page's form, so Apply keeps the meal as it is. Clear, or a first visit, shows every recipe.
$allDiets = read_diets($connect);          // Every diet, for the tick boxes.
$allFoods = read_filter_foods($connect);   // Every food, for the Foods filter.
$sent = ($isPost && $action !== "clear") ? $_POST : [];   // The values the filters take: those just sent, or none.
$filters = array_merge([
    "search" => read_filter_text($sent["search"] ?? ""),                       // Text typed in Recipe Name.
    "creator" => read_filter_text($sent["creator"] ?? ""),                     // Text typed in Creator.
    "serves" => read_filter_text($sent["serves"] ?? ""),                       // Text typed in Serves.
    "diets" => recipe_list_read_diet_ids($sent["diet"] ?? [], $allDiets),      // The ticked diets' ids.
], read_time_and_food_filters($sent, $allFoods));   // The Time choice, the included & excluded foods, & Any or Every Food & Diet.
$listRecipes = read_recipe_search($connect, $filters, $allDiets, $allFoods, 0);   // The recipes of every user that fit every filter, newest first.
$tickedNames = ticked_diet_names($allDiets, $filters["diets"]);                  // The ticked diets' names, to say what was checked.
$listHint = count($tickedNames) > 0 ? diets_checked_sentence($tickedNames, $filters["diet_mode"]) : "* matches any letters, ? matches one letter.";
$listOptions = ["form" => "meal_form", "add" => true, "title" => "Find Recipe", "names" => read_filter_names($connect, $filters, $allDiets, $allFoods, 0)];   // The list sits inside this page's form, with "+ Add" in each row, its title on the title line, & the names of its menus.

// The way back & the title: the planner week the meal showed in (edit), or of the chosen date (add).
$backDate = $isEdit ? $meal["meal_date"] : ($date ?? $today);
$weekLink = "planner.php?week=" . urlencode(find_monday($backDate));
$title = "Meal";
if ($date !== null && $mealTime !== null) {
    $title = "Meal: " . date("l d M Y", strtotime($date)) . ", " . $mealTime;
}
$formAction = $isEdit ? "meal.php?id=" . $mealId : "meal.php";   // In edit mode the address keeps the meal's id on every button.

// The week under Find Recipe on a wide screen: the week of the meal's slot, or the week in the address (?week=...) after an arrow was clicked without the script.
$shownMonday = find_monday(read_date($_GET["week"] ?? "") ?? ($date ?? $today));

// Only this user's recipes of the shown week.
$shownWeek = read_week_meals($connect, $userId, $shownMonday);
$thisMonday = find_monday($today);   // The Monday of the current week, which Today goes back to.

// The address the arrows & Today open without the script: this page with the meal's id (edit) or its slot (add), then the week.
$weekPage = $isEdit ? "meal.php?id=" . $mealId . "&" : "meal.php?";
if (!$isEdit && $date !== null && $mealTime !== null) {
    $weekPage .= "date=" . urlencode($date) . "&time=" . urlencode($mealTime) . "&";
}

$navPage = $isEdit ? "planner" : "meal";   // The Navbar marks Planner while a meal is edited, & + Add Meal while one is added.
show_header("../", "Meal", $navPage, true, $account["is_admin"], $account["first_name"]);
?>

<!-- The way back to the Planner's week, with the page's title in the middle of the same line. -->
<div class="d-flex flex-wrap align-items-center gap-3 page-first-line">
    <a href="<?= esc_html($weekLink) ?>" class="d-inline-flex align-items-center touch-link fw-semibold text-decoration-none">&larr; Planner</a>
    <h1 class="h5 mb-0 flex-grow-1 text-center"><?= esc_html($title) ?></h1>
</div>

<!-- The diets every recipe of the meal fits: the chips stay on 1 line, then "+ N". No line while no diet is shared. -->
<?php if (count($mealDiets) > 0): ?>
    <div class="d-flex align-items-center gap-2 mb-3" data-meal-diets>
        <strong class="text-nowrap">Diet-friendly for:</strong>
        <?= fit_chips($mealDiets, "Diets", "This Meal") ?>
    </div>
<?php endif; ?>

<form id="meal_form" method="POST" action="<?= esc_html($formAction) ?>">

    <!-- The button Enter presses in a field. It is the first button on purpose, so Enter searches & never removes a recipe. -->
    <button type="submit" name="do" value="search" class="d-none" tabindex="-1" aria-hidden="true">Search</button>

    <!-- The recipes of the meal: each with its servings & its bin. The bin takes the recipe out of the list at once, but only Save keeps it. -->
    <p class="small text-body-secondary text-center">Please adjust the serving size for your meal.</p>
    <?php if (count($pickedRecipes) === 0): ?>
        <p>No recipes yet. Please add one from Find Recipe below.</p>
    <?php endif; ?>
    <?php foreach ($pickedRecipes as $rowNumber => $recipe): ?>
        <?php
        $servingsValue = typed_servings($recipe, $isPost, $savedServings);   // The typed servings, the saved ones, or the recipe's own.
        $servingsError = $servingsErrors[$recipe["id"]] ?? "";               // This recipe's servings message, or empty.
        $recipeLink = ["id" => $recipe["id"]];                                // The recipe page's address values: the recipe, & the meal's day, meal time, & this row's servings where they are right.
        if ($date !== null) {
            $recipeLink["meal_date"] = $date;
        }
        if ($mealTime !== null) {
            $recipeLink["time"] = $mealTime;
        }
        if (read_servings((string) $servingsValue) !== null) {
            $recipeLink["servings"] = read_servings((string) $servingsValue);
        }
        ?>
        <div class="meal-row border rounded p-3 mb-2" id="meal_row_<?= esc_html($recipe["id"]) ?>">
            <input type="hidden" name="picked[]" value="<?= esc_html($recipe["id"]) ?>">
            <!-- The move part: the arrows swap the row with its neighbor & the page reloads at this row. The grip (3 columns of 2 dots) is the place for dragging, which is not built. With scripts on, the page keeps the moved row where it was on the screen. The first row's Up & the last row's Down stay in place, switched off. -->
            <div class="meal-row-move">
                <button type="submit" name="shift" value="up:<?= esc_html($recipe["id"]) ?>" formaction="<?= esc_html($formAction) ?>#meal_row_<?= esc_html($recipe["id"]) ?>" data-keep-view="meal_row_<?= esc_html($recipe["id"]) ?>" class="btn btn-outline-secondary btn-sm" title="Move Up" aria-label="Move <?= esc_html($recipe["title"]) ?> up"<?= $rowNumber === 0 ? " disabled" : "" ?>>&uarr;</button>
                <span class="meal-row-grip" aria-hidden="true"></span>
                <button type="submit" name="shift" value="down:<?= esc_html($recipe["id"]) ?>" formaction="<?= esc_html($formAction) ?>#meal_row_<?= esc_html($recipe["id"]) ?>" data-keep-view="meal_row_<?= esc_html($recipe["id"]) ?>" class="btn btn-outline-secondary btn-sm" title="Move Down" aria-label="Move <?= esc_html($recipe["title"]) ?> down"<?= $rowNumber === count($pickedRecipes) - 1 ? " disabled" : "" ?>>&darr;</button>
            </div>
            <?= picture_button($recipe["title"], recipe_list_image("../", $recipe), "meal-row-image rounded") ?>   <!-- A click on the picture opens the larger picture. -->
            <a class="meal-row-title fw-semibold text-body text-decoration-none" href="details.php?<?= esc_html(http_build_query($recipeLink)) ?>" target="_blank" rel="noopener" title="<?= recipe_title_tip($recipe["title"], true) ?>"><?= esc_html($recipe["title"]) ?></a>   <!-- Opens in a new tab, so the meal's unsaved changes stay. -->
            <div class="meal-row-details small text-body-secondary"><?= esc_html($recipe["minutes"]) ?> min &middot; serves <?= esc_html($recipe["servings"]) ?></div>
            <div class="meal-row-servings">
                <?= servings_stepper($recipe["id"], $recipe["title"], $servingsValue, $servingsError) ?>   <!-- Adjust Servings: the label, the - & + buttons, the field, & its message. -->
            </div>
            <div class="chip-line meal-row-diets"><strong class="meal-row-label"><span class="d-none d-lg-inline">Diet-friendly:</span><span class="d-lg-none">Diets:</span></strong><?= fit_chips($dietsByRecipe[$recipe["id"]] ?? [], "Diets", $recipe["title"]) ?></div>
            <div class="chip-line meal-row-foods"><strong class="meal-row-label">Foods:</strong><?= fit_chips($foodsByRecipe[$recipe["id"]] ?? [], "Foods", $recipe["title"]) ?></div>
            <div class="meal-row-bin">
                <button type="submit" name="remove" value="<?= esc_html($recipe["id"]) ?>" class="btn btn-outline-danger" title="Delete Recipe" aria-label="Delete <?= esc_html($recipe["title"]) ?> from this meal"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if ($errors["recipes"] !== ""): ?>
        <div class="invalid-feedback d-block mb-2"><?= esc_html($errors["recipes"]) ?></div>
    <?php endif; ?>

    <!-- Find Recipe. A wide screen: the whole list of Search Recipes, with its filters in this form & "+ Add" in each row. -->
    <h2 class="h5 mt-4 d-lg-none" id="find_recipe_phone">Find Recipe</h2>   <!-- A phone shows the title here, & a wide screen on the list's title line. -->
    <link href="../css/recipe_filters.css" rel="stylesheet">   <!-- The look of the Time & Foods menus. -->
    <div class="d-none d-lg-block mt-4">
        <?= recipe_list_header("meal.php", $filters, $allDiets, $allFoods, count($listRecipes), $listHint, [], "short", $listOptions) ?>
        <?= recipe_list_rows("../", $listRecipes, "meal.php", $filters, true, $listOptions) ?>
    </div>

    <!-- A phone: a search by title & 20 recipes, as before. Search reloads the page & keeps the list above as it is now. -->
    <div class="d-lg-none">
        <div class="row align-items-start">
            <div class="col-md-8">
                <?= form_field("Recipe Name", "phone_search", "text", $searchWord, 'maxlength="100"', "Part of a title, like cur.", "") ?>
            </div>
            <div class="col-md-4 pt-md-4 mt-md-2">
                <button type="submit" name="do" value="search" class="btn btn-secondary" data-keep-view="find_recipe_phone">Search</button>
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
                <button type="submit" name="add" value="<?= esc_html($recipe["id"]) ?>" class="btn btn-outline-secondary" data-keep-view="find_recipe_phone">+ Add</button>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- The messages under the list: a recipe that is in the meal already, or a save that failed. -->
    <?php if ($errors["find"] !== ""): ?>
        <div class="invalid-feedback d-block mb-2"><?= esc_html($errors["find"]) ?></div>
    <?php endif; ?>
    <?php if ($errors["save"] !== ""): ?>
        <div class="invalid-feedback d-block mb-2"><?= esc_html($errors["save"]) ?></div>
    <?php endif; ?>

    <!-- A separator line (the site's hr, as on the Profile) between Find Recipe & Date & Meal Time. -->
    <hr class="my-4">

    <!-- The date & the meal time: filled from the meal or the slot, & changeable. -->
    <h2 class="h5">Date &amp; Meal Time</h2>

    <!-- The Planner's week line, the slot's fields, & one week of the user's meals, with the meal's slot marked. The arrows & Today load another week by script, so the form keeps every typed value. -->
    <div class="mb-lg-3" id="meal_slot" data-meal-week data-week-address="planner_week.php" data-this-week="<?= esc_html($thisMonday) ?>" data-slot-date="<?= esc_html($date ?? "") ?>" data-slot-time="<?= esc_html($mealTime ?? "") ?>" data-picked="<?= esc_html($isEdit ? "0" : "1") ?>">

        <!-- A wide screen: one line of Today, the week's dates, & the slot's fields, with equal space between them. A phone: the 2 fields with their labels, & no week. -->
        <div class="meal-slot-line">
            <div class="meal-week-line">
                <?php show_week_line($weekPage . "week=" . urlencode($thisMonday), $weekPage . "week=" . urlencode(add_days($shownMonday, -7)), $weekPage . "week=" . urlencode(add_days($shownMonday, 7)), week_text($shownMonday)); ?>
            </div>
            <div class="row g-lg-2 align-items-lg-center meal-slot-fields">
                <div class="col-auto d-none d-lg-block fw-semibold">Move to:</div>
                <div class="col-md-6 col-lg-auto">
                    <?= form_field("Date *", "date", "date", $dateValue, 'required aria-label="Date"', "", $errors["date"]) ?>
                </div>
                <div class="col-md-6 col-lg-auto">
                    <?= form_field("Meal Time *", "meal_time", "select", $timeValue, 'required aria-label="Meal Time"', "", $errors["meal_time"], array_combine(MEAL_TIMES, MEAL_TIMES)) ?>
                </div>

                <!-- Sets the meal's slot to the 2 fields without saving: the page reloads with every value kept, & Save saves the slot. -->
                <div class="col-auto d-none d-lg-block"><button type="submit" name="do" value="move" class="btn btn-primary" data-keep-view="meal_slot">Move</button></div>
            </div>
        </div>
        <?php show_weekday_header(); ?>
        <div class="d-none d-lg-block">
            <?php show_week($shownWeek, $shownMonday, $today, meal_week_options($date, $mealTime, !$isEdit)); ?>
        </div>
    </div>

    <!-- A separator line between Date & Meal Time & the buttons. -->
    <hr class="my-4">

    <!-- The buttons in their fixed places: Save on the left, Cancel in the middle, & the meal's bin on the right, greyed while a new meal has nothing to delete. -->
    <div class="d-flex justify-content-between">
        <div><button type="submit" name="do" value="save" class="btn btn-primary">Save</button></div>
        <div><a href="<?= esc_html($weekLink) ?>" class="btn btn-outline-secondary">Cancel</a></div>
        <div>
            <?php if ($isEdit): ?>
                <button type="button" class="btn btn-outline-danger" title="Delete Meal" aria-label="Delete Meal" data-bs-toggle="modal" data-bs-target="#deleteMeal"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
            <?php else: ?>
                <button type="button" class="btn btn-outline-danger" disabled aria-label="Delete Meal"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
            <?php endif; ?>
        </div>
    </div>
</form>

<!-- The one popup that every "+ N" button of the page opens: the diets line & each recipe row. -->
<?= label_popup("../") ?>
<?= picture_popup("../") ?>   <!-- The one popup that shows a row's larger picture. -->

<!-- The delete popup, outside the form (a form can't sit inside a form). No password: a planned meal is easy to make again. -->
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

<!-- A meal moved onto a slot that holds another meal of the user: a popup says so, & nothing was saved. -->
<?php if ($slotTaken): ?>
    <?= refused_popup("slotTaken", "Slot Taken", "You already have a meal on this date at this meal time.") ?>
<?php endif; ?>

<script src="../js/recipe_filters.js" defer></script>   <!-- Runs the Time & Foods menus. -->
<script src="../js/name_menu.js" defer></script>   <!-- Runs the menus of the Recipe Name & Creator fields. -->
<script src="../js/week_tools.js" defer></script>       <!-- Adds addDays() & fetchWeekHtml(), the shared parts of loading a week. -->
<script src="../js/meal_week.js" defer></script>        <!-- Loads another week without a reload. -->
<script src="../js/servings_stepper.js" defer></script>   <!-- Runs the - & + buttons of Adjust Servings. -->
<script src="../js/keep_view.js" defer></script>   <!-- Keeps the moved row, Find Recipe after Apply, Clear, & + Add, or Date & Meal Time after Move, where it was on the screen after the page reloads. -->

<?php
show_footer();
