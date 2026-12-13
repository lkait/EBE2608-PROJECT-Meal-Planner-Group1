<?php
/* ========== Planner: the logged-in user's meals for one week ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";          // The header & footer of every page.
require_once "../includes/meal_checks.php";     // Checks the dates & the meal time.
require_once "../includes/meal_read.php";       // Reads the meals of the week.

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
$previousMonday = add_days($monday, -7);
$nextMonday = add_days($monday, 7);

$week = read_week_meals($connect, $userId, $monday);   // This user's recipes of the week, by day & meal time.

$days = [];   // The 7 days of the week, Monday first, filled below.
for ($i = 0; $i < 7; $i++) {
    $days[] = add_days($monday, $i);
}
$mealTimes = ["Breakfast", "Lunch", "Dinner"];   // The 3 rows of the grid.

// The week line's text, like "07 Dec 2026 – 13 Dec 2026".
$weekText = date("d M Y", strtotime($monday)) . " – " . date("d M Y", strtotime(add_days($monday, 6)));

// "+ Add Meal" opens the Meal page on the next free slot from now.
$freeSlot = read_next_free_slot($connect, $userId, $today, (int) date("G"));
$addLink = "meal.php?date=" . urlencode($freeSlot["date"]) . "&time=" . urlencode($freeSlot["time"]);

show_header("../", "Planner", "planner", true, $account["is_admin"], $account["first_name"]);
?>

<!-- The week line: Today, the arrows to the weeks before & after, & the week's dates. "+ Add Meal" sits at the right end. -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <a href="planner.php" class="btn btn-outline-secondary me-2">Today</a>
        <a href="planner.php?week=<?= esc_html(urlencode($previousMonday)) ?>" class="btn btn-outline-secondary px-3 py-2" aria-label="Previous week">&lsaquo;</a>
        <span class="fw-semibold"><?= esc_html($weekText) ?></span>
        <a href="planner.php?week=<?= esc_html(urlencode($nextMonday)) ?>" class="btn btn-outline-secondary px-3 py-2" aria-label="Next week">&rsaquo;</a>
    </div>
    <a href="<?= esc_html($addLink) ?>" class="btn btn-outline-secondary">+ Add Meal</a>
</div>

<!-- The message for a week that was refused. -->
<?php if ($weekMessage !== ""): ?>
    <div class="alert alert-warning" role="alert"><?= esc_html($weekMessage) ?></div>
<?php endif; ?>

<!-- A week with no meals: the grid stays, & a grey box says so, with a way to the recipes. -->
<?php if (count($week) === 0): ?>
    <div class="bg-body-tertiary border rounded p-3 text-center mb-3">
        <p class="fw-semibold mb-1">No meals planned in these weeks.</p>
        <a href="recipes.php" class="fw-semibold text-decoration-none">Find A Recipe &rarr;</a>
    </div>
<?php endif; ?>

<!-- The grid for a wide screen (large & up): a row for each meal time, a column for each day. A phone shows the list below instead.
     overflow-hidden on every cell lets the 7 day columns shrink to equal widths, so a long title is cut with "…" instead of widening its column. -->
<div class="d-none d-lg-block">
    <div class="row g-2 mb-2">
        <div class="col-1 overflow-hidden"></div>
        <?php foreach ($days as $day): ?>
            <?php
            $isToday = $day === $today;                                                    // True for today's box.
            $isWeekend = date("N", strtotime($day)) >= 6;                                   // True for Saturday (6) & Sunday (7).
            $headClass = $isToday ? "bg-dark text-white" : ($isWeekend ? "bg-body-secondary" : "bg-body-tertiary");   // Today dark, the weekend in its own shade.
            ?>
            <div class="col overflow-hidden">
                <div class="rounded p-2 text-center <?= esc_html($headClass) ?>">
                    <div class="fw-semibold"><?= esc_html(date("l", strtotime($day))) ?></div>
                    <div class="small"><?= esc_html(date("d M Y", strtotime($day))) ?><?= $isToday ? " · Today" : "" ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php foreach ($mealTimes as $mealTime): ?>
        <div class="row g-2 mb-2">
            <div class="col-1 overflow-hidden fw-semibold small pt-2"><?= esc_html($mealTime) ?></div>
            <?php foreach ($days as $day): ?>
                <?php
                $recipes = $week[$day][$mealTime] ?? [];   // The recipes of this slot, or none.
                $count = count($recipes);
                $shown = $count > 3 ? 2 : $count;          // Up to 3 titles show; from 4 recipes on, 2 show & the rest are counted.
                $slotLink = "meal.php?date=" . urlencode($day) . "&time=" . urlencode($mealTime);
                ?>
                <div class="col overflow-hidden">
                    <!-- The whole slot is the link: it opens the Meal page for this date & meal time. -->
                    <a href="<?= esc_html($slotLink) ?>" class="d-block border rounded p-2 h-100 text-decoration-none text-body <?= $count > 0 ? "bg-body-secondary" : "" ?>" aria-label="<?= esc_html($mealTime . " " . date("d M Y", strtotime($day))) ?>">
                        <?php for ($i = 0; $i < $shown; $i++): ?>
                            <!-- The title is cut with "…" when it is long; the servings after it always show, like "Lentil soup · 2". -->
                            <div class="small d-flex" title="<?= esc_html($recipes[$i]["title"] . " · " . $recipes[$i]["servings"]) ?>">
                                <span class="text-truncate"><?= esc_html($recipes[$i]["title"]) ?></span>
                                <span class="flex-shrink-0">&nbsp;· <?= esc_html($recipes[$i]["servings"]) ?></span>
                            </div>
                        <?php endfor; ?>
                        <?php if ($count > 3): ?>
                            <div class="small text-body-secondary">+ <?= esc_html($count - 2) ?> more</div>
                        <?php endif; ?>
                        <?php if ($count === 0): ?>
                            <div class="small">&nbsp;</div>
                        <?php endif; ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>

<!-- The list for a phone & a small screen: one box for each day, with its 3 meal times. -->
<div class="d-lg-none">
    <?php foreach ($days as $day): ?>
        <?php
        $isToday = $day === $today;
        $dayClass = $isToday ? "bg-dark text-white" : "bg-body-tertiary";   // Today's heading is dark.
        ?>
        <h2 class="h6 rounded p-2 mt-3 <?= esc_html($dayClass) ?>">
            <?= esc_html(date("l d M Y", strtotime($day))) ?><?= $isToday ? " · Today" : "" ?>
        </h2>
        <?php foreach ($mealTimes as $mealTime): ?>
            <?php
            $recipes = $week[$day][$mealTime] ?? [];
            $slotLink = "meal.php?date=" . urlencode($day) . "&time=" . urlencode($mealTime);
            ?>
            <div class="row g-2 mb-2">
                <div class="col-3 fw-semibold small pt-2"><?= esc_html($mealTime) ?></div>
                <div class="col-9">
                    <a href="<?= esc_html($slotLink) ?>" class="d-block border rounded p-2 text-decoration-none text-body <?= count($recipes) > 0 ? "bg-body-secondary" : "" ?>" aria-label="<?= esc_html($mealTime . " " . date("d M Y", strtotime($day))) ?>">
                        <?php foreach ($recipes as $recipe): ?>
                            <div><?= esc_html($recipe["title"]) ?></div>
                            <div class="small text-body-secondary">Serves <?= esc_html($recipe["servings"]) ?></div>
                        <?php endforeach; ?>
                        <?php if (count($recipes) === 0): ?>
                            <div class="small">&nbsp;</div>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>
</div>

<p class="small text-body-secondary mt-3">Click a slot to plan or open a meal.</p>

<?php
show_footer();
