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
require_once "../includes/recipe_list_view.php";  // Builds the filters & the rows of the recipe list.
require_once "../includes/recipe_search.php";     // Checks the address values & reads the recipes that fit them.
require_once "../includes/escape.php";            // Loads esc_html(), which makes every printed value safe.
require_once "../includes/account_checks.php";    // Reads & checks the new name, email, & password.
require_once "../includes/food_read.php";         // Reads every diet for the Diets filter.
require_once "../includes/popup.php";             // Builds the refused popup.
require_once "../includes/recipe_filters.php";    // Reads the Time & Foods filters sent.
require_once "../includes/flash_messages.php";    // Keeps & takes the messages shown once on the next page load.
require_once "../includes/form_checks.php";       // Reads the typed text of a filter.

$connect = connect_database();
$account = check_access($connect, "../", "user");   // Sends a Visitor to Log In: returns the logged-in account's id, name, & role (Admins pass too).

$ownId = (int) $account["id"];                                                  // The logged-in account's id.
$profileId = read_profile_id($_GET, $ownId, $account["is_admin"]);              // The id of the account shown: the own, or for an Admin the one in the address.
$profile = $profileId > 0 ? read_profile($connect, $profileId) : null;          // The shown account's details, or null when no account has the id.

// An Admin who asks for an account that does not exist goes back to the Users list with a message.
if ($profile === null) {
    keep_message("error", "This user does not exist.");                                   // The message the Users list shows once.
    header("Location: dashboard.php");                                                    // Sends the browser to the Users list.
    exit;                                                                                 // Stops the page, so nothing below runs.
}

$isAdminView = $profileId !== $ownId;   // True when an Admin edits another person's Profile.
$formAction = $isAdminView ? "profile.php?id=" . $profileId : "profile.php";   // The form sends to the same account's page.

$firstName = $profile["first_name"];   // The first name shown in the form: the saved one, or the typed one after a refused save.
$lastName = $profile["last_name"];     // The last name shown in the form.
$email = $profile["email"];            // The email shown in the form.
$errors = ["first_name" => "", "last_name" => "", "email" => ""];   // The message under each field, or an empty text for none.
$isGone = false;   // True after a save finds the account deleted since the page loaded.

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
        $saveResult = update_profile($connect, $profileId, $firstName, $lastName, $email);   // "saved", "taken" when another account took the email a moment ago, or "gone" when the account was deleted a moment ago.
        $isGone = $saveResult === "gone";   // True when the account was deleted since the page loaded: nothing is saved or said as saved.

        if ($saveResult === "saved") {
            keep_message("success", $isAdminView ? "✓ The details are saved." : "✓ Your details are saved.");   // The message the page shows once, without "Your" on another person's page.
            header("Location: " . $formAction);                                                      // Shows the saved details, & a reload sends nothing again.
            exit;                                                                                    // Stops the page, so nothing below runs.
        }
        if ($saveResult === "taken") {
            $errors["email"] = email_taken_message();
        }
    }
}

$passwordErrors = ["current_password" => "", "new_password" => "", "new_password_again" => ""];   // The message under each password field, or an empty text for none.

// A password change comes only as a form (POST) on the own Profile, never for another account: checks the 3 values, & saves the new password when all are right.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["change_password"]) && !$isAdminView) {
    $currentPassword = read_password($_POST["current_password"] ?? "");          // The current password as typed.
    $newPassword = read_password($_POST["new_password"] ?? "");                  // The new password as typed.
    $newPasswordAgain = read_password($_POST["new_password_again"] ?? "");       // The new password typed again, as typed.

    $passwordErrors["current_password"] = check_password($connect, $ownId, $currentPassword, "Please enter your current password.", "Incorrect current password. Please try again.");
    $passwordErrors["new_password"] = check_new_password($newPassword);
    $passwordErrors["new_password_again"] = check_password_again($newPassword, $newPasswordAgain);

    // Every value is right: saves the new password, & shows the page again with a message.
    if (implode("", $passwordErrors) === "") {
        $isGone = !update_password($connect, $ownId, $newPassword);   // True when the own account was deleted since the page loaded.

        if (!$isGone) {
            session_regenerate_id(true);   // Gives the logged-in user a new session id once the password changes.
            keep_message("success", "✓ Your password is changed.");                                   // The message the page shows once.
            header("Location: profile.php");                                                          // A reload sends nothing again.
            exit;                                                                                     // Stops the page, so nothing below runs.
        }
    }
}

