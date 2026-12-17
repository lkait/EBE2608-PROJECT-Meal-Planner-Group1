/* ========== Name menus: runs the menus of names under the text fields ========== */

// On call with a text field that has a menu of names, connects them: The menu opens on the field & shows only the names that hold the typed words, a name picked with the mouse or Enter fills the field, & Arrow Down moves from the field into the menu.
function connectNameMenu(input) {
  const menu = input.nextElementSibling;                                  // The menu of names, right after the field.
  const items = menu.querySelectorAll("[data-name]");                     // The names, each a button.
  const dropdown = bootstrap.Dropdown.getOrCreateInstance(input);         // Bootstrap's dropdown, opened & closed by the script only.
  let isPicking = false;                                                  // True while a picked name goes into the field, so the field's focus doesn't open the menu again.

  // On call, shows the names that hold the typed words (* is any letters, ? one letter), & opens the menu when at least one is left, else shuts it.
  function showNames() {
    const plain = input.value.trim().replace(/[.+^${}()|[\]\\]/g, "\\$&");   // The words with the symbols of a pattern made plain.
    const pattern = new RegExp(plain.replace(/\*/g, ".*").replace(/\?/g, "."), "i");
    let shownCount = 0;                                                   // The names left in the menu.
    items.forEach(function (item) {
      const isShown = pattern.test(item.dataset.name);
      item.classList.toggle("d-none", !isShown);
      shownCount += isShown ? 1 : 0;
    });
    if (shownCount > 0) {
      dropdown.show();
    } else {
      dropdown.hide();
    }
  }

  input.addEventListener("focus", function () {
    if (!isPicking) {
      showNames();
    }
  });
  input.addEventListener("click", showNames);
  input.addEventListener("input", showNames);
  input.addEventListener("keydown", function (event) {
    if (event.key === "ArrowDown") {
      const first = menu.querySelector("[data-name]:not(.d-none)");        // The first name still shown.
      if (first !== null) {
        event.preventDefault();
        first.focus();
      }
    } else if (event.key === "Escape") {
      dropdown.hide();
    }
  });

  // A press anywhere else, or the keyboard leaving the field & the menu, shuts the menu (it has no Bootstrap toggle that does it).
  document.addEventListener("click", function (event) {
    if (event.target !== input && !menu.contains(event.target)) {
      dropdown.hide();
    }
  });
  input.parentElement.addEventListener("focusout", function (event) {
    if (event.relatedTarget === null || !input.parentElement.contains(event.relatedTarget)) {
      dropdown.hide();
    }
  });

  // On Arrow Down & Arrow Up inside the menu, moves from name to name (Arrow Up on the first goes back to the field), & Escape shuts the menu & goes back to the field.
  menu.addEventListener("keydown", function (event) {
    if (event.key !== "ArrowDown" && event.key !== "ArrowUp" && event.key !== "Escape") {
      return;
    }
    event.preventDefault();
    event.stopPropagation();   // Bootstrap's own menu keys need a toggle button, which this menu has not.
    const shown = Array.from(menu.querySelectorAll("[data-name]:not(.d-none)"));   // The names still shown.
    const at = shown.indexOf(document.activeElement);                              // Where the keyboard is now.
    if (event.key === "Escape") {
      isPicking = true;
      dropdown.hide();
      input.focus();
      isPicking = false;
    } else if (event.key === "ArrowDown") {
      shown[Math.min(at + 1, shown.length - 1)].focus();
    } else if (at === 0) {
      input.focus();
    } else {
      shown[at - 1].focus();
    }
  });

  // A press on a name keeps the cursor in the field, so the menu stays open until the click picks the name.
  menu.addEventListener("mousedown", function (event) {
    event.preventDefault();
  });

  menu.addEventListener("click", function (event) {
    const item = event.target.closest("[data-name]");
    if (item !== null) {
      input.value = item.dataset.name;
      isPicking = true;
      dropdown.hide();
      input.focus();
      isPicking = false;
    }
  });
}

/* ========== Start ========== */

// On page load, connects every text field that has a menu of names.
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("[data-suggest]").forEach(connectNameMenu);
});
