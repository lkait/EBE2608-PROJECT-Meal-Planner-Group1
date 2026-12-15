<?php
require_once __DIR__ . "/escape.php";           // Loads esc_html(), which makes every printed value safe.
require_once __DIR__ . "/recipe_filters.php";   // Builds the Time & Foods filters.

/* ========== Settings ========== */

const LIST_DIETS_SHOWN = 1;   // How many diet chips a row shows before "+ N".
const LIST_FOODS_SHOWN = 2;   // How many food chips a row shows before "+ N".

/* ========== Small parts ========== */

// On every row & box, builds the chips of one list: returns the first $shown names as chips, then "+ N" for the others, or an empty text for no names.
function recipe_list_chips($names, $shown)
{
    $html = "";
    foreach (array_slice($names, 0, $shown) as $name) {
        $html .= '<span class="diet-chip">' . esc_html($name) . '</span> ';
    }

    // The count of the names not shown, like "+ 5".
    if (count($names) > $shown) {
        $html .= '<span class="diet-chip">+ ' . (count($names) - $shown) . '</span>';
    }

    return $html;
}

// On every row & box, returns the creator as text: first name & last initial like "Aylin K.", or "Creator removed" once the account is deleted.
function recipe_list_creator($recipe)
{
    if ($recipe["first_name"] === null) {
        return "Creator removed";
    }
    return $recipe["first_name"] . " " . mb_substr($recipe["last_name"], 0, 1) . ".";
}

// On every row & box, returns the address of the picture: the uploaded file, or the default picture when the recipe has none.
function recipe_list_image($root, $recipe)
{
    $image = $recipe["image"] ?? null;   // The file name of the uploaded picture, or null when there is none.
    if ($image === null || $image === "") {
        return $root . "images/recipes/default.jpg";
    }
    return $root . "images/recipes/" . $image;
}

// On the filter header, builds one tick box for each diet: returns them as HTML, the ticked ones checked.
// $idPrefix keeps the ids different when the boxes are printed twice (wide screen & phone). $formId is the form the boxes belong to, or "" when they sit inside it.
function recipe_list_diet_boxes($allDiets, $tickedIds, $idPrefix, $formId)
{
    $formAttribute = $formId !== "" ? ' form="' . esc_html($formId) . '"' : "";   // Links a box to a form it does not sit inside.
    $html = "";
    foreach ($allDiets as $diet) {
        $isTicked = in_array((string) $diet["id"], array_map("strval", $tickedIds), true);   // True when this diet's id is in the address.
        $boxId = $idPrefix . "_diet_" . $diet["id"];
        $html .= '<div class="form-check">';
        $html .= '<input class="form-check-input" type="checkbox" name="diet[]" id="' . esc_html($boxId) . '" value="' . esc_html($diet["id"]) . '"' . $formAttribute . ($isTicked ? " checked" : "") . '>';
        $html .= '<label class="form-check-label" for="' . esc_html($boxId) . '">' . esc_html($diet["name"]) . '</label>';
        $html .= '</div>';
    }
    return $html;
}

// On a page that reads the diet ids from the address, keeps only the ticked ids that are whole numbers & belong to a known diet: returns them as a list of whole numbers, each once.
// Anything else (letters, a list inside the list, an id no diet has) is left out, so the page never prints a warning for it.
function recipe_list_read_diet_ids($sent, $allDiets)
{
    if (!is_array($sent)) {
        return [];
    }
    $knownIds = array_map("intval", array_column($allDiets, "id"));   // The ids of the diets that exist, as whole numbers (the database may give them as text).
    $ids = [];                                   // The ids kept, filled below.
    foreach ($sent as $value) {
        if (is_string($value) && ctype_digit($value) && in_array((int) $value, $knownIds, true)) {
            $ids[] = (int) $value;
        }
    }
    return array_values(array_unique($ids));
}

// On every list, tells whether any filter is in use: returns true when a word, a serves number, a diet, a time, or a food is set.
function recipe_list_is_filtered($filters)
{
    return $filters["search"] !== "" || $filters["creator"] !== "" || $filters["serves"] !== "" || count($filters["diets"]) > 0
        || $filters["time"] !== "" || count($filters["food_in"]) > 0 || count($filters["food_out"]) > 0;
}

/* ========== The filters: the top of the list ========== */

