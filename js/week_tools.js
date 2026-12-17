/* ========== Week tools: the parts of loading a week that the Planner & the Meal page share ========== */

// The Planner & the Meal page load this file with defer, before their own week script, which calls its functions.

const WEEK_LOAD_ERROR = "The week cannot be loaded. Please try again.";

// On call with a Monday & a number of days, returns the date that many days later (negative goes back), as "2026-12-07".
function addDays(date, days) {
  const moved = new Date(date + "T12:00:00Z");   // Noon, so no clock change moves the day.
  moved.setUTCDate(moved.getUTCDate() + days);
  return moved.toISOString().slice(0, 10);
}

// On call with the address of one week (like "planner_week.php?week=2026-12-07"), asks the server for the week & returns its HTML: Returns null for a date the server refuses (before 2000 or after 2100), & sends a logged-out person to Log In.
async function fetchWeekHtml(address) {
  try {
    const response = await fetch(address);
    // A logged-out person is sent to Log In, so the answer is the Log In page: the browser opens it.
    if (response.redirected) {
      window.location.href = response.url;
      return null;
    }
    if (!response.ok) {
      return null;
    }
    return await response.text();
  } catch (error) {
    console.error("Error loading a week: " + error);
    window.alert(WEEK_LOAD_ERROR);
    return null;
  }
}
