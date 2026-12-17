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

/* ========== The Any & Every switch ========== */

// On call with a menu, reads its Any & Every switch: Returns the mode now chosen, "any" or "every".
function chosenMode(menu) {
  return menu.querySelector("[data-mode-group] input:checked").value;
}

/* ========== The category checklist ========== */

// On call with the All box & the boxes of the categories, shows the All box ticked when every category is ticked, unticked when none is, & in between ("indeterminate") otherwise.
function showAllBox(allBox, categoryBoxes) {
  const tickedCount = Array.from(categoryBoxes).filter(function (box) { return box.checked; }).length;   // The categories ticked so far.
  allBox.checked = tickedCount === categoryBoxes.length;
  allBox.indeterminate = tickedCount > 0 && tickedCount < categoryBoxes.length;
}

// On call with a change event, the All box, & the boxes of the categories, ticks or unticks every category when the All box changed, then shows the All box again.
function changeCategories(event, allBox, categoryBoxes) {
  if (event.target === allBox) {
    categoryBoxes.forEach(function (box) { box.checked = allBox.checked; });   // All ticks or unticks every category.
  }
  showAllBox(allBox, categoryBoxes);
}

// On call with the Category dropdown of a table's filter row, connects its checklist: The closed field names the ticked categories ("Category: All" for every one, "No Categories" for none), & the boxes are sent with the form unless every category is ticked.
function connectCategoryFilter(dropdown) {
  const field = dropdown.querySelector("[data-category-label]");            // The closed field.
  const categoryBoxes = dropdown.querySelectorAll("[data-category-box]");   // The tick boxes of the categories.
  const allBox = dropdown.querySelector("[data-category-all]");             // The All box above them.
  const noneInput = dropdown.querySelector("[data-category-none]");         // The hidden value that says no category is ticked.

  function showLabel() {
    const ticked = Array.from(categoryBoxes).filter(function (box) { return box.checked; }).map(function (box) { return box.value; });   // The names of the ticked categories.
    noneInput.disabled = ticked.length > 0;   // The hidden value is sent only while no category is ticked.
    let words = ticked.join(", ");            // The closed field's words.
    if (ticked.length === categoryBoxes.length) {
      words = "Category: All";
    } else if (ticked.length === 0) {
      words = "No Categories";
    }
    field.textContent = words;
    field.title = words;   // The whole text on hover, as the field cuts a long one with "...".
  }

  dropdown.addEventListener("change", function (event) {
    changeCategories(event, allBox, categoryBoxes);
    showLabel();
  });

  // With every category ticked nothing is sent, so the address of the list stays short.
  const form = categoryBoxes[0].form;   // The filter form the boxes belong to.
  if (form !== null) {
    form.addEventListener("submit", function () {
      const allTicked = Array.from(categoryBoxes).every(function (box) { return box.checked; });   // True when every category is ticked.
      categoryBoxes.forEach(function (box) { box.disabled = allTicked; });                          // A box that is off is not sent.
      setTimeout(function () { categoryBoxes.forEach(function (box) { box.disabled = false; }); }, 0);   // The boxes work again once the form is sent.
    });
  }
}

/* ========== The Foods menu ========== */

// On call with the counts of included & excluded foods & the mode, words the closed Foods field: Returns "Foods" when none is set, else the counts like "2 In, 1 Out", with "Any: " or "Every: " in front from 2 included foods on.
function foodsLabelText(includedCount, excludedCount, mode) {
  const parts = [];   // The words of the counts that are not 0.
  if (includedCount > 0) {
    parts.push(includedCount + " In");
  }
  if (excludedCount > 0) {
    parts.push(excludedCount + " Out");
  }
  const modeWords = includedCount >= 2 ? (mode === "every" ? "Every: " : "Any: ") : "";   // The mode in front, only where it matters.
  return parts.length === 0 ? "Foods" : modeWords + parts.join(", ");
}

