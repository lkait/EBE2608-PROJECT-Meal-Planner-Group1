<?php
/* ========== Recipe page: one recipe with its picture, facts, diets, ingredients, & steps ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";          // The header & footer of every page.
require_once "../includes/edit_icon.php";       // Builds the pencil of the Edit Recipe button.
require_once "../includes/recipe_read.php";     // Reads the recipe, its ingredients, steps, & diets.
require_once "../includes/recipe_checks.php";   // Checks the recipe id sent in the address.
require_once "../includes/diet_labels.php";     // Builds the diet labels with their "+ N" button & loads the labels popup.
require_once "../includes/add_to_planner.php";  // Builds the Plan This Recipe form.
require_once "../includes/meal_checks.php";     // Checks the date, meal time, & servings sent.
require_once "../includes/meal_read.php";       // Reads the next free slot & one week of the user's meals.
require_once "../includes/week_view.php";       // Prints the week line & one week of the user's meals.
require_once "../includes/meal_save.php";       // Saves a new meal with the recipe, or adds the recipe to a meal.
require_once "../includes/recipe_dates.php";    // Reads the user's meals that hold the recipe, & takes the recipe out of one.
require_once "../includes/table.php";           // Builds the dates table with its filters, Apply & Clear.
require_once "../includes/popup.php";           // Builds the phone's full-screen Filters.
require_once "../includes/meal_plan_filters.php";   // Builds the Meal Time filter, as Meal Plans does.
require_once "../includes/servings_stepper.php";    // Builds Adjust Servings, which each row of the dates table holds.
require_once "../includes/recipe_list_view.php";    // Gives recipe_list_image(), the picture rule every list uses.
require_once "../includes/escape.php";          // Loads esc_html(), which makes every printed value safe.
require_once "../includes/date_filter.php";     // Reads & builds the Date filter of the dates table.
require_once "../includes/meal_change.php";     // Reads a meal's recipes & the row id sent.
require_once "../includes/dates.php";           // Finds a week's Monday, counts days, & writes a date as "14 Dec 2026".

date_default_timezone_set("Europe/Vienna");   // Makes "today" the day in Austria, whatever the server's clock zone is.

$connect = connect_database();
$account = check_access($connect, "../", "user");   // Sends a Visitor to Log In: returns the logged-in account's id, name, & role.

$id = read_recipe_id($_GET["id"] ?? "");   // The recipe id from the address, or null when it is not a whole number the database can hold.
$recipe = read_recipe($connect, $id);      // The recipe with its creator's name, or null for a wrong or deleted id.

// A wrong or deleted recipe address: the note with a way back to Search Recipes, sent as "Not Found" (404), & nothing else runs.
if ($recipe === null) {
    http_response_code(404);
    show_header("../", "Recipe Not Found", "recipes", true, $account["is_admin"], $account["first_name"]);
    ?>
    <div class="bg-body-tertiary border rounded p-4 text-center">
        <p class="fw-semibold fs-5">This recipe doesn't exist.</p>
        <a href="recipes.php" class="fw-semibold text-decoration-none">&larr; Search Recipes</a>
    </div>
    <?php
    show_footer();
    exit;
}

/* ========== Take the recipe out of one of the user's meals (the bin of the dates table) ========== */

$dayFilter = read_day_filter($_POST["day"] ?? $_GET["day"] ?? "");                                // The Day filter, kept through the bin & the Save of a row: 0 for every day.
$mealTimeFilter = read_meal_time($_POST["meal_time"] ?? $_GET["meal_time"] ?? "") ?? "";         // The Meal Time filter, kept the same way: "" for every meal time.
$servesFilter = read_serves_filter($_POST["serves"] ?? $_GET["serves"] ?? "");                  // The Servings filter, kept the same way: a whole number 1 to 255, or 0 for every servings (anything else is ignored).
$dateFilter = read_date_filter($_SERVER["REQUEST_METHOD"] === "POST" ? $_POST : $_GET, ["mode" => "", "date" => "", "date_to" => ""]);   // The Date filter, from the form or the address: no limit to start with.

