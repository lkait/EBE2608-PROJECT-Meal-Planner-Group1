<?php
/* ========== Planner week: the lookup of the Planner & the Meal page, which answers with one week of the logged-in user's meals ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/meal_checks.php";     // Reads the date & the meal time sent.
require_once "../includes/meal_read.php";       // Reads the meals of the week.
require_once "../includes/week_view.php";       // Prints the week.
require_once "../includes/dates.php";           // Finds the Monday of a week.

date_default_timezone_set("Europe/Vienna");   // Makes "today" the day in Austria, whatever the server's clock zone is.

$connect = connect_database();
$account = check_access($connect, "../", "user");   // Sends a Visitor to Log In: returns the logged-in account's id, name, & role.

// On a request with ?week=2026-12-07, answers with the HTML of that date's week: Only a GET with a real date from 2000 to 2100 is answered, & anything else gets an empty answer with its status.
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);   // The lookup only reads.
    exit;
}
$weekDate = read_date($_GET["week"] ?? "");   // The date as a real date, or null.
if ($weekDate === null) {
    http_response_code(400);   // A missing or wrong date.
    exit;
}

$monday = find_monday($weekDate);
$week = read_week_meals($connect, $account["id"], $monday);   // Only the logged-in user's recipes of the week.

// A request from the Meal page (?view=meal) gets the Meal page's week: the meal's slot from ?slot_date= & ?slot_time= is marked, & ?picked=1 adds "Picked" to the slot in add mode.
if (($_GET["view"] ?? "") === "meal") {
    $slotDate = read_date($_GET["slot_date"] ?? "");        // The meal's date, or null when it is wrong.
    $slotTime = read_meal_time($_GET["slot_time"] ?? "");   // The meal time, or null when it is wrong.
    show_week($week, $monday, date("Y-m-d"), meal_week_options($slotDate, $slotTime, ($_GET["picked"] ?? "") === "1"));
    exit;
}

// A request from the Recipe page (?view=recipe) gets the Meal page's week with each slot giving its date & meal time, so a click can pick it.
if (($_GET["view"] ?? "") === "recipe") {
    $slotDate = read_date($_GET["slot_date"] ?? "");        // The chosen date, or null when it is wrong.
    $slotTime = read_meal_time($_GET["slot_time"] ?? "");   // The chosen meal time, or null when it is wrong.
    show_week($week, $monday, date("Y-m-d"), recipe_week_options($slotDate, $slotTime));
    exit;
}
show_week($week, $monday, date("Y-m-d"));
