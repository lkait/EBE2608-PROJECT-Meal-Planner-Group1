/* ========== Planner weeks ========== */

// The page holds the weeks in one box with "data-planner-weeks", the address that sends a week as "data-week-address" (like "planner_week.php"), & the Monday of the current week as "data-this-week". Each week is a "section.planner-week" with its Monday as "data-week" & its dates as "data-week-text". The week line holds "data-week-line", & the arrows hold "data-week-step" (-1 or 1).

// While the page scrolls, a week is added above or below when the scrolling nears an end, so the weeks never end. The week line shows the dates of the week at the top, the arrows move one week, & Today goes back to the current week.

// The page loads this file with defer, after "week_tools.js", which holds addDays() & fetchWeekHtml(). Without this file, the arrows & Today stay links that open the page on another week.

/* ========== Settings ========== */

const LOAD_DISTANCE = 600;                                        // A week is added when the scrolling is within this many pixels of an end.
const weeksBox = document.querySelector("[data-planner-weeks]");
const weekLine = document.querySelector("[data-week-line]");
const stickyPart = document.querySelector(".planner-top");        // The week line & weekday header, which stay at the top.
let isLoading = false;                                            // True while a week is being fetched, so scroll events don't fetch twice.
let isFirstWeekLast = false;                                      // True when no week is left before the first week (the year 2000).
let isLastWeekLast = false;                                       // True when no week is left after the last week (the year 2100).

/* ========== Finding weeks ========== */

// On call, returns the weeks on the page, from the first to the last.
function getWeeks() {
  return Array.from(weeksBox.querySelectorAll(".planner-week"));
}

// On call, returns the height of the part that stays at the top, so a week is counted as "at the top" below it.
function getStickyBottom() {
  return stickyPart.getBoundingClientRect().bottom;
}

// On call, returns the week at the top of the view: The first week whose bottom is below the part that stays at the top.
function getTopWeek() {
  const stickyBottom = getStickyBottom();
  for (const week of getWeeks()) {
    if (week.getBoundingClientRect().bottom > stickyBottom + 1) {
      return week;
    }
  }
  return getWeeks()[getWeeks().length - 1];
}

// On call with a week's Monday, returns the week on the page, or null when it is not loaded.
function findWeek(monday) {
  return weeksBox.querySelector('.planner-week[data-week="' + monday + '"]');
}

/* ========== The Navbar's height ========== */

// On call, writes the Navbar's height into the CSS variable "--planner-header-height", so the week line stays right under the Navbar. It is measured, since the open phone menu makes the Navbar taller.
function setHeaderHeight() {
  document.documentElement.style.setProperty("--planner-header-height", document.querySelector("body > header").offsetHeight + "px");
}

/* ========== The week line ========== */

// On call, writes the dates of the week at the top into the week line.
function showWeekLine() {
  weekLine.textContent = getTopWeek().getAttribute("data-week-text");
}

/* ========== Loading weeks ========== */

// On call with a Monday, asks the server for that week & returns its HTML: Returns null for a date the server refuses (before 2000 or after 2100), & sends a logged-out person to Log In.
async function fetchWeek(monday) {
  return fetchWeekHtml(weeksBox.getAttribute("data-week-address") + "?week=" + encodeURIComponent(monday));
}

// On call with a week's HTML, turns it into a week element.
function makeWeek(html) {
  const holder = document.createElement("div");
  holder.innerHTML = html.trim();
  return holder.firstElementChild;
}

// On call, adds the week after the last week. Returns false when none was added.
async function loadNextWeek() {
  const monday = addDays(getWeeks()[getWeeks().length - 1].getAttribute("data-week"), 7);
  const html = await fetchWeek(monday);
  if (html === null) {
    isLastWeekLast = true;
    return false;
  }
  weeksBox.appendChild(makeWeek(html));
  return true;
}