// On call with the Foods dropdown, connects its menu: The All box ticks or unticks every category, a category's tick box hides or shows its foods, a food's tick & cross exclude each other, the Show buttons & the search hide rows, Any Food & Every Food can always be chosen, & the closed field counts the set foods with the mode.
function connectFoodsMenu(dropdown) {
  const field = dropdown.querySelector("[data-foods-label]");          // The closed field.
  const rows = dropdown.querySelectorAll("[data-food-row]");           // The rows of the foods.
  const search = dropdown.querySelector("[data-menu-search]");         // The Search Foods box.
  const categoryBoxes = dropdown.querySelectorAll("[data-category-box]");   // The tick boxes of the categories.
  const allBox = dropdown.querySelector("[data-category-all]");             // The All box above them.

  function showRows() {
    const showIncluded = dropdown.querySelector('[data-show="included"]').checked;     // True while Included is on.
    const showExcluded = dropdown.querySelector('[data-show="excluded"]').checked;     // True while Excluded is on.
    const showUnchecked = dropdown.querySelector('[data-show="unchecked"]').checked;   // True while Unchecked is on.
    const text = search.value.trim().toLowerCase();                                    // The typed text, in small letters.
    const hiddenCategories = Array.from(categoryBoxes).filter(function (box) { return !box.checked; }).map(function (box) { return box.value; });   // The categories that are unticked: their foods are left out of the list.
    let includedCount = 0;                                                             // The foods ticked so far.
    let excludedCount = 0;                                                             // The foods crossed so far.
    rows.forEach(function (row) {
      const isIncluded = row.querySelector('[name="food_in[]"]').checked;    // True for a ticked food.
      const isExcluded = row.querySelector('[name="food_out[]"]').checked;   // True for a crossed food.
      const matches = row.textContent.toLowerCase().includes(text);          // True when the name holds the typed text.
      const inCategory = !hiddenCategories.includes(row.dataset.category);   // False when the food's category is unticked.
      let isShown = showUnchecked;                                           // An unset food shows while Unchecked is on.
      if (isIncluded) {
        isShown = showIncluded;
      } else if (isExcluded) {
        isShown = showExcluded;
      }
      row.classList.toggle("d-none", !matches || !isShown || !inCategory);   // Hides the row with Bootstrap's class, which wins over the row's own d-flex.
      includedCount += isIncluded ? 1 : 0;
      excludedCount += isExcluded ? 1 : 0;
    });
    const mode = chosenMode(dropdown);   // The mode chosen: it counts from 2 included foods on.
    field.textContent = foodsLabelText(includedCount, excludedCount, mode);
  }

  dropdown.addEventListener("change", function (event) {
    changeCategories(event, allBox, categoryBoxes);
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
  dropdown.querySelector("[data-food-categories]").classList.remove("d-none");   // The Category half shows only when the script can use it.
  showRows();
}

/* ========== The Diets menu ========== */

// On call with the box of a Diets menu (the wide dropdown's or the phone's), connects it: Any Diet & Every Diet can always be chosen, & the closed field (wide screen only) counts the ticked diets with the mode.
function connectDietsMenu(menu) {
  const field = menu.closest(".dropdown") === null ? null : menu.closest(".dropdown").querySelector("[data-diets-label]");   // The closed field, or null on a phone.

  function showDiets() {
    const tickedCount = menu.querySelectorAll('[name="diet[]"]:checked').length;   // The diets ticked so far.
    const mode = chosenMode(menu);                                                 // The mode chosen: it counts from 2 ticked diets on.
    if (field !== null) {
      const modeWords = tickedCount >= 2 ? (mode === "any" ? "Any: " : "Every: ") : "";   // The mode in front, only where it matters.
      field.textContent = tickedCount === 0 ? "Diets" : modeWords + "Diets (" + tickedCount + ")";
    }
  }

  menu.addEventListener("change", showDiets);
  showDiets();
}

/* ========== Start ========== */

// On page load, connects every Time, Foods, Diets, & Category menu on the page.
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("[data-category-dropdown]").forEach(connectCategoryFilter);
  document.querySelectorAll("[data-time-dropdown]").forEach(connectTimeMenu);
  document.querySelectorAll("[data-foods-dropdown]").forEach(connectFoodsMenu);
  document.querySelectorAll("[data-diets-menu]").forEach(connectDietsMenu);
});
