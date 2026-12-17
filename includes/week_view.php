<?php
/* ========== Week view: one week of the Planner, as the grid for a wide screen & the list for a phone, & the Meal page's week ========== */

require_once __DIR__ . "/escape.php";        // Loads esc_html(), which makes every printed value safe.
require_once __DIR__ . "/meal_checks.php";   // Loads add_days(), which counts days forward from a date.

const WEEKS_BEFORE = 0;   // The weeks shown before the first week on opening: 0 starts on this week, 1 starts on last week.
const WEEKS_AFTER = 2;    // The weeks shown after the first week on opening: with 0 before, this week & the next 2 make 3 weeks.

const MEAL_TIMES = ["Breakfast", "Lunch", "Dinner"];   // The 3 meal times, which are the 3 rows of a week's grid.

const DAY_NAMES = [1 => "Monday", 2 => "Tuesday", 3 => "Wednesday", 4 => "Thursday", 5 => "Friday", 6 => "Saturday", 7 => "Sunday"];   // The weekday names, numbered as the week starts on Monday: the header's columns & the Day filter's choices.

// On call with a week's Monday, returns the 7 days of the week, Monday first, like "2026-12-07".
function week_days($monday)
{
    $days = [];   // The 7 days of the week, Monday first, filled below.
    for ($i = 0; $i < 7; $i++) {
        $days[] = add_days($monday, $i);
    }
    return $days;
}

// On call with a week's Monday, returns the week line's text, like "07 Dec 2026 – 13 Dec 2026".
function week_text($monday)
{
    return date("d M Y", strtotime($monday)) . " – " . date("d M Y", strtotime(add_days($monday, 6)));
}

// On call with the number of recipes in a slot, returns how many titles show & how many are counted as "+ N more": Up to 3 titles show, & from 4 recipes on, 2 show & the rest are counted.
function slot_title_counts($count)
{
    $shown = $count > 3 ? 2 : $count;   // 2 titles leave room for the "+ N more" line.
    return ["shown" => $shown, "more" => $count - $shown];
}

// On call with the addresses of Today & the 2 arrows & the week's dates, prints the week line: Today at the left end, & the arrows with the dates in the middle. Without the script, the arrows & Today are links to a page.
function show_week_line($todayLink, $previousLink, $nextLink, $weekText)
{
    ?>
    <div class="planner-line">
        <div><a href="<?= esc_html($todayLink) ?>" class="btn btn-outline-secondary" data-week-today>Today</a></div>
        <div class="d-flex align-items-center justify-content-center gap-1 gap-md-2">
            <a href="<?= esc_html($previousLink) ?>" class="btn btn-outline-secondary planner-arrow" aria-label="Previous week" data-week-step="-1">&lsaquo;</a>
            <span class="fw-semibold text-center" data-week-line><?= esc_html($weekText) ?></span>
            <a href="<?= esc_html($nextLink) ?>" class="btn btn-outline-secondary planner-arrow" aria-label="Next week" data-week-step="1">&rsaquo;</a>
        </div>
        <div></div>
    </div>
<?php
}

// On call, prints the weekday header for a wide screen: the 7 weekday names, in the same columns as the week grid under it.
function show_weekday_header()
{

    $weekDays = DAY_NAMES;   // The header's 7 columns.
    ?>
    <div class="row g-2 mt-2 d-none d-lg-flex">
        <div class="col-1 overflow-hidden"></div>
        <?php foreach ($weekDays as $weekDay): ?>
            <div class="col overflow-hidden">
                <div class="rounded p-2 text-center fw-semibold <?= in_array($weekDay, ["Saturday", "Sunday"]) ? "calendar-head-weekend" : "calendar-head" ?>"><?= esc_html($weekDay) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php
}

