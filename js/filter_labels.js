/* ========== Filter labels: "+ N more" shows every label, "Show Less" hides the extra ones again ========== */

const moreButton = document.querySelector(".labels-more");       // The "+ N more" button, or null when every label shows or none is in use.
const lessButton = document.querySelector(".labels-less");       // The "Show Less" button.
const extraLabels = document.querySelectorAll(".label-extra");   // The labels that start hidden.

// Only a page with hidden labels has the buttons.
if (moreButton !== null) {
  // On "+ N more", shows every label & swaps the buttons.
  moreButton.addEventListener("click", function () {
    extraLabels.forEach(function (label) {
      label.classList.remove("d-none");
    });
    moreButton.classList.add("d-none");
    lessButton.classList.remove("d-none");
  });

  // On "Show Less", hides the extra labels again & swaps the buttons back.
  lessButton.addEventListener("click", function () {
    extraLabels.forEach(function (label) {
      label.classList.add("d-none");
    });
    lessButton.classList.add("d-none");
    moreButton.classList.remove("d-none");
  });
}
