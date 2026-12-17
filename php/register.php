<?php
/* ========== Sign Up: a Visitor makes an account, is logged in, & goes to Recipes ========== */

require_once "../includes/db_connect.php";        // Opens the database connection.
require_once "../includes/access_check.php";      // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";            // The header & footer of every page.
require_once "../includes/form_field.php";        // Builds one form row: label, field, server message, & hint.
require_once "../includes/account_checks.php";    // Reads & checks the values sent.
require_once "../includes/account_save.php";      // Saves the account & logs it in.
require_once "../includes/flash_messages.php";    // Keeps & takes the messages shown once on the next page load.

$connect = connect_database();
check_access($connect, "../", "visitor");   // Sends a logged-in person to their first page, & lets a Visitor stay.

$firstName = "";   // The first name typed, kept for the form after a refused Sign Up.
$lastName = "";    // The last name typed, kept for the form after a refused Sign Up.
$email = "";       // The email typed, kept for the form after a refused Sign Up.
$errors = ["first_name" => "", "last_name" => "", "email" => "", "password" => "", "password_again" => ""];   // The message under each field, or an empty text for none.

// A Sign Up comes only as a form (POST): checks every value, & saves the account when all are right.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $firstName = capitalize_name(read_text($_POST["first_name"] ?? ""));   // The first name without spaces at both ends & with capitals.
    $lastName = capitalize_name(read_text($_POST["last_name"] ?? ""));     // The last name without spaces at both ends & with capitals.
    $email = read_text($_POST["email"] ?? "");                             // The email without spaces at both ends.
    $password = read_password($_POST["password"] ?? "");                   // The password as typed.
    $passwordAgain = read_password($_POST["password_again"] ?? "");        // The password typed again, as typed.

    $errors["first_name"] = check_name($firstName, "first name");
    $errors["last_name"] = check_name($lastName, "last name");
    $errors["email"] = check_email($email);
    $errors["password"] = check_new_password($password);
    $errors["password_again"] = check_password_again($password, $passwordAgain);

    // Asks the database about the email only when it is written right, so every wrong value shows its message at once.
    if ($errors["email"] === "") {
        $errors["email"] = check_email_free($connect, $email);
    }

    // Every value is right: saves the account, logs it in, & goes to Recipes.
    if (implode("", $errors) === "") {
        $accountId = add_account($connect, $firstName, $lastName, $email, $password);   // The new account's id, or null when another account took the email a moment ago.

        if ($accountId === null) {
            $errors["email"] = email_taken_message();
        } else {
            log_in_account($accountId, false);          // A new account is always a User.
            header("Location: recipes.php");            // Sends the browser to Recipes.
            exit;                                       // Stops the page, so nothing below runs.
        }
    }
}

// The hint under a field shows while the field has no message, & the message takes its place.
$nameHint = "Up to " . NAME_MAX_LENGTH . " characters.";
$emailHint = "Up to " . EMAIL_MAX_LENGTH . " characters.";
$passwordHint = password_rule_message();

$message = take_message();   // A message another page kept for Sign Up, or null.

show_header("../", "Sign Up", "register", false, false);
?>

<div class="row justify-content-center">
    <div class="col-md-9 col-lg-7 col-xl-6">
        <h1>Sign Up</h1>

        <!-- The message place: kept empty until a page sends a message, so the fields don't move. -->
        <div class="message-place"><?php show_message($message); ?></div>

        <!-- The form: sent as a POST, checked in the browser first, & checked again by the server. -->
        <form method="POST" action="register.php" class="needs-validation" novalidate>
            <div class="row">
                <div class="col-md-6">
                    <?= form_field("First Name *", "first_name", "text", $firstName, name_rules("first name") . ' autocomplete="given-name"', $nameHint, $errors["first_name"]) ?>
                </div>
                <div class="col-md-6">
                    <?= form_field("Last Name *", "last_name", "text", $lastName, name_rules("last name") . ' autocomplete="family-name"', $nameHint, $errors["last_name"]) ?>
                </div>
            </div>
            <?= form_field("Email *", "email", "email", $email, email_rules() . ' autocomplete="email"', $emailHint, $errors["email"]) ?>
            <?= form_field("Password *", "password", "password", "", new_password_rules("password") . ' autocomplete="new-password"', $passwordHint, $errors["password"]) ?>
            <?= form_field("Confirm Password *", "password_again", "password", "", password_again_rules("password") . ' autocomplete="new-password"', "", $errors["password_again"]) ?>

            <button type="submit" class="btn btn-primary w-100 mb-3">Sign Up</button>
        </form>

        <p class="text-body-secondary">Already have an account? <a href="login.php" class="fw-bold text-decoration-none ms-2">Log In</a></p>
    </div>
</div>

<script src="../js/form_checks.js"></script>     <!-- Checks each field in the browser & shows its message. -->

<?php
show_footer();
