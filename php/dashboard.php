<?php
/* ========== Admin Panel: the admin's start page, with the summary boxes in 3 groups & the admin link row ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";          // The header & footer of every page.
require_once "../includes/admin_links.php";     // Prints the admin link row.
require_once "../includes/admin_counts.php";    // Reads the counts for the summary boxes.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.

// Writes a count with its word: "1 Unit", "9 Units".
function count_text($count, $singular, $plural)
{
    return $count . " " . ($count === 1 ? $singular : $plural);
}

// All 6 counts for the boxes, read by the include.
$counts = read_admin_counts($connect);

$openView = "users";   // The view this page shows: the Admin Panel opens on Users.

// The 3 groups of boxes: each box has a key, a title, the count text, & the page it opens. Phone width per box: 12 = alone in its row, 6 = 2 in a row, 4 = 3 in a row.
$groups = [
    [
        "users" => ["Users", count_text($counts["users"], "User", "Users"), "dashboard.php", 12],
    ],
    [
        "recipes" => ["Recipes", count_text($counts["recipes"], "Recipe", "Recipes"), "admin_recipes.php", 6],
        "meal_plans" => ["Meal Plans", count_text($counts["meals"], "Meal", "Meals"), "meal_plans.php", 6],
    ],
    [
        "foods" => ["Foods", count_text($counts["foods"], "Food", "Foods"), "foods.php", 4],
        "diets" => ["Diets", count_text($counts["diets"], "Diet", "Diets"), "diets.php", 4],
        "units" => ["Units", count_text($counts["units"], "Unit", "Units"), "units.php", 4],
    ],
];

// The text of the "+ Add" box for each view: Meal Plans has none, so its box stays empty.
$addTexts = [
    "users" => "+ Add User",
    "recipes" => "+ Add Recipe",
    "meal_plans" => "",
    "foods" => "+ Add Food",
    "diets" => "+ Add Diet",
    "units" => "+ Add Unit",
];

show_header("../", "Admin Panel", "dashboard", true, $account["is_admin"]);

show_admin_links("admin");   // Prints the admin link row, with Admin Panel marked as the open page.
?>

<!-- The summary boxes: the 3 groups & the Add box sit side by side on a wide screen. On a phone each group is its own row of boxes. -->
<div class="row g-3 mb-4">
    <?php foreach ($groups as $boxes): ?>
        <div class="col-12 col-lg-auto">
            <div class="row g-2">
                <?php foreach ($boxes as $key => $box): ?>
                    <?php $isOpenView = $key === $openView; ?>   <!-- True for the box of the view that is open. -->
                    <div class="col-<?= esc_html($box[3]) ?> col-lg-auto">
                        <a class="d-block h-100 border rounded p-2 text-body text-decoration-none <?= $isOpenView ? "border-2 border-dark bg-body-secondary" : "bg-body-tertiary" ?>" href="<?= esc_html($box[2]) ?>">
                            <span class="d-block fw-bold"><?= esc_html($box[0]) ?></span>
                            <span class="d-block"><?= esc_html($box[1]) ?></span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- The Add box: its text follows the open view, & it stays empty when the view has no Add (Meal Plans). -->
    <div class="col-12 col-lg-auto">
        <?php if ($addTexts[$openView] !== ""): ?>
            <!-- The Add User popup comes with the Users list, so the button is switched off until then. The tooltip sits on the wrapper, because a switched-off button shows none. -->
            <div class="h-100" title="Coming soon: Add User opens with the Users list">
                <button type="button" class="btn btn-secondary w-100 h-100 fw-bold" disabled>
                    <?= esc_html($addTexts[$openView]) ?>
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- The Users list goes here: the filters row, then each user with Role, Blocked, & Delete. -->

<?php
show_footer();
