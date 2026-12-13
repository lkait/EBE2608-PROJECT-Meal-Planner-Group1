// Folds & unfolds the diet labels of the recipe page.

// A list of labels has the attribute "data-diets". Each label & button in it that changes has "data-folded-class" & "data-open-class": the classes it has while the list is folded & while it is open.

// A button has "data-diet-action": "more" unfolds the list & "less" folds it again.

// The page loads this file at the end of its body, after the list of labels.

/* ========== Show & hide ========== */

// On call with an element & the list's state, gives the element the classes of that state: Takes off the classes of the other state, so the element changes at once.
function applyState(element, isFolded) {
  const foldedClasses = element.dataset.foldedClass.split(" ").filter(Boolean);   // The classes the element has while folded.
  const openClasses = element.dataset.openClass.split(" ").filter(Boolean);       // The classes the element has while open.
  element.hidden = false;   // A button starts hidden, & shows once the script has set its classes.
  element.classList.remove(...foldedClasses, ...openClasses);
  element.classList.add(...(isFolded ? foldedClasses : openClasses));
}

// On call with a list & its state, folds or unfolds every label & button of the list that changes.
function setFolded(list, isFolded) {
  for (const element of list.querySelectorAll("[data-folded-class]")) {
    applyState(element, isFolded);
  }
}

/* ========== Start ========== */

// On page load, folds every list of diet labels & makes its buttons work: Without this script every label stays shown.
for (const list of document.querySelectorAll("[data-diets]")) {
  setFolded(list, true);
  for (const button of list.querySelectorAll("[data-diet-action]")) {
    button.addEventListener("click", function () {
      setFolded(list, button.dataset.dietAction === "less");   // "less" folds the list, & "more" opens it.
    });
  }
}