// On call with the 7 days of a week & today's date, prints the grid's row of day boxes: today's box dark, the weekend in its own shade.
function show_week_days($days, $today)
{
    ?>
    <div class="row g-2 mb-2">
        <div class="col-1 overflow-hidden"></div>
        <?php foreach ($days as $day): ?>
            <?php
            $isToday = $day === $today;                                                    // True for today's box.
            $isWeekend = date("N", strtotime($day)) >= 6;                                   // True for Saturday (6) & Sunday (7).
            $headClass = $isToday ? "bg-dark text-white" : ($isWeekend ? "calendar-head-weekend" : "calendar-head");   // Today dark, the weekend in its own shade.
            ?>
            <div class="col overflow-hidden">
                <div class="rounded p-2 text-center <?= esc_html($headClass) ?>">
                    <div class="small"><?= esc_html(date("d M Y", strtotime($day))) ?><?= $isToday ? " · Today" : "" ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php
}

// On call with the meal's slot (date & meal time, or null) & true in add mode, returns the Meal Page's week options: no links, no servings, no phone list, "Free" on empty slots, & the slot marked.
function meal_week_options($slotDate, $slotTime, $isPicked)
{
    return ["links" => false, "servings" => false, "phone_list" => false, "empty_text" => "Free", "slot_date" => $slotDate, "slot_time" => $slotTime, "picked" => $isPicked, "section_class" => "mt-2"];
}

// On call with the slot (date & meal time, or null), returns the Recipe page's week options: the Meal Page's, with every slot giving its date & meal time to the script that picks a slot.
function recipe_week_options($slotDate, $slotTime)
{
    return meal_week_options($slotDate, $slotTime, false) + ["pick" => true];
}

