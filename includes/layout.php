<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes the page title and the message safe to print.

/* ========== Top of every page ========== */

// On every page load, prints the head, the Navbar, and the message after an action: Visitors get Log In and Sign Up, Users the user links, Admins also Admin Panel.
function show_header($root, $pageTitle, $activePage, $isLoggedIn, $isAdmin)
{
    // The Navbar links of a logged-in user, in their order on the page: key => [label, file in php/].
    $navLinks = [
        "recipes" => ["Recipes", "recipes.php"],
        "planner" => ["Planner", "planner.php"],
        "recipe_form" => ["+ New Recipe", "recipe_form.php"],
    ];

    // Adds Admin Panel after "+ New Recipe" for an Admin only.
    if ($isLoggedIn && $isAdmin) {
        $navLinks["dashboard"] = ["Admin Panel", "dashboard.php"];
    }

    $navLinks["profile"] = ["Profile", "profile.php"];   // Profile comes last before Log Out.
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc_html($pageTitle) ?> | Meal Planner</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">   <!-- Loads the site's font, Nunito, in its 3 weights. -->
    <link href="<?= $root ?>css/style.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<header>
    <!-- The Navbar: green with white links, the links in one row on a wide screen, and behind the menu button on a phone. -->
    <nav class="navbar navbar-expand-lg site-header" data-bs-theme="dark" aria-label="Main menu">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?= $root ?>index.php">Meal Planner</a>

            <!-- The menu button shows on a phone only, and opens or closes the links below. -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainMenu" aria-controls="mainMenu" aria-expanded="false" aria-label="Menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainMenu">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                    <?php if ($isLoggedIn): ?>
                        <?php foreach ($navLinks as $key => $link): ?>
                            <?php
                            $linkClass = $key === "recipe_form" ? "btn btn-outline-light" : "nav-link";  // "+ New Recipe" looks like a button, the other links like text.
                            $isOpenPage = $key === $activePage;                                          // True for the link of the page that is open.
                            ?>
                            <li class="nav-item">
                                <a class="<?= $linkClass ?><?= $isOpenPage ? " active" : "" ?>" href="<?= $root ?>php/<?= $link[1] ?>"<?= $isOpenPage ? ' aria-current="page"' : "" ?>><?= $link[0] ?></a>
                            </li>
                        <?php endforeach; ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $root ?>php/logout.php">Log Out</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $activePage === "login" ? " active" : "" ?>" href="<?= $root ?>php/login.php">Log In</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-outline-light<?= $activePage === "register" ? " active" : "" ?>" href="<?= $root ?>php/register.php">Sign Up</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>

<main class="container flex-grow-1 py-4">
    <?php
    show_message();
}

// On every page load, prints the message a page saved after its action, once: green for a success, red for anything else.
function show_message()
{
    $message = $_SESSION["message"] ?? null;   // The saved message, or null when there is none.
    unset($_SESSION["message"]);               // Removes the message, so the next page load doesn't show it again.

    if (!is_array($message) || !isset($message["text"])) {
        return;
    }

    $color = ($message["type"] ?? "") === "success" ? "success" : "danger";   // Bootstrap's alert color for the message type.
    ?>
    <div class="alert alert-<?= $color ?>" role="alert"><?= esc_html($message["text"]) ?></div>
    <?php
}

/* ========== Bottom of every page ========== */

// On every page load, prints the footer and loads Bootstrap's script, which opens the phone menu.
function show_footer()
{
    ?>
</main>

<footer class="border-top py-3 mt-auto">
    <div class="container small text-body-secondary">Meal Planner &middot; EBE2608 &middot; Image credits &amp; licenses</div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
    <?php
}
