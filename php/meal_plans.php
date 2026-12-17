<?php
/* ========== Meal Plans: the admin's read-only list of every planned recipe, filtered by the table's header ========== */

require_once "../includes/db_connect.php";            // Opens the database connection.
require_once "../includes/access_check.php";          // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";                // The header & footer of every page.
require_once "../includes/table.php";                 // Builds Apply & Clear for the filter row.
require_once "../includes/popup.php";                 // Builds the phone's full-screen Filters.
require_once "../includes/meal_plan_filters.php";     // Reads the filters from the address & builds the filter fields.
require_once "../includes/date_filter.php";           // Builds the Date filter's menu.
require_once "../includes/meal_plan_read.php";        // Reads the meal plans & counts them.
require_once "../includes/admin_names.php";      // Builds the lists of names for the text filters.
require_once "../includes/name_menu.php";         // Builds the text filters with their menus of names.
require_once "../includes/admin_links.php";           // Builds the summary boxes.
require_once "../includes/admin_counts.php";          // Reads the counts for the summary boxes.
require_once "../includes/escape.php";                // Loads esc_html(), which makes every printed value safe.
require_once "../includes/dates.php";                 // Writes a date as "14 Dec 2026".

date_default_timezone_set("Europe/Vienna");   // Makes "today" the day in Austria, whatever the server's clock zone is.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: only an admin gets on.

$filters = read_meal_plan_filters($_GET);              // The typed filters from the address, checked.
$mealPlans = read_meal_plans($connect, $filters);      // The rows that match the filters.
$totalCount = count_meal_plans($connect, $filters);   // Every meal plan row on the Date filter's days, for the count line.
$counts = read_admin_counts($connect);                 // The counts of the summary boxes.
$shownCount = count($mealPlans);                       // The rows that match.
$userNames = distinct_names(array_map(fn($plan) => $plan["first_name"] . " " . $plan["last_name"], read_meal_plans($connect, array_merge($filters, ["user_name" => ""]))));   // The users the other filters leave.
$recipeNames = distinct_names(array_column(read_meal_plans($connect, array_merge($filters, ["recipe_name" => ""])), "title"));                                              // The recipes the other filters leave.

$clearLink = "meal_plans.php";   // The page with no filter: the Date filter starts on From today again.
$buttons = table_filter_buttons("meal_plan_filters", $clearLink);               // Clear (left) & Apply (right) of the wide filter row, the same on every table.
$phoneButtons = table_filter_buttons("meal_plan_phone", $clearLink);            // The same 2 buttons for the phone's form.

show_header("../", "Meal Plans", "dashboard", true, $account["is_admin"], $account["first_name"]);

echo admin_boxes($counts, "meal_plans", "", "meal_plans.php");   // The summary boxes with Meal Plans marked: the green Today box opens the page with no filters, so the list is back on today.
?>

<!-- The filters read the list only, so they are one GET form: the controls in the table's header belong to it, & Apply or Enter in a box sends it. -->
<form method="GET" action="meal_plans.php" id="meal_plan_filters"></form>

<?php
// The filter row, one filter under each column's title: the 2 boxes, the Date filter, the Meal Time list, the Servings box, & Apply at the right end.
$mealTimeField = meal_time_field($filters, "d", "meal_plan_filters");
$planFilters = [
    name_menu_field("user_name", "User Name", $filters["user_name"], "meal_plan_filters", $userNames),
    name_menu_field("recipe_name", "Recipe Name", $filters["recipe_name"], "meal_plan_filters", $recipeNames),
    date_filter_menu($filters["date"], "meal_plan_filters", "d"),   // The Date filter: On, Until, From, or Between, with a calendar.
    $mealTimeField,
    serves_filter_field($filters["serves"], "meal_plan_filters", "d_serves"),
    $buttons["apply"],
];
?>

<!-- The wide view: the shaded box with the hint & the total over the table, which holds the filters as its header. Admins only read the meal plans here. -->
<?= admin_table_start("Type in a box or choose a value, then press Apply. * matches any letters, ? matches one letter.", admin_total_text($shownCount, $totalCount, "meal plan", "meal plans"), ["User Name", "Recipe Name", "Date", "Meal Time", "Serves", ""], $planFilters, ["clear" => $buttons["clear"], "wide" => true, "class" => "meal-plan-list"]) ?>
                <?php foreach ($mealPlans as $plan): ?>
                    <tr>
                        <td><?= esc_html($plan["first_name"]) ?> <?= esc_html($plan["last_name"]) ?></td>
                        <td><?= esc_html($plan["title"]) ?></td>
                        <td class="text-nowrap"><?= esc_html(format_date($plan["meal_date"])) ?></td>   <!-- The date stays on 1 line. -->
                        <td><?= esc_html($plan["meal_time"]) ?></td>
                        <td><?= esc_html($plan["servings"]) ?></td>
                        <td></td>
                    </tr>
                <?php endforeach; ?>
