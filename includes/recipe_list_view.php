<?php
require_once __DIR__ . "/escape.php";           // Loads esc_html(), which makes every printed value safe.
require_once __DIR__ . "/recipe_filters.php";   // Builds the Time & Foods filters.
require_once __DIR__ . "/table.php";            // Builds Apply & Clear, the same on every table.
require_once __DIR__ . "/popup.php";            // Builds the popup that a "+ N" label opens.
require_once __DIR__ . "/name_menu.php";        // Builds the Recipe Name & Creator fields with their menus of names.

/* ========== Settings ========== */

// The classes of each table length a page can ask for: "tall" is the standard length, & the Styleguide holds the sizes.
const LIST_HEIGHT_CLASSES = ["tall" => "", "short" => " table-short", "fill" => " table-fill"];

/* ========== Small parts ========== */

// On every row & box, builds the chips of one list: returns the first $shown names as chips, then the "+ N" button (label_more_button) for the others, or an empty text for no names, & the caller puts them in a "chip-list" that keeps them on 1 line.
function recipe_list_chips($names, $shown, $group, $subject)
{
    $html = "";
    foreach (array_slice($names, 0, $shown) as $name) {
        $html .= '<span class="diet-chip" title="' . esc_html($name) . '">' . esc_html($name) . '</span>';   // The title shows the whole name when the chip is cut.
    }

    // The count of the names not shown, like "+ 5".
    if (count($names) > $shown) {
        $html .= label_more_button(count($names) - $shown, $names, $group, $subject);
    }

    return $html;
}

// On every recipe title link of a table, builds the tooltip: returns the whole title, with "Opens in a new tab" on a second line where the link opens a new tab, safe to print in a title attribute.
function recipe_title_tip($title, $opensNewTab)
{
    return esc_html($opensNewTab ? $title . "\n" . "Opens in a new tab" : $title);
}

// On every row & box, returns the creator as text: first name & last initial like "Aylin K.", or "Creator removed" once the account is deleted.
function recipe_list_creator($recipe)
{
    if ($recipe["first_name"] === null) {
        return "Creator removed";
    }
    return $recipe["first_name"] . " " . mb_substr($recipe["last_name"] ?? "", 0, 1) . ".";
}

// On every row & box, builds the creator as HTML: returns the short name of recipe_list_creator(), or with $full true the full name like "Aylin Kaya" & "Creator removed" in grey italics once the account is deleted.
function recipe_list_creator_html($recipe, $full = false)
{
    if (!$full) {
        return esc_html(recipe_list_creator($recipe));
    }
    if ($recipe["first_name"] === null) {
        return '<em class="text-body-secondary">Creator removed</em>';
    }
    return esc_html($recipe["first_name"] . " " . ($recipe["last_name"] ?? ""));
}

// On every row & box of an admin's list, builds the bin: returns a button that opens the recipe's own delete popup, the one with the id "deleteRecipe" & the recipe's id.
function recipe_list_bin($root, $recipe)
{
    $html = '<button type="button" class="btn btn-outline-danger" title="Delete Recipe" aria-label="Delete ' . esc_html($recipe["title"]) . '" data-bs-toggle="modal" data-bs-target="#deleteRecipe' . esc_html($recipe["id"]) . '">';
    $html .= '<img src="' . $root . 'images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="' . $root . 'images/site/bin_white.svg" class="bin-icon bin-white" alt="">';
    return $html . '</button>';
}

