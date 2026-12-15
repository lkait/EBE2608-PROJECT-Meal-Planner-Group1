<?php
/* ========== Admin Panel: the admin's start page, with the summary boxes in 3 groups & the Users list ========== */

require_once "../includes/db_connect.php";      // Opens the database connection.
require_once "../includes/access_check.php";    // The access check: who is logged in, checked against the database.
require_once "../includes/layout.php";          // The header & footer of every page.
require_once "../includes/table.php";           // Builds Apply & Clear for the filter row.
require_once "../includes/admin_links.php";     // Builds the summary boxes.
require_once "../includes/admin_counts.php";    // Reads the counts for the summary boxes.
require_once "../includes/user_checks.php";     // Reads the filters & the ids, & checks the rules of a change & of a delete.
require_once "../includes/user_read.php";       // Reads the users & counts them.
require_once "../includes/user_save.php";       // Saves a new user, a role, & a status, & deletes an account.
require_once "../includes/user_popups.php";     // Builds the popups of the Users list.
require_once "../includes/profile_read.php";    // Reads one user's row.

$connect = connect_database();
$account = check_access($connect, "../", "admin");   // Sends a Visitor to Log In & a User to Recipes: returns the logged-in admin's id, name, & role.
$ownId = (int) $account["id"];                       // The logged-in admin's id, for "(you)" & for the own account's rules.

// On call with a message type & its text, goes back to the Users list & shows the message once.
function go_to_users($type, $text)
{
    $_SESSION["message"] = ["type" => $type, "text" => $text];   // The message the list shows once.
    header("Location: dashboard.php");                           // Sends the browser to the Users list.
    exit;                                                        // Stops the page, so nothing below runs.
}

$refused = null;          // The reason of the refused popup after a refused change, or null.
$passwordErrorId = "";    // The id of the popup whose password was wrong, or an empty text.
$passwordError = "";      // The message under that popup's password field.
$addValues = ["first_name" => "", "last_name" => "", "email" => "", "role" => "user"];   // The typed values of the Add User form, kept after a refused send.
$addErrors = ["first_name" => "", "last_name" => "", "email" => "", "password" => "", "password_again" => "", "role" => ""];   // The message under each Add User field, or an empty text for none.
$addIsOpen = false;       // True when the Add User popup opens again after a refused send.

$change = is_string($_GET["change"] ?? null) ? $_GET["change"] : "";   // What a form sends: "add", "role", "status", or "delete".