// A save found the account deleted: an Admin goes back to the Users list, the own login ends & goes to Log In, each with a message.
if ($isGone) {
    if (!$isAdminView) {
        session_unset();       // Empties the session, so nobody stays logged in.
        session_destroy();     // Deletes the session, so the login ends for good.
        session_start();       // Opens an emptied session to carry the message.
    }
    keep_message("error", "This user does not exist.");                                  // The message shown once on the page that follows.
    header("Location: " . ($isAdminView ? "dashboard.php" : "login.php"));               // Sends an Admin to the Users list & the own account to Log In.
    exit;                                                                                // Stops the page, so nothing below runs.
}

$refused = "";         // The reason of the refused popup after a refused Delete Account, or an empty text.
$deleteReason = $isAdminView ? "" : check_own_delete($connect, $profile);   // The reason the own account can't be deleted, or an empty text: the bin then opens the refused popup at once.
$deleteError = "";     // The message under the Delete Account popup's password field, or an empty text.
$userDeleteReason = $isAdminView ? check_user_delete($connect, $profile, $ownId) : "";   // In an Admin's view, the reason the user can't be deleted, or an empty text: the bin then opens the refused popup at once.

// Delete Account comes only as its popup's form (POST) on the own Profile: refused for the last active admin, else done after the own password is right.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["confirm"]) && !$isAdminView) {
    $refused = check_own_delete($connect, $profile);

    if ($refused === "") {
        $deleteError = check_password($connect, $ownId, $_POST["password"] ?? "", "Incorrect password. Please try again.", "Incorrect password. Please try again.");
    }

    // The password is right: deletes the account, ends the login, & goes to Log In with a message.
    if ($refused === "" && $deleteError === "") {
        $deleted = delete_user($connect, $profile, $ownId, true);   // An empty text when deleted, a reason when the last-admin rule refused a moment ago, or null when nothing was deleted.

        if ($deleted === "") {
            session_unset();                                                                       // Empties the session, so nobody stays logged in.
            session_destroy();                                                                     // Deletes the session, so the login ends for good.
            session_start();                                                                       // Opens an emptied session to carry the message.
            keep_message("success", "✓ Your account is deleted.");                                 // The message Log In shows once.
            header("Location: login.php");                                                         // Sends the browser to Log In.
            exit;                                                                                  // Stops the page, so nothing below runs.
        }
        $refused = $deleted ?? "Nothing was deleted. Please try again.";   // The refusal reason, or the message for a delete that changed nothing.
    }
}

// The hint under a field shows while the field has no message, & the message takes its place.
$nameHint = "Up to " . NAME_MAX_LENGTH . " characters.";
$emailHint = "Up to " . EMAIL_MAX_LENGTH . " characters.";

$allDiets = read_diets($connect);          // Every diet, for the tick boxes of the recipe list.
$allFoods = read_filter_foods($connect);   // Every food, for the Foods filter of the recipe list.

// The filters sent in the address: texts are trimmed, the ticked diets & foods are only whole numbers of ones that exist, & the time is one of its choices.
$filters = array_merge([
    "search" => read_filter_text($_GET["search"] ?? ""),                       // Text typed in Recipe Name.
    "creator" => read_filter_text($_GET["creator"] ?? ""),                     // Text typed in Creator.
    "serves" => read_filter_text($_GET["serves"] ?? ""),                       // Text typed in Serves.
    "diets" => recipe_list_read_diet_ids($_GET["diet"] ?? [], $allDiets),      // The ticked diets' ids.
], read_time_and_food_filters($_GET, $allFoods));   // The Time choice, the included & excluded foods, & Any or Every Food & Diet.