// On call, adds the week before the first week & keeps the view where it was. Returns false when none was added.
async function loadEarlierWeek() {
  const first = getWeeks()[0];
  const monday = addDays(first.getAttribute("data-week"), -7);
  const html = await fetchWeek(monday);
  if (html === null) {
    isFirstWeekLast = true;
    return false;
  }
  const topBefore = first.getBoundingClientRect().top;
  weeksBox.insertBefore(makeWeek(html), first);
  window.scrollBy({ top: first.getBoundingClientRect().top - topBefore, behavior: "instant" });   // The new week pushed the others down: scrolls by that much at once (not smoothly), so the view stays.
  return true;
}

// On call, adds weeks while the scrolling is near the top or the bottom of the weeks. Runs one at a time.
async function fillWeeks() {
  if (isLoading) {
    return;
  }
  isLoading = true;
  let isAdded = true;
  while (isAdded) {
    isAdded = false;
    const nearTop = getWeeks()[0].getBoundingClientRect().top > getStickyBottom() - LOAD_DISTANCE;
    const nearBottom = getWeeks()[getWeeks().length - 1].getBoundingClientRect().bottom < window.innerHeight + LOAD_DISTANCE;
    if (nearTop && !isFirstWeekLast) {
      isAdded = await loadEarlierWeek();
    } else if (nearBottom && !isLastWeekLast) {
      isAdded = await loadNextWeek();
    }
  }
  isLoading = false;
  showWeekLine();
}

/* ========== Moving to a week ========== */

// On call with a week's Monday, scrolls the week to the top of the view, & loads the weeks between first when it is not on the page. Waits for a load that is running.
async function goToWeek(monday) {
  while (isLoading) {
    await new Promise(function (resolve) { setTimeout(resolve, 50); });
  }
  isLoading = true;
  while (findWeek(monday) === null) {
    const isBefore = monday < getWeeks()[0].getAttribute("data-week");
    const isAdded = isBefore ? await loadEarlierWeek() : await loadNextWeek();
    if (!isAdded) {
      isLoading = false;
      return;
    }
  }
  const week = findWeek(monday);
  window.scrollBy({ top: week.getBoundingClientRect().top - getStickyBottom(), behavior: "instant" });   // The week's top meets the bottom of the part that stays at the top, at once (not smoothly).
  isLoading = false;
  fillWeeks();
}

/* ========== Events ========== */

// On scrolling or a change of the window's size, shows the dates of the week at the top & adds weeks near an end.
function onScroll() {
  showWeekLine();
  fillWeeks();
}

window.addEventListener("scroll", onScroll);
window.addEventListener("resize", onScroll);

// On a change of the window's size or of the phone menu, measures the Navbar again.
window.addEventListener("resize", setHeaderHeight);
for (const eventName of ["show.bs.collapse", "shown.bs.collapse", "hide.bs.collapse", "hidden.bs.collapse"]) {
  document.addEventListener(eventName, setHeaderHeight);
}

// On a click on an arrow, moves one week from the week at the top, instead of opening the link's page.
for (const arrow of document.querySelectorAll("[data-week-step]")) {
  arrow.addEventListener("click", function (event) {
    event.preventDefault();
    const step = Number(arrow.getAttribute("data-week-step"));
    goToWeek(addDays(getTopWeek().getAttribute("data-week"), 7 * step));
  });
}

// On a click on Today, goes to the current week when it is on the page, & opens the page on it when it is not.
document.querySelector("[data-week-today]").addEventListener("click", function (event) {
  const thisWeek = weeksBox.getAttribute("data-this-week");
  if (findWeek(thisWeek) !== null) {
    event.preventDefault();
    goToWeek(thisWeek);
  }
});

// On opening, adds the weeks near the first week (so the page can scroll up from it), then puts the first week back at the top of the view.
setHeaderHeight();
const firstMonday = getWeeks()[0].getAttribute("data-week");
fillWeeks().then(function () {
  goToWeek(firstMonday);
});
