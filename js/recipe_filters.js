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

// On call with the counts of included & excluded foods & the mode ("" for a menu with no Any & Every), words the closed Foods field: Returns "Foods" when none is set, else the counts like "2 In, 1 Out", with "Any: " or "Every: " in front from 2 included foods on.
function foodsLabelText(includedCount, excludedCount, mode) {
  const parts = [];   // The words of the counts that are not 0.
  if (includedCount > 0) {
    parts.push(includedCount + " In");
  }
  if (excludedCount > 0) {
    parts.push(excludedCount + " Out");
  }
  const modeWords = includedCount >= 2 && mode !== "" ? (mode === "every" ? "Every: " : "Any: ") : "";   // The mode in front, only where it matters.
  return parts.length === 0 ? "Foods" : modeWords + parts.join(", ");
}

// On call with the Foods dropdown or the pick-one Foods menu of the ingredient rows, connects the menu: The All box ticks or unticks every category, a category's tick box hides or shows its foods, a food's tick & cross exclude each other, the Show buttons & the search hide rows, Any Food & Every Food can always be chosen, & the closed field counts the set foods with the mode, each part only where the menu has it.
function connectFoodsMenu(dropdown) {
  const field = dropdown.querySelector("[data-foods-label]");          // The closed field.
  const rows = dropdown.querySelectorAll("[data-food-row]");           // The rows of the foods.
  const search = dropdown.querySelector("[data-menu-search]");         // The Search Foods box.
  const categoryBoxes = dropdown.querySelectorAll("[data-category-box]");   // The tick boxes of the categories.
  const allBox = dropdown.querySelector("[data-category-all]");             // The All box above them.

  // On call with a Show state ("included", "excluded", or "unchecked"), returns true while its button is on, & always in a menu with no Show buttons.
  function isShowOn(state) {
    const button = dropdown.querySelector('[data-show="' + state + '"]');
    return button === null || button.checked;
  }

  function showRows() {
    const showIncluded = isShowOn("included");     // True while Included is on.
    const showExcluded = isShowOn("excluded");     // True while Excluded is on.
    const showUnchecked = isShowOn("unchecked");   // True while Unchecked is on.
    const text = search.value.trim().toLowerCase();                                    // The typed text, in small letters.
    const hiddenCategories = Array.from(categoryBoxes).filter(function (box) { return !box.checked; }).map(function (box) { return box.value; });   // The categories that are unticked: their foods are left out of the list.
    let includedCount = 0;                                                             // The foods ticked so far.
    let excludedCount = 0;                                                             // The foods crossed so far.
    rows.forEach(function (row) {
      const outBox = row.querySelector('[name="food_out[]"]');               // The cross box, or null in the pick-one menu.
      const isIncluded = row.querySelector("input").checked;                 // True for a ticked or picked food: the first box of the row.
      const isExcluded = outBox !== null && outBox.checked;                  // True for a crossed food.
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
    if (field !== null) {
      const mode = dropdown.querySelector("[data-mode-group]") === null ? "" : chosenMode(dropdown);   // The mode chosen, or "" with no switch: it counts from 2 included foods on.
      field.textContent = foodsLabelText(includedCount, excludedCount, mode);
    }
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

/* ========== The Foods menu of the ingredient rows ========== */

const PICK_MESSAGE = "Please pick a food from the list.";   // The message under a Food field with no food picked, the same as the server's.

// On call with the page's one pick-one Foods menu, connects it to the Food field of every ingredient row, also of a row added later: The menu moves under the pressed field & ticks that row's food, a pick fills the field, the hidden name, & the hidden food id & closes the menu, & the closed menu goes back to its place outside the form, so + Add Ingredient never copies it.
function connectFoodPick(menu) {
  const home = menu.parentElement;   // The menu's place while it is closed.
  let field = null;                  // The Food field the menu is open for, or null while the menu is closed.

  // On call with a Food field, moves the menu under the field before Bootstrap opens it there, empties the search, ticks every category, & ticks that row's food: A second press on the same field only closes the menu.
  function moveTo(button) {
    if (button === field) {
      return;
    }
    if (field !== null) {
      bootstrap.Dropdown.getOrCreateInstance(field).hide();
    }
    const search = menu.querySelector("[data-menu-search]");
    search.value = "";
    search.dispatchEvent(new Event("input"));                                 // Shows every food again.
    const allBox = menu.querySelector("[data-category-all]");
    allBox.checked = true;
    allBox.dispatchEvent(new Event("change", {bubbles: true}));               // Ticks every category again.
    button.parentElement.append(menu);
    field = button;
    const pickedId = button.parentElement.querySelector("[data-pick-id]").value;   // The row's food id, or an empty text.
    menu.querySelectorAll('input[type="radio"]').forEach(function (radio) { radio.checked = radio.value === pickedId; });
  }

  // On a press, before every other listener (Bootstrap's own listen on the document): A press on a Food field moves the menu there, & a press elsewhere closes the open menu, so a copied or moved row never holds it.
  window.addEventListener("click", function (event) {
    const button = event.target.closest("[data-food-pick]");   // The pressed Food field, or null.
    if (button !== null) {
      moveTo(button);
    } else if (field !== null && !menu.contains(event.target)) {
      bootstrap.Dropdown.getOrCreateInstance(field).hide();
    }
  }, true);

  // On Arrow Down or Arrow Up on a Food field, which open the menu, moves the menu there first.
  window.addEventListener("keydown", function (event) {
    const button = event.target.closest("[data-food-pick]");
    if (button !== null && (event.key === "ArrowDown" || event.key === "ArrowUp")) {
      moveTo(button);
    }
  }, true);

  // Once the menu shows, scrolls its list to the row's ticked food, or to the top for a row with no food yet.
  document.addEventListener("shown.bs.dropdown", function (event) {
    if (event.target !== field) {
      return;
    }
    const list = menu.querySelector(".foods-menu-list");
    const picked = menu.querySelector('input[type="radio"]:checked');   // The row's food, or null.
    list.scrollTop = picked === null ? 0 : list.scrollTop + picked.closest("[data-food-row]").getBoundingClientRect().top - list.getBoundingClientRect().top;
  });

  // Once the menu is closed, it goes back to its place.
  document.addEventListener("hidden.bs.dropdown", function (event) {
    if (event.target === field) {
      home.append(menu);
      field = null;
    }
  });

  // On a pick: Unticks the food picked before, fills the row with the food, clears the field's message, closes the menu, & gives the field the cursor again.
  menu.addEventListener("change", function (event) {
    const radio = event.target;
    if (radio.type !== "radio" || field === null) {
      return;
    }
    menu.querySelectorAll('input[type="radio"]').forEach(function (other) { other.checked = other === radio; });
    const name = radio.nextElementSibling.textContent;   // The food's name, from its label.
    const picked = field;                                 // The Food field of the row, kept since closing the menu empties "field".
    picked.textContent = name;
    picked.parentElement.querySelector("[data-pick-name]").value = name;
    picked.parentElement.querySelector("[data-pick-id]").value = radio.value;
    showMessage(picked, "");
    bootstrap.Dropdown.getOrCreateInstance(picked).hide();
    picked.focus();
  });

  // On submit of a checked form, gives each Food field with no food its message: Stops the submit, & puts the cursor in the first such field unless another check already did.
  document.addEventListener("submit", function (event) {
    const form = event.target;
    if (!form.classList.contains("needs-validation")) {
      return;
    }
    let firstEmpty = null;   // The first Food field with no food, or null.
    form.querySelectorAll("[data-food-pick]").forEach(function (button) {
      if (button.parentElement.querySelector("[data-pick-id]").value === "") {
        showMessage(button, PICK_MESSAGE);
        firstEmpty = firstEmpty === null ? button : firstEmpty;
      }
    });
    if (firstEmpty === null) {
      return;
    }
    if (!event.defaultPrevented) {
      firstEmpty.focus();
    }
    event.preventDefault();
  });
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

// On page load, connects every Time, Foods, Diets, & Category menu on the page, & the Foods menu of the ingredient rows.
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("[data-category-dropdown]").forEach(connectCategoryFilter);
  document.querySelectorAll("[data-time-dropdown]").forEach(connectTimeMenu);
  document.querySelectorAll("[data-foods-dropdown]").forEach(connectFoodsMenu);
  document.querySelectorAll("[data-foods-pick]").forEach(connectFoodsMenu);
  document.querySelectorAll("[data-foods-pick]").forEach(connectFoodPick);
  document.querySelectorAll("[data-diets-menu]").forEach(connectDietsMenu);
});
