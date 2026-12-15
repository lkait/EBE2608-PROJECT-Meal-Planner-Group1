<?php
require_once __DIR__ . "/escape.php";   // Loads esc_html(), which makes the page title, the name, and the message safe to print.

/* ========== Top of every page ========== */

// On every page load, prints the head, the Navbar, and the message after an action: Visitors get Log In and Sign Up, Users the user links and the Welcome menu, Admins also Admin Panel.
// $firstName is the logged-in person's first name for "Welcome, Name", or "" for a Visitor.
// $messagePlace is true on a form or an admin list, which keeps an empty place for the message at the top, so nothing jumps when one shows.
function show_header($root, $pageTitle, $activePage, $isLoggedIn, $isAdmin, $firstName = "", $messagePlace = false)
{
    // The everyday links of a logged-in person, on the left in their order: key => [label, file in php/, true for a button look].
    $navLinks = [
        "recipes" => ["Search Recipes", "recipes.php", false],
        "planner" => ["Planner", "planner.php", false],
        "meal" => ["+ Add Meal", "meal.php", true],
        "recipe_form" => ["+ Add Recipe", "recipe_form.php", true],
    ];

    // The open page's name beside the phone's menu button: a Navbar link's label, Admin Panel, Log In, or Sign Up, else none.
    $phoneNames = ["dashboard" => "Admin Panel", "login" => "Log In", "register" => "Sign Up"];
    foreach ($navLinks as $key => $link) {
        $phoneNames[$key] = $link[0];
    }
    $phoneName = $phoneNames[$activePage] ?? "";

    $welcome = $firstName === "" ? "Welcome" : "Welcome, " . $firstName;   // The Welcome menu's label, with the first name only.
    $isAdminPage = $activePage === "dashboard";                            // True on every admin page, which marks Admin Panel.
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
    <link rel="icon" type="image/svg+xml" href="<?= $root ?>images/site/favicon.svg">   <!-- The site's icon in the browser tab. -->
</head>
<body class="d-flex flex-column min-vh-100">

<header>
    <!-- The Navbar: green with white links, the links in one row on a wide screen, and behind the menu button on a phone. -->
    <nav class="navbar navbar-expand-lg site-header" data-bs-theme="dark" aria-label="Main menu">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?= $root ?>index.php">Meal Planner</a>

            <!-- On a phone, the open page's name sits beside the menu button. -->
            <?php if ($phoneName !== ""): ?>
                <span class="navbar-text d-lg-none ms-auto me-3"><?= esc_html($phoneName) ?></span>
            <?php endif; ?>

            <!-- The menu button shows on a phone only, and opens or closes the links below. -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainMenu" aria-controls="mainMenu" aria-expanded="false" aria-label="Menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainMenu">
                <?php if ($isLoggedIn): ?>
                    <!-- The everyday links on the left: Search Recipes and Planner as text, the 2 "+ Add" links as buttons. -->
                    <ul class="navbar-nav me-auto ms-lg-4 align-items-lg-center gap-lg-2">
                        <?php foreach ($navLinks as $key => $link): ?>
                            <?php
                            $linkClass = $link[2] ? "btn btn-outline-light" : "nav-link";   // A "+ Add" link looks like a button, the other links like text.
                            $isOpenPage = $key === $activePage;                             // True for the link of the page that is open.
                            ?>
                            <li class="nav-item">
                                <a class="<?= $linkClass ?><?= $isOpenPage ? " active" : "" ?>" href="<?= $root ?>php/<?= esc_html($link[1]) ?>"<?= $isOpenPage ? ' aria-current="page"' : "" ?>><?= esc_html($link[0]) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <!-- Wide screen, on the right and set apart: Admin Panel as a rounded box for an Admin, a line, then the Welcome menu with Profile and Log Out. -->
                    <div class="d-none d-lg-flex align-items-center gap-3">
                        <?php if ($isAdmin): ?>
                            <a class="btn btn-outline-light rounded-pill<?= $isAdminPage ? " active" : "" ?>" href="<?= $root ?>php/dashboard.php"<?= $isAdminPage ? ' aria-current="page"' : "" ?>>Admin Panel</a>
                        <?php endif; ?>
                        <div class="vr text-white"></div>
                        <ul class="navbar-nav">
                            <li class="nav-item dropdown">
                                <button class="nav-link dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"><?= esc_html($welcome) ?></button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="<?= $root ?>php/profile.php">Profile</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><form method="post" action="<?= $root ?>php/logout.php"><button type="submit" class="dropdown-item">Log Out</button></form></li>
                                </ul>
                            </li>
                        </ul>
                    </div>

                    <!-- Phone, under the site's links: the Admin group for an Admin, then the Welcome group with Profile and Log Out, each under its own label. -->
                    <?php if ($isAdmin): ?>
                        <div class="d-lg-none border-top border-3 pt-2 mt-2">
                            <span class="navbar-text small fw-bold d-block">Admin</span>
                            <a class="btn btn-outline-light rounded-pill my-2<?= $isAdminPage ? " active" : "" ?>" href="<?= $root ?>php/dashboard.php"<?= $isAdminPage ? ' aria-current="page"' : "" ?>>Admin Panel</a>
                        </div>
                    <?php endif; ?>
                    <div class="d-lg-none border-top border-3 pt-2 mt-2">
                        <span class="navbar-text small fw-bold d-block"><?= esc_html($welcome) ?></span>
                        <ul class="navbar-nav">
                            <li class="nav-item"><a class="nav-link" href="<?= $root ?>php/profile.php">Profile</a></li>
                            <li class="nav-item"><form method="post" action="<?= $root ?>php/logout.php"><button type="submit" class="nav-link">Log Out</button></form></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <!-- A Visitor's links on the right: Log In as text, Sign Up as a button. -->
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                        <li class="nav-item">
                            <a class="nav-link<?= $activePage === "login" ? " active" : "" ?>" href="<?= $root ?>php/login.php"<?= $activePage === "login" ? ' aria-current="page"' : "" ?>>Log In</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-outline-light<?= $activePage === "register" ? " active" : "" ?>" href="<?= $root ?>php/register.php"<?= $activePage === "register" ? ' aria-current="page"' : "" ?>>Sign Up</a>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<main class="container flex-grow-1 page-main pb-4">
    <?php
    if ($messagePlace) {
        echo '<div class="message-place">';
        show_message(take_message());
        echo '</div>';
    } else {
        show_message(take_message());
    }
}

// On every page load, takes the message a page saved after its action: returns the message once, or null when there is none.
// A page that prints the message in its own message place calls this before show_header(), so the header finds none left to print.
function take_message()
{
    $message = $_SESSION["message"] ?? null;   // The saved message, or null when there is none.
    unset($_SESSION["message"]);               // Removes the message, so the next page load doesn't show it again.

    return is_array($message) && isset($message["text"]) ? $message : null;
}

// On call with a message from take_message(), prints it with a bar on its left: green for a success, red for anything else, and nothing for null.
function show_message($message)
{
    if ($message === null) {
        return;
    }

    $color = ($message["type"] ?? "") === "success" ? "success" : "danger";   // Bootstrap's alert color for the message type.
    ?>
    <div class="alert alert-<?= $color ?> message-box" role="alert"><?= esc_html($message["text"]) ?></div>
    <?php
}

/* ========== Bottom of every page ========== */

// On every page load, prints the footer and loads Bootstrap's script, which opens the phone menu, the Welcome menu, and the popups.
function show_footer()
{
    ?>
</main>

<footer class="border-top py-3 mt-auto">
    <div class="container small text-body-secondary">Meal Planner &middot; Pictures: our own work.</div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
    <?php
}
