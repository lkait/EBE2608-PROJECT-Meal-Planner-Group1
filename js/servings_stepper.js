/* ========== Servings stepper: the - & + buttons beside a servings field ========== */

// On a click on a "-" or "+" button inside a [data-servings-stepper] group, changes the group's number field by 1 & keeps it between its min & max, then sends an "input" event, as typing does, so a page can follow the field.
document.addEventListener("click", function (event) {
  const button = event.target.closest("[data-servings-stepper] [data-step]");
  if (button === null) {
    return;   // The click was somewhere else.
  }
  const field = button.closest("[data-servings-stepper]").querySelector("input");   // The number field of the group.
  const min = Number(field.min);
  const max = Number(field.max);
  const current = parseInt(field.value, 10);                                         // NaN when the field is empty or not a number.
  const next = Number.isNaN(current) ? min : current + Number(button.dataset.step);
  field.value = Math.min(max, Math.max(min, next));
  field.dispatchEvent(new Event("input", { bubbles: true }));
});
