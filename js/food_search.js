/* ========== Food search ========== */

// In an ingredient row, the food field has "data-food-search" with the address that finds foods, like "food_search.php". The row also holds the hidden field "food_id[]" & an empty list with "data-food-matches" under the food field.

// While someone types at least 2 letters, the foods whose name holds them show in the list, & a click on one fills the food field & the hidden "food_id[]".

// On submit, a row with a typed food but no food picked from the list gets a message, so no ingredient is sent without a food.

// The page loads this file at the end of its body, after form_checks.js (its showMessage shows the message here) & form_rows.js.

/* ========== Settings ========== */

const MIN_SEARCH_LETTERS = 2;                                    // The search starts at 2 typed letters (US9 AC1).
const PICK_MESSAGE = "Please pick a food from the list.";
const NO_MATCH_TEXT = "No food found. Please ask an admin to add this food.";
const SEARCH_ERROR_TEXT = "The food list cannot be reached. Please try again.";

/* ========== Finding a row's parts ========== */

// On call with a food field, returns the hidden "food_id[]" field of its row.
function getFoodIdField(field) {
  return field.closest("[data-row]").querySelector('input[name="food_id[]"]');
}

// On call with a food field, returns the list of matches of its row.
function getMatchList(field) {
  return field.closest("[data-row]").querySelector("[data-food-matches]");
}

/* ========== The list of matches ========== */

// On call with a list, empties it.
function clearMatches(list) {
  list.innerHTML = "";
}

// On call with a list & a text, adds a line of text to the list.
function addNote(list, text) {
  const note = document.createElement("div");
  note.className = "list-group-item";
  note.textContent = text;
  list.appendChild(note);
}

// On call with a food field & the foods found, shows every food found as a button, in a list that scrolls: Shows "No food found." & asks for an admin when none is found (US9 AC4).
function showMatches(field, foods) {
  const list = getMatchList(field);
  clearMatches(list);
  if (foods.length === 0) {
    addNote(list, NO_MATCH_TEXT);
    return;
  }
  for (const food of foods) {
    const button = document.createElement("button");
    button.type = "button";
    button.className = "list-group-item list-group-item-action";
    button.setAttribute("data-food-id", food.id);
    button.textContent = food.name;
    list.appendChild(button);
  }
}

// On call with a list, shows that the food list cannot be reached: Empties the list & shows the message.
function showSearchError(list) {
  clearMatches(list);
  addNote(list, SEARCH_ERROR_TEXT);
}

// On call with a food field, asks the server for the foods whose name holds the typed text, & shows them: Shows nothing below 2 letters, & a message when the server cannot be reached.
async function searchFoods(field) {
  const text = field.value.trim();
  const list = getMatchList(field);
  if (text.length < MIN_SEARCH_LETTERS) {
    clearMatches(list);
    return;
  }
  const address = field.getAttribute("data-food-search") + "?name=" + encodeURIComponent(text);
  try {
    const response = await fetch(address);
    if (!response.ok) {
      console.error("Error finding foods: the server answered " + response.status);
      showSearchError(list);
      return;
    }
    const foods = await response.json();
    // An answer that comes back after more typing belongs to an older text, so only the answer for the text in the field is shown.
    if (field.value.trim() === text) {
      showMatches(field, foods);
    }
  } catch (error) {
    console.error("Error finding foods: " + error);
    showSearchError(list);
  }
}

/* ========== Picking a food ========== */

// On call with a food button, picks its food for the row: Fills the food field & the hidden "food_id[]", empties the list, & clears the field's message.
function pickFood(button) {
  const field = button.closest("[data-row]").querySelector("[data-food-search]");
  field.value = button.textContent;
  getFoodIdField(field).value = button.getAttribute("data-food-id");
  clearMatches(getMatchList(field));
  showMessage(field, "");
  field.focus();
}

// On call with a food field, checks that a food was picked: Shows the message & returns it for a typed food with no food picked, or returns an empty text.
function checkFoodPicked(field) {
  // An empty field gets the "Please enter the food." message from form_checks.js.
  if (field.value.trim() === "" || getFoodIdField(field).value !== "") {
    return "";
  }
  showMessage(field, PICK_MESSAGE);
  return PICK_MESSAGE;
}

/* ========== Events ========== */

// On typing in a food field, forgets the picked food & searches again.
document.addEventListener("input", function (event) {
  const field = event.target;
  if (!field.hasAttribute("data-food-search")) {
    return;
  }
  getFoodIdField(field).value = "";
  searchFoods(field);
});

// On any click, picks a clicked food, & then closes every open list.
// It listens before form_rows.js (the "true"), so "+ Add Ingredient" copies a row whose list is already empty.
document.addEventListener("click", function (event) {
  const foodButton = event.target.closest("[data-food-id]");
  if (foodButton !== null) {
    pickFood(foodButton);
    return;
  }
  for (const list of document.querySelectorAll("[data-food-matches]")) {
    clearMatches(list);
  }
}, true);

// On submit of a checked form, checks every food field: Stops the submit when a typed food was not picked from the list.
document.addEventListener("submit", function (event) {
  const form = event.target;
  if (!form.classList.contains("needs-validation")) {
    return;
  }
  let firstUnpickedField = null;
  for (const field of form.querySelectorAll("[data-food-search]")) {
    if (checkFoodPicked(field) !== "" && firstUnpickedField === null) {
      firstUnpickedField = field;
    }
  }
  if (firstUnpickedField === null) {
    return;
  }
  // When form_checks.js already stopped the submit, the cursor stays in the field it chose.
  if (!event.defaultPrevented) {
    firstUnpickedField.focus();
  }
  event.preventDefault();
});