$recipes = read_recipe_search($connect, $filters, $allDiets, $allFoods, $profileId);   // The shown account's recipes that fit every filter, newest first.

$tickedNames = ticked_diet_names($allDiets, $filters["diets"]);   // The ticked diets' names, to say what was checked.

// The hint beside the count: what was checked when a diet is ticked, otherwise the wildcards of the typed filters.
$hint = count($tickedNames) > 0 ? diets_checked_sentence($tickedNames, $filters["diet_mode"]) : "* matches any letters, ? matches one letter.";

$message = take_message();   // The message after a save, shown under the title only when there is one.
$isAdvancedOpen = implode("", $passwordErrors) !== "" || $deleteError !== "" || $refused !== "";   // True after a refused password change or delete, so Advanced Options opens on load around its message.

show_header("../", "Profile", $isAdminView ? "dashboard" : "profile", true, $account["is_admin"], $account["first_name"]);   // The Navbar marks Admin Panel on an Admin's view of another person.
?>

<!-- The heading line: the page's name in the middle, & in the Admin's view the way back to Users on the left & the role & status on the right, which the Users list changes. -->
<div class="row align-items-baseline page-first-line">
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
        <!-- The message after a save: shown only when there is one, since it always comes with a freshly loaded page. -->
        <?php show_message($message); ?>
    </div>
</div>

<!-- The form: sent as a POST, checked in the browser first, & checked again by the server. -->
<form method="POST" action="<?= esc_html($formAction) ?>" class="needs-validation" novalidate>
    <div class="row">
        <div class="col-lg-6">
            <div class="row">
                <div class="col-md-6">
                    <?= form_field("First Name *", "first_name", "text", $firstName, name_rules("first name") . ' autocomplete="given-name"', $nameHint, $errors["first_name"]) ?>
                </div>
                <div class="col-md-6">
                    <?= form_field("Last Name *", "last_name", "text", $lastName, name_rules("last name") . ' autocomplete="family-name"', $nameHint, $errors["last_name"]) ?>
                </div>
            </div>
            <?= form_field("Email *", "email", "email", $email, email_rules() . ' autocomplete="email"', $emailHint, $errors["email"]) ?>
        </div>
    </div>

    <!-- The button line across the page: Save on the left, & on the own Profile Advanced Options in the middle, where Cancel sits on other forms, both the same width. -->
    <div class="row g-2">
        <div class="col-12 col-md-4 col-lg-2">
            <button type="submit" name="save" value="1" class="btn btn-primary w-100">Save</button>
        </div>
        <?php if (!$isAdminView): ?>
            <div class="col-12 col-md-4 col-lg-2 offset-lg-3">
                <button type="button" class="btn btn-outline-secondary w-100 text-nowrap" data-bs-toggle="collapse" data-bs-target="#advanced" aria-controls="advanced" aria-expanded="<?= $isAdvancedOpen ? "true" : "false" ?>">Advanced Options</button>
            </div>
        <?php endif; ?>
    </div>
</form>

<?php // Delete This User shows in an Admin's view only: the same popup & checks as the Users list, whose page does the delete. ?>
<?php if ($isAdminView): ?>
    <hr class="my-4">

    <!-- Delete This User: a title on the left, & the bin on its line at the far right, apart from every other button. -->
    <div class="d-flex justify-content-between align-items-center gap-3">
        <h2 class="h5 mb-0">Delete This User</h2>
        <button type="button" class="btn btn-outline-danger" title="Delete User" aria-label="Delete <?= esc_html($profile["first_name"] . " " . $profile["last_name"]) ?>" data-bs-toggle="modal" data-bs-target="#delete_<?= esc_html($profile["id"]) ?>"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
    </div>

    <?= $userDeleteReason !== "" ? refused_popup("delete_" . $profile["id"], "This Can't Be Done", $userDeleteReason, false) : delete_user_popup($profile, "") ?>
