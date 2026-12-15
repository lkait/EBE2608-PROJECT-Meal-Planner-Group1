/* ========== Labels popup: fills the page's one popup with the labels of the "+ N" button that opened it ========== */

// On every opening of the popup, reads the group, the subject, & the labels from the button that opened it: Writes the title, the subject line, & one chip for each label.
document.addEventListener("show.bs.modal", function (event) {
  if (event.target.id !== "labelsPopup") {
    return;   // Another popup opens: nothing to fill.
  }
  const button = event.relatedTarget;                                     // The "+ N" button that was pressed.
  const popup = event.target;
  popup.querySelector(".modal-title").textContent = "All " + button.dataset.group;
  popup.querySelector("[data-labels-subject]").textContent = button.dataset.subject;
  const list = popup.querySelector("[data-labels-list]");                // The place of the chips.
  list.replaceChildren();
  JSON.parse(button.dataset.labels).forEach(function (name) {
    const chip = document.createElement("span");                         // One chip for each label.
    chip.className = "diet-chip";
    chip.textContent = name;
    list.appendChild(chip);
  });
});
