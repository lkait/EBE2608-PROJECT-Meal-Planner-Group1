/* ========== Image preview ========== */

// A file field with "data-preview" holds the id of the box that shows its chosen image.

// The box holds one picture & a text with "data-preview-empty" that shows while no picture does.

// A button with "data-clear-image" holds the id of the file field it empties.

/* ========== Showing the image ========== */

// On call with a file field & its file, shows the file in its box: No file, or a refused one, shows the text.
function showChosenImage(field, file) {
  const box = document.getElementById(field.getAttribute("data-preview"));
  const picture = box.querySelector("img");
  const emptyText = box.querySelector("[data-preview-empty]");
  const allowedTypes = field.accept.split(",");                    // The types the field accepts.
  const isRefused = field.classList.contains("is-invalid");        // True when the checks refused the file.

  // Frees the address of the image shown before, so the browser can drop that image from its memory.
  if (picture.src !== "") {
    URL.revokeObjectURL(picture.src);
    picture.removeAttribute("src");
  }
  const isShown = Boolean(file) && allowedTypes.includes(file.type) && !isRefused;
  if (isShown) {
    picture.src = URL.createObjectURL(file);                       // A short-lived address in the browser.
  }
  picture.hidden = !isShown;
  emptyText.hidden = isShown;
}

/* ========== Events ========== */

// On a changed file field with "data-preview", shows its image: The page loads the shared checks first.
document.addEventListener("change", function (event) {
  const field = event.target;
  if (field.getAttribute("data-preview") !== null) {
    showChosenImage(field, field.files[0]);
  }
});

// On a click on a "data-clear-image" button, empties that file field: Clears its picture & its message.
document.addEventListener("click", function (event) {
  const button = event.target.closest("[data-clear-image]");
  if (button === null) {
    return;
  }
  const field = document.getElementById(button.getAttribute("data-clear-image"));
  field.value = "";
  field.dispatchEvent(new Event("change", { bubbles: true }));
});
