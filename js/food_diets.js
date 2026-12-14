/* ========== Food diets: folds the labels of a food, runs the Excluded By menu, & sends the filters ========== */

/* ========== Labels ========== */

// On call with whether the folded labels are showing & how many are folded, returns the button's words: "Show Less" when they show, else "+ N".
function foldedLabelText(isOpen, hiddenCount) {
  return isOpen ? "Show Less" : "+ " + hiddenCount;
}

// On call with one labels cell, folds its labels after the number in data-fold: Adds a button that shows the rest & folds them back.
function foldLabels(cell) {
  const extras = cell.querySelectorAll("[data-extra]");   // The labels after the first ones.
  if (extras.length === 0) {
    return;
  }

  const button = document.createElement("button");   // The "+ N" button.
  button.type = "button";
  button.className = "btn btn-sm btn-outline-secondary rounded-pill";
  let isOpen = false;                                // True while the folded labels show.

  function showState() {
    extras.forEach(function (label) { label.hidden = !isOpen; });
    button.textContent = foldedLabelText(isOpen, extras.length);
  }

  button.addEventListener("click", function () {
    isOpen = !isOpen;
    showState();
  });
  showState();
  cell.appendChild(button);
}

/* ========== The Excluded By menu ========== */

// On call with the menu, makes No Diets & the diet boxes exclusive & connects the Show buttons & the search: Ticking No Diets unticks every diet, ticking a diet unticks No Diets, the Show buttons hide the diets that are checked or unchecked, the search hides the diets whose name doesn't hold its text, & Any Diet & Every Diet stay greyed until 2 diets are ticked.
function connectExcludedMenu(menu) {
  const noneBox = menu.querySelector("[data-excl-none]");      // The No Diets box.
  const rows = menu.querySelectorAll("[data-diet-row]");       // The rows of the diets.
  const showButtons = menu.querySelectorAll("[data-show]");    // The Checked & Unchecked buttons.
  const search = menu.querySelector("[data-menu-search]");     // The Search Diets box.
  const modeButtons = menu.querySelectorAll('[name="mode"]');  // The Any Diet & Every Diet buttons.

  function showRows() {
    const showChecked = menu.querySelector('[data-show="checked"]').checked;       // True while Checked is on.
    const showUnchecked = menu.querySelector('[data-show="unchecked"]').checked;   // True while Unchecked is on.
    const text = search.value.trim().toLowerCase();                                // The typed text, in small letters.
    let tickedCount = 0;                                                           // The diets ticked so far.
    rows.forEach(function (row) {
      const isTicked = row.querySelector("input").checked;                         // True for a ticked diet.
      const matches = row.textContent.toLowerCase().includes(text);                // True when the name holds the typed text.
      row.hidden = !matches || (isTicked ? !showChecked : !showUnchecked);
      tickedCount += isTicked ? 1 : 0;
    });
    modeButtons.forEach(function (button) { button.disabled = tickedCount < 2; });
    writeTickedNames();
  }

  // An edit row's closed field names the ticked diets, so it changes with each tick.
  function writeTickedNames() {
    const field = menu.parentElement.querySelector("[data-names-label]");   // The edit row's closed field, or null for the filter.
    if (!field) {
      return;
    }
    const names = [];   // The names of the ticked diets, in the menu's order.
    rows.forEach(function (row) {
      if (row.querySelector("input").checked) {
        names.push(row.textContent.trim());
      }
    });
    field.textContent = names.length === 0 ? "No Diets" : names.join(", ");
  }

  menu.addEventListener("change", function (event) {
    if (event.target === noneBox && noneBox.checked) {
      rows.forEach(function (row) { row.querySelector("input").checked = false; });
    } else if (event.target.name === "excl[]" && event.target.checked && noneBox) {
      noneBox.checked = false;
    }
    showRows();
  });
  showButtons.forEach(function (button) { button.addEventListener("change", showRows); });
  search.addEventListener("input", showRows);
  showRows();
}

/* ========== The filters send themselves ========== */

// On call with a filter form, sends it when a filter outside the menu changes, & when the Excluded By menu closes after a tick changed in it.
function connectFilterForm(form) {
  let menuChanged = false;   // True once a tick of the open menu changed.

  document.addEventListener("change", function (event) {
    if (event.target.form !== form) {
      return;
    }
    if (event.target.closest("[data-excluded-menu]")) {
      menuChanged = true;
    } else {
      form.requestSubmit();
    }
  });
  document.querySelectorAll("[data-excluded-dropdown]").forEach(function (dropdown) {
    dropdown.addEventListener("hidden.bs.dropdown", function () {
      if (menuChanged) {
        form.requestSubmit();
      }
    });
  });
}

/* ========== Start ========== */

// On page load, connects every labels cell, every diet menu, & the filter form on the page, & scrolls a row in edit mode to the middle of the list, clear of the fixed header.
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("[data-fold]").forEach(foldLabels);
  document.querySelectorAll("[data-excluded-menu]").forEach(connectExcludedMenu);
  document.querySelectorAll("[data-filter-form]").forEach(connectFilterForm);
  document.querySelectorAll("[data-edit-row]").forEach(function (row) { row.scrollIntoView({ block: "center" }); });
});
