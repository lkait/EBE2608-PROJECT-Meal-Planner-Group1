/* ========== Meal week ========== */

// The Meal page holds its week in one box with "data-meal-week", the address that sends a week as "data-week-address" (like "planner_week.php"), the kind of week as "data-week-view" ("meal", or "recipe" on the Recipe page), the Monday of the current week as "data-this-week", the meal's slot as "data-slot-date" & "data-slot-time", & "data-picked" (1 in add mode). The week inside holds its Monday as "data-week" & its dates as "data-week-text".

// The arrows & Today load another week in place of the shown week, without reloading the page, so the form keeps every typed value. The page loads this file with defer, after "week_tools.js", which holds addDays() & fetchWeekHtml(). Without this file, the arrows & Today stay links that open the page on another week.

/* ========== Settings ========== */

const mealWeek = document.querySelector("[data-meal-week]");
const mealWeekLine = mealWeek.querySelector("[data-week-line]");
let isWeekLoading = false;   // True while a week is being fetched, so a second click meanwhile is ignored.

/* ========== Loading a week ========== */

// On call with a Monday, asks the server for the Meal page's week & puts it in place of the shown week: A date the server refuses (before 2000 or after 2100) changes nothing, & a logged-out person is sent to Log In.
async function showWeek(monday) {
  if (isWeekLoading) {
    return;
  }
  isWeekLoading = true;
  const query = new URLSearchParams({
    week: monday,
    view: mealWeek.getAttribute("data-week-view") || "meal",
    slot_date: mealWeek.getAttribute("data-slot-date"),
    slot_time: mealWeek.getAttribute("data-slot-time"),
    picked: mealWeek.getAttribute("data-picked"),
  });
  const html = await fetchWeekHtml(mealWeek.getAttribute("data-week-address") + "?" + query.toString());
  if (html !== null) {
    const holder = document.createElement("div");
    holder.innerHTML = html.trim();
    const week = holder.firstElementChild;
    mealWeek.querySelector("[data-week]").replaceWith(week);
    mealWeekLine.textContent = week.getAttribute("data-week-text");
  }
  isWeekLoading = false;
}

/* ========== Events ========== */

// On a click on an arrow, shows the week before or after the shown week, instead of opening the link's page.
for (const arrow of mealWeek.querySelectorAll("[data-week-step]")) {
  arrow.addEventListener("click", function (event) {
    event.preventDefault();
    const step = Number(arrow.getAttribute("data-week-step"));
    showWeek(addDays(mealWeek.querySelector("[data-week]").getAttribute("data-week"), 7 * step));
  });
}

// On a click on Today, shows the current week, instead of opening the link's page.
mealWeek.querySelector("[data-week-today]").addEventListener("click", function (event) {
  event.preventDefault();
  showWeek(mealWeek.getAttribute("data-this-week"));
});
