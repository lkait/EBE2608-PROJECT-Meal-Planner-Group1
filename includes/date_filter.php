<?php
/* ========== Date filter: the Date column's filter of a table, shared by the Meal Plans table & the Recipe page's dates table ========== */

require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every printed value safe.
require_once __DIR__ . "/dates.php";    // Loads format_date(), which writes a date as "14 Dec 2026".

const DATE_MODES = ["on" => "On", "until" => "Until", "from" => "From", "between" => "Between"];   // The 4 ways to filter by date, as the switch's buttons.
const DATE_FIRST = "1000-01-01";   // The earliest day the database holds, the start of a filter with no earliest day.
const DATE_LAST = "9999-12-31";    // The latest day the database holds, the end of a filter with no latest day.

const MONTH_ABBREVIATIONS = ["jan" => 1, "feb" => 2, "mar" => 3, "apr" => 4, "may" => 5, "jun" => 6, "jul" => 7, "aug" => 8, "sep" => 9, "oct" => 10, "nov" => 11, "dec" => 12];   // The 3-letter English month names of a typed date, in any capitals.

// On every page with a Date filter, checks one typed date: returns the date as "2026-12-14" when it is a real day, or null for anything else.
// The shapes are "19 Dec 2026" (the day with 1 or 2 digits, a month's 3 letters in any capitals, & 4 digits for the year) & "2026-12-19" (the shape of an address made by the site).
function read_filter_date($value)
{
    if (!is_string($value)) {
        return null;
    }

    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})\z/', $value, $parts) === 1) {
        $year = (int) $parts[1];
        $month = (int) $parts[2];
        $day = (int) $parts[3];
    } elseif (preg_match('/^(\d{1,2}) ([A-Za-z]{3}) (\d{4})$/', $value, $parts) === 1 && array_key_exists(strtolower($parts[2]), MONTH_ABBREVIATIONS)) {
        $year = (int) $parts[3];
        $month = MONTH_ABBREVIATIONS[strtolower($parts[2])];
        $day = (int) $parts[1];
    } else {
        return null;
    }

    // Refuses days that do not exist, like 31 Feb 2026.
    if (!checkdate($month, $day, $year)) {
        return null;
    }

    return sprintf("%04d-%02d-%02d", $year, $month, $day);
}

// On call with the address's values (GET) & the page's own start filter, reads the Date filter: returns ["mode", "date", "date_to"] with the mode "on", "until", "from", or "between" & the days as "2026-12-14" ("date_to" is empty unless "between").
// A mode that is not one of the 4, a wrong date, or a "between" with a wrong 2nd date gives the start filter. A "between" with the days the wrong way round is turned the right way round.
function read_date_filter($get, $start)
{
    $mode = $get["date_mode"] ?? "";
    $date = read_filter_date($get["date"] ?? "");
    $dateTo = read_filter_date($get["date_to"] ?? "");

    if (!is_string($mode) || !array_key_exists($mode, DATE_MODES) || $date === null) {
        return $start;
    }

    if ($mode !== "between") {
        return ["mode" => $mode, "date" => $date, "date_to" => ""];
    }
    if ($dateTo === null) {
        return $start;
    }

    // The earlier day comes first.
    return ["mode" => "between", "date" => min($date, $dateTo), "date_to" => max($date, $dateTo)];
}

// On call with a Date filter, returns its first & last day as ["2026-12-14", "2026-12-20"], both included: A day not limited is the earliest or the latest day the database holds. A filter with no mode limits nothing.
function date_filter_bounds($filter)
{
    switch ($filter["mode"]) {
        case "on":
            return [$filter["date"], $filter["date"]];
        case "until":
            return [DATE_FIRST, $filter["date"]];
        case "from":
            return [$filter["date"], DATE_LAST];
        case "between":
            return [$filter["date"], $filter["date_to"]];
    }
    return [DATE_FIRST, DATE_LAST];
}

// On call with a Date filter, returns the words of the menu's closed field: like "From 14 Dec 2026", or "All Dates" when no day is limited.
function date_filter_label($filter)
{
    if ($filter["mode"] === "") {
        return "All Dates";
    }
    $first = format_date($filter["date"]);
    if ($filter["mode"] === "between") {
        return $first . " – " . format_date($filter["date_to"]);
    }
    return DATE_MODES[$filter["mode"]] . " " . $first;
}