// On a send of the bin's form, takes the recipe out of that meal & comes back to the table: Only a meal of the logged-in user changes (the check is in the function), & the recipe is the page's own.
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "remove_from_meal") {
    $mealId = read_record_id($_POST["meal_id"] ?? null);                       // The meal's id from the form, or null when it is not a whole number.
    $result = $mealId === null ? "failed" : remove_recipe_from_meal($connect, (int) $account["id"], $mealId, (int) $recipe["id"]);
    if ($result === "removed") {
        $_SESSION["message"] = ["type" => "success", "text" => "The recipe was removed from the meal."];
    } elseif ($result === "last") {
        $_SESSION["message"] = ["type" => "danger", "text" => "This is the last recipe of the meal. Please open the meal to delete it."];
    } else {
        $_SESSION["message"] = ["type" => "danger", "text" => "Nothing was removed. Please try again."];
    }
    header("Location: " . recipe_dates_address($recipe["id"], $dayFilter, $mealTimeFilter, $dateFilter, 0, $servesFilter));
    exit;
}

// On a send of a row's Save, saves the servings of the recipe in that one meal & comes back to the table: Only a meal of the logged-in user changes (the check is in the function), & the recipe is the page's own.
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "set_servings") {
    $mealId = read_record_id($_POST["meal_id"] ?? null);                                                 // The meal's id from the form, or null when it is not a whole number.
    $newServings = $mealId === null ? null : read_servings($_POST["row_servings_" . $mealId] ?? "");   // The row's servings, 1 to 255, or null.
    if ($newServings === null) {
        $_SESSION["message"] = ["type" => "danger", "text" => "Nothing was saved. Please enter servings from " . SERVINGS_MIN . " to " . SERVINGS_MAX . "."];
    } elseif (set_meal_servings($connect, (int) $account["id"], $mealId, (int) $recipe["id"], $newServings)) {
        $_SESSION["message"] = ["type" => "success", "text" => "The servings of the meal were saved."];
    } else {
        $_SESSION["message"] = ["type" => "danger", "text" => "Nothing was saved. Please try again."];
    }
    header("Location: " . recipe_dates_address($recipe["id"], $dayFilter, $mealTimeFilter, $dateFilter, (int) $mealId, $servesFilter));   // The table opens on the meal that was saved.
    exit;
}

/* ========== Add the recipe to a meal (Add To Meal, & the "+ Add" button of a calendar slot) ========== */

$alreadyAdded = false;   // True when the meal of the chosen slot holds the recipe already: the popup says so & nothing is saved.
$sentSlot = null;        // The values of that refused send, which the fields show again.

// On a send of the Add To Meal form, checks the values & plans the recipe: A meal in the slot takes the recipe as one more recipe, a free slot gets a new meal. Only the logged-in user's meals are read or changed.
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "add_to_meal") {
    $addDate = read_date($_POST["date"] ?? "");                                            // The chosen day, or null when it is not a real day.
    $addTime = read_meal_time($_POST["meal_time"] ?? "");                                  // The chosen meal time, or null.
    $addServings = read_servings($_POST["servings_" . $recipe["id"]] ?? "");                // The servings, 1 to 255, or null.
    $addBack = "details.php?id=" . urlencode((string) $recipe["id"]) . "#add-to-planner";   // Where the page comes back to after a message.

    if ($addDate === null || $addTime === null || $addServings === null) {
        $_SESSION["message"] = ["type" => "danger", "text" => "Nothing was saved. Please choose a date and a meal time, and enter servings from " . SERVINGS_MIN . " to " . SERVINGS_MAX . "."];
        header("Location: " . $addBack);
        exit;
    }

    $addMealId = read_meal_id($connect, (int) $account["id"], $addDate, $addTime);   // The user's meal in that slot, or null for a free slot.
    $isInMeal = false;
    if ($addMealId !== null) {
        foreach (read_meal_recipes($connect, $addMealId) as $row) {
            if ((int) $row["recipe_id"] === (int) $recipe["id"]) {
                $isInMeal = true;
            }
        }
    }

    if ($isInMeal) {
        $alreadyAdded = true;   // The page opens again with the popup, & the fields keep what was sent.
        $sentSlot = ["date" => $addDate, "time" => $addTime, "servings" => $addServings];
    } else {
        $picked = [(int) $recipe["id"] => $addServings];   // The recipe with its adjusted servings.
        $isSaved = $addMealId === null ? save_meal($connect, (int) $account["id"], $addDate, $addTime, $picked) : join_meal($connect, (int) $account["id"], $addMealId, $picked);
        if ($isSaved) {
            $_SESSION["message"] = ["type" => "success", "text" => $recipe["title"] . " is added to " . date("D d M Y", strtotime($addDate)) . ", " . $addTime . ". Serves " . $addServings . "."];
            $addBack = "details.php?id=" . urlencode((string) $recipe["id"]) . "&week=" . urlencode(find_monday($addDate)) . "#add-to-planner";
        } else {
            $_SESSION["message"] = ["type" => "danger", "text" => "Nothing was saved. Please try again."];
        }
        header("Location: " . $addBack);
        exit;
    }
}

