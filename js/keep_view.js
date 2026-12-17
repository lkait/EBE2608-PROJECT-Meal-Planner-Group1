/* ========== Keep view: a button that reloads the page keeps one part of the page where it was on the screen ========== */

const KEEP_KEY = "keepView";   // The name under which the part & its distance wait for the next page.

// On a press of a button marked data-keep-view="id" (the id of a part of the page), keeps the part's id & its distance from the window's top for the page that loads next. The button's address loses its "#part", so the browser does not scroll to the part first.
document.addEventListener("click", function (event) {
  const button = event.target.closest("[data-keep-view]");
  if (button === null) {
    return;   // Another click: nothing to keep.
  }
  const part = document.getElementById(button.dataset.keepView);   // The part that stays where it is on the screen.
  if (part === null || part.getBoundingClientRect().width === 0) {
    return;   // The part is not on this page, or not shown at this screen width.
  }
  sessionStorage.setItem(KEEP_KEY, JSON.stringify({id: part.id, top: part.getBoundingClientRect().top}));
  button.formAction = button.formAction.split("#")[0];
});

// Scrolls the page at once (not smoothly, as Bootstrap's styles would) so the kept part is at the same distance from the window's top as before the button was pressed.
function placeKeptPart(kept) {
  const part = document.getElementById(kept.id);
  if (part !== null) {
    window.scrollTo({top: part.getBoundingClientRect().top + window.scrollY - kept.top, behavior: "instant"});
  }
}

// On load, places the kept part (used once), & places it again when the page's font has loaded, since the lines may have moved a little.
const kept = JSON.parse(sessionStorage.getItem(KEEP_KEY) || "null");   // The part kept by the button of the page before, or null.
sessionStorage.removeItem(KEEP_KEY);
if (kept !== null) {
  placeKeptPart(kept);
  document.fonts.ready.then(function () {
    placeKeptPart(kept);
  });
}
