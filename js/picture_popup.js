/* ========== Picture popup: fills the page's one popup with the larger picture of the button that opened it ========== */

// On every opening of the popup, reads the recipe's name, the picture, & the address from the button that opened it: writes the title & shows the picture, both linked when the button has an address.
document.addEventListener("show.bs.modal", function (event) {
  if (event.target.id !== "picturePopup") {
    return;   // Another popup opens: nothing to fill.
  }
  const button = event.relatedTarget;                                     // The picture that was pressed.
  const popup = event.target;
  const title = popup.querySelector(".modal-title");
  const pictureLink = popup.querySelector("[data-picture-link]");        // The link around the larger picture.
  const picture = popup.querySelector("[data-picture-large]");           // The place of the larger picture.
  const address = button.dataset.link;                                    // Where the title & the picture lead, or an empty text for nowhere.

  title.textContent = button.dataset.title;
  pictureLink.removeAttribute("href");
  pictureLink.removeAttribute("target");
  pictureLink.removeAttribute("rel");
  if (address !== "") {
    const titleLink = document.createElement("a");   // The title as a link, in the text color like every internal link.
    titleLink.className = "picture-title-link";
    titleLink.href = address;
    titleLink.textContent = button.dataset.title;
    title.replaceChildren(titleLink);
    pictureLink.href = address;
    if ("newTab" in button.dataset) {
      titleLink.target = pictureLink.target = "_blank";   // The page's unsaved changes stay.
      titleLink.rel = pictureLink.rel = "noopener";
    }
  }
  picture.src = button.dataset.src;
  picture.alt = button.dataset.title;
});