// On the recipe page, builds everything above the rows: the phone's search & Filters button, the line with the count, hint, Apply & Clear, & the table's header, where each column's title sits above its filter.
// $filters holds the values now in the address: "search", "creator", "serves" (texts), "diets" (a list of ids), & the Time & Foods filters read by read_time_and_food_filters(). $allDiets & $allFoods list every diet & food as ["id" => .., "name" => ..].
// $pageUrl is the page itself, like "recipes.php": the filters are sent to it in the address (GET), & Clear opens it with no filters.
function recipe_list_header($pageUrl, $filters, $allDiets, $allFoods, $count, $hint)
{
    $action = esc_html($pageUrl);                                                              // The page the filters are sent to, safe to print.
    $countText = $count . ($count === 1 ? " recipe." : " recipes.");                           // Like "58 recipes.".
    $dietCount = count($filters["diets"]);                                                     // How many diets are ticked.
    $dietTitle = $dietCount > 0 ? "Diets (" . $dietCount . ")" : "Diets";                      // The Diets button names how many are ticked.
    $phoneOtherUsed = recipe_list_is_filtered(array_merge($filters, ["search" => ""]));       // True when a filter behind the Filters button is in use.

    /* ---------- Phone: one search box & a Filters button ---------- */

    // The phone top is its own small form, shown below 992 px only (d-lg-none).
    $html = '<form method="get" action="' . $action . '" class="d-lg-none mb-3">';
    $html .= '<div class="d-flex gap-2 mb-2">';
    $html .= '<input type="search" name="search" class="form-control" aria-label="Recipe Name" placeholder="Search Recipe Names" value="' . esc_html($filters["search"]) . '">';
    $html .= '<button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#phone_filters" aria-controls="phone_filters">Filters</button>';
    $html .= '</div>';

    // The other filters open under the button, like the Navbar's menu, & stay open when one is in use.
    $html .= '<div class="collapse' . ($phoneOtherUsed ? " show" : "") . '" id="phone_filters">';
    $html .= '<div class="mb-2"><label for="phone_creator" class="form-label">Creator</label>';
    $html .= '<input type="text" class="form-control" id="phone_creator" name="creator" value="' . esc_html($filters["creator"]) . '"></div>';
    $html .= '<div class="mb-2"><label for="phone_serves" class="form-label">Serves</label>';
    $html .= '<input type="text" class="form-control" id="phone_serves" name="serves" value="' . esc_html($filters["serves"]) . '"></div>';
    $html .= '<p class="form-label mb-1">Diets</p>';
    $html .= recipe_list_diet_boxes($allDiets, $filters["diets"], "phone", "");
    $html .= '<div class="mb-2 mt-2"><label for="phone_time" class="form-label">Time</label>' . time_filter_phone($filters["time"]) . '</div>';
    $html .= '<p class="form-label mb-1">Foods</p>' . foods_filter_menu($filters, $allFoods, "", "phone");
    $html .= '<div class="d-flex justify-content-between mt-3">';
    $html .= '<button type="submit" class="btn btn-primary">Apply</button>';
    $html .= '<a class="btn btn-outline-secondary" href="' . $action . '">Clear</a>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= '<p class="mt-2 mb-0">' . esc_html($countText) . '</p>';
    $html .= '<p class="form-text mb-0">' . esc_html($hint) . '</p>';
    $html .= '</form>';

    /* ---------- Wide screen: the line above the filters ---------- */

    // The count & hint on the left, Apply & Clear on the right end, shown from 992 px up (d-none d-lg-flex).
    $html .= '<div class="d-none d-lg-flex justify-content-between align-items-center mb-3">';
    $html .= '<div class="d-flex align-items-center gap-3">';
    $html .= '<span>' . esc_html($countText) . '</span>';
    $html .= '<span class="small text-body-secondary">' . esc_html($hint) . '</span>';
    $html .= '</div>';
    $html .= '<div class="d-flex gap-2">';
    $html .= '<button type="submit" form="recipe_filters" class="btn btn-primary">Apply</button>';
    $html .= '<a class="btn btn-outline-secondary" href="' . $action . '">Clear</a>';
    $html .= '</div>';
    $html .= '</div>';

    // An empty form that the header's fields point to with form="recipe_filters", so the rows can hold their own forms later (no form inside a form).
    $html .= '<form id="recipe_filters" method="get" action="' . $action . '"></form>';

    /* ---------- Wide screen: the table's header ---------- */

    // The table opens here & the rows function closes it. Each th holds the column's title above its filter, so both stay in one column.
    $html .= '<div class="d-none d-lg-block">';
    $html .= '<table class="table align-middle">';
    $html .= '<thead class="align-top"><tr>';
    $html .= '<th scope="col"></th>';

    // Recipe Name: the typed word. This column takes the spare width.
    $html .= '<th scope="col" class="w-25"><label for="search" class="form-label">Recipe Name</label>';
    $html .= '<input type="text" class="form-control" id="search" name="search" form="recipe_filters" value="' . esc_html($filters["search"]) . '"></th>';

    // Creator: the typed word.
    $html .= '<th scope="col"><label for="creator" class="form-label">Creator</label>';
    $html .= '<input type="text" class="form-control" id="creator" name="creator" form="recipe_filters" value="' . esc_html($filters["creator"]) . '"></th>';

    // Time: a field that opens the menu of Any Time & the 6 choices.
    $html .= '<th scope="col"><span class="form-label d-block mb-2">Time</span>' . time_filter_menu($filters["time"], "recipe_filters", "wide") . '</th>';

    // Serves: the typed number.
    $html .= '<th scope="col"><label for="serves" class="form-label">Serves</label>';
    $html .= '<input type="text" class="form-control" id="serves" name="serves" form="recipe_filters" value="' . esc_html($filters["serves"]) . '"></th>';

    // Diets: a button that opens a list of tick boxes. The list stays open while ticking (data-bs-auto-close="outside").
    $html .= '<th scope="col"><span class="form-label d-block mb-2">Diets</span>';
    $html .= '<div class="dropdown">';
    $html .= '<button type="button" class="btn btn-outline-secondary dropdown-toggle w-100 text-start" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">' . esc_html($dietTitle) . '</button>';
    $html .= '<div class="dropdown-menu p-3">' . recipe_list_diet_boxes($allDiets, $filters["diets"], "wide", "recipe_filters") . '</div>';
    $html .= '</div></th>';

    // Foods: a field that opens the menu of the foods to include & exclude.
    $html .= '<th scope="col"><span class="form-label d-block mb-2">Foods</span>' . foods_filter_menu($filters, $allFoods, "recipe_filters", "wide") . '</th>';

    $html .= '</tr></thead>';
    $html .= '<tbody>';

    return $html;
}

