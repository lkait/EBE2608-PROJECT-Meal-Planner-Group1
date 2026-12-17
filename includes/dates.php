<?php
/* ========== Dates: the shape every page shows a date in, & the counting of days & weeks ========== */

// On call with a date like "2026-12-14", writes it the way the wireframes show it: returns "14 Dec 2026".
function format_date($date)
{
    return date("d M Y", strtotime($date));
}

// On call with a date, finds the Monday of its week: Returns that Monday as "2026-12-07". A Sunday belongs to the week that ends on it.
function find_monday($date)
{
    return date("Y-m-d", strtotime("monday this week", strtotime($date)));
}

// On call with a date & a number of days (negative goes back), returns the date that many days later or earlier.
function add_days($date, $days)
{
    return date("Y-m-d", strtotime($date . " " . $days . " days"));
}
