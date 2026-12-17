/* ========== Food search ========== */

// In an ingredient row, the food field has "data-food-search" with the address that finds foods, like "food_search.php". The row also holds the hidden field "food_id[]" & an empty list with "data-food-matches" under the food field.

// A click in the food field, or the Tab key into it, opens its menu: Every food A to Z, narrowed as typed, up to 1 typed letter.
// While someone types at least 2 letters, the foods whose name holds them show in the menu instead, the names that start with them first, & a click on one fills the food field & the hidden "food_id[]".

// On submit, a row with a typed food but no food picked from the list gets a message, so no ingredient is sent without a food.

// The page loads this file at the end of its body, after form_checks.js (its showMessage shows the message here) & form_rows.js.

/* ========== Settings ========== */

const MIN_SEARCH_LETTERS = 2;                                    // The search starts at 2 typed letters.
const PICK_MESSAGE = "Please pick a food from the list.";
const NO_MATCH_TEXT = "No food found. Please ask an admin to add this food.";
const SEARCH_ERROR_TEXT = "The food list cannot be reached. Please try again.";
const allFoods = JSON.parse(document.getElementById("all_foods").textContent);   // Every food as id & name, A to Z, written into the page.
let isPicking = false;                                                          // True while a picked food goes into the field, so the field's focus doesn't open the menu again.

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

// On call with a list, empties it & shuts it.
function clearMatches(list) {
  list.innerHTML = "";
  list.classList.remove("show");
}

// On call with a list & a text, adds a line of text to the list.
function addNote(list, text) {
  const note = document.createElement("div");
  note.className = "dropdown-item-text";
  note.textContent = text;
  list.appendChild(note);
  list.classList.add("show");
}

// On call with a food field & the foods found, shows every food found as a button, in the menu that scrolls: Shows "No food found." & asks for an admin when none is found.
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
    button.className = "dropdown-item text-truncate";
    button.setAttribute("data-food-id", food.id);
    button.title = food.name;
    button.textContent = food.name;
    list.appendChild(button);
  }
  list.classList.add("show");
}

// On call with a food field, shows the foods whose name holds the typed text, every food when it is empty, from A to Z.
function showAllFoods(field) {
  const text = field.value.trim().toLowerCase();   // The typed text, in small letters.
  showMatches(field, allFoods.filter(function (food) { return food.name.toLowerCase().includes(text); }));
}

// On call with a list, shows that the food list cannot be reached: Empties the list & shows the message.
function showSearchError(list) {
  clearMatches(list);
  addNote(list, SEARCH_ERROR_TEXT);
}

// On call with a food field, shows the foods for the typed text: Every food narrowed by the text below 2 letters, else the foods the server finds, & a message when the server cannot be reached.
async function searchFoods(field) {
  const text = field.value.trim();
  const list = getMatchList(field);
  if (text.length < MIN_SEARCH_LETTERS) {
    showAllFoods(field);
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
  isPicking = true;
  field.focus();
  isPicking = false;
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

// On any click, picks a clicked food, closes every open list, & opens the list of a clicked food field.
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
  const field = event.target.closest("[data-food-search]");   // The food field that was clicked, or null.
  if (field !== null) {
    searchFoods(field);
  }
}, true);

// On the keyboard reaching a food field, opens its list.
document.addEventListener("focusin", function (event) {
  const field = event.target;
  if (field.hasAttribute("data-food-search") && !isPicking) {
    searchFoods(field);
  }
});

// On Arrow Down in a food field & Arrow Down, Arrow Up, & Escape in its list, moves from food to food (Arrow Up on the first goes back to the field), & Escape shuts the list.
document.addEventListener("keydown", function (event) {
  if (event.key !== "ArrowDown" && event.key !== "ArrowUp" && event.key !== "Escape") {
    return;
  }
  const row = event.target.closest("[data-row]");   // The ingredient row of the key press, or null.
  const field = event.target.closest("[data-food-search]");
  if (row === null || (field === null && event.target.closest("[data-food-matches]") === null)) {
    return;
  }
  const list = row.querySelector("[data-food-matches]");
  const foods = Array.from(list.querySelectorAll("[data-food-id]"));   // The foods shown.
  const at = foods.indexOf(document.activeElement);                      // Where the keyboard is now, -1 in the field.
  if (event.key === "Escape") {
    clearMatches(list);
    isPicking = true;
    row.querySelector("[data-food-search]").focus();
    isPicking = false;
  } else if (event.key === "ArrowDown" && foods.length > 0) {
    event.preventDefault();
    foods[Math.min(at + 1, foods.length - 1)].focus();
  } else if (event.key === "ArrowUp" && at >= 0) {
    event.preventDefault();
    if (at === 0) {
      row.querySelector("[data-food-search]").focus();
    } else {
      foods[at - 1].focus();
    }
  }
});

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