$ingredients = read_ingredients($connect, $recipe["id"]);   // The ingredient rows, in the order they were saved.
$steps = read_steps($connect, $recipe["id"]);               // The steps, with 1 first.
$dietNames = read_recipe_diets($connect, $recipe["id"]);    // The names of the diets the recipe fits, A to Z.

// The cooking time as an estimate, like "About 45 minutes.", with "minute" for 1.
$minutes = (int) $recipe["minutes"];
$minutesText = "About " . $minutes . ($minutes === 1 ? " minute." : " minutes.");

// The uploaded picture, or the default picture (the plate of the Search Recipes cards) for a recipe without one.
$imageSrc = recipe_list_image("../", $recipe);                          // The picture the lists show: the uploaded file, or the default when there is none or its file is missing.
$hasOwnImage = $imageSrc !== "../images/recipes/default.jpg";           // False for a recipe on the default picture (empty, default.jpg, or a missing file), which gets the grey frame.

// The creator as "By", the first name, & the last initial, like "By Aylin K.": "Creator removed" once the account is deleted.
if ($recipe["first_name"] === null) {
    $creator = "Creator removed";
} else {
    $creator = "By " . $recipe["first_name"] . " " . mb_substr($recipe["last_name"], 0, 1) . ".";
}

$slot = read_next_free_slot($connect, (int) $account["id"], date("Y-m-d"), (int) date("G"));   // The user's next slot with no meal, which Plan This Recipe starts on.
$slot["servings"] = $recipe["servings"];                                                         // The servings Adjust Servings starts on: the recipe's own.

// A meal's link to this recipe (?meal_date=...&time=...&servings=...) opens the page on that meal's day, meal time, & servings. Each value is checked, & a wrong one is ignored.
$linkDate = read_date($_GET["meal_date"] ?? "");
$linkTime = read_meal_time($_GET["time"] ?? "");
$linkServings = read_servings($_GET["servings"] ?? "");
if ($linkDate !== null) {
    $slot["date"] = $linkDate;
    $slot["time"] = $linkTime ?? $slot["time"];
}
if ($linkServings !== null) {
    $slot["servings"] = $linkServings;
}

// A refused send shows its own values again.
if ($sentSlot !== null) {
    $slot = $sentSlot;
}

$today = date("Y-m-d");
$thisMonday = find_monday($today);   // The Monday of the current week, which Today goes back to.

// The week under the recipe: the week of the slot Plan This Recipe starts on, or the week in the address (?week=...) after an arrow was clicked without the script.
$shownMonday = find_monday(read_date($_GET["week"] ?? "") ?? $slot["date"]);
$shownWeek = read_week_meals($connect, (int) $account["id"], $shownMonday);   // Only this user's recipes of the shown week.
$weekPage = "details.php?id=" . urlencode((string) $recipe["id"]) . "&";       // The address the arrows & Today open without the script.

