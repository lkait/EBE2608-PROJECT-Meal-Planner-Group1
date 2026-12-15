/* ========== Recipe filters: runs the Time & Foods menus of the recipe lists ========== */

/* ========== The Time menu ========== */

// On call with the Time dropdown, connects its choices: Picking a time writes its short words into the closed field & closes the menu.
function connectTimeMenu(dropdown) {
  const field = dropdown.querySelector("[data-time-label]");   // The closed field.

  dropdown.addEventListener("change", function (event) {
    field.textContent = event.target.dataset.closed;
    bootstrap.Dropdown.getOrCreateInstance(field).hide();
  });
}

/* ========== The Foods menu ========== */

// On call with the counts of included & excluded foods, words the closed Foods field: Returns "Foods" when none is set, else the counts like "2 In, 1 Out".
function foodsLabelText(includedCount, excludedCount) {
  const parts = [];   // The words of the counts that are not 0.
  if (includedCount > 0) {
    parts.push(includedCount + " In");
  }
  if (excludedCount > 0) {
    parts.push(excludedCount + " Out");
  }
  return parts.length === 0 ? "Foods" : parts.join(", ");
}

// On call with the Foods dropdown, connects its menu: A food's tick & cross exclude each other, the Show buttons & the search hide rows, Any Food & Every Food stay greyed until 2 foods are included, & the closed field counts the set foods.
function connectFoodsMenu(dropdown) {
  const field = dropdown.querySelector("[data-foods-label]");          // The closed field.
  const rows = dropdown.querySelectorAll("[data-food-row]");           // The rows of the foods.
  const search = dropdown.querySelector("[data-menu-search]");         // The Search Foods box.
  const modeButtons = dropdown.querySelectorAll('[name="food_mode"]'); // The Any Food & Every Food buttons.

  function showRows() {
    const showIncluded = dropdown.querySelector('[data-show="included"]').checked;     // True while Included is on.
    const showExcluded = dropdown.querySelector('[data-show="excluded"]').checked;     // True while Excluded is on.
    const showUnchecked = dropdown.querySelector('[data-show="unchecked"]').checked;   // True while Unchecked is on.
    const text = search.value.trim().toLowerCase();                                    // The typed text, in small letters.
    let includedCount = 0;                                                             // The foods ticked so far.
    let excludedCount = 0;                                                             // The foods crossed so far.
    rows.forEach(function (row) {
      const isIncluded = row.querySelector('[name="food_in[]"]').checked;    // True for a ticked food.
      const isExcluded = row.querySelector('[name="food_out[]"]').checked;   // True for a crossed food.
      const matches = row.textContent.toLowerCase().includes(text);          // True when the name holds the typed text.
      let isShown = showUnchecked;                                           // An unset food shows while Unchecked is on.
      if (isIncluded) {
        isShown = showIncluded;
      } else if (isExcluded) {
        isShown = showExcluded;
      }
      row.classList.toggle("d-none", !matches || !isShown);   // Hides the row with Bootstrap's class, which wins over the row's own d-flex.
      includedCount += isIncluded ? 1 : 0;
      excludedCount += isExcluded ? 1 : 0;
    });
    modeButtons.forEach(function (button) { button.disabled = includedCount < 2; });
    if (includedCount < 2) {
      dropdown.querySelector('[name="food_mode"][value="any"]').checked = true;   // With fewer than 2 foods, Any Food is the only choice that means something.
    }
    field.textContent = foodsLabelText(includedCount, excludedCount);
  }

  dropdown.addEventListener("change", function (event) {
    const row = event.target.closest("[data-food-row]");   // The food row of the box, or null for a Show or mode button.
    if (row && event.target.checked) {
      row.querySelectorAll("input").forEach(function (box) {
        if (box !== event.target) {
          box.checked = false;   // A food is included or excluded, never both.
        }
      });
    }
    showRows();
  });
  search.addEventListener("input", showRows);

  // Enter in Search Foods only searches: on a phone the menu sits inside the filter form, which Enter would otherwise send.
  search.addEventListener("keydown", function (event) {
    if (event.key === "Enter") {
      event.preventDefault();
    }
  });
  showRows();
}

/* ========== Start ========== */

// On page load, connects every Time & Foods menu on the page.
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("[data-time-dropdown]").forEach(connectTimeMenu);
  document.querySelectorAll("[data-foods-dropdown]").forEach(connectFoodsMenu);
});
