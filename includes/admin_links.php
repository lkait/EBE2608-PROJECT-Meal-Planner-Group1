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

    ?>
    <!-- The link row (Users is the first box below, so it has no link here): wraps onto a 2nd line on a narrow screen. -->
    <nav class="nav nav-underline flex-wrap gap-1 mb-3" aria-label="Admin pages">
    <?php foreach ($links as $key => $link): ?>
        <?php $isOpenPage = $key === $current; ?>   <!-- True for the link of the page that is open. -->
        <a class="nav-link<?= $isOpenPage ? " active" : "" ?>" href="<?= esc_html($link[1]) ?>"<?= $isOpenPage ? ' aria-current="page"' : "" ?>><?= esc_html($link[0]) ?></a>
    <?php endforeach; ?>
    </nav>
    <?php
}