$dates = read_recipe_dates($connect, (int) $account["id"], (int) $recipe["id"], $dayFilter, $mealTimeFilter, $servesFilter, date_filter_bounds($dateFilter));   // The user's own meals that hold the recipe, matching the filters.
$startRow = find_start_row($dates, $linkDate, $linkTime, $today, read_record_id($_GET["row"] ?? null) ?? 0);   // The row the table scrolls to on load: null when every meal is older, then it scrolls to the end.
$datesTotal = count_recipe_dates($connect, (int) $account["id"], (int) $recipe["id"]);                                                    // The same with no filter, for the empty note.
$datesAddress = "details.php?id=" . urlencode((string) $recipe["id"]) . "#meal-dates";                                                   // The table with no filter, which Clear opens.
$datesButtons = table_filter_buttons("recipeDates", $datesAddress);                                                                       // Clear (left end) & Apply (right end) of the filter row.
$phoneButtons = table_filter_buttons("recipeDatesPhone", $datesAddress);                                                                  // The same 2 buttons for the phone's form.

// The Meal Time filter of the table & of the phone's Filters: the Meal Plans' own choice list, sent with the form of the table.
$mealTimeTable = meal_time_field(["meal_time" => $mealTimeFilter], "dMeal", "recipeDates", "All Meal Times");
$mealTimePhone = meal_time_field(["meal_time" => $mealTimeFilter], "pMeal", "recipeDatesPhone", "All Meal Times");

// The filters in use as hidden fields, so a row's Save or bin comes back to the table with the same filters.
$keptFields = '<input type="hidden" name="day" value="' . esc_html($dayFilter) . '"><input type="hidden" name="meal_time" value="' . esc_html($mealTimeFilter) . '">' . ($servesFilter === 0 ? "" : '<input type="hidden" name="serves" value="' . esc_html($servesFilter) . '">');
foreach (date_filter_values($dateFilter) as $name => $value) {
    $keptFields .= '<input type="hidden" name="' . esc_html($name) . '" value="' . esc_html($value) . '">';
}

show_header("../", $recipe["title"], "recipes", true, $account["is_admin"], $account["first_name"]);
?>

<!-- The way back, with the page's name on the same line. -->
<div class="d-flex justify-content-between align-items-center page-first-line">
    <a href="recipes.php" class="fw-semibold text-decoration-none">&larr; Search Recipes</a>
    <span class="fw-semibold">Recipe</span>
</div>

<!-- The recipe's name with the pencil, & its creator, over the whole page. -->
<div class="d-flex justify-content-between align-items-start gap-2">
    <h1 class="mb-1"><?= esc_html($recipe["title"]) ?></h1>
    <?php if (can_change_recipe($account, $recipe)): ?>   <!-- The recipe's creator & admins get the pencil, which opens Edit Recipe. -->
        <a href="recipe_form.php?id=<?= esc_html($recipe["id"]) ?>" class="btn btn-outline-secondary touch-target flex-shrink-0" title="Edit Recipe" aria-label="Edit the recipe <?= esc_html($recipe["title"]) ?>"><?= edit_icon("../") ?></a>
    <?php else: ?>   <!-- Everyone else gets an empty place of the pencil's size, so the title line looks the same. -->
        <span class="btn btn-outline-secondary touch-target flex-shrink-0 invisible" aria-hidden="true"><?= edit_icon("../") ?></span>
    <?php endif; ?>
</div>
<p id="creator" class="text-body-secondary"><?= esc_html($creator) ?></p>

