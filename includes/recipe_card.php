<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every recipe value safe to print.

// On the recipe list, builds one recipe card: returns its picture, title, times, diets, and author as HTML, with the title linked to the recipe page.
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
    $html .= '<img src="' . esc_html($imageSrc) . '" class="card-img-top" alt="' . esc_html($recipe["title"]) . '">';
    $html .= '<div class="card-body">';
    $html .= '<h3 class="card-title h5"><a href="' . esc_html($link) . '">' . esc_html($recipe["title"]) . '</a></h3>';
    $html .= '<p class="card-meta mb-2">' . esc_html($recipe["total_minutes"]) . ' min total &middot; ' . esc_html($recipe["hands_on_minutes"]) . ' min hands-on</p>';

    // One chip for each diet that every ingredient fits: no chips when the recipe fits no diet.
    if (count($recipe["diets"]) > 0) {
        $html .= '<p class="mb-2">';
        foreach ($recipe["diets"] as $diet) {
            $html .= '<span class="diet-chip">' . esc_html($diet) . '</span> ';
        }
        $html .= '</p>';
    }

    // The author as first name and last initial, like "by Aylin K.": no author line once the account is deleted.
    if ($recipe["first_name"] !== null) {
        $author = $recipe["first_name"] . " " . mb_substr($recipe["last_name"], 0, 1) . ".";
        $html .= '<p class="card-meta mb-0">by ' . esc_html($author) . '</p>';
    }

    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';

    return $html;
}
