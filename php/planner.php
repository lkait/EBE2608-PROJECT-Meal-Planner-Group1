<?php
/* ========== Planner: the logged-in user's meals, weeks one under the other ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";          // The header & footer of every page.
require_once "../includes/meal_checks.php";     // Checks the dates & the meal time.
require_once "../includes/meal_read.php";       // Reads the meals of the week.
require_once "../includes/week_view.php";       // Prints a week.
require_once "../includes/escape.php";          // Loads esc_html(), which makes every printed value safe.
require_once "../includes/dates.php";           // Finds a week's Monday & counts days.

date_default_timezone_set("Europe/Vienna");   // Makes "today" the day in Austria, whatever the server's clock zone is.

$connect = connect_database();
$account = check_access($connect, "../", "user");   // Sends a Visitor to Log In: returns the logged-in account's id, name, & role.
$userId = $account["id"];                           // Only this user's meals are read below.

$today = date("Y-m-d");   // Today's date, to mark it in the grid.

// The week from the address (?week=2026-12-07): any real date from 2000 to 2100 picks its week, & no or a wrong date shows the current week.
$weekDate = read_date($_GET["week"] ?? "") ?? $today;

// A week that was asked for but refused gets a message above the grid (no message when no week was asked for).
$weekMessage = "";
if (($_GET["week"] ?? "") !== "" && read_date($_GET["week"] ?? "") === null) {
    $weekMessage = "Please pick a real date from 01 Jan 2000 to 31 Dec 2100. The current week is shown.";
}
$monday = find_monday($weekDate);
$thisMonday = find_monday($today);   // The Monday of the current week, which Today goes back to.
$previousMonday = add_days($monday, -7);
$nextMonday = add_days($monday, 7);

// The weeks shown on opening, Monday first: the weeks before, the picked week, & the weeks after. This user's recipes of each week, by day & meal time.
$weeks = [];
for ($i = -WEEKS_BEFORE; $i <= WEEKS_AFTER; $i++) {
    $weekMonday = add_days($monday, 7 * $i);
    $weeks[$weekMonday] = read_week_meals($connect, $userId, $weekMonday);
}
$hasMeals = count(array_filter($weeks)) > 0;   // True when at least one of the weeks has a meal.

$firstMonday = array_key_first($weeks);   // The first week on opening, whose dates start the week line.
$weekText = week_text($firstMonday);      // The week line's text, like "07 Dec 2026 – 13 Dec 2026".

show_header("../", "Planner", "planner", true, $account["is_admin"], $account["first_name"]);
?>

<!-- The part that stays at the top while the weeks scroll: the week line & the weekday header.
     The week line: Today at the left end, & the arrows to the weeks before & after with the dates of the week at the top in the middle. Without the script, the arrows & Today are links to a page. -->
<div class="planner-top pb-2">
<?php show_week_line("planner.php", "planner.php?week=" . urlencode($previousMonday), "planner.php?week=" . urlencode($nextMonday), $weekText); ?>

    <!-- The weekday header for a wide screen: the 7 weekday names, in the same columns as the weeks under it. A phone has a heading on every day instead. -->
<?php show_weekday_header(); ?>
</div>

<!-- The message for a week that was refused. -->
<?php if ($weekMessage !== ""): ?>
    <div class="alert alert-warning mt-3" role="alert"><?= esc_html($weekMessage) ?></div>
<?php endif; ?>

<!-- Weeks with no meals: the grid stays, & a grey box says so, with a way to the recipes. -->
<?php if (!$hasMeals): ?>
    <div class="bg-body-tertiary border rounded p-3 text-center mt-3">
        <p class="fw-semibold mb-1">No meals planned in these weeks.</p>
        <a href="recipes.php" class="d-inline-flex align-items-center touch-link fw-semibold text-decoration-none">Find A Recipe &rarr;</a>
    </div>
<?php endif; ?>

<!-- The weeks, one under the other. The script adds a week above or below when the scrolling nears an end. -->
<div class="planner-weeks" data-planner-weeks data-week-address="planner_week.php" data-this-week="<?= esc_html($thisMonday) ?>">
    <?php foreach ($weeks as $weekMonday => $week): ?>
        <?php show_week($week, $weekMonday, $today); ?>
    <?php endforeach; ?>
</div>

<p class="small text-body-secondary mt-3">Click a slot to plan or open a meal.</p>

<script src="../js/week_tools.js" defer></script>      <!-- Adds addDays() & fetchWeekHtml(), the shared parts of loading a week. -->
<script src="../js/planner_weeks.js" defer></script>   <!-- Loads the next or the earlier week on scrolling, & moves the week line. -->

<?php
show_footer();