<!-- On a wide screen the left column holds the picture with the diet labels under it, & the right column holds Serves & Time, Plan This Recipe, & the dates table. On a phone the order is the picture, the labels, Serves & Time, Plan This Recipe, then the dates table. -->
<div class="recipe-top mb-5">
    <div class="recipe-left">
    <!-- The default plate sits in the card frame of Search Recipes, so its grey rounded box shows on the page. A real picture has no frame. -->
    <div<?= $hasOwnImage ? "" : ' class="recipe-card p-3"' ?>>
        <div class="recipe-picture">
            <img id="recipe-image" src="<?= esc_html($imageSrc) ?>" class="object-fit-cover rounded" alt="<?= esc_html($recipe["title"]) ?>">
        </div>
    </div>
    <div class="recipe-facts">
        <!-- The diets every ingredient fits, the ones that fit & a "+ N" button for the rest: no line when the recipe fits no diet or has no ingredients. -->
        <?php if (count($dietNames) > 0): ?>
            <?= diet_labels($dietNames, $recipe["title"]) ?>
            <p class="small text-body-secondary">Worked out from the foods of the ingredients. Information, not medical advice.</p>
        <?php endif; ?>

    </div>
    </div>
    <div class="recipe-right">
    <!-- The servings & the cooking time, side by side, over Plan This Recipe. -->
    <div class="d-flex justify-content-between gap-3">
        <div id="serves" class="fs-5 fw-bold">Serves <?= esc_html($recipe["servings"]) ?></div>
        <div id="minutes" class="fs-5 fw-bold"><?= esc_html($minutesText) ?></div>
    </div>
    <!-- Date, meal time, Adjust Servings, & Add, at the top of the right column: only logged-in users reach this page. -->
    <section id="add-to-planner">
        <?= add_to_planner_form($recipe, $slot, $weekPage . "week=" . urlencode($thisMonday) . "#planner-week", date("D, d M Y")) ?>
    </section>
    <!-- The user's own meals that hold this recipe: the Day & Date filters are the header, the Date opens the meal, & the bin takes the recipe out of that meal. -->
    <section id="meal-dates" class="recipe-dates" aria-label="Meal Dates">

        <!-- The filters read the list only, so they are one GET form: its controls & its Apply & Clear sit in the table's header. -->
        <form method="GET" action="details.php#meal-dates" id="recipeDates"><input type="hidden" name="id" value="<?= esc_html($recipe["id"]) ?>"></form>

        <!-- The phone view's filters: one Filters button that opens the Day & Date filters, with Apply & Clear under them. -->
        <form method="GET" action="details.php#meal-dates" id="recipeDatesPhone" class="d-lg-none mb-3">
            <input type="hidden" name="id" value="<?= esc_html($recipe["id"]) ?>">
            <?= phone_filters_button("phoneDateFilters") ?>
            <?= phone_filters_start("phoneDateFilters", "Meal Dates") ?>
            <label class="form-label" for="pDayDay">Day</label>
            <div class="mb-3"><?= day_filter_field($dayFilter, "recipeDatesPhone", "pDay") ?></div>
            <label class="form-label" for="pMeal_time">Meal Time</label>
            <div class="mb-3"><?= $mealTimePhone ?></div>
            <label class="form-label" for="pServes">Servings</label>
            <div class="mb-3"><?= serves_filter_field($servesFilter, "recipeDatesPhone", "pServes") ?></div>
            <span class="form-label d-block">Date</span>
            <div class="mb-3"><?= date_filter_menu($dateFilter, "recipeDatesPhone", "pDate") ?></div>
            <?= phone_filters_end($phoneButtons) ?>
        </form>

        <?php if ($datesTotal === 0): ?>
            <div class="bg-body-secondary rounded text-center p-4">
                <p class="mb-0">This recipe is not in any of your meals yet.</p>
            </div>
        <?php else: ?>
            <!-- Clear has the first column to itself, so the values of every other column start under their own filter. -->
            <div class="dates-table"<?= $startRow === null ? ' data-open-at="end"' : "" ?>>   <!-- The script scrolls the rows to the start row, or to the end when every meal is older than today. -->
            <?= table_start(["", "Day", "Date", "Meal Time", "Adjusted Servings", ""], [$datesButtons["clear"], day_filter_field($dayFilter, "recipeDates", "dDay"), date_filter_menu($dateFilter, "recipeDates", "dDate"), $mealTimeTable, serves_filter_field($servesFilter, "recipeDates", "dServes"), $datesButtons["apply"]], false, [0 => "Clear"]) ?>
            <?php foreach ($dates as $rowNumber => $date): ?>
                <?php
                $isLast = (int) $date["recipe_count"] === 1;   // True when the recipe is the only one of its meal.
                $dayName = DAY_NAMES[(int) date("N", strtotime($date["meal_date"]))];
                $mealText = $dayName . " " . format_date($date["meal_date"]) . ", " . $date["meal_time"];   // Names the meal for a screen reader.
                ?>
                <tr<?= $startRow === $rowNumber ? " data-start" : "" ?>>
                    <td class="d-none d-lg-table-cell"></td>
                    <td data-label="Day"><?= esc_html($dayName) ?></td>
                    <td data-label="Date" class="text-nowrap"><a href="meal.php?id=<?= esc_html(urlencode($date["meal_id"])) ?>" class="fw-semibold" title="Open This Meal"><?= esc_html(format_date($date["meal_date"])) ?></a></td>
                    <td data-label="Meal Time"><?= esc_html($date["meal_time"]) ?></td>
                    <td data-label="Adjusted Servings">
                        <!-- The meal's servings of this recipe: its own Adjust Servings. The script saves a change by itself & hides Save: without the script, Save sends it. -->
                        <form method="POST" action="details.php?id=<?= esc_html(urlencode((string) $recipe["id"])) ?>" class="d-flex align-items-center gap-1" data-auto-save>
                            <input type="hidden" name="action" value="set_servings">
                            <input type="hidden" name="meal_id" value="<?= esc_html($date["meal_id"]) ?>">
                            <?= $keptFields ?>
                            <?= servings_stepper((int) $recipe["id"], $recipe["title"], $date["servings"], "", "row_servings_" . $date["meal_id"], false) ?>
                            <button type="submit" class="btn btn-outline-secondary" title="Save Servings" aria-label="Save the servings of the meal of <?= esc_html($mealText) ?>" data-keep-view="meal-dates" data-save>&#10003;</button>
                        </form>
                    </td>
                    <td class="text-end text-nowrap">
                        <?php if ($isLast): ?>
                            <!-- The only recipe of its meal: the Meal page's own remove, which asks to delete the meal with its confirm popup. -->
                            <form method="POST" action="meal.php?id=<?= esc_html(urlencode($date["meal_id"])) ?>" class="d-inline">
                                <input type="hidden" name="picked[]" value="<?= esc_html($recipe["id"]) ?>">
                                <input type="hidden" name="date" value="<?= esc_html($date["meal_date"]) ?>">   <!-- The meal's own date, meal time, & servings, which the Meal page reads from its form. -->
                                <input type="hidden" name="meal_time" value="<?= esc_html($date["meal_time"]) ?>">
                                <input type="hidden" name="servings_<?= esc_html($recipe["id"]) ?>" value="<?= esc_html($date["servings"]) ?>">
                                <input type="hidden" name="remove" value="<?= esc_html($recipe["id"]) ?>">
                                <button type="submit" class="btn btn-outline-danger touch-target" title="Remove From Meal" aria-label="Remove <?= esc_html($recipe["title"]) ?> from the meal of <?= esc_html($mealText) ?>"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
                            </form>
                        <?php else: ?>
                            <!-- The recipe leaves this meal at once & the page comes back to the table with its filters. -->
                            <form method="POST" action="details.php?id=<?= esc_html(urlencode((string) $recipe["id"])) ?>" class="d-inline">
                                <input type="hidden" name="action" value="remove_from_meal">
                                <input type="hidden" name="meal_id" value="<?= esc_html($date["meal_id"]) ?>">
                                <?= $keptFields ?>
                                <button type="submit" class="btn btn-outline-danger touch-target" title="Remove From Meal" aria-label="Remove <?= esc_html($recipe["title"]) ?> from the meal of <?= esc_html($mealText) ?>" data-keep-view="meal-dates"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?= table_end() ?>
            </div>
            <?php if (count($dates) === 0): ?>
                <div class="bg-body-secondary rounded text-center p-4 mt-3">
                    <p>No meal matches these filters.</p>
                    <a class="btn btn-outline-secondary" href="<?= esc_html($datesAddress) ?>">Show Every Meal</a>
                </div>
            <?php endif; ?>
            <p class="text-body-secondary small mt-2"><?= esc_html(count($dates)) ?> of <?= esc_html($datesTotal) ?> meals</p>
        <?php endif; ?>
    </section>
    </div>