// A change comes only as a popup's form (POST): checks it again on the server, & saves it when it is allowed.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["confirm"])) {

    // Add User: the Sign Up checks & the role.
    if ($change === "add") {
        $addValues["first_name"] = capitalize_name(read_text($_POST["first_name"] ?? ""));   // The first name without spaces at both ends & with capitals.
        $addValues["last_name"] = capitalize_name(read_text($_POST["last_name"] ?? ""));     // The last name without spaces at both ends & with capitals.
        $addValues["email"] = read_text($_POST["email"] ?? "");                              // The email without spaces at both ends.
        $password = read_password($_POST["password"] ?? "");                                 // The password as typed.
        $passwordAgain = read_password($_POST["password_again"] ?? "");                      // The password typed again, as typed.
        $role = $_POST["role"] ?? "";                                                        // The chosen role.
        $addValues["role"] = in_array($role, ["user", "admin"], true) ? $role : "";          // Only the 2 real roles count.

        $addErrors["first_name"] = check_name($addValues["first_name"], "first name");
        $addErrors["last_name"] = check_name($addValues["last_name"], "last name");
        $addErrors["email"] = check_email($addValues["email"]);
        $addErrors["password"] = check_new_password($password);
        $addErrors["password_again"] = check_password_again($password, $passwordAgain);
        $addErrors["role"] = $addValues["role"] === "" ? "Please select a role from the list." : "";

        // Asks the database about the email only when it is written right, so every wrong value shows its message at once.
        if ($addErrors["email"] === "") {
            $addErrors["email"] = check_email_free($connect, $addValues["email"]);
        }

        // Every value is right: saves the user & shows the list with a message.
        if (implode("", $addErrors) === "") {
            $newId = add_user($connect, $addValues["first_name"], $addValues["last_name"], $addValues["email"], $password, $addValues["role"]);   // The new user's id, or null when another account took the email a moment ago.

            if ($newId !== null) {
                go_to_users("success", "✓ User added.");
            }
            $addErrors["email"] = email_taken_message();
        }
        $addIsOpen = true;
    }

    // Role, status, or delete of one user: the server checks the user & the rules again.
    if ($change === "role" || $change === "status" || $change === "delete") {
        $userId = read_user_id($_GET["user"] ?? "");                       // The id of the user the popup is about.
        $user = $userId > 0 ? read_profile($connect, $userId) : null;      // The user's row, or null when no user has the id.
        $to = $_GET["to"] ?? "";                                           // The new role or status.

        if ($user === null) {
            go_to_users("error", "This user does not exist.");
        }

        // Role: refused for the last active admin, else saved after the admin's own password is right.
        if ($change === "role" && in_array($to, ["user", "admin"], true)) {
            $reason = check_role_change($connect, $user, $to);              // The reason for a refusal, or an empty text.

            if ($reason !== "") {
                $refused = $reason;
            } else {
                $passwordError = check_own_password($connect, $ownId, $_POST["password"] ?? "");

                if ($passwordError !== "") {
                    $passwordErrorId = "role_" . $userId;
                } else {
                    $refused = update_user_role($connect, $user, $to);   // The reason when another change took the last admin a moment ago, or an empty text.

                    if ($refused === "") {
                        go_to_users("success", "✓ Role changed.");
                    }
                }
            }
        }

        // Status: refused for the last active admin & the own account, else saved.
        if ($change === "status" && in_array($to, ["active", "blocked"], true)) {
            $reason = check_status_change($connect, $user, $to, $ownId);    // The reason for a refusal, or an empty text.

            if ($reason !== "") {
                $refused = $reason;
            } else {
                $refused = update_user_status($connect, $user, $to, $ownId);   // The reason when another change took the last admin a moment ago, or an empty text.

                if ($refused === "") {
                    go_to_users("success", $to === "blocked" ? "✓ User blocked." : "✓ User unblocked.");
                }
            }
        }

        // Delete: refused for the own account & the last active admin, else done after the admin's own password is right.
        if ($change === "delete") {
            $reason = check_user_delete($connect, $user, $ownId);           // The reason for a refusal, or an empty text.

            if ($reason !== "") {
                $refused = $reason;
            } else {
                $passwordError = check_own_password($connect, $ownId, $_POST["password"] ?? "");

                if ($passwordError !== "") {
                    $passwordErrorId = "delete_" . $userId;
                } else {
                    $refused = delete_user($connect, $user, $ownId, false);   // The reason when another change took the last admin a moment ago, an empty text when deleted, or null when no account was deleted.

                    if ($refused === "") {
                        go_to_users("success", "✓ User deleted.");
                    } elseif ($refused === null) {
                        go_to_users("error", "This user does not exist.");
                    }
                }
            }
        }
    }
}

$filters = read_user_filters($_GET);         // The typed filters from the address, checked.
$users = read_users($connect, $filters);     // The users that match the filters.
$totalUsers = count_users($connect);         // Every user, for the count line.
$shownUsers = count($users);                 // The users that match.
$isFiltered = implode("", $filters) !== "";  // True when any filter holds a value.
$counts = read_admin_counts($connect);       // The counts of the summary boxes.

$roleChoices = ["" => "Role: All", "user" => "Role: User", "admin" => "Role: Admin"];                 // The Role filter's choices: value => label, which names the filter while closed.
$statusChoices = ["" => "Status: All", "active" => "Status: Active", "blocked" => "Status: Blocked"];   // The Status filter's choices: value => label.

$buttons = table_filter_buttons("user_filters", "dashboard.php");         // Clear (left) & Apply (right) of the wide filter row, the same on every table.
$phoneButtons = table_filter_buttons("user_filters_phone", "dashboard.php");   // The same 2 buttons for the phone's form.

