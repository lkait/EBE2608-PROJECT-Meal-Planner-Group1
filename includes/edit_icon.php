<?php
/* ========== Edit icon: the pencil of the Edit buttons ========== */

// On call with the path to the site's root ("../" from a page in php/), returns the edit icon as 2 images: the grey pencil at rest & the white one, which the page's style shows under the mouse or keyboard focus.
// The images are 2 files because a picture shown through <img> can't take the button's color: the page's style swaps the 2 images under the mouse, as it does for the bin.
function edit_icon($root)
{
    return '<img src="' . $root . 'images/site/edit_grey.svg" class="edit-icon edit-grey" alt=""><img src="' . $root . 'images/site/edit_white.svg" class="edit-icon edit-white" alt="">';
}