</div>

<!-- The steps beside the ingredients on a wide screen, the ingredients above the steps on a phone. -->
<div class="recipe-bottom">
    <div class="order-2 order-lg-1">
        <h2 class="h4">Instructions</h2>
        <?php if (count($steps) === 0): ?>
            <p>No instructions yet.</p>
        <?php else: ?>
            <ol id="steps" class="list-unstyled">
                <?php foreach ($steps as $position => $step): ?>
                    <li class="d-flex gap-3 mb-3">
                        <span class="badge rounded-pill bg-secondary-subtle text-body flex-shrink-0 align-self-start" data-step-number><?= esc_html($position + 1) ?></span>
                        <span data-step-text><?= esc_html($step["description"]) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>
    <div class="order-1 order-lg-2">
        <h2 class="h4">Ingredients</h2>
        <p class="small text-body-secondary">Serves <span id="ingredients-serves"><?= esc_html($recipe["servings"]) ?></span></p>   <!-- The script writes the adjusted servings here, so the line matches the quantities. -->
        <?php if (count($ingredients) === 0): ?>
            <p>No ingredients yet.</p>
        <?php else: ?>
            <!-- The recipe's own servings & the id of the Adjust Servings field, for the script that scales the quantities. -->
            <table id="ingredients" class="table" data-recipe-servings="<?= esc_html($recipe["servings"]) ?>" data-servings-field="servings_<?= esc_html($recipe["id"]) ?>">
                <?php foreach ($ingredients as $ingredient): ?>
                    <?php
                    // The food, then its state after a comma when one was saved, like "Chickpea, cooked".
                    $foodText = $ingredient["food"];
                    if ($ingredient["state"] !== null && $ingredient["state"] !== "") {
                        $foodText .= ", " . $ingredient["state"];
                    }
                    ?>
                    <tr>
                        <td class="fw-semibold text-nowrap"><span data-quantity="<?= esc_html($ingredient["quantity"]) ?>"><?= esc_html($ingredient["quantity"]) ?></span> <?= esc_html($ingredient["unit"]) ?></td>
                        <td><?= esc_html($foodText) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- The planner's week on a wide screen: a click on a slot fills the date & meal time of Plan This Recipe. The arrows & Today load another week by script, so Plan This Recipe keeps every typed value. A phone has no week & uses the fields. -->
