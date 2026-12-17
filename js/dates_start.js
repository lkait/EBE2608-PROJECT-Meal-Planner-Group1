/* ========== Dates start: the Recipe page's dates table opens on today's meals ========== */

const datesBox = document.querySelector(".dates-table .table-scroll");   // The scrolling rows of the dates table, or null for a recipe in no meal.

// On load, scrolls the rows so the start row (today's meal, the next coming one, or the meal the page was opened from) is the first row under the fixed header. Older dates are above, reached by scrolling up. When every meal is older, the rows scroll to the end. Without this script, or on a phone, the table starts at the top.
function placeDatesStart() {
  const startRow = datesBox.querySelector("[data-start]");
  const header = datesBox.querySelector("thead");
  if (startRow !== null) {
    datesBox.scrollTop = startRow.getBoundingClientRect().top - datesBox.getBoundingClientRect().top + datesBox.scrollTop - header.offsetHeight;
  } else if (datesBox.parentElement.dataset.openAt === "end") {
    datesBox.scrollTop = datesBox.scrollHeight;
  }
}

if (datesBox !== null) {
  placeDatesStart();
  document.fonts.ready.then(placeDatesStart);   // The lines may move a little once the font has loaded.
}
