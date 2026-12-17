<?php
/* ========== Unit checks: the name & the id sent, the delete's password, & the messages of a wrong name or a unit in use ========== */

require_once __DIR__ . "/unit_read.php";   // Reads the unit that a name points to.
require_once __DIR__ . "/user_read.php";   // Loads read_password_hash(), which reads the hash a delete checks the password against.

// The server checks the name again, because a browser check can be switched off.

const UNIT_NAME_MAX_LENGTH = 30;   // The most characters in a unit's name, as the database column allows.

/* ========== The name & the id sent ========== */

// On call with the value sent as the name, reads it: Returns the name without any kind of space at both ends (the no-break space too), or an empty text when it is not a UTF-8 text, so it reads as no name.
function read_unit_name($sent)
{
    if (!is_string($sent) || !mb_check_encoding($sent, "UTF-8")) {
        return "";   // A list sent as the name (name[]=x) or a text that is not UTF-8 gives an empty text.
    }
    return preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', "", $sent) ?? $sent;   // Takes every kind of space off both ends, as Foods & Diets do.
}

// On call with the value sent as the unit id, reads it: Returns it when it is a text of digits, or null for anything else, so it reads as no unit.
function read_unit_id($sent)
{
    return is_string($sent) && ctype_digit($sent) ? $sent : null;   // "abc", "-1", an empty id, & a list all give null.
}

// On call with the value sent as the search, reads it: Returns the text without spaces at both ends, cut to the name's most characters, or an empty text for every unit.
function read_unit_search($sent)
{
    return is_string($sent) ? mb_substr(trim($sent), 0, UNIT_NAME_MAX_LENGTH) : "";   // A list sent as the search gives an empty text.
}

// On call with the value sent as "add", reads it: Returns true only for the text "1" (the Add Unit box's address), so any other value or a list reads as no add row.
function read_unit_add($sent)
{
    return $sent === "1";   // "abc", "0", an empty text, & a list (add[]=1) all give false.
}

// On call with a search text, builds the address of the Units list: Returns "units.php" with the search, left out when empty.
function units_list_address($search)
{
    return "units.php" . ($search === "" ? "" : "?search=" . rawurlencode($search));
}

// On call with a unit id & a search text, builds the address a Delete popup sends to: Returns "unit_delete.php" with the id & the search (left out when empty), so the delete goes back to the same list.
function unit_delete_address($id, $search)
{
    return "unit_delete.php?id=" . $id . ($search === "" ? "" : "&search=" . rawurlencode($search));
}

// On call with a unit id & a search text, builds the address of the list with that unit's row in edit mode: Returns "units.php" with the search, the id, & the row's anchor.
function unit_edit_address($id, $search)
{
    return "units.php?" . ($search === "" ? "" : "search=" . rawurlencode($search) . "&") . "edit=" . $id . "#unit" . $id;
}

// On call with a search text, builds the address of the list with the empty Add row in edit mode: Returns "units.php" with the search, add=1, & the row's anchor, so a refused add comes back to its row.
function unit_add_address($search)
{
    return "units.php?" . ($search === "" ? "" : "search=" . rawurlencode($search) . "&") . "add=1#unitadd";
}

/* ========== The checks ========== */

// On call with a name read by read_unit_name(), checks it: Returns a message for an empty or too long name, or an empty text when the name is fine.
function check_unit_name($name)
{
    if ($name === "") {
        return "Please enter a unit name.";
    }
    if (mb_strlen($name) > UNIT_NAME_MAX_LENGTH) {
        return "The unit name can have up to " . UNIT_NAME_MAX_LENGTH . " characters.";
    }
    return "";
}

// On call with a connection, a name, & the id of the unit being renamed (null for a new unit), checks the name is free: Returns a message when another unit has it, or an empty text.
function check_unit_name_free($connect, $name, $ownId)
{
    $found = read_unit_by_name($connect, $name);   // The unit with this name, in any capital or small letters, or null.

    // The unit's own name is free for it, so "gram" can become "Gram".
    if ($found !== null && $found["id"] !== $ownId) {
        return unit_taken_message();
    }
    return "";
}

// On call with a unit read by read_unit(), checks that no recipe uses it: Returns the message when one does, or an empty text.
function check_unit_unused($unit)
{
    if ($unit["used_count"] > 0) {
        return unit_in_use_message($unit["name"], $unit["used_count"]);
    }
    return "";
}

// On call with a connection, the logged-in admin's id, & the value sent as the password, checks it: Returns a message for no password or a wrong one, or an empty text when it is the admin's own.
function check_unit_delete_password($connect, $accountId, $sent)
{
    if (!is_string($sent) || $sent === "") {
        return "Please enter your password.";   // A list sent as the password (password[]=x) counts as none.
    }

    $hash = read_password_hash($connect, $accountId);   // The hash saved for the admin, or null when the account is gone.
    if ($hash === null || !password_verify($sent, $hash)) {
        return "Incorrect password.";
    }
    return "";
}

/* ========== A refused add or rename, kept for the row it goes back to ========== */

// On call with the unit's id ("add" for the empty Add row), the name sent, & the message, keeps them in the session: Units opens the row again with them, once.
function keep_unit_row_problem($unitId, $name, $text)
{
    $_SESSION["unit_row_problem"] = ["id" => $unitId, "name" => $name, "text" => $text];
}

// On call, takes the refused rename kept by keep_unit_row_problem(): Returns it, or null when none was kept, & removes it so the next page load doesn't show it again.
function take_unit_row_problem()
{
    $problem = $_SESSION["unit_row_problem"] ?? null;   // The kept rename, or null when there is none.
    unset($_SESSION["unit_row_problem"]);               // Removes the rename, so it shows once.

    return is_array($problem) ? $problem : null;
}

/* ========== A problem with a delete, kept for the page it goes back to ========== */

// On call with the kind of problem ("refused" or "password"), the unit's id, & the text, keeps them in the session: Units shows them once, after the delete goes back to it.
function keep_unit_delete_problem($kind, $unitId, $text)
{
    $_SESSION["unit_delete_problem"] = ["kind" => $kind, "id" => $unitId, "text" => $text];
}

// On call, takes the problem kept by keep_unit_delete_problem(): Returns it, or null when none was kept, & removes it so the next page load doesn't show it again.
function take_unit_delete_problem()
{
    $problem = $_SESSION["unit_delete_problem"] ?? null;   // The kept problem, or null when there is none.
    unset($_SESSION["unit_delete_problem"]);               // Removes the problem, so it shows once.

    return is_array($problem) ? $problem : null;
}

// On call with the problem taken by take_unit_delete_problem() (or null) & a unit's id, picks the password message for that unit's popup: Returns it for a wrong password sent from this unit's popup, or an empty text for any other unit.
function unit_password_error($problem, $unitId)
{
    if ($problem === null || $problem["kind"] !== "password" || (string) $problem["id"] !== (string) $unitId) {
        return "";
    }
    return $problem["text"];
}

/* ========== The messages ========== */

// Returns the message for a name that another unit has.
function unit_taken_message()
{
    return "This unit already exists.";
}

// On call with a unit's name & the number of recipes that use it, returns the message for a delete that is refused.
function unit_in_use_message($name, $usedCount)
{
    $recipes = $usedCount === 1 ? "1 recipe" : $usedCount . " recipes";   // The count with its noun, in the singular for 1.
    return "\"" . $name . "\" is used in " . $recipes . ", so it can't be deleted.";
}

// Returns the message for an id that no unit has: a unit deleted since the page was opened, or an id typed by hand.
function unit_missing_message()
{
    return "This unit doesn't exist.";
}
