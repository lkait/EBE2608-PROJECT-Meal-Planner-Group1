/* ========== User rows ========== */

// A Role menu or Blocked box of the Users list names its row's popup in "data-popup" & its saved value in "data-original".

// On a changed Role menu or Blocked box, opens the row's popup: The change only counts after the popup's button is pressed.
// On a changed filter of the wide view, sends the filters, since the wide view has no Apply button.
document.addEventListener("change", function (event) {
  const control = event.target;
  if (control.matches("[data-popup]")) {
    const popup = document.getElementById(control.dataset.popup);
    bootstrap.Modal.getOrCreateInstance(popup).show();
    return;
  }
  if (control.form && control.form.matches("[data-filter-form].d-md-block")) {
    control.form.requestSubmit();
  }
});

// On a closed popup (Cancel, the cross, or a click outside), puts the saved value back in the row's controls, on both the wide & the phone view.
document.addEventListener("hidden.bs.modal", function (event) {
  const controls = document.querySelectorAll('[data-popup="' + event.target.id + '"]');
  for (const control of controls) {
    if (control.type === "checkbox") {
      control.checked = control.dataset.original === "1";
    } else {
      control.value = control.dataset.original;
    }
  }
});