<?= admin_table_end() ?>

<!-- Phone: one search box for the user's name & a Filters button that opens the other filters. -->
<form method="GET" action="meal_plans.php" id="meal_plan_phone" class="d-lg-none mb-3">
    <span class="badge text-bg-secondary mb-2">Read Only</span>                       <!-- Admins only read the meal plans here. -->
    <div class="d-flex gap-2 mb-2">
        <input type="search" class="form-control" id="p_user_name" name="user_name" value="<?= esc_html($filters["user_name"]) ?>" maxlength="100" placeholder="Search Names" aria-label="Search Names">
        <?= phone_filters_button("phoneFilters") ?>
    </div>

    <!-- The other filters open on their own full screen, with Apply & Clear at the bottom. -->
    <?= phone_filters_start("phoneFilters", "Meal Plans") ?>
    <div class="mb-2">
        <span class="form-label d-block">Date</span>
        <?= date_filter_menu($filters["date"], "meal_plan_phone", "p") ?>   <!-- The same Date filter as the table's header. -->
    </div>
    <div class="mb-2">
        <label class="form-label" for="p_recipe_name">Recipe Name</label>
        <input type="text" class="form-control" id="p_recipe_name" name="recipe_name" value="<?= esc_html($filters["recipe_name"]) ?>" maxlength="100">
    </div>
    <div class="mb-2">
        <label class="form-label" for="p_time">Meal Time</label>
        <?= meal_time_field($filters, "p") ?>
    </div>
    <div class="mb-2">
        <label class="form-label" for="p_serves">Serves</label>
        <?= serves_filter_field($filters["serves"], "meal_plan_phone", "p_serves") ?>
    </div>
    <?= phone_filters_end($phoneButtons) ?>
</form>

<!-- Phone: the meals under a gray bar for each date, one line per recipe. -->
<div class="d-lg-none">
    <?php $lastDate = ""; ?>
    <?php foreach ($mealPlans as $plan): ?>
        <?php if ($plan["meal_date"] !== $lastDate): ?>
            <div class="bg-body-secondary fw-semibold rounded px-3 py-2 mt-3"><?= esc_html(format_date($plan["meal_date"])) ?></div>
            <?php $lastDate = $plan["meal_date"]; ?>
        <?php endif; ?>
        <div class="d-flex gap-3 px-3 py-2 border-bottom">
            <div class="w-25 text-body-secondary"><?= esc_html($plan["meal_time"]) ?></div>
            <div>
                <div class="fw-semibold"><?= esc_html($plan["title"]) ?></div>
                <div class="small text-body-secondary"><?= esc_html($plan["first_name"]) ?> <?= esc_html($plan["last_name"]) ?> &middot; Serves <?= esc_html($plan["servings"]) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Under the list: the gray box when nothing matches, & on a phone the count (the wide view has its total in the box). -->
<?php if ($shownCount === 0): ?>
    <div class="bg-body-secondary rounded text-center p-4 mt-3">
        <?php if ($totalCount === 0): ?>
            <p class="mb-0">No meal plans on these dates.</p>
        <?php else: ?>
            <p>No meal plan matches these filters.</p>
            <a class="btn btn-outline-secondary" href="<?= esc_html($clearLink) ?>">Show Every Meal Plan</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="text-body-secondary small mt-3 d-lg-none">
        <?php if ($shownCount === $totalCount): ?>
            <?= esc_html($totalCount) ?> meal plans
        <?php else: ?>
            <?= esc_html($shownCount) ?> of <?= esc_html($totalCount) ?> meal plans
        <?php endif; ?>
    </p>
<?php endif; ?>

<script src="../js/name_menu.js" defer></script>   <!-- Runs the menus of the names in the text filters. -->
<script src="../js/week_tools.js" defer></script>    <!-- Adds addDays(), which the Date filter's calendar uses. -->
<script src="../js/date_filter.js" defer></script>   <!-- Draws the calendar of the Date filter & shows its 2nd field for Between. -->

<?php
show_footer();
