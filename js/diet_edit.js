/* ========== Edit Diet: filters the foods table by Category, Food, & Show, & keeps the counts of the ticks ========== */

const SHOW_CHECKED = "checked";       // The Show choice that lists the ticked foods.
const SHOW_UNCHECKED = "unchecked";   // The Show choice that lists the foods not ticked.

/* ========== The rules ========== */

// On call with a text, returns the text without accents (an e with an accent becomes a plain e): The database ignores accents when it finds a food, so the Food box compares both sides without them.
function foldAccents(text) {
  return text.normalize("NFD").replace(/[\u0300-\u036f]/g, "");
}

// On call with a typed filter text, builds the pattern the Food box finds: Returns a pattern where * is any text & ? is one character, & every other character (also % & _) is a plain letter, as on the Foods list, with accents ignored.
function foodPattern(text) {
  const plain = foldAccents(text).replace(/[.+^${}()|[\]\\]/g, "\\$&");   // Each character that means something in a pattern becomes a plain letter, except * & ?.
  return new RegExp(plain.replace(/\*/g, ".*").replace(/\?/g, "."), "i");
}

// On call with a food row's values (category, lower case name, ticked) & the filters (category, text, show), returns true when the row shows: Every filter that is set must hold.
function rowMatches(row, filters) {
  if (filters.category !== "" && row.category !== filters.category) {
    return false;
  }
  if (filters.text !== "" && !foodPattern(filters.text).test(foldAccents(row.name))) {
    return false;
  }
  if (filters.show === SHOW_CHECKED) {
    return row.ticked;
  }
  return filters.show === SHOW_UNCHECKED ? !row.ticked : true;
}

// On call with the number ticked & the number of foods, returns the words of a count: "Excludes 74 of 631 foods".
function totalText(ticked, total) {
  return "Excludes " + ticked + " of " + total + (total === 1 ? " food" : " foods");
}

// On call with a category ("" for All), the number ticked, & the number of foods, returns the line above the table: The total for All, else "Grains & pasta: Excludes 30 of 64 foods".
function categoryLineText(category, ticked, total) {
  return category === "" ? totalText(ticked, total) : category + ": " + totalText(ticked, total);
}

// On call with a list of food rows (each with category & ticked), counts them: Returns the total & the ticked foods of every category & of all, by category name ("" for all).
function countRows(rows) {
  const counts = { "": { ticked: 0, total: 0 } };   // The counts so far, by category.
  rows.forEach(function (row) {
    counts[row.category] = counts[row.category] || { ticked: 0, total: 0 };
    [row.category, ""].forEach(function (key) {
      counts[key].total += 1;
      counts[key].ticked += row.ticked ? 1 : 0;
    });
  });
  return counts;
}

/* ========== The page ========== */

// On call with the form, connects the filters & the counts: Filtering hides rows only (every box stays in the form, so a hidden tick is still sent).
function connectDietForm(form) {
  const rowElements = Array.prototype.slice.call(form.querySelectorAll("[data-diet-row]"));   // The food rows.
  const categoryMenu = form.querySelector("[data-diet-category]");
  const foodBox = form.querySelector("[data-diet-food]");
  const showMenu = form.querySelector("[data-diet-show]");
  const total = document.querySelector("[data-diet-total]");
  const line = form.querySelector("[data-diet-category-line]");
  const noFoodRow = form.querySelector("[data-diet-empty]");   // The row that says no food matches.

  // Reads each row's values from the page.
  function readRows() {
    return rowElements.map(function (element) {
      return {
        category: element.getAttribute("data-category"),
        name: element.getAttribute("data-name"),
        ticked: element.querySelector("input").checked
      };
    });
  }

  // Shows the rows that match the 3 filters, & the "No food found." row when none does.
  function applyFilters() {
    const filters = { category: categoryMenu.value, text: foodBox.value.trim().toLowerCase(), show: showMenu.value };
    const rows = readRows();
    let shown = 0;   // The number of rows that match.
    rows.forEach(function (row, index) {
      const matches = rowMatches(row, filters);
      rowElements[index].hidden = !matches;
      shown += matches ? 1 : 0;
    });
    noFoodRow.hidden = shown !== 0;
  }

  // Writes the counts after a tick: the total & the line above the table.
  function showCounts() {
    const counts = countRows(readRows());
    if (total) { total.textContent = totalText(counts[""].ticked, counts[""].total); }
    line.textContent = categoryLineText(categoryMenu.value, counts[categoryMenu.value].ticked, counts[categoryMenu.value].total);
  }

  categoryMenu.addEventListener("change", function () { applyFilters(); showCounts(); });
  foodBox.addEventListener("input", applyFilters);
  // Enter in the Food box only filters (the rows already follow each letter), so it never sends the form.
  foodBox.addEventListener("keydown", function (event) {
    if (event.key === "Enter") { event.preventDefault(); }
  });
  showMenu.addEventListener("change", applyFilters);
  rowElements.forEach(function (element) { element.querySelector("input").addEventListener("change", showCounts); });
}

// On page load, connects the diet form.
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("[data-diet-form]").forEach(connectDietForm);
});
