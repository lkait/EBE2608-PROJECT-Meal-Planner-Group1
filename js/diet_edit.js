/* ========== Edit Diet: filters the foods table by Category, the Foods menu, & Show, & keeps the counts of the ticks ========== */

const SHOW_CHECKED = "checked";       // The Show choice that lists the ticked foods.
const SHOW_UNCHECKED = "unchecked";   // The Show choice that lists the foods not ticked.

/* ========== The rules ========== */

// On call with a food row's values (category, food id, ticked) & the filters (category, the Foods menu's In & Out ids, show), returns true when the row shows: Every filter that is set must hold.
function rowMatches(row, filters) {
  if (filters.category !== "" && row.category !== filters.category) {
    return false;
  }
  if (filters.foodsIn.length > 0 && !filters.foodsIn.includes(row.id)) {
    return false;   // With foods ticked In, only those foods show.
  }
  if (filters.foodsOut.includes(row.id)) {
    return false;   // A food ticked Out is hidden.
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

// On call with a category ("" for All), the number ticked, & the number of foods, returns the count of the table box's title line: The total for All, else "Grains & pasta: Excludes 30 of 64 foods".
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
  const foodsMenu = form.querySelector("[data-foods-dropdown]");   // The Foods menu of the Food column.
  const showMenu = form.querySelector("[data-diet-show]");
  const total = document.querySelector("[data-diet-total]");
  const line = form.querySelector(".title-count");   // The count at the right of the table box's title line.
  const noFoodRow = form.querySelector("[data-diet-empty]");   // The row that says no food matches.

  // Reads each row's values from the page.
  function readRows() {
    return rowElements.map(function (element) {
      return {
        category: element.getAttribute("data-category"),
        id: element.querySelector("input").value,
        ticked: element.querySelector("input").checked
      };
    });
  }

  // Returns the ids of the foods ticked in one column of the Foods menu ("food_in[]" or "food_out[]").
  function menuIds(name) {
    return Array.prototype.map.call(foodsMenu.querySelectorAll('[name="' + name + '"]:checked'), function (box) { return box.value; });
  }

  // Shows the rows that match the 3 filters, & the "No food found." row when none does.
  function applyFilters() {
    const filters = { category: categoryMenu.value, foodsIn: menuIds("food_in[]"), foodsOut: menuIds("food_out[]"), show: showMenu.value };
    const rows = readRows();
    let shown = 0;   // The number of rows that match.
    rows.forEach(function (row, index) {
      const matches = rowMatches(row, filters);
      rowElements[index].hidden = !matches;
      shown += matches ? 1 : 0;
    });
    noFoodRow.hidden = shown !== 0;
  }

  // Writes the counts after a tick: the total & the count of the table box's title line.
  function showCounts() {
    const counts = countRows(readRows());
    if (total) { total.textContent = totalText(counts[""].ticked, counts[""].total); }
    line.textContent = categoryLineText(categoryMenu.value, counts[categoryMenu.value].ticked, counts[categoryMenu.value].total);
  }

  categoryMenu.addEventListener("change", function () { applyFilters(); showCounts(); });
  foodsMenu.addEventListener("change", applyFilters);   // A tick In or Out in the Foods menu.
  showMenu.addEventListener("change", applyFilters);
  rowElements.forEach(function (element) { element.querySelector("input").addEventListener("change", showCounts); });
}

// On page load, connects the diet form.
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("[data-diet-form]").forEach(connectDietForm);
});
