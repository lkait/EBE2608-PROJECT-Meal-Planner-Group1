/* ========== Form rows ========== */

// A list of rows has the attribute "data-rows" & an id, & each row in the list has "data-row": the first row is the pattern for every new row.

// A list may hold its most rows in "data-max-rows" & its rows' name in "data-row-name", like "steps".

// The text with "data-row-count" & a list's id shows the list's count, like "3 of 250 steps".

// A button gets its job from "data-row-action": "add" (with "data-list", the id of the list it adds to), "up", "down", or "remove".

// Each id, label, & radio group in a row ends in "_" & the row's number, like "minutes_1", & the text with "data-row-number" shows the number, like the 1 in "Step 1".

// The page loads this file at the end of its body, after the lists of rows.

/* ========== Settings ========== */

const ROW_NUMBER_ENDING = /_\d+$/;                               // An underscore & digits at the end of a text, like "_12" in "minutes_12".

/* ========== Numbering ========== */

// On call with a text & a number, returns the text with a new number at its end: "minutes_1" & 3 become "minutes_3".
function renumberText(text, number) {
  return text.replace(ROW_NUMBER_ENDING, "_" + number);
}

// On call with a row & its number, numbers the row: Sets its shown number, its ids, its labels, & its radio groups.
function numberRow(row, number) {
  for (const element of row.querySelectorAll("[data-row-number]")) {
    element.textContent = number;
  }
  for (const element of row.querySelectorAll("[id]")) {
    element.id = renumberText(element.id, number);
  }
  for (const label of row.querySelectorAll("label[for]")) {
    label.htmlFor = renumberText(label.htmlFor, number);
  }
  for (const radio of row.querySelectorAll('input[type="radio"]')) {
    radio.name = renumberText(radio.name, number);
  }
}

// On call with a list, shows its count & sets its Add button: Turns the button off at the most rows, with a note why.
function updateCount(list) {
  if (!list.hasAttribute("data-max-rows")) {
    return;
  }
  const rowCount = list.querySelectorAll("[data-row]").length;
  const maxRows = Number(list.getAttribute("data-max-rows"));
  const rowName = list.getAttribute("data-row-name");
  const isFull = rowCount >= maxRows;
  const note = isFull ? ". A recipe can have up to " + maxRows + " " + rowName + "." : "";   // W5, State: limit reached.
  document.querySelector('[data-row-action="add"][data-list="' + list.id + '"]').disabled = isFull;
  document.querySelector('[data-row-count="' + list.id + '"]').textContent = rowCount + " of " + maxRows + " " + rowName + note;
}

// On call with a list, numbers every row in order & sets its buttons: Turns off ↑ on the first row, ↓ on the last row, & Remove when only 1 row is left, then shows the count.
function updateRows(list) {
  const rows = list.querySelectorAll("[data-row]");

  // A radio that joins another row's group while being renamed can unpick that row's radio, so every radio picked before the renaming is picked again after it.
  const pickedRadios = list.querySelectorAll('input[type="radio"]:checked');
  for (let index = 0; index < rows.length; index++) {
    const row = rows[index];
    numberRow(row, index + 1);
    row.querySelector('[data-row-action="up"]').disabled = index === 0;
    row.querySelector('[data-row-action="down"]').disabled = index === rows.length - 1;
    row.querySelector('[data-row-action="remove"]').disabled = rows.length === 1;
  }
  for (const radio of pickedRadios) {
    radio.checked = true;
  }
  updateCount(list);
}

/* ========== Changing the rows ========== */

// On call with a copied row, empties its fields & its messages: Unpicks every radio, sets every list back to its first option, & empties every other field.
function clearRow(row) {
  for (const field of row.querySelectorAll("input, select, textarea")) {
    if (field.type === "radio") {
      field.checked = false;
    } else if (field.tagName === "SELECT") {
      field.selectedIndex = 0;
    } else {
      field.value = "";
    }
    field.classList.remove("is-invalid");
  }
  for (const box of row.querySelectorAll(".invalid-feedback")) {
    box.textContent = "";
  }
}

// On call with a list, adds an empty copy of its first row at the end: Numbers the rows, picks the first radio of the new row, & puts the cursor in the new row's first field.
function addRow(list) {
  const newRow = list.querySelector("[data-row]").cloneNode(true);
  clearRow(newRow);
  list.appendChild(newRow);
  updateRows(list);
  const firstRadio = newRow.querySelector('input[type="radio"]');
  if (firstRadio !== null) {
    firstRadio.checked = true;
  }
  newRow.querySelector('input:not([type="hidden"]), select, textarea').focus();
}

// On call with a row, moves the row 1 place up: The row above goes below it, so the pressed button keeps the cursor.
function moveRowUp(row) {
  row.after(row.previousElementSibling);
  updateRows(row.parentElement);
}

// On call with a row, moves the row 1 place down: The row below goes above it, so the pressed button keeps the cursor.
function moveRowDown(row) {
  row.before(row.nextElementSibling);
  updateRows(row.parentElement);
}

// On call with a row, removes the row from its list: Numbers the rows that are left.
function removeRow(row) {
  const list = row.parentElement;
  row.remove();
  updateRows(list);
}

/* ========== Events ========== */

// On a click on a row button, does the button's job: Adds a row to the button's list, or moves or removes the button's row.
document.addEventListener("click", function (event) {
  const button = event.target.closest("[data-row-action]");
  if (button === null) {
    return;
  }
  const action = button.getAttribute("data-row-action");
  if (action === "add") {
    addRow(document.getElementById(button.getAttribute("data-list")));
    return;
  }
  const row = button.closest("[data-row]");
  if (action === "up") {
    moveRowUp(row);
  }
  if (action === "down") {
    moveRowDown(row);
  }
  if (action === "remove") {
    removeRow(row);
  }
});

// On page load, numbers every list of rows & sets its buttons: Also sets the rows of a saved recipe that is being edited.
for (const list of document.querySelectorAll("[data-rows]")) {
  updateRows(list);
}
