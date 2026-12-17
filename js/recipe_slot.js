/* ========== Recipe slot: the Recipe page's week & the Add To Planner fields follow each other ========== */

// The week sits in a box with "data-meal-week" that holds the slot as "data-slot-date" & "data-slot-time" (the same box "meal_week.js" loads other weeks into). Each slot of the week holds its date as "data-day" & its meal time as "data-time". The page loads this file with defer, after "meal_week.js".

const slotBox = document.querySelector("[data-meal-week]");
const dateField = document.getElementById("date");
const mealTimeField = document.getElementById("meal_time");

// On call, writes the fields' date & meal time into the box, so a week loaded later marks the same slot, & marks the matching slot of the shown week: Only that slot has the thick mark & the "+ Add" button.
function markSlot() {
  slotBox.setAttribute("data-slot-date", dateField.value);
  slotBox.setAttribute("data-slot-time", mealTimeField.value);
  for (const slot of slotBox.querySelectorAll("[data-day]")) {
    const isChosen = slot.dataset.day === dateField.value && slot.dataset.time === mealTimeField.value;
    slot.classList.toggle("meal-slot-own", isChosen);
    slot.classList.toggle("slot-with-add", isChosen);
    const addButton = slot.querySelector(".slot-add");
    if (isChosen && addButton === null) {
      slot.append(createAddButton());
    } else if (!isChosen && addButton !== null) {
      addButton.remove();
    }
  }
}

// On call, returns the "+ Add" button of the chosen slot: It sends the Add To Meal form, with the chosen date & meal time & the Adjust Servings value.
function createAddButton() {
  const button = document.createElement("button");
  button.type = "submit";
  button.setAttribute("form", "addToMeal");
  button.className = "btn btn-primary btn-sm slot-add";
  button.textContent = "+ Add";
  return button;
}

// On a click on a slot of the week, writes its date & meal time into the 2 fields & marks it, with a "+ Add" button inside it. The click is caught on the box, so a slot of a week loaded later works too.
slotBox.addEventListener("click", function (event) {
  const slot = event.target.closest("[data-day]");
  if (slot === null || event.target.closest(".slot-add") !== null) {
    return;   // The click was somewhere else in the box, or on the "+ Add" button, which sends the form.
  }
  dateField.value = slot.dataset.day;
  mealTimeField.value = slot.dataset.time;
  markSlot();
});

// On a double click on a slot that holds a meal, opens that meal's Meal page in a new tab: A slot with no meal does nothing.
slotBox.addEventListener("dblclick", function (event) {
  const slot = event.target.closest("[data-meal]");
  if (slot === null) {
    return;
  }
  window.open("meal.php?date=" + encodeURIComponent(slot.dataset.day) + "&time=" + encodeURIComponent(slot.dataset.time), "_blank", "noopener");
});

// On a click on the Today button of Add To Planner, shows today's week again by pressing the week line's own Today, so the 2 Today buttons share one way of loading a week. Without the script, the button is a link to this page with today's week.
const resetButton = document.querySelector("[data-week-reset]");
if (resetButton !== null) {
  resetButton.addEventListener("click", function (event) {
    event.preventDefault();
    slotBox.querySelector("[data-week-today]").click();
  });
}

// On a change of the date or the meal time by hand, marks the matching slot, if its week is shown.
dateField.addEventListener("change", markSlot);
mealTimeField.addEventListener("change", markSlot);

// On load, & after another week is loaded into the box, marks the chosen slot & gives it its "+ Add" button (the week's HTML comes from the server with the slot marked only).
new MutationObserver(markSlot).observe(slotBox, { childList: true, subtree: true });
markSlot();