// On call with a day as "2026-12-19" (or ""), returns the day as the Date filter's fields show it, like "19 Dec 2026", or "" for no day.
function date_filter_text(string $day): string
{
    return $day === "" ? "" : format_date($day);
}

// On call with a Date filter, returns the address values of it as a list for http_build_query(), or an empty list when no day is limited.
function date_filter_values($filter)
{
    if ($filter["mode"] === "") {
        return [];
    }
    $values = ["date_mode" => $filter["mode"], "date" => $filter["date"]];
    if ($filter["mode"] === "between") {
        $values["date_to"] = $filter["date_to"];
    }
    return $values;
}

// On call with a Date filter, its form's id, & an id start, builds the table header's Date filter: a menu with the On, Until, From, & Between switch, a Date field with a calendar, & for Between an End Date field with its own calendar.
function date_filter_menu($filter, $formId, $idStart)
{
    $form = esc_html($formId);
    $chosenMode = $filter["mode"] === "" ? "on" : $filter["mode"];   // With no day limited, the switch starts on On.

    $html = '<noscript><link rel="stylesheet" href="../css/date_filter_nojs.css"></noscript>';   // Without scripts the menu can't open, so this style shows it open.
    $html .= '<div class="dropdown date-filter" data-date-filter>';
    $html .= '<button type="button" class="form-select text-start text-truncate filter-menu-wide" data-bs-toggle="dropdown" data-bs-auto-close="outside" data-bs-popper-config="{&quot;strategy&quot;:&quot;fixed&quot;}" aria-expanded="false" aria-label="Filter by date">' . esc_html(date_filter_label($filter)) . '</button>';
    $html .= '<div class="dropdown-menu p-3 fw-normal date-menu">';

    // The switch of 4: one is always chosen.
    $html .= '<div class="btn-group w-100 mb-3" role="group" aria-label="Date filter type">';
    foreach (DATE_MODES as $mode => $words) {
        $inputId = esc_html($idStart . "DateMode" . $mode);
        $checked = $mode === $chosenMode ? " checked" : "";
        $html .= '<input type="radio" class="btn-check" name="date_mode" id="' . $inputId . '" value="' . esc_html($mode) . '" form="' . $form . '"' . $checked . '>';
        $html .= '<label class="btn btn-outline-secondary" for="' . $inputId . '">' . esc_html($words) . '</label>';
    }
    $html .= '</div>';

    // The 2 columns: the Start Date (just Date for On, Until, & From) & the End Date, each with its message & its own month calendar under it. They sit side by side, & stack on a narrow screen.
    $html .= '<div class="date-columns">';
    $html .= '<div class="date-column">';
    $html .= '<label class="form-label" for="' . esc_html($idStart) . 'Date" data-date-label>Date</label>';   // The script writes "Start Date" for Between.
    $html .= '<input type="text" class="form-control mb-2" id="' . esc_html($idStart) . 'Date" name="date" value="' . esc_html(date_filter_text($filter["date"])) . '" placeholder="19 Dec 2026" maxlength="11" autocomplete="off" form="' . $form . '">';
    $html .= '<div class="invalid-feedback mb-2" data-date-error></div>';
    $html .= '<div class="date-calendar" data-date-calendar="start"></div>';
    $html .= '</div>';
    $html .= '<div class="date-column" data-date-end>';   // The End Date column: the script hides it except for Between.
    $html .= '<label class="form-label" for="' . esc_html($idStart) . 'DateTo">End Date</label>';
    $html .= '<input type="text" class="form-control mb-2" id="' . esc_html($idStart) . 'DateTo" name="date_to" value="' . esc_html(date_filter_text($filter["date_to"])) . '" placeholder="19 Dec 2026" maxlength="11" autocomplete="off" form="' . $form . '">';
    $html .= '<div class="invalid-feedback mb-2" data-date-error></div>';
    $html .= '<div class="date-calendar" data-date-calendar="end"></div>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div></div>';

    return $html;
}
