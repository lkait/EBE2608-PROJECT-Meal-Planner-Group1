<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every link name safe to print.

// On every admin page, prints the row of admin links: the open page's link is bold with a bar below it (the site's own look) and marked as the current page, the other links are plain.
// $current is the key of the open page: admin, recipes, meal_plans, foods, diets, or units.
function show_admin_links($current)
{
    // The admin pages in their order on the row: key => [name on the link, file in php/].
    $links = [
        "admin" => ["Admin Panel", "dashboard.php"],
        "recipes" => ["Recipes", "admin_recipes.php"],
        "meal_plans" => ["Meal Plans", "meal_plans.php"],
        "foods" => ["Foods", "foods.php"],
        "diets" => ["Diets", "diets.php"],
        "units" => ["Units", "units.php"],
    ];

    // Hides the Recipes link until its page exists, so no link leads to a missing page.
    if (!file_exists(__DIR__ . "/../php/admin_recipes.php")) {
        unset($links["recipes"]);
    }

    ?>
    <!-- The link row (Users is the first box below, so it has no link here): wraps onto a 2nd line on a narrow screen. -->
    <nav class="nav nav-underline flex-wrap gap-2 mb-3" aria-label="Admin pages">
    <?php foreach ($links as $key => $link): ?>
        <?php $isOpenPage = $key === $current; ?>   <!-- True for the link of the page that is open. -->
        <a class="nav-link<?= $isOpenPage ? " active" : "" ?>" href="<?= esc_html($link[1]) ?>"<?= $isOpenPage ? ' aria-current="page"' : "" ?>><?= esc_html($link[0]) ?></a>
    <?php endforeach; ?>
    </nav>
    <?php
}

// On call with a count & its 2 words, writes the count with its word: "1 Unit", "9 Units".
function count_text($count, $singular, $plural)
{
    return $count . " " . ($count === 1 ? $singular : $plural);
}

// On every admin page, builds the summary boxes in 3 groups & the "+ Add" box: returns the boxes, each opening its view, with the open view's box marked.
// $counts comes from read_admin_counts(). $openView is the key of the open view. $addPopupId names the popup the "+ Add" box opens, or "" for none. $addLink is the address it opens instead (Foods, Diets, Units), or "" for none. With neither, the box is empty (Meal Plans).
// Phone: Users alone, then 2 boxes, then 3 boxes, then "+ Add" alone. Wide screen: one row, with a wider gap before each group & the "+ Add" box.
function admin_boxes($counts, $openView, $addPopupId, $addLink = "")
{
    // Each box: key => [title, main count, small line, page it opens, phone width (12 alone, 6 = 2 in a row, 4 = 3 in a row), true for the first box of a group].
    $boxes = [
        "users" => ["Users", count_text($counts["users"], "User", "Users"), count_text($counts["admins"], "Admin", "Admins") . ", " . $counts["blocked"] . " Blocked", "dashboard.php", 12, false],
        "recipes" => ["Recipes", count_text($counts["recipes"], "Recipe", "Recipes"), $counts["new_recipes"] . " New This Week", "admin_recipes.php", 6, true],
        "meal_plans" => ["Meal Plans", count_text($counts["week_meals"], "Meal", "Meals"), "This Week, By " . count_text($counts["week_planners"], "User", "Users"), "meal_plans.php", 6, false],
        "foods" => ["Foods", count_text($counts["foods"], "Food", "Foods"), "In " . count_text($counts["categories"], "Category", "Categories"), "foods.php", 4, true],
        "diets" => ["Diets", count_text($counts["diets"], "Diet", "Diets"), "Exclude " . count_text($counts["excluded_foods"], "Food", "Foods"), "diets.php", 4, false],
        "units" => ["Units", count_text($counts["units"], "Unit", "Units"), $counts["used_units"] . " In Use", "units.php", 4, false],
    ];

    // The text of the "+ Add" box for each view: Meal Plans has none, so its box stays empty.
    $addTexts = ["users" => "+ Add User", "recipes" => "+ Add Recipe", "meal_plans" => "", "foods" => "+ Add Food", "diets" => "+ Add Diet", "units" => "+ Add Unit"];

    $html = '<div class="row g-2 mb-3">';
    foreach ($boxes as $key => $box) {
        $isOpenView = $key === $openView;                                                     // True for the box of the view that is open.
        $look = $isOpenView ? "border-2 border-dark bg-body-secondary" : "bg-body-tertiary";  // The open view's box gets a thick dark edge.
        $html .= '<div class="col-' . $box[4] . ' col-lg' . ($box[5] ? " ms-lg-3" : "") . '">';
        $pageExists = file_exists(__DIR__ . "/../php/" . $box[3]);                            // False for a page not built yet, like Admin Recipes.
        // A box opens its page as a link, or shows its counts with no link while the page doesn't exist yet.
        if ($pageExists) {
            $html .= '<a class="d-block h-100 border rounded p-2 text-body text-decoration-none ' . $look . '" href="' . esc_html($box[3]) . '"' . ($isOpenView ? ' aria-current="page"' : "") . '>';
        } else {
            $html .= '<div class="h-100 border rounded p-2 ' . $look . '">';
        }
        $html .= '<span class="d-block fw-bold">' . esc_html($box[0]) . '</span>';
        $html .= '<span class="d-block">' . esc_html($box[1]) . '</span>';
        $html .= '<span class="d-block small text-body-secondary text-nowrap summary-line">' . esc_html($box[2]) . '</span>';
        $html .= $pageExists ? '</a>' : '</div>';
        $html .= '</div>';
    }

    // The "+ Add" box: its text follows the open view, & it stays empty when the view has no Add.
    // With $addLink, like "foods.php?add=1", the box opens that address; otherwise, with $addPopupId, it opens that popup.
    $html .= '<div class="col-12 col-lg ms-lg-3">';
    if ($addTexts[$openView] !== "" && $addLink !== "") {
        $html .= '<a class="btn btn-primary w-100 h-100 fw-bold d-flex align-items-center justify-content-center" href="' . esc_html($addLink) . '">' . esc_html($addTexts[$openView]) . '</a>';
    } elseif ($addTexts[$openView] !== "" && $addPopupId !== "") {
        $html .= '<button type="button" class="btn btn-primary w-100 h-100 fw-bold" data-bs-toggle="modal" data-bs-target="#' . esc_html($addPopupId) . '">' . esc_html($addTexts[$openView]) . '</button>';
    }
    $html .= '</div>';
    $html .= '</div>';

    return $html;
}