$message = take_message();   // The message after a change, shown in the list's message place instead of the hint.

show_header("../", "Admin Panel", "dashboard", true, $account["is_admin"], $account["first_name"]);

echo admin_boxes($counts, "users", "addUser");   // The summary boxes with Users marked, & "+ Add User", which opens the Add User popup.
?>

<!-- The wide view: one form (GET) around the whole table, sent when Apply is pressed or Enter is pressed in a filter. -->
<form method="GET" action="dashboard.php" id="user_filters" class="d-none d-md-block">
    <!-- The message place: the hint for the filters, or the message after a change. -->
    <?php if ($message === null): ?>
        <p class="text-body-secondary small mb-2">Type in a column's box or choose a value, then press Apply. * matches any letters, ? matches one letter.</p>
    <?php else: ?>
        <?php show_message($message); ?>
    <?php endif; ?>

    <table class="table align-middle">
        <!-- The filters are the header, each under its column's title: the header stays at the top while the rows scroll. -->
        <thead class="sticky-top table-light">
            <tr class="align-top">
                <th scope="col">
                    <label class="form-label small fw-bold mb-1" for="d_first_name">First Name</label>
                    <div class="d-flex gap-2">
                        <?= $buttons["clear"] ?>   <!-- Clear, at the left end of the filter row. -->
                        <input type="text" class="form-control" id="d_first_name" name="first_name" value="<?= esc_html($filters["first_name"]) ?>" maxlength="<?= FILTER_MAX_LENGTH ?>" placeholder="First Name">
                    </div>
                </th>
                <th scope="col">
                    <label class="form-label small fw-bold mb-1" for="d_last_name">Last Name</label>
                    <input type="text" class="form-control" id="d_last_name" name="last_name" value="<?= esc_html($filters["last_name"]) ?>" maxlength="<?= FILTER_MAX_LENGTH ?>" placeholder="Last Name">
                </th>
                <th scope="col">
                    <label class="form-label small fw-bold mb-1" for="d_email">Email</label>
                    <input type="text" class="form-control" id="d_email" name="email" value="<?= esc_html($filters["email"]) ?>" maxlength="<?= FILTER_MAX_LENGTH ?>" placeholder="Email">
                </th>
                <th scope="col">
                    <label class="form-label small fw-bold mb-1" for="d_role">Role</label>
                    <select class="form-select" id="d_role" name="role">
                        <?php foreach ($roleChoices as $value => $label): ?>
                            <option value="<?= esc_html($value) ?>"<?= $filters["role"] === (string) $value ? " selected" : "" ?>><?= esc_html($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </th>
                <th scope="col">
                    <label class="form-label small fw-bold mb-1" for="d_status">Status</label>
                    <select class="form-select" id="d_status" name="status">
                        <?php foreach ($statusChoices as $value => $label): ?>
                            <option value="<?= esc_html($value) ?>"<?= $filters["status"] === (string) $value ? " selected" : "" ?>><?= esc_html($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </th>
                <th scope="col" class="text-end">
                    <span class="form-label small fw-bold mb-1 d-block invisible">Delete</span>
                    <?= $buttons["apply"] ?>   <!-- Apply, at the right end of the filter row, above the bins. -->
                </th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <?php $isOwn = (int) $user["id"] === $ownId; ?>   <!-- True for the logged-in admin's own row. -->
                <tr>
                    <td><a href="profile.php?id=<?= esc_html($user["id"]) ?>" class="fw-semibold text-body text-decoration-none"><?= esc_html($user["first_name"]) ?></a></td>
                    <td><a href="profile.php?id=<?= esc_html($user["id"]) ?>" class="fw-semibold text-body text-decoration-none"><?= esc_html($user["last_name"]) ?></a><?= $isOwn ? ' <span class="fw-semibold">(you)</span>' : "" ?></td>
                    <td><?= esc_html($user["email"]) ?></td>
                    <td>
                        <select class="form-select" aria-label="Role of <?= esc_html($user["first_name"] . " " . $user["last_name"]) ?>" data-popup="role_<?= esc_html($user["id"]) ?>" data-original="<?= esc_html($user["role"]) ?>">
                            <option value="user"<?= $user["role"] === "user" ? " selected" : "" ?>>User</option>
                            <option value="admin"<?= $user["role"] === "admin" ? " selected" : "" ?>>Admin</option>
                        </select>
                    </td>
                    <td>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="d_blocked_<?= esc_html($user["id"]) ?>" data-popup="status_<?= esc_html($user["id"]) ?>" data-original="<?= $user["status"] === "blocked" ? "1" : "0" ?>"<?= $user["status"] === "blocked" ? " checked" : "" ?><?= $isOwn ? " disabled" : "" ?>>
                            <label class="form-check-label" for="d_blocked_<?= esc_html($user["id"]) ?>">Blocked</label>
                        </div>
                    </td>
                    <td class="text-end">
                        <?php if ($isOwn): ?>
                            <!-- The own row's bin is greyed, & its tooltip says where the own account is deleted. -->
                            <span class="d-inline-block" tabindex="0" title="Your own account is deleted on your Profile."><button type="button" class="btn btn-outline-danger" disabled aria-label="Delete User"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button></span>
                        <?php else: ?>
                            <button type="button" class="btn btn-outline-danger" title="Delete User" aria-label="Delete <?= esc_html($user["first_name"] . " " . $user["last_name"]) ?>" data-bs-toggle="modal" data-bs-target="#delete_<?= esc_html($user["id"]) ?>"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</form>

<!-- The phone view: the message, then one search box for the names & a Filters button that opens the other filters. -->
<form method="GET" action="dashboard.php" id="user_filters_phone" class="d-md-none mb-3">
    <?php show_message($message); ?>
    <div class="d-flex gap-2 mb-1">
        <input type="search" class="form-control" id="p_name" name="name" value="<?= esc_html($filters["name"]) ?>" maxlength="<?= FILTER_MAX_LENGTH ?>" placeholder="Search Names" aria-label="Search Names">
        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#phoneFilters" aria-expanded="false" aria-controls="phoneFilters">Filters</button>
    </div>
    <p class="text-body-secondary small">* matches any letters, ? one letter.</p>

    <!-- The other filters stay folded until Filters is pressed, with Apply & Clear under them. -->
    <div class="collapse" id="phoneFilters">
        <div class="mb-2">
            <label class="form-label" for="p_email">Email</label>
            <input type="text" class="form-control" id="p_email" name="email" value="<?= esc_html($filters["email"]) ?>" maxlength="<?= FILTER_MAX_LENGTH ?>">
        </div>
        <div class="mb-2">
            <label class="form-label" for="p_role">Role</label>
            <select class="form-select" id="p_role" name="role">
                <?php foreach ($roleChoices as $value => $label): ?>
                    <option value="<?= esc_html($value) ?>"<?= $filters["role"] === (string) $value ? " selected" : "" ?>><?= esc_html($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label" for="p_status">Status</label>
            <select class="form-select" id="p_status" name="status">
                <?php foreach ($statusChoices as $value => $label): ?>
                    <option value="<?= esc_html($value) ?>"<?= $filters["status"] === (string) $value ? " selected" : "" ?>><?= esc_html($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="d-flex gap-2">   <!-- Apply & Clear of the phone's filters. -->
            <?= $phoneButtons["apply"] ?>
            <?= $phoneButtons["clear"] ?>
        </div>
    </div>
</form>

<!-- The phone view: one card per user, with the name opening the Profile, the bin at the top right, the Role menu, & the Blocked box. -->
<div class="d-md-none">
    <?php foreach ($users as $user): ?>
        <?php $isOwn = (int) $user["id"] === $ownId; ?>   <!-- True for the logged-in admin's own card. -->
        <div class="border rounded p-3 mb-3">
            <div class="d-flex justify-content-between align-items-start">
                <a href="profile.php?id=<?= esc_html($user["id"]) ?>" class="fw-bold text-body text-decoration-none"><?= esc_html($user["first_name"] . " " . $user["last_name"]) ?><?= $isOwn ? " (you)" : "" ?></a>
                <?php if ($isOwn): ?>
                    <span class="d-inline-block" tabindex="0" title="Your own account is deleted on your Profile."><button type="button" class="btn btn-outline-danger" disabled aria-label="Delete User"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button></span>
                <?php else: ?>
                    <button type="button" class="btn btn-outline-danger" title="Delete User" aria-label="Delete <?= esc_html($user["first_name"] . " " . $user["last_name"]) ?>" data-bs-toggle="modal" data-bs-target="#delete_<?= esc_html($user["id"]) ?>"><img src="../images/site/bin_red.svg" class="bin-icon bin-red" alt=""><img src="../images/site/bin_white.svg" class="bin-icon bin-white" alt=""></button>
                <?php endif; ?>
            </div>
            <div class="text-body-secondary mb-2"><?= esc_html($user["email"]) ?></div>
            <div class="d-flex align-items-center gap-3">
                <select class="form-select w-auto" aria-label="Role of <?= esc_html($user["first_name"] . " " . $user["last_name"]) ?>" data-popup="role_<?= esc_html($user["id"]) ?>" data-original="<?= esc_html($user["role"]) ?>">
                    <option value="user"<?= $user["role"] === "user" ? " selected" : "" ?>>User</option>
                    <option value="admin"<?= $user["role"] === "admin" ? " selected" : "" ?>>Admin</option>
                </select>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="p_blocked_<?= esc_html($user["id"]) ?>" data-popup="status_<?= esc_html($user["id"]) ?>" data-original="<?= $user["status"] === "blocked" ? "1" : "0" ?>"<?= $user["status"] === "blocked" ? " checked" : "" ?><?= $isOwn ? " disabled" : "" ?>>
                    <label class="form-check-label" for="p_blocked_<?= esc_html($user["id"]) ?>">Blocked</label>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Under the list, for both views: the count, or the gray box when nothing matches. -->
<?php if ($shownUsers === 0): ?>
    <div class="bg-body-secondary rounded text-center p-4 mt-3">
        <p>No user matches these filters.</p>
        <a class="btn btn-outline-secondary" href="dashboard.php">Show Every User</a>
    </div>
<?php else: ?>
    <p class="text-body-secondary small mt-3"><?= $isFiltered ? esc_html($shownUsers . " of " . $totalUsers . " users") : esc_html($totalUsers . " users") ?></p>
<?php endif; ?>

<?php
// The popups of the list, outside the table: each row's Role popup, & the Status & Delete popups of every row but the own, then the refused popup & the Add User popup.
foreach ($users as $user) {
    // A row's control opens the refused popup at once when the change would remove the last active admin: it takes the place of the confirm popup & the server still checks.
    $roleReason = check_role_change($connect, $user, $user["role"] === "admin" ? "user" : "admin");   // The reason the role can't change, or an empty text.
    echo $roleReason !== "" ? refused_popup("role_" . $user["id"], "This Can't Be Done", $roleReason, false) : role_popup($user, $passwordErrorId === "role_" . $user["id"] ? $passwordError : "");

    if ((int) $user["id"] !== $ownId) {
        $statusReason = check_status_change($connect, $user, $user["status"] === "active" ? "blocked" : "active", $ownId);   // The reason the status can't change, or an empty text.
        $deleteReason = check_user_delete($connect, $user, $ownId);                                                          // The reason the delete can't be done, or an empty text.
        echo $statusReason !== "" ? refused_popup("status_" . $user["id"], "This Can't Be Done", $statusReason, false) : status_popup($user);
        echo $deleteReason !== "" ? refused_popup("delete_" . $user["id"], "This Can't Be Done", $deleteReason, false) : delete_user_popup($user, $passwordErrorId === "delete_" . $user["id"] ? $passwordError : "");
    }
}

if ($refused !== null) {
    echo refused_popup("refused", "This Can't Be Done", $refused);
}

echo add_user_popup($addValues, $addErrors, $addIsOpen);
?>

<script src="../js/form_checks.js"></script>     <!-- Checks each Add User field in the browser & shows its message. -->
<script src="../js/user_rows.js"></script>       <!-- Opens a row's popup when its Role menu or Blocked box changes. -->

<?php
show_footer();