/* ========== The rows ========== */

// On the recipe page, builds the rows under the header & closes the table: returns the table rows for a wide screen & the boxes for a phone, or a grey box when there is no recipe.
// $recipes lists the recipes to show, each with "id", "title", "servings", "minutes", "image", "first_name", "last_name", "diets" (names), & "foods" (names).
function recipe_list_rows($root, $recipes, $pageUrl, $filters)
{
    $html = "";

    // Nothing to show: the grey box says why & offers the way on, in place of rows.
    if (count($recipes) === 0) {
        $html .= '</tbody></table></div>';
        $html .= '<div class="bg-body-tertiary border rounded p-4 text-center">';
        if (recipe_list_is_filtered($filters)) {
            $html .= '<p class="fw-semibold">No recipe matches these filters.</p>';
            $html .= '<a href="' . esc_html($pageUrl) . '" class="btn btn-outline-secondary">Show Every Recipe</a>';
        } else {
            $html .= '<p class="fw-semibold mb-0">No recipes yet. Add the first with <a href="' . esc_html($root) . 'php/recipe_form.php">+ Add Recipe</a>.</p>';
        }
        $html .= '</div>';
        return $html;
    }

    // One table row for each recipe, for a wide screen.
    foreach ($recipes as $recipe) {
        $link = $root . "php/details.php?id=" . urlencode($recipe["id"]);   // The address of the recipe page.

        $html .= '<tr>';
        $html .= '<td><img src="' . esc_html(recipe_list_image($root, $recipe)) . '" class="rounded" width="64" alt="' . esc_html($recipe["title"]) . '"></td>';
        $html .= '<td class="fw-semibold"><a href="' . esc_html($link) . '">' . esc_html($recipe["title"]) . '</a></td>';
        $html .= '<td class="text-nowrap">' . esc_html(recipe_list_creator($recipe)) . '</td>';
        $html .= '<td class="text-nowrap">' . esc_html($recipe["minutes"]) . ' min</td>';
        $html .= '<td>' . esc_html($recipe["servings"]) . '</td>';
        $html .= '<td class="text-nowrap">' . recipe_list_chips($recipe["diets"], LIST_DIETS_SHOWN) . '</td>';
        $html .= '<td class="text-nowrap">' . recipe_list_chips($recipe["foods"], LIST_FOODS_SHOWN) . '</td>';
        $html .= '</tr>';
    }
    $html .= '</tbody></table></div>';

    // One box for each recipe, for a phone (d-lg-none): the labels "Creator:", "Diets:", & "Foods:" name each line.
    $html .= '<div class="d-lg-none">';
    foreach ($recipes as $recipe) {
        $link = $root . "php/details.php?id=" . urlencode($recipe["id"]);

        $html .= '<div class="border rounded p-3 mb-3 d-flex gap-3">';
        $html .= '<img src="' . esc_html(recipe_list_image($root, $recipe)) . '" class="rounded align-self-start" width="64" alt="' . esc_html($recipe["title"]) . '">';
        $html .= '<div>';
        $html .= '<a class="fw-semibold" href="' . esc_html($link) . '">' . esc_html($recipe["title"]) . '</a>';
        $html .= '<p class="mb-1">Creator: ' . esc_html(recipe_list_creator($recipe)) . '</p>';
        $html .= '<p class="mb-1">' . esc_html($recipe["minutes"]) . ' min &middot; Serves ' . esc_html($recipe["servings"]) . '</p>';
        $html .= '<p class="mb-1"><strong>Diets:</strong> ' . recipe_list_chips($recipe["diets"], LIST_DIETS_SHOWN) . '</p>';
        $html .= '<p class="mb-0"><strong>Foods:</strong> ' . recipe_list_chips($recipe["foods"], LIST_FOODS_SHOWN) . '</p>';
        $html .= '</div>';
        $html .= '</div>';
    }
    $html .= '</div>';

    return $html;
}
