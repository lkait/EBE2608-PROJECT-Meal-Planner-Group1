<?php
/* ========== Profile: a person changes their first name, last name, email, & password, or deletes their account, & an Admin changes any user's details ========== */

require_once "../includes/db_connect.php";        // Opens the database connection.
require_once "../includes/access_check.php";      // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";            // The header & footer of every page.
require_once "../includes/form_field.php";        // Builds one form row: label, field, server message, & hint.
require_once "../includes/profile_checks.php";    // Picks the account to show, & checks the email for a change.
require_once "../includes/profile_read.php";      // Reads the account's details.
require_once "../includes/profile_save.php";      // Saves the account's new details.
require_once "../includes/password_checks.php";   // Checks the current & the new password.
require_once "../includes/password_save.php";     // Saves the new password's hash.
require_once "../includes/user_checks.php";       // Checks the own account's delete & the password typed in its popup.
require_once "../includes/user_save.php";         // Deletes the account.
require_once "../includes/user_popups.php";       // Builds the popup of Delete Account.

$connect = connect_database();
$account = check_access($connect, "../", "user");   // Sends a Visitor to Log In: returns the logged-in account's id, name, & role (Admins pass too).

$ownId = (int) $account["id"];                                                  // The logged-in account's id.
$profileId = read_profile_id($_GET, $ownId, $account["is_admin"]);              // The id of the account shown: the own, or for an Admin the one in the address.
$profile = $profileId > 0 ? read_profile($connect, $profileId) : null;          // The shown account's details, or null when no account has the id.

// An Admin who asks for an account that does not exist goes back to the Users list with a message.
if ($profile === null) {
    $_SESSION["message"] = ["type" => "error", "text" => "This user does not exist."];   // The message the Users list shows once.
    header("Location: dashboard.php");                                                    // Sends the browser to the Users list.
    exit;                                                                                 // Stops the page, so nothing below runs.
}

$isAdminView = $profileId !== $ownId;   // True when an Admin edits another person's Profile.
$formAction = $isAdminView ? "profile.php?id=" . $profileId : "profile.php";   // The form sends to the same account's page.

$firstName = $profile["first_name"];   // The first name shown in the form: the saved one, or the typed one after a refused save.
$lastName = $profile["last_name"];     // The last name shown in the form.
$email = $profile["email"];            // The email shown in the form.
$errors = ["first_name" => "", "last_name" => "", "email" => ""];   // The message under each field, or an empty text for none.

// A save comes only as a form (POST): checks every value, & saves the details when all are right.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save"])) {
    $firstName = capitalize_name(read_text($_POST["first_name"] ?? ""));   // The first name without spaces at both ends & with capitals.
    $lastName = capitalize_name(read_text($_POST["last_name"] ?? ""));     // The last name without spaces at both ends & with capitals.
    $email = read_text($_POST["email"] ?? "");                             // The email without spaces at both ends.

    $errors["first_name"] = check_name($firstName, "first name");
    $errors["last_name"] = check_name($lastName, "last name");
    $errors["email"] = check_email($email);

    // Asks the database about the email only when it is written right, so every wrong value shows its message at once.
    if ($errors["email"] === "") {
        $errors["email"] = check_email_free_for($connect, $email, $profileId);
    }

    // Every value is right: saves the details & shows the page again with a message.
    if (implode("", $errors) === "") {
        $isSaved = update_profile($connect, $profileId, $firstName, $lastName, $email);   // False when another account took the email a moment ago.

        if ($isSaved) {
            $_SESSION["message"] = ["type" => "success", "text" => $isAdminView ? "✓ The details are saved." : "✓ Your details are saved."];   // The message the page shows once, without "Your" on another person's page.
            header("Location: " . $formAction);                                                      // Shows the saved details, & a reload sends nothing again.
            exit;                                                                                    // Stops the page, so nothing below runs.
        }
        $errors["email"] = email_taken_message();
    }
}

$passwordErrors = ["current_password" => "", "new_password" => "", "new_password_again" => ""];   // The message under each password field, or an empty text for none.

// A password change comes only as a form (POST) on the own Profile, never for another account: checks the 3 values, & saves the new password when all are right.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["change_password"]) && !$isAdminView) {
    $currentPassword = read_password($_POST["current_password"] ?? "");          // The current password as typed.
    $newPassword = read_password($_POST["new_password"] ?? "");                  // The new password as typed.
    $newPasswordAgain = read_password($_POST["new_password_again"] ?? "");       // The new password typed again, as typed.

    $passwordErrors["current_password"] = check_current_password($connect, $ownId, $currentPassword);
    $passwordErrors["new_password"] = check_new_password($newPassword);
    $passwordErrors["new_password_again"] = check_password_again($newPassword, $newPasswordAgain);

    // Every value is right: saves the new password, & shows the page again with a message.
    if (implode("", $passwordErrors) === "") {
        update_password($connect, $ownId, $newPassword);
        session_regenerate_id(true);   // Gives the logged-in user a new session id once the password changes.
        $_SESSION["message"] = ["type" => "success", "text" => "✓ Your password is changed."];   // The message the page shows once.
        header("Location: profile.php");                                                          // A reload sends nothing again.
        exit;                                                                                     // Stops the page, so nothing below runs.
    }
}

$refused = "";         // The reason of the refused popup after a refused Delete Account, or an empty text.
$deleteError = "";     // The message under the Delete Account popup's password field, or an empty text.