// On every row & box, returns the address of the picture: the uploaded file, or the default picture when the recipe has none or its file is missing.
function recipe_list_image($root, $recipe)
{
    $image = $recipe["image"] ?? null;   // The file name of the uploaded picture, or null when there is none.
    $isMissing = $image === null || $image === "" || basename($image) !== $image   // A name with a folder in it is not a picture of the list.
        || !is_file(__DIR__ . "/../images/recipes/" . $image);                       // The file was deleted or never uploaded, so the browser would show a broken picture.
    if ($isMissing) {
        return $root . "images/recipes/default.jpg";
    }
    return $root . "images/recipes/" . rawurlencode($image);   // The file name is made safe for an address, so a space or a "?" in it can't break the picture.
}
// On the filter header, builds the Any Diet & Every Diet switch & one tick box for each diet: returns them as HTML in a box the script reads, the ticked diets checked, the boxes in a list that scrolls under the fixed switch.
// $idPrefix keeps the ids different when the boxes are printed twice (wide screen & phone). $formId is the form the boxes belong to, or "" when they sit inside it.
function recipe_list_diet_boxes($allDiets, $tickedIds, $idPrefix, $formId, $mode)
{
    $formAttribute = $formId !== "" ? ' form="' . esc_html($formId) . '"' : "";   // Links a box to a form it does not sit inside.
    $html = '<div data-diets-menu>' . diets_filter_mode_buttons($mode, $formId, $idPrefix) . '<div class="diets-list">';   // The box holds the switch, then the list of tick boxes.
    foreach ($allDiets as $diet) {
        $isTicked = in_array((string) $diet["id"], array_map("strval", $tickedIds), true);   // True when this diet's id is in the address.
        $boxId = $idPrefix . "_diet_" . $diet["id"];
        $html .= '<div class="form-check">';
        $html .= '<input class="form-check-input" type="checkbox" name="diet[]" id="' . esc_html($boxId) . '" value="' . esc_html($diet["id"]) . '"' . $formAttribute . ($isTicked ? " checked" : "") . '>';
        $html .= '<label class="form-check-label" for="' . esc_html($boxId) . '">' . esc_html($diet["name"]) . '</label>';
        $html .= '</div>';
    }
    return $html . '</div></div>';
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

// On the recipe page, builds everything above the rows: the phone's search & Filters button, the title line, & the table's header with each filter under its title.
function recipe_list_header(
    $pageUrl,           // The page itself, like "recipes.php": the filters are sent to it (GET), & Clear opens it with no filters.
    $filters,           // The values in the address: "search", "creator", "serves" (texts), "diets" (ids), & the Time & Foods filters read by read_time_and_food_filters().
    $allDiets,          // Every diet as ["id" => .., "name" => ..].
    $allFoods,          // Every food as ["id" => .., "name" => ..].
    $count,             // The number of recipes shown, or a text like "19 of 58".
    $hint,              // The words in the middle of the title line.
    $keepFields = [],   // Address values the filters keep, like ["id" => 3] on another person's Profile: each is sent again as a hidden field.
    $height = "tall",   // The table's length, set by each page from its own need: "tall" (32 rem of rows), "short" (about 4 rows), or "fill" (rows down to the footer on a wide, tall window).
    $options = []       // For a page that holds the list in its own form: "form" (that form's id: the filters belong to it, no form & no phone top here, Apply & Clear send it as do=apply & do=clear), "add" (a last column of "+ Add" buttons), & "title" (the words at the left of the title line), & "views" (the HTML of the Cards & List buttons: at the left of the title line with the count after them, & on the phone's count line), & "bin" (a last column of bins, each opening the recipe's delete popup: Admin Recipes), & "names" (always given: the titles & creators read by read_filter_names(), which fill the menus of the Recipe Name & Creator fields).
)
{
    $formId = $options["form"] ?? "recipe_filters";   // The form the filters belong to: the header's own, or the page's.
    $hasOwnForm = !isset($options["form"]);           // True when the header writes the filter form itself.

    // The hidden fields that send the kept values again with the filters.
    $keepHtml = "";
    foreach ($keepFields as $keepName => $keepValue) {
        $keepHtml .= '<input type="hidden" name="' . esc_html($keepName) . '" value="' . esc_html($keepValue) . '">';
    }

    $action = esc_html($pageUrl);                                                              // The page the filters are sent to, safe to print.
    $countText = "Total: " . $count . ($count === 1 ? " recipe." : " recipes.");               // Like "Total: 58 recipes.".
    $dietCount = count($filters["diets"]);                                                     // How many diets are ticked.
    $dietTitle = diets_filter_label($dietCount, $filters["diet_mode"]);                        // The Diets button names how many are ticked, with the mode from 2 on.

    /* ---------- Phone: one search box & a Filters button ---------- */

    // The phone top is its own small form, shown below 992 px only (d-lg-none).
    $html = '<form method="get" action="' . $action . '" id="recipe_filters_phone" class="d-lg-none page-first-line">';
    $html .= $keepHtml;   // The kept values, like the Profile's id.
    $html .= '<div class="d-flex gap-2 mb-2">';
    $html .= '<input type="search" name="search" class="form-control" aria-label="Recipe Name" placeholder="Search Recipe Names" value="' . esc_html($filters["search"]) . '">';
    $html .= phone_filters_button("phone_filters");   // The shared Filters button, never narrower than its word.
    $html .= '</div>';
    $html .= '<p class="form-text mt-0 mb-2">' . esc_html($hint) . '</p>';   // The hint right under the search box.

    // The other filters open on their own full screen (the shared phone Filters), with Apply & Clear at the bottom.
    $backNames = ["recipes.php" => "Search Recipes", "admin_recipes.php" => "Admin Recipes", "profile.php" => "Profile"];   // The words after the arrow at the top of the phone's Filters, by page.
    $backName = $backNames[explode("?", basename($pageUrl))[0]] ?? "Back";                                                  // The page's name without its address values, like "Profile", else "Back".
    $html .= phone_filters_start("phone_filters", $backName);
    $html .= '<div class="mb-2"><label for="phone_creator" class="form-label">Creator</label>';
    $html .= '<input type="text" class="form-control" id="phone_creator" name="creator" value="' . esc_html($filters["creator"]) . '"></div>';
    $html .= '<div class="mb-2"><label for="phone_serves" class="form-label">Serves</label>';
    $html .= '<input type="text" class="form-control" id="phone_serves" name="serves" value="' . esc_html($filters["serves"]) . '"></div>';
    $html .= '<p class="form-label mb-1">Diets</p>';
    $html .= recipe_list_diet_boxes($allDiets, $filters["diets"], "phone", "", $filters["diet_mode"]);
    $html .= '<div class="mb-2 mt-2"><label for="phone_time" class="form-label">Time</label>' . time_filter_phone($filters["time"]) . '</div>';
    $html .= '<p class="form-label mb-1">Foods</p>' . foods_filter_menu($filters, $allFoods, "", "phone");
    $html .= phone_filters_end(table_filter_buttons("recipe_filters_phone", $pageUrl));
    // The count at the right end of its line, with the Cards & List buttons at the left where the page has them.
    if (isset($options["views"])) {
        $html .= '<div class="d-flex justify-content-between align-items-center gap-2 mt-2">' . $options["views"] . '<p class="mb-0">' . esc_html($countText) . '</p></div>';
    } else {
        $html .= '<p class="mt-2 mb-0 text-end">' . esc_html($countText) . '</p>';
    }
    $html .= '</form>';

    // A page that holds the list in its own form has no phone top here: its phone shows its own list.
    if (!$hasOwnForm) {
        $html = "";
    }

    /* ---------- Wide screen: the line above the filters ---------- */

    // The box that holds the whole list section on a wide screen (title line, filters, & rows): shaded, so it is set apart from the page's other sections. The rows function closes it.
    $html .= '<div class="list-box d-none d-lg-flex flex-column" id="recipe_list">';

    // The title line, shown from 992 px up: the title at the left (empty where the page has none), the hint in the center, & the count at the right.
    $titleHtml = isset($options["title"]) ? '<h2 class="h5 mb-0">' . esc_html($options["title"]) . '</h2>' : "";
    $leftStart = '<div>';                            // The left part of the title line.
    $countRight = esc_html($countText);              // The count at the right end.

    // With the Cards & List buttons, the left part holds them & the count stays at the right end.
    if (isset($options["views"])) {
        $leftStart = '<div class="d-flex align-items-center gap-3">';
        $titleHtml = $options["views"];
    }
    $html .= '<div class="d-none d-lg-grid title-line page-first-line">';
    $html .= $leftStart . $titleHtml . '</div>';
    $html .= '<span class="small text-body-secondary text-center">' . esc_html($hint) . '</span>';
    $html .= '<span class="text-end title-count">' . $countRight . '</span>';
    $html .= '</div>';

    // Apply & Clear, written by the one function that every table uses. Inside the page's form they send that form (Apply reloads the page with the filters, Clear with none, everything else in the form is kept).
    $buttons = table_filter_buttons($formId, $pageUrl, !$hasOwnForm);

    // An empty form that the header's fields point to with form="recipe_filters", so the rows can hold their own forms later (no form inside a form).
    if ($hasOwnForm) {
        $html .= '<form id="recipe_filters" method="get" action="' . $action . '">' . $keepHtml . '</form>';
    }

    /* ---------- Wide screen: the table's header ---------- */

    // The table opens here & the rows function closes it. Each th holds the column's title above its filter, so both stay in one column.
    $html .= '<div class="d-none d-lg-block table-scroll' . LIST_HEIGHT_CLASSES[$height] . '">';   // The rows scroll under the fixed header, with the wide scroll bar of every list.
    $html .= '<table class="table align-middle recipe-table">';
    $html .= '<colgroup><col class="col-picture"><col><col class="col-creator"><col class="col-time"><col class="col-serves"><col class="col-diets"><col class="col-foods"><col class="col-add"></colgroup>';   // Fixed widths, so each filter keeps the width of its column whatever the rows hold. Recipe Name takes the rest.
    $html .= '<thead class="align-top"><tr>';

    // Recipe Name: Clear at the left, then the typed word with its title above it, like every other filter. Its filter starts over the picture column too, so no space is wasted at the left of the header. This column takes the spare width.
    $html .= '<th scope="col" colspan="2"><div class="filter-start">' . $buttons["clear"];
    $html .= '<div class="flex-grow-1"><label for="search" class="form-label">Recipe Name</label>';
    $html .= name_menu_field("search", "Recipe Name", $filters["search"], $formId, $options["names"]["titles"]) . '</div></div></th>';

    // Creator: the typed word.
    $html .= '<th scope="col"><label for="creator" class="form-label">Creator</label>';
    $html .= name_menu_field("creator", "Creator", $filters["creator"], $formId, $options["names"]["creators"]) . '</th>';

    // Time: a field that opens the menu of Any Time & the 6 choices.
    $html .= '<th scope="col"><span class="form-label d-block mb-2">Time</span>' . time_filter_menu($filters["time"], $formId, "wide") . '</th>';

    // Serves: the typed number of up to 3 digits (the most a recipe can have), "Any" while empty.
    $html .= '<th scope="col"><label for="serves" class="form-label">Serves</label>';
    $html .= '<input type="text" class="form-control" id="serves" name="serves" form="' . esc_html($formId) . '" maxlength="3" placeholder="Any" value="' . esc_html($filters["serves"]) . '"></th>';

    // Diets: a field with its ▾ inside, like every dropdown, that opens a list of tick boxes. The list stays open while ticking (data-bs-auto-close="outside") & opens over the table (the fixed strategy).
    $html .= '<th scope="col"><span class="form-label d-block mb-2">Diets</span>';
    $html .= '<div class="dropdown">';
    $html .= '<button type="button" class="form-select text-start text-truncate" data-bs-toggle="dropdown" data-bs-auto-close="outside" data-bs-popper-config="{&quot;strategy&quot;:&quot;fixed&quot;}" aria-expanded="false" data-diets-label>' . esc_html($dietTitle) . '</button>';
    $html .= '<div class="dropdown-menu p-3 diets-menu">' . recipe_list_diet_boxes($allDiets, $filters["diets"], "wide", $formId, $filters["diet_mode"]) . '</div>';
    $html .= '</div></th>';

    // Foods: a field that opens the menu of the foods to include & exclude.
    $html .= '<th scope="col"><span class="form-label d-block mb-2">Foods</span>' . foods_filter_menu($filters, $allFoods, $formId, "wide") . '</th>';

    // The last column holds Apply at its right end, above each row's "+ Add" or bin. The invisible word keeps Apply level with the other filters.
    $lastTitle = ($options["bin"] ?? false) ? "Delete" : "Add";   // The invisible word of the last column: its rows' button.
    $html .= '<th scope="col" class="last-cell"><span class="form-label d-block mb-2 invisible">' . $lastTitle . '</span>' . $buttons["apply"] . '</th>';

    $html .= '</tr></thead>';
    $html .= '<tbody>';

    return $html;
}

/* ========== The rows ========== */

// On every list, closes what recipe_list_header() opened on a wide screen: returns the end of the rows, the table, its scrolling box, & the shaded box of the section.
function recipe_list_table_end()
{
    return '</tbody></table></div></div>';
}

// On the recipe page, builds the rows under the header & closes the table: returns the table rows for a wide screen & the boxes for a phone, or a grey box when there is no recipe.
// $recipes lists the recipes to show, each with "id", "title", "servings", "minutes", "image", "first_name", "last_name", "diets" (names), & "foods" (names).
// $showAddLink is false where the viewer can't add a recipe for the list's person, like an admin on another person's Profile: then the empty box has no "+ Add Recipe" link.
// $options is the same list as the header's: "form" (the list is inside the page's form: "Show Every Recipe" sends that form as do=clear, the titles open in a new tab so the page's unsaved changes stay, & only the wide screen's rows are written) & "add" (each row ends with "+ Add", which sends the form with add=<the recipe's id>).
// Admin Recipes adds "bin" (each row & phone box has a bin that opens the recipe's delete popup, & the creators show their full names).
// Search Recipes' Cards view adds "labels" (the HTML of the labels of the filters in use, put under the filters) & "cards" (the HTML of the cards, put in place of the rows & the phone's boxes).
function recipe_list_rows($root, $recipes, $pageUrl, $filters, $showAddLink = true, $options = [])
{
    $html = "";
    $hasOwnForm = !isset($options["form"]);   // True for every page that does not hold the list in its own form.
    $hasBin = $options["bin"] ?? false;       // True on Admin Recipes: a bin on each row & box, & the creators' full names.

    // Nothing to show: the grey box says why & offers the way on, in place of rows.
    if (count($recipes) === 0) {
        $html .= recipe_list_table_end() . ($options["labels"] ?? "");   // The labels of the filters in use, in the Cards view only.
        $html .= '<div class="bg-body-tertiary border rounded p-4 text-center">';
        if (recipe_list_is_filtered($filters)) {
            $html .= '<p class="fw-semibold">No recipe matches these filters.</p>';
            if ($hasOwnForm) {
                $html .= '<a href="' . esc_html($pageUrl) . '" class="btn btn-outline-secondary">Show Every Recipe</a>';
            } else {
                $html .= '<button type="submit" form="' . esc_html($options["form"]) . '" name="do" value="clear" class="btn btn-outline-secondary" data-keep-view="recipe_list">Show Every Recipe</button>';
            }
        } elseif (!$showAddLink) {
            $html .= '<p class="fw-semibold mb-0">No recipes yet.</p>';
        } else {
            $html .= '<p class="fw-semibold mb-0">No recipes yet. Add the first with <a class="d-inline-flex align-items-center touch-link" href="' . esc_html($root) . 'php/recipe_form.php">+ Add Recipe</a>.</p>';
        }
        $html .= '</div>';
        return $html;
    }

    // The Cards view: the labels & the cards in place of the rows & the boxes, on every screen.
    if (isset($options["cards"])) {
        return recipe_list_table_end() . ($options["labels"] ?? "") . $options["cards"] . label_popup($root);
    }

    // One table row for each recipe, for a wide screen.
    foreach ($recipes as $recipe) {
        $link = $root . "php/details.php?id=" . urlencode($recipe["id"]);   // The address of the recipe page.

        $html .= '<tr>';
        $html .= '<td>' . picture_button($recipe["title"], recipe_list_image($root, $recipe), "list-picture rounded", $link, !$hasOwnForm) . '</td>';   // A click on the picture opens the larger one, with the title & picture leading to the recipe page.
        $newTab = $hasOwnForm ? "" : ' target="_blank" rel="noopener"';   // Inside the page's form the title opens in a new tab, so the unsaved changes stay.
        $html .= '<td class="title-cell"><a class="fw-bold text-body text-decoration-none" href="' . esc_html($link) . '"' . $newTab . ' title="' . recipe_title_tip($recipe["title"], !$hasOwnForm) . '">' . esc_html($recipe["title"]) . '</a></td>';   // A title too long for its column is cut with "…", & the tooltip shows it whole.
        $creatorClass = $hasBin ? "text-break" : "text-nowrap";   // A full name may be long, so it wraps inside its column. A short name stays on 1 line.
        $html .= '<td class="' . $creatorClass . '">' . recipe_list_creator_html($recipe, $hasBin) . '</td>';
        $html .= '<td class="text-nowrap">' . esc_html($recipe["minutes"]) . ' min</td>';
        $html .= '<td>' . esc_html($recipe["servings"]) . '</td>';
        $html .= '<td>' . fit_chips($recipe["diets"], "Diets", $recipe["title"]) . '</td>';   // The chips that fit the cell, then "+ N".
        $foodsSpan = (($options["add"] ?? false) || $hasBin) ? "" : ' colspan="2"';   // With no column after Foods, the Foods cell runs to the table's end, under Apply.
        $html .= '<td' . $foodsSpan . '>' . fit_chips($recipe["foods"], "Foods", $recipe["title"]) . '</td>';
        if ($options["add"] ?? false) {
            $html .= '<td class="text-end add-cell"><button type="submit" name="add" value="' . esc_html($recipe["id"]) . '" class="btn btn-outline-secondary" data-keep-view="recipe_list">+ Add</button></td>';
        }
        if ($hasBin) {
            $html .= '<td class="text-end add-cell">' . recipe_list_bin($root, $recipe) . '</td>';
        }
        $html .= '</tr>';
    }
    $html .= recipe_list_table_end();

    // A page that holds the list in its own form shows its own list on a phone: no boxes here.
    if (!$hasOwnForm) {
        return $html;
    }

    // One box for each recipe, for a phone (d-lg-none): the labels "Creator:", "Diets:", & "Foods:" name each line.
    $html .= '<div class="d-lg-none">';
    foreach ($recipes as $recipe) {
        $link = $root . "php/details.php?id=" . urlencode($recipe["id"]);

        // The top of the box: the picture beside the name, the creator, & the time & servings. The Diets & Foods lines run under both, across the box.
        $html .= '<div class="border rounded p-3 mb-3">';
        $html .= '<div class="d-flex gap-3 mb-1">';
        $html .= picture_button($recipe["title"], recipe_list_image($root, $recipe), "list-picture rounded align-self-start flex-shrink-0", $link);   // A tap on the picture opens the larger one.
        $html .= $hasBin ? '<div class="flex-grow-1">' : '<div>';   // With the bin beside it, the text takes the spare width.
        $html .= '<a class="fw-bold text-body text-decoration-none d-inline-flex align-items-center touch-link text-break" href="' . esc_html($link) . '">' . esc_html($recipe["title"]) . '</a>';   // On a phone, the title link is as tall as the touch size.
        $html .= '<p class="mb-1 text-break">Creator: ' . recipe_list_creator_html($recipe, $hasBin) . '</p>';
        $html .= '<p class="mb-0">' . esc_html($recipe["minutes"]) . ' min &middot; Serves ' . esc_html($recipe["servings"]) . '</p>';
        $html .= '</div>';
        if ($hasBin) {
            $html .= '<div class="align-self-start">' . recipe_list_bin($root, $recipe) . '</div>';   // The bin at the top right of the box.
        }
        $html .= '</div>';
        $html .= '<div class="chip-line mb-1"><strong>Diets:</strong>' . fit_chips($recipe["diets"], "Diets", $recipe["title"]) . '</div>';   // The chips that fit the line, then "+ N".
        $html .= '<div class="chip-line"><strong>Foods:</strong>' . fit_chips($recipe["foods"], "Foods", $recipe["title"]) . '</div>';
        $html .= '</div>';
    }
    $html .= '</div>';

    return $html . label_popup($root) . picture_popup($root);   // The one popup that every "+ N" label of the page opens, & the one that shows a larger picture.
}