// On call with a week's meals (from read_week_meals), the week's Monday, today's date, & options, prints the week: the grid for a wide screen (large & up) & the list for a phone, in one box that holds the week's Monday & dates. With no options it is the Planner's week.
function show_week($week, $monday, $today, $options = [])
{
    // The options & their Planner values, which a page overrides by passing its own.
    $defaults = [
        "links" => true,                        // True makes each slot a link to the Meal Page, false prints it plain.
        "servings" => true,                     // True shows the servings after each title in the grid.
        "phone_list" => true,                   // True prints the list for a phone under the grid, false prints the grid only.
        "empty_text" => null,                   // The text of an empty slot, or null for a blank line.
        "slot_date" => null,                    // The date of the marked slot, or null for none.
        "slot_time" => null,                    // The meal time of the marked slot, or null for none.
        "picked" => false,                      // True shows "Picked" on the marked slot.
        "pick" => false,                        // True gives each slot its date & meal time (data-day & data-time) for the script that picks a slot.
        "section_class" => "planner-week mt-4", // The class of the box that holds the week.
    ];
    $options = array_merge($defaults, $options);   // The page's options over the Planner's values.

    $days = week_days($monday);       // The 7 days of the week, Monday first.
    $weekText = week_text($monday);   // The week line's text, like "07 Dec 2026 – 13 Dec 2026".
    ?>
<?php if (!$options["phone_list"]): ?>
<!-- The Meal page's week: its Monday & dates for the script that loads another week, the row of day boxes, then a row for each meal time. -->
<?php endif; ?>
<section class="<?= esc_html($options["section_class"]) ?>" data-week="<?= esc_html($monday) ?>" data-week-text="<?= esc_html($weekText) ?>">
<?php if ($options["phone_list"]): ?>
<!-- The grid for a wide screen (large & up): a row of day boxes, then a row for each meal time. A phone shows the list below instead.
     overflow-hidden on every cell keeps the 7 day columns at equal widths, so a long title wraps onto more lines instead of widening its column. -->
<div class="d-none d-lg-block">
<?php endif; ?>
<?php show_week_days($days, $today); ?>

    <?php foreach (MEAL_TIMES as $mealTime): ?>
        <div class="row g-2 mb-2">
            <div class="col-1 overflow-hidden fw-semibold small pt-2"><?= esc_html($mealTime) ?></div>
            <?php foreach ($days as $day): ?>
                <?php
                $recipes = $week[$day][$mealTime] ?? [];   // The recipes of this slot, or none.
                $count = count($recipes);
                $titles = slot_title_counts($count);       // How many titles show & how many are counted as "+ N more".
                $slotLink = "meal.php?date=" . urlencode($day) . "&time=" . urlencode($mealTime);

                // True for the marked slot, the date & meal time the page passed.
                $isSlot = $day === $options["slot_date"] && $mealTime === $options["slot_time"];

                // A link is an "a" & a plain slot a "div". The marked slot gets the thick mark over its thin edge, so its text stays where every other slot's text is.
                $tag = $options["links"] ? "a" : "div";
                $slotClass = "d-block border rounded p-2 h-100" . ($options["links"] ? " text-decoration-none text-body" : "") . ($isSlot ? " meal-slot-own" : "") . " " . ($count > 0 ? "bg-body-secondary" : "");
                ?>
                <div class="col overflow-hidden">
                    <!-- <?= $options["links"] ? "The whole slot is the link: it opens the Meal page for this date & meal time." : "One slot: its recipe titles, its empty text, or Picked on the marked slot." ?> -->
                    <<?= $tag ?><?= $options["links"] ? ' href="' . esc_html($slotLink) . '"' : "" ?> class="<?= esc_html($slotClass) ?>"<?= $options["links"] ? ' aria-label="' . esc_html($mealTime . " " . date("d M Y", strtotime($day))) . '"' : "" ?><?= $options["pick"] ? ' data-day="' . esc_html($day) . '" data-time="' . esc_html($mealTime) . '"' . ($count > 0 ? ' data-meal title="Click to select. Double click to open the meal."' : ' title="Click to select."') : "" ?>>
                        <?php for ($i = 0; $i < $titles["shown"]; $i++): ?>
                            <!-- The whole title shows & wraps onto more lines when it is long, with the servings after it, like "Lentil soup · 2". -->
                            <div class="small text-break"><?= esc_html($recipes[$i]["title"]) ?><?php if ($options["servings"]): ?><span class="text-nowrap">&nbsp;· <?= esc_html($recipes[$i]["servings"]) ?></span><?php endif; ?></div>
                        <?php endfor; ?>
                        <?php if ($titles["more"] > 0): ?>
                            <div class="small text-body-secondary">+ <?= esc_html($titles["more"]) ?> more</div>
                        <?php endif; ?>
                        <?php if ($isSlot && $options["picked"]): ?>
                            <div class="small fw-bold text-center">Picked</div>
                        <?php elseif ($count === 0 && $options["empty_text"] !== null): ?>
                            <div class="small text-body-secondary text-center"><?= esc_html($options["empty_text"]) ?></div>
                        <?php elseif ($count === 0): ?>
                            <div class="small">&nbsp;</div>
                        <?php endif; ?>
                    </<?= $tag ?>>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
<?php if ($options["phone_list"]): ?>
</div>

<!-- The list for a phone & a small screen: one box for each day, with its 3 meal times. -->
<div class="d-lg-none">
    <?php foreach ($days as $day): ?>
        <?php
        $isToday = $day === $today;
        $dayClass = $isToday ? "bg-dark text-white" : "calendar-head";   // Today's heading is dark.
        ?>
        <h2 class="h6 rounded p-2 mt-3 <?= esc_html($dayClass) ?>">
            <?= esc_html(date("l d M Y", strtotime($day))) ?><?= $isToday ? " · Today" : "" ?>
        </h2>
        <?php foreach (MEAL_TIMES as $mealTime): ?>
            <?php
            $recipes = $week[$day][$mealTime] ?? [];
            $slotLink = "meal.php?date=" . urlencode($day) . "&time=" . urlencode($mealTime);
            ?>
            <div class="row g-2 mb-2">
                <div class="col-3 fw-semibold small pt-2"><?= esc_html($mealTime) ?></div>
                <div class="col-9">
                    <a href="<?= esc_html($slotLink) ?>" class="d-block touch-link text-break border rounded p-2 text-decoration-none text-body <?= count($recipes) > 0 ? "bg-body-secondary" : "" ?>" aria-label="<?= esc_html($mealTime . " " . date("d M Y", strtotime($day))) ?>">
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
<?php endif; ?>
</section>
    <?php
}
