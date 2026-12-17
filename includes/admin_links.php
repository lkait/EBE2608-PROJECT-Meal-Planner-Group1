<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes every link name safe to print.

// On call with a count & its 2 words, writes the count with its word: "1 Unit", "9 Units".
function count_text($count, $singular, $plural)
{
    return $count . " " . ($count === 1 ? $singular : $plural);
}

// On every admin page, builds the summary boxes in 3 groups & the "+ Add" box: returns the boxes, each opening its view, with the open view's box marked.
// $counts comes from read_admin_counts(). $openView is the key of the open view. $addPopupId names the popup the "+ Add" box opens, or "" for none. $addLink is the address it opens instead (Foods, Diets, Units), or "" for none. With neither, the box is empty.
// Phone: Users alone, then 2 boxes, then 3 boxes, then "+ Add" alone. Wide screen: one row, with a wider gap before each group & the "+ Add" box.
function admin_boxes($counts, $openView, $addPopupId, $addLink = "")
{
    $counts = array_map("intval", $counts);   // Every count as a whole number, so nothing else can reach the page through it.

    // Each box: key => [title, main count, small line, page it opens, phone width (12 alone, 6 = 2 in a row, 4 = 3 in a row), true for the first box of a group].
    $boxes = [
        "users" => ["Users", count_text($counts["users"], "User", "Users"), count_text($counts["admins"], "Admin", "Admins") . ", " . $counts["blocked"] . " Blocked", "dashboard.php", 12, false],
        "recipes" => ["Recipes", count_text($counts["recipes"], "Recipe", "Recipes"), $counts["new_recipes"] . " New This Week", "admin_recipes.php", 6, true],
        "meal_plans" => ["Meal Plans", count_text($counts["week_meals"], "Meal", "Meals"), "This Week, By " . count_text($counts["week_planners"], "User", "Users"), "meal_plans.php", 6, false],
        "foods" => ["Foods", count_text($counts["foods"], "Food", "Foods"), "In " . count_text($counts["categories"], "Category", "Categories"), "foods.php", 4, true],
        "diets" => ["Diets", count_text($counts["diets"], "Diet", "Diets"), "Exclude " . count_text($counts["excluded_foods"], "Food", "Foods"), "diets.php", 4, false],
        "units" => ["Units", count_text($counts["units"], "Unit", "Units"), $counts["used_units"] . " In Use", "units.php", 4, false],
    ];

    // The text of the green box for each view: "+ Add ..." where the view adds something, & "Today" on Meal Plans, which resets the list to today.
    $addTexts = ["users" => "+ Add User", "recipes" => "+ Add Recipe", "meal_plans" => "Today", "foods" => "+ Add Food", "diets" => "+ Add Diet", "units" => "+ Add Unit"];

    $html = '<div class="row g-2 page-first-line">';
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

    // The green box: its text follows the open view.
    // With $addLink, like "foods.php?add=1", the box opens that address; otherwise, with $addPopupId, it opens that popup.
    $html .= '<div class="col-12 col-lg ms-lg-3">';
    if ($addLink !== "") {
        $html .= '<a class="btn btn-primary w-100 h-100 fw-bold d-flex align-items-center justify-content-center" href="' . esc_html($addLink) . '">' . esc_html($addTexts[$openView]) . '</a>';
    } elseif ($addPopupId !== "") {
        $html .= '<button type="button" class="btn btn-primary w-100 h-100 fw-bold" data-bs-toggle="modal" data-bs-target="#' . esc_html($addPopupId) . '">' . esc_html($addTexts[$openView]) . '</button>';
    }
    $html .= '</div>';
    $html .= '</div>';

    return $html;
}
