<?php
/* ========== Log In: a Visitor logs in with email & password, & goes to the first page of the account's role ========== */

require_once "../includes/db_connect.php";        // Opens the database connection.
require_once "../includes/access_check.php";      // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";            // The header & footer of every page.
require_once "../includes/form_field.php";        // Builds one form row: label, field, server message, & hint.
require_once "../includes/account_checks.php";    // Reads & checks the values sent.
require_once "../includes/account_save.php";      // Logs the account in.
require_once "../includes/account_read.php";      // Reads the account an email belongs to.
require_once "../includes/flash_messages.php";    // Keeps & takes the messages shown once on the next page load.

$connect = connect_database();
check_access($connect, "../", "visitor");   // Sends a logged-in person to their first page, & lets a Visitor stay (the message of a Visitor sent here shows below).

$message = take_message();                         // The message another page kept for Log In, like "Please log in to see this page.", or null.
$email = "";                                       // The email typed, kept for the form after a refused Log In.
$errors = ["email" => "", "password" => ""];       // The message under each field, or an empty text for none.

// A Log In comes only as a form (POST): checks the values, then the account, & logs in when both are right.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = read_text($_POST["email"] ?? "");             // The email without spaces at both ends.
    $password = read_password($_POST["password"] ?? "");   // The password as typed.

    $errors["email"] = check_email($email);
    $errors["password"] = check_login_password($password);

    // Every value is written right: looks for the account & checks the password.
    if (implode("", $errors) === "") {
        $account = read_account_by_email($connect, $email);   // The account with this email, or null for none.

        // With no account, one check runs against a fixed hash, so both cases take the same time & nobody learns which emails exist.
        $hash = $account["password"] ?? '$2y$12$GBXe9B.SYpj/.xo.1UqM.uAFfd9/k9hqSJB/9tQRZr2Av/H1yLO0e';

        // No account or a wrong password gives the same message, so nobody learns which one was wrong.
        $passwordRight = password_verify($password, $hash);   // True when the password fits the hash.
        if ($account === null || !$passwordRight) {
            $message = ["type" => "error", "text" => "⚠ Incorrect email or password."];

        // A correct password on an account that isn't active: the message, & no login.
        } elseif ($account["status"] !== "active") {
            $message = ["type" => "error", "text" => "⚠ This account is blocked."];

        // A correct password on an active account: logs in, & goes to the first page of its role.
        } else {
            $isAdmin = $account["role"] === "admin";                          // True when the role value is admin.
            log_in_account((int) $account["id"], $isAdmin);                   // Saves the login in a new session id.
            header("Location: " . ($isAdmin ? "dashboard.php" : "recipes.php"));   // Sends the browser to Admin Panel or Recipes.
            exit;                                                             // Stops the page, so nothing below runs.
        }
    }
}

show_header("../", "Log In", "login", false, false);
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6 col-xl-5">
        <h1>Log In</h1>

        <!-- The message place: the message of a refused Log In, or of the page that sent the person here, & kept empty otherwise, so the fields don't move. -->
        <div class="message-place"><?php show_message($message); ?></div>

        <!-- The form: sent as a POST, checked in the browser first, & checked again by the server. The password field always comes back empty. -->
        <form method="POST" action="login.php" class="needs-validation" novalidate>
            <?= form_field("Email *", "email", "email", $email, email_rules() . ' autocomplete="email"', "", $errors["email"]) ?>
            <?= form_field("Password *", "password", "password", "", 'required maxlength="' . PASSWORD_MAX_LENGTH . '" data-name="password" data-empty-message="Please enter your password." autocomplete="current-password"', "", $errors["password"]) ?>

            <button type="submit" class="btn btn-primary w-100 mb-3">Log In</button>
        </form>

        <p class="text-body-secondary">No account yet? <a href="register.php" class="fw-bold text-decoration-none ms-2">Sign Up</a></p>
    </div>
</div>

<script src="../js/form_checks.js"></script>     <!-- Checks each field in the browser & shows its message. -->

<?php
show_footer();
