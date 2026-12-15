<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every recipe value safe to print.

// On the recipe list, builds one recipe card: returns its picture, title, cooking time, diets, and author as HTML, with the title linked to the recipe page.
// $recipe["diets"] lists the names of the diets the recipe fits, the ticked ones first: the card shows the first 2 and counts the rest.
function recipe_card($root, $recipe)
{
    $image = $recipe["image"] ?? null;   // The file name of the uploaded picture, or null when there is none.

    // The uploaded picture, or the default picture for a recipe without one.
    if ($image === null || $image === "") {
        $imageSrc = $root . "images/recipe_default.svg";
    } else {
        $imageSrc = $root . "images/recipes/" . $image;
    }

    $link = $root . "php/details.php?id=" . urlencode($recipe["id"]);   // The address of the recipe page.

    $html = '<div class="col">';
    $html .= '<div class="card recipe-card h-100">';
    $html .= '<img src="' . esc_html($imageSrc) . '" class="card-img-top" alt="">';
    $html .= '<div class="card-body">';
    $html .= '<h3 class="card-title h5"><a href="' . esc_html($link) . '">' . esc_html($recipe["title"]) . '</a></h3>';
    $html .= '<p class="card-meta mb-2">' . esc_html($recipe["minutes"]) . ' min</p>';

    // Up to 2 diet chips, then "+ 3" for the other diets the recipe fits: no chips when it fits no diet.
    $diets = $recipe["diets"] ?? [];   // The diet names, or none when the recipe has no list.
    $dietCount = count($diets);
    if ($dietCount > 0) {
        $html .= '<p class="mb-2">';
        foreach (array_slice($diets, 0, 2) as $diet) {
            $html .= '<span class="diet-chip">' . esc_html($diet) . '</span> ';
        }
        if ($dietCount > 2) {
            $html .= '<span class="diet-chip">+ ' . ($dietCount - 2) . '</span>';
        }
        $html .= '</p>';
    }

    // The author as first name and last initial, like "By Aylin K.", or "Creator removed" once the account is deleted.
    if (($recipe["first_name"] ?? null) !== null) {
        $author = "By " . $recipe["first_name"] . " " . mb_substr($recipe["last_name"] ?? "", 0, 1) . ".";
    } else {
        $author = "Creator removed";
    }
    $html .= '<p class="card-meta mb-0">' . esc_html($author) . '</p>';

    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';

    return $html;
}
