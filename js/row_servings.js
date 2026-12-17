/* ========== Row servings: a change of a row's Adjust Servings in the dates table is saved by itself ========== */

const SAVE_DELAY = 800;   // The milliseconds to wait after the last change, so a few clicks on + save once.
let saveTimer = null;     // The wait that is running, or null.

// On load, hides each row's Save button, since a change saves by itself: the button stays in the page for the script to press.
for (const button of document.querySelectorAll("[data-auto-save] [data-save]")) {
  button.hidden = true;
}

// On a change of the number in a row's form, waits until the changes stop, then presses the form's Save button, so the page keeps its view like any other save. A number that is not 1 to 255, or the saved number again, saves nothing.
document.addEventListener("input", function (event) {
  const form = event.target.closest("[data-auto-save]");
  if (form === null) {
    return;   // The change was somewhere else.
  }
  const field = event.target;
  clearTimeout(saveTimer);
  saveTimer = setTimeout(function () {
    if (field.checkValidity() && field.value !== field.defaultValue) {
      form.querySelector("[data-save]").click();
    }
  }, SAVE_DELAY);
});