// Delete Account comes only as its popup's form (POST) on the own Profile: refused for the last active admin, else done after the own password is right.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["confirm"]) && !$isAdminView) {
    $refused = check_own_delete($connect, $profile);

    if ($refused === "") {
        $deleteError = check_own_password($connect, $ownId, $_POST["password"] ?? "");
    }

    // The password is right: deletes the account, ends the login, & goes to Log In with a message.
    if ($refused === "" && $deleteError === "") {
        $deleted = delete_user($connect, $profile, $ownId, true);   // An empty text when deleted, a reason when the last-admin rule refused a moment ago, or null when nothing was deleted.

        if ($deleted === "") {
            session_unset();                                                                       // Empties the session, so nobody stays logged in.
            session_destroy();                                                                     // Deletes the session, so the login ends for good.
            session_start();                                                                       // Opens an emptied session to carry the message.
            $_SESSION["message"] = ["type" => "success", "text" => "✓ Your account is deleted."];  // The message Log In shows once.
            header("Location: login.php");                                                         // Sends the browser to Log In.
            exit;                                                                                  // Stops the page, so nothing below runs.
        }
        $refused = $deleted ?? "Nothing was deleted. Please try again.";   // The refusal reason, or the message for a delete that changed nothing.
    }
}

// The hint under a field shows while the field has no message, & the message takes its place.
$nameHint = "Up to " . NAME_MAX_LENGTH . " characters.";
$emailHint = "Up to " . EMAIL_MAX_LENGTH . " characters.";

$message = take_message();   // The message after a save, shown in the form's message place.

show_header("../", "Profile", $isAdminView ? "dashboard" : "profile", true, $account["is_admin"], $account["first_name"]);   // The Navbar marks Admin Panel on an Admin's view of another person.
?>

<!-- The heading line: the page's name in the middle, & in the Admin's view the way back to Users on the left & the role & status on the right, which the Users list changes. -->
<div class="row align-items-baseline mb-2">
    <div class="col">
        <?php if ($isAdminView): ?>
            <a href="dashboard.php" class="fw-bold text-decoration-none">&larr; Users</a>
        <?php endif; ?>
    </div>
    <div class="col-auto">
        <h1 class="h3 mb-0">Profile</h1>
    </div>
    <div class="col text-end text-body-secondary">
        <?php if ($isAdminView): ?>
            Role: <?= esc_html(ucfirst($profile["role"])) ?> &middot; Status: <?= esc_html(ucfirst($profile["status"])) ?>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <!-- The message place: kept empty until a save, so the fields don't move. -->
        <div class="message-place"><?php show_message($message); ?></div>

        <!-- The form: sent as a POST, checked in the browser first, & checked again by the server. -->
        <form method="POST" action="<?= esc_html($formAction) ?>" class="needs-validation" novalidate>
            <div class="row">
                <div class="col-md-6">
                    <?= form_field("First Name *", "first_name", "text", $firstName, name_rules("first name") . ' autocomplete="given-name"', $nameHint, $errors["first_name"]) ?>
                </div>
                <div class="col-md-6">
                    <?= form_field("Last Name *", "last_name", "text", $lastName, name_rules("last name") . ' autocomplete="family-name"', $nameHint, $errors["last_name"]) ?>
                </div>
            </div>
            <?= form_field("Email *", "email", "email", $email, email_rules() . ' autocomplete="email"', $emailHint, $errors["email"]) ?>

            <div class="row">
                <div class="col-12 col-md-4">
                    <button type="submit" name="save" value="1" class="btn btn-primary w-100">Save</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php // The recipe list of this person goes here, with the one recipe list include. ?>

<?php // The Change Password form & Delete Account show on the own Profile only, & the line above them with them. ?>
<?php if (!$isAdminView): ?>
    <hr class="my-4">

    <div class="row">
        <div class="col-lg-6">
            <h2 class="h5">Change Password</h2>

            <!-- Change Password: apart from the other details, with its own button. -->
            <form method="POST" action="profile.php" class="needs-validation" novalidate>
                <?= form_field("Current Password *", "current_password", "password", "", 'required maxlength="' . PASSWORD_MAX_LENGTH . '" data-name="current password" data-empty-message="Please enter your current password." autocomplete="current-password"', "", $passwordErrors["current_password"]) ?>
                <?= form_field("New Password *", "new_password", "password", "", new_password_rules("new password") . ' autocomplete="new-password"', password_rule_message(), $passwordErrors["new_password"]) ?>
                <?= form_field("Confirm New Password *", "new_password_again", "password", "", password_again_rules("new_password") . ' autocomplete="new-password"', "", $passwordErrors["new_password_again"]) ?>

                <div class="row">
                    <div class="col-12 col-md-4">
                        <button type="submit" name="change_password" value="1" class="btn btn-primary w-100">Change Password</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <hr class="my-4">

    <!-- Delete Account: the bin at the far right, apart from every other button, opens the popup that asks for the own password. -->
    <div class="text-end">
        <button type="button" class="btn btn-outline-danger" title="Delete Account" aria-label="Delete Account" data-bs-toggle="modal" data-bs-target="#deleteAccount"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
    </div>

    <?= delete_account_popup($deleteError) ?>

    <?php if ($refused !== ""): ?>
        <?= refused_popup("refused", "This Can't Be Done", $refused) ?>
    <?php endif; ?>
<?php endif; ?>

<script src="../js/form_checks.js"></script>     <!-- Checks each field in the browser & shows its message. -->

<?php
show_footer();
