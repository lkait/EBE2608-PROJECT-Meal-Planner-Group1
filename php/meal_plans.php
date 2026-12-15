<?php
/* ========== Meal Plans: the admin's read-only list of every planned recipe, filtered by the table's header ========== */

require_once "../includes/db_connect.php";            // Opens the database connection.
require_once "../includes/access_check.php";          // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";                // The header & footer of every page.
require_once "../includes/table.php";                 // Builds Apply & Clear for the filter row.
require_once "../includes/meal_plan_filters.php";     // Reads the filters from the address & builds the filter fields.
require_once "../includes/meal_plan_read.php";        // Reads the meal plans & counts them.
require_once "../includes/admin_links.php";           // Builds the summary boxes.
require_once "../includes/admin_counts.php";          // Reads the counts for the summary boxes.

date_default_timezone_set("Europe/Vienna");   // Makes "today" the day in Austria, whatever the server's clock zone is.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: only an admin gets on.

$filters = read_meal_plan_filters($_GET);              // The typed filters from the address, checked.
$mealPlans = read_meal_plans($connect, $filters);      // The rows that match the filters.
$totalCount = count_meal_plans($connect, $filters);   // Every meal plan row of the week, for the count line.
$counts = read_admin_counts($connect);                 // The counts of the summary boxes.
$shownCount = count($mealPlans);                       // The rows that match.

// The week line's text, like "07 Dec 2026 – 13 Dec 2026", & the links of its buttons.
$weekText = date("d M Y", strtotime($filters["week_start"])) . " – " . date("d M Y", strtotime($filters["week_end"]));
$previousLink = meal_plan_link($filters, move_days($filters["week_start"], -7), true);
$nextLink = meal_plan_link($filters, move_days($filters["week_start"], 7), true);
$clearLink = meal_plan_link($filters, $filters["week_start"], false);   // The same week with no filter.
$todayLink = meal_plan_link($filters, find_week_monday(date("Y-m-d")), true);   // The week of today, with the typed filters kept.
$buttons = table_filter_buttons("meal_plan_filters", $clearLink);               // Clear (left) & Apply (right) of the wide filter row, the same on every table.
$phoneButtons = table_filter_buttons("meal_plan_phone", $clearLink);            // The same 2 buttons for the phone's form.

show_header("../", "Meal Plans", "dashboard", true, $account["is_admin"], $account["first_name"], true);

echo admin_boxes($counts, "meal_plans", "");   // The summary boxes with Meal Plans marked, & the + Add box empty, since users plan their own meals.
?>

<!-- The week line, as on the Planner: Today, the arrows to the weeks before & after, & the week's dates. The typed filters stay when the week changes. -->
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= esc_html($todayLink) ?>" class="btn btn-outline-secondary me-2">Today</a>
    <a href="<?= esc_html($previousLink) ?>" class="btn btn-outline-secondary px-3 py-2" aria-label="Previous week">&lsaquo;</a>
    <span class="fw-semibold"><?= esc_html($weekText) ?></span>
    <a href="<?= esc_html($nextLink) ?>" class="btn btn-outline-secondary px-3 py-2" aria-label="Next week">&rsaquo;</a>
</div>