<section id="planner-week" class="mt-5 d-none d-lg-block">
    <h2 class="h4">Your Week</h2>
    <div class="recipe-week" data-meal-week data-week-address="planner_week.php" data-week-view="recipe" data-this-week="<?= esc_html($thisMonday) ?>" data-slot-date="<?= esc_html($slot["date"]) ?>" data-slot-time="<?= esc_html($slot["time"]) ?>" data-picked="0">
        <?php show_week_line($weekPage . "week=" . urlencode($thisMonday), $weekPage . "week=" . urlencode(add_days($shownMonday, -7)), $weekPage . "week=" . urlencode(add_days($shownMonday, 7)), week_text($shownMonday)); ?>
        <?php show_weekday_header(); ?>
        <?php show_week($shownWeek, $shownMonday, $today, recipe_week_options($slot["date"], $slot["time"])); ?>
    </div>
    <p class="form-text">Click a slot to fill in the date and meal time above.</p>
</section>

<?= label_popup("../") ?>   <!-- The popup that the "+ N" button opens. -->
<?php if ($alreadyAdded): ?>
    <?= refused_popup("alreadyAdded", "Already Added", "This recipe has already been added to this meal.") ?>   <!-- The site's own popup, with only Close, opened by itself. -->
<?php endif; ?>

<script src="../js/week_tools.js" defer></script>         <!-- Adds addDays() & fetchWeekHtml(), the shared parts of loading a week. -->
<script src="../js/meal_week.js" defer></script>          <!-- Loads another week without a reload. -->
<script src="../js/recipe_slot.js" defer></script>        <!-- Fills the date & meal time of Plan This Recipe from a clicked slot, & marks the slot. -->
<script src="../js/date_filter.js" defer></script>        <!-- Draws the calendar of the Date filter & shows its 2nd field for Between. -->
<script src="../js/keep_view.js" defer></script>          <!-- Keeps the dates table where it was on the screen after a bin removes a recipe & the page reloads. -->
<script src="../js/servings_stepper.js" defer></script>   <!-- Runs the - & + buttons of Adjust Servings. -->
<script src="../js/dates_start.js" defer></script>           <!-- Scrolls the dates table to today's meals, or to the meal the page was opened from. -->
<script src="../js/row_servings.js" defer></script>          <!-- Saves a change of a row's Adjust Servings in the dates table by itself. -->
<script src="../js/recipe_quantities.js" defer></script>   <!-- Changes the ingredients' quantities when Adjust Servings changes. -->
<?php
show_footer();