<?php endif; ?>

<?php // Advanced Options shows on the own Profile only: Change Password & Delete Account, closed on load unless one of them has a message. ?>
<?php if (!$isAdminView): ?>
    <div class="collapse<?= $isAdvancedOpen ? " show" : "" ?>" id="advanced">
        <hr class="my-4">

        <h2 class="h5">Change Password</h2>

        <!-- Change Password: apart from the other details, with its own button, as wide as Save. -->
        <form method="POST" action="profile.php" class="needs-validation" novalidate>
            <div class="row">
                <div class="col-lg-6">
                    <?= form_field("Current Password *", "current_password", "password", "", 'required maxlength="' . PASSWORD_MAX_LENGTH . '" data-name="current password" data-empty-message="Please enter your current password." autocomplete="current-password"', "", $passwordErrors["current_password"]) ?>
                    <?= form_field("New Password *", "new_password", "password", "", new_password_rules("new password") . ' autocomplete="new-password"', password_rule_message(), $passwordErrors["new_password"]) ?>
                    <?= form_field("Confirm New Password *", "new_password_again", "password", "", password_again_rules("new_password") . ' autocomplete="new-password"', "", $passwordErrors["new_password_again"]) ?>
                </div>
            </div>

            <div class="row g-2">
                <div class="col-12 col-md-4 col-lg-2">
                    <button type="submit" name="change_password" value="1" class="btn btn-primary w-100 text-nowrap">Change Password</button>
                </div>
            </div>
        </form>

        <hr class="my-4">

        <!-- Delete Your Account: a title like Change Password on the left, & the bin on its line at the far right, apart from every other button. The bin opens the popup that asks for the own password. -->
        <div class="d-flex justify-content-between align-items-center gap-3">
            <h2 class="h5 mb-0">Delete Your Account</h2>
            <button type="button" class="btn btn-outline-danger" title="Delete Account" aria-label="Delete Account" data-bs-toggle="modal" data-bs-target="#<?= $deleteReason !== "" ? "deleteRefused" : "deleteAccount" ?>"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
        </div>
    </div>

    <?= $deleteReason !== "" ? refused_popup("deleteRefused", "This Can't Be Done", $deleteReason, false) : delete_account_popup($deleteError) ?>

    <?php if ($refused !== ""): ?>
        <?= refused_popup("refused", "This Can't Be Done", $refused) ?>
    <?php endif; ?>
<?php endif; ?>

<hr class="my-4">

<!-- The shown account's recipes: the filters above the list, then the rows or the note when nothing is found. -->
<h2 class="h5 d-lg-none">Recipes</h2>   <!-- A phone shows the title here, & a wide screen on the list's title line. -->
<link href="../css/recipe_filters.css" rel="stylesheet">   <!-- The look of the Time & Foods menus. -->
<?= recipe_list_header($formAction, $filters, $allDiets, $allFoods, count($recipes), $hint, $isAdminView ? ["id" => $profileId] : [], "tall", ["title" => "Recipes", "names" => read_filter_names($connect, $filters, $allDiets, $allFoods, $profileId)]) ?>
<?= recipe_list_rows("../", $recipes, $formAction, $filters, !$isAdminView) ?>
<script src="../js/recipe_filters.js" defer></script>   <!-- Runs the Time & Foods menus. -->
<script src="../js/name_menu.js" defer></script>   <!-- Runs the menus of the Recipe Name & Creator fields. -->

<script src="../js/form_checks.js"></script>     <!-- Checks each field in the browser & shows its message. -->

<?php
show_footer();