<!-- Desktop: one form (GET) around the whole table, so the filters in the header are sent when Apply is pressed. -->
<form method="GET" action="meal_plans.php" id="meal_plan_filters" class="d-none d-md-block">
    <input type="hidden" name="week" value="<?= esc_html($filters["week_start"]) ?>">   <!-- Keeps the open week when Apply is pressed. -->
    <!-- The line above the filters: the hint on the left, the badge on the right. Apply & Clear sit in the filter row. -->
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-body-secondary small">Type in a box or choose a value, then press Apply.</span>
        <span class="badge text-bg-secondary">Read Only</span>   <!-- Admins only read the meal plans here. -->
    </div>

    <div class="table-responsive table-scroll">   <!-- The rows scroll under the fixed header, with the wide scroll bar of every list. -->
        <table class="table align-middle">
            <thead>
                <!-- Each column title sits above its filter, & the filter fills the column. Serves has no filter. -->
                <tr class="align-top">
                    <th scope="col">
                        <label class="form-label" for="d_user_name">User Name</label>
                        <div class="d-flex gap-2">
                            <?= $buttons["clear"] ?>   <!-- Clear, at the left end of the filter row. -->
                            <input type="text" class="form-control" id="d_user_name" name="user_name" value="<?= esc_html($filters["user_name"]) ?>" maxlength="100">
                        </div>
                    </th>
                    <th scope="col">
                        <label class="form-label" for="d_recipe_name">Recipe Name</label>
                        <input type="text" class="form-control" id="d_recipe_name" name="recipe_name" value="<?= esc_html($filters["recipe_name"]) ?>" maxlength="100">
                    </th>
                    <th scope="col">Date</th>
                    <th scope="col">
                        <label class="form-label" for="d_time">Meal Time</label>
                        <?php show_meal_time_field($filters, "d"); ?>
                    </th>
                    <th scope="col" class="text-end">
                        <span class="form-label d-block">Serves</span>
                        <?= $buttons["apply"] ?>   <!-- Apply, at the right end of the filter row. Serves has no filter. -->
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mealPlans as $plan): ?>
                    <tr>
                        <td><?= esc_html($plan["first_name"]) ?> <?= esc_html($plan["last_name"]) ?></td>
                        <td><?= esc_html($plan["title"]) ?></td>
                        <td><?= esc_html(format_meal_date($plan["meal_date"])) ?></td>
                        <td><?= esc_html($plan["meal_time"]) ?></td>
                        <td><?= esc_html($plan["servings"]) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</form>

<!-- Phone: one search box for the user's name & a Filters button that opens the other filters. -->
<form method="GET" action="meal_plans.php" id="meal_plan_phone" class="d-md-none mb-3">
    <span class="badge text-bg-secondary mb-2">Read Only</span>                       <!-- Admins only read the meal plans here. -->
    <input type="hidden" name="week" value="<?= esc_html($filters["week_start"]) ?>">   <!-- Keeps the open week when Apply is pressed. -->
    <div class="d-flex gap-2 mb-2">
        <input type="search" class="form-control" id="p_user_name" name="user_name" value="<?= esc_html($filters["user_name"]) ?>" maxlength="100" placeholder="Search Names" aria-label="Search Names">
        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#phoneFilters" aria-expanded="false" aria-controls="phoneFilters">Filters</button>
    </div>

    <!-- The other filters stay folded until Filters is pressed. -->
    <div class="collapse" id="phoneFilters">
        <div class="mb-2">
            <label class="form-label" for="p_recipe_name">Recipe Name</label>
            <input type="text" class="form-control" id="p_recipe_name" name="recipe_name" value="<?= esc_html($filters["recipe_name"]) ?>" maxlength="100">
        </div>
        <div class="mb-2">
            <label class="form-label" for="p_time">Meal Time</label>
            <?php show_meal_time_field($filters, "p"); ?>
        </div>
    </div>

    <div class="d-flex gap-2">   <!-- Apply & Clear of the phone's filters. -->
        <?= $phoneButtons["apply"] ?>
        <?= $phoneButtons["clear"] ?>
    </div>
</form>

<!-- Phone: the meals under a gray bar for each date, one line per recipe. -->
<div class="d-md-none">
    <?php $lastDate = ""; ?>
    <?php foreach ($mealPlans as $plan): ?>
        <?php if ($plan["meal_date"] !== $lastDate): ?>
            <div class="bg-body-secondary fw-semibold rounded px-3 py-2 mt-3"><?= esc_html(format_meal_date($plan["meal_date"])) ?></div>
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

<!-- Under the list, for both views: the count, or the gray box when nothing matches. -->
<?php if ($shownCount === 0): ?>
    <div class="bg-body-secondary rounded text-center p-4 mt-3">
        <?php if ($totalCount === 0): ?>
            <p class="mb-0">No meal plans in this week.</p>
        <?php else: ?>
            <p>No meal plan matches these filters.</p>
            <a class="btn btn-outline-secondary" href="<?= esc_html($clearLink) ?>">Show Every Meal Plan</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="text-body-secondary small mt-3">
        <?php if ($shownCount === $totalCount): ?>
            <?= esc_html($totalCount) ?> meal plans this week
        <?php else: ?>
            <?= esc_html($shownCount) ?> of <?= esc_html($totalCount) ?> meal plans this week
        <?php endif; ?>
    </p>
<?php endif; ?>

<?php
show_footer();
