<?php
/* ========== Recipe page: one recipe with its picture, facts, diets, ingredients, & steps ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";          // The header & footer of every page.
require_once "../includes/recipe_read.php";     // Reads the recipe, its ingredients, steps, & diets.
require_once "../includes/recipe_checks.php";   // Checks the recipe id sent in the address.
require_once "../includes/diet_labels.php";     // Builds the diet labels with their "+ N" button & loads the labels popup.
require_once "../includes/add_to_planner.php";  // Builds the Add To Planner form.

$connect = connect_database();
$account = check_access($connect, "../", "user");   // Sends a Visitor to Log In: returns the logged-in account's id, name, & role.

$id = read_recipe_id($_GET["id"] ?? "");   // The recipe id from the address, or null when it is not a whole number the database can hold.
$recipe = read_recipe($connect, $id);      // The recipe with its creator's name, or null for a wrong or deleted id.

// A wrong or deleted recipe address: the note with a way back to Search Recipes, sent as "Not Found" (404), & nothing else runs.
if ($recipe === null) {
    http_response_code(404);
    show_header("../", "Recipe Not Found", "recipes", true, $account["is_admin"], $account["first_name"]);
    ?>
    <div class="bg-body-tertiary border rounded p-4 text-center">
        <p class="fw-semibold fs-5">This recipe doesn't exist.</p>
        <a href="recipes.php" class="fw-semibold text-decoration-none">&larr; Search Recipes</a>
    </div>
    <?php
    show_footer();
    exit;
}

$ingredients = read_ingredients($connect, $recipe["id"]);   // The ingredient rows, in the order they were saved.
$steps = read_steps($connect, $recipe["id"]);               // The steps, with 1 first.
$dietNames = read_recipe_diets($connect, $recipe["id"]);    // The names of the diets the recipe fits, A to Z.

// The cooking time as an estimate (US13 AC2), like "About 45 minutes.", with "minute" for 1.
$minutes = (int) $recipe["minutes"];
$minutesText = "About " . $minutes . ($minutes === 1 ? " minute." : " minutes.");

// The uploaded picture, or the default picture for a recipe without one.
if ($recipe["image"] === null || $recipe["image"] === "") {
    $imageSrc = "../images/recipe_default.svg";
} else {
    $imageSrc = "../images/recipes/" . $recipe["image"];
}

// The creator as "By", the first name, & the last initial, like "By Aylin K.": "Creator removed" once the account is deleted.
if ($recipe["first_name"] === null) {
    $creator = "Creator removed";
} else {
    $creator = "By " . $recipe["first_name"] . " " . mb_substr($recipe["last_name"], 0, 1) . ".";
}

show_header("../", $recipe["title"], "recipes", true, $account["is_admin"], $account["first_name"]);
?>

<!-- The way back, with the page's name on the same line. -->
<div class="d-flex justify-content-between align-items-center page-first-line">
    <a href="recipes.php" class="fw-semibold text-decoration-none">&larr; Search Recipes</a>
    <span class="fw-semibold">Recipe</span>
</div>

<!-- The facts beside the picture on a wide screen, above the picture on a phone. -->
<div class="row g-4 mb-5">
    <div class="col-lg-6">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <h1 class="mb-1"><?= esc_html($recipe["title"]) ?></h1>
            <?php if (can_change_recipe($account, $recipe)): ?>   <!-- The recipe's creator & admins get the pencil, which opens Edit Recipe. -->
                <a href="recipe_form.php?id=<?= esc_html($recipe["id"]) ?>" class="btn btn-outline-secondary touch-target flex-shrink-0" title="Edit Recipe" aria-label="Edit the recipe <?= esc_html($recipe["title"]) ?>">&#9998;</a>
            <?php else: ?>   <!-- Everyone else gets an empty place of the pencil's size, so the title line looks the same. -->
                <span class="btn btn-outline-secondary touch-target flex-shrink-0 invisible" aria-hidden="true">&#9998;</span>
            <?php endif; ?>
        </div>
        <p id="creator" class="text-body-secondary"><?= esc_html($creator) ?></p>

        <!-- The servings & the cooking time, side by side. -->
        <div class="d-flex justify-content-between gap-3 mb-3">
            <div id="serves" class="fs-5 fw-bold">Serves <?= esc_html($recipe["servings"]) ?></div>
            <div id="minutes" class="fs-5 fw-bold"><?= esc_html($minutesText) ?></div>
        </div>

        <!-- The diets every ingredient fits, the first ones & a "+ N" button for the rest: no line when the recipe fits no diet or has no ingredients. -->
        <?php if (count($dietNames) > 0): ?>
            <?= diet_labels($dietNames, $recipe["title"]) ?>
            <p class="small text-body-secondary">Worked out from the foods of the ingredients. Information, not medical advice.</p>
        <?php endif; ?>
    </div>
    <div class="col-lg-6">
        <!-- The picture is cut to 4:3 like the cards, so a tall photo never pushes the ingredients far down on a phone. -->
        <div class="ratio ratio-4x3">
            <img id="recipe-image" src="<?= esc_html($imageSrc) ?>" class="object-fit-cover rounded" alt="<?= esc_html($recipe["title"]) ?>">
        </div>
    </div>
</div>

<!-- The steps beside the ingredients on a wide screen, the ingredients above the steps on a phone. -->
<div class="row g-4">
    <div class="col-lg-7 order-2 order-lg-1">
        <h2 class="h4">Instructions</h2>
        <?php if (count($steps) === 0): ?>
            <p>No instructions yet.</p>
        <?php else: ?>
            <ol id="steps" class="list-unstyled">
                <?php foreach ($steps as $position => $step): ?>
                    <li class="d-flex gap-3 mb-3">
                        <span class="badge rounded-pill bg-secondary-subtle text-body flex-shrink-0 align-self-start" data-step-number><?= esc_html($position + 1) ?></span>
                        <span data-step-text><?= esc_html($step["description"]) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>
    <div class="col-lg-5 order-1 order-lg-2">
        <h2 class="h4">Ingredients</h2>
        <p class="small text-body-secondary">Serves <?= esc_html($recipe["servings"]) ?></p>
        <?php if (count($ingredients) === 0): ?>
            <p>No ingredients yet.</p>
        <?php else: ?>
            <table id="ingredients" class="table">
                <?php foreach ($ingredients as $ingredient): ?>
                    <?php
                    // The food, then its state after a comma when one was saved, like "Chickpea, cooked".
                    $foodText = $ingredient["food"];
                    if ($ingredient["state"] !== null && $ingredient["state"] !== "") {
                        $foodText .= ", " . $ingredient["state"];
                    }
                    ?>
                    <tr>
                        <td class="fw-semibold text-nowrap"><?= esc_html($ingredient["quantity"]) ?> <?= esc_html($ingredient["unit"]) ?></td>
                        <td><?= esc_html($foodText) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>

<section id="add-to-planner" class="mt-5">
    <?php // Date, meal time, & servings on the next free slot: only logged-in users reach this page. ?>
    <?= add_to_planner_form($connect, $recipe, $account) ?>
</section>

<?= label_popup("../") ?>   <!-- The popup that the "+ N" button opens. -->
<?php
show_footer();
