/* ========== Edit Diet: filters the foods table by Category, Food, & Show, & keeps the counts of the ticks ========== */

const SHOW_CHECKED = "checked";       // The Show choice that lists the ticked foods.
const SHOW_UNCHECKED = "unchecked";   // The Show choice that lists the foods not ticked.

/* ========== The rules ========== */

// On call with a food row's values (category, lower case name, ticked) & the filters (category, text, show), returns true when the row shows: Every filter that is set must hold.
function rowMatches(row, filters) {
  if (filters.category !== "" && row.category !== filters.category) {
    return false;
  }
  if (filters.text !== "" && row.name.indexOf(filters.text) === -1) {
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

// On call with a category name ("All" for none), the number ticked, & the number of foods, returns a Category menu choice: "Grains & pasta: 30 of 64".
function categoryOptionText(label, ticked, total) {
  return label + ": " + ticked + " of " + total;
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

  // Shows the rows that match the 3 filters.
  function applyFilters() {
    const filters = { category: categoryMenu.value, text: foodBox.value.trim().toLowerCase(), show: showMenu.value };
    const rows = readRows();
    rows.forEach(function (row, index) { rowElements[index].hidden = !rowMatches(row, filters); });
  }

  // Writes the counts after a tick: the total, the line above the table, & the Category menu's choices.
  function showCounts() {
    const counts = countRows(readRows());
    if (total) { total.textContent = totalText(counts[""].ticked, counts[""].total); }
    line.textContent = categoryLineText(categoryMenu.value, counts[categoryMenu.value].ticked, counts[categoryMenu.value].total);
    Array.prototype.forEach.call(categoryMenu.options, function (option) {
      const count = counts[option.value];
      option.textContent = categoryOptionText(option.getAttribute("data-label"), count.ticked, count.total);
    });
  }

  categoryMenu.addEventListener("change", function () { applyFilters(); showCounts(); });
  foodBox.addEventListener("input", applyFilters);
  showMenu.addEventListener("change", applyFilters);
  rowElements.forEach(function (element) { element.querySelector("input").addEventListener("change", showCounts); });
}

// On page load, connects the diet form.
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("[data-diet-form]").forEach(connectDietForm);
});
