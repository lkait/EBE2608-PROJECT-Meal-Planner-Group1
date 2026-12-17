<?php
/* ========== Diet checks: the name, description, foods, id, & filters sent, the delete's password, the addresses, & the messages ========== */

require_once __DIR__ . "/diet_read.php";   // Reads the diet a name points to, & the foods that exist.
require_once __DIR__ . "/unit_read.php";   // Reads the hash of the admin's password, which Foods & Units check before a delete too.
require_once __DIR__ . "/food_read.php";   // Loads escape_like(), which makes the filter's % & _ plain characters.

// The server checks every value again, because a browser check can be switched off.

const DIET_NAME_MAX_LENGTH = 50;           // The most characters in a diet's name, as the database column allows.
const DIET_DESCRIPTION_MAX_LENGTH = 500;   // The most characters in a diet's description, as the database column allows.
const DIET_FILTER_MAX_LENGTH = 100;        // The most characters of a typed filter.

/* ========== The values sent ========== */

// On call with the value sent as the name, reads it: Returns the name without spaces at both ends (also a no-break space or a tab) & with a capital first letter, or an empty text when it is not a text, so it reads as no name.
function read_diet_name($sent)
{
    if (!is_string($sent) || !mb_check_encoding($sent, "UTF-8")) {
        return "";   // A list sent as the name (name[]=x) or a text that is not UTF-8 gives an empty text.
    }

    $name = preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', "", $sent) ?? $sent;   // Takes every kind of space off both ends, as the database's own check does for the plain ones.
    return mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1);       // Only the first letter changes, so the rest stays as typed.
}

// On call with the value sent as the description, reads it: Returns the text without spaces at both ends & with line breaks as one character each, or null when it is not a text, so it reads as a wrong value.
function read_diet_description($sent)
{
    if (!is_string($sent) || !mb_check_encoding($sent, "UTF-8")) {
        return null;   // A list sent as the description or a text that is not UTF-8 is not a description.
    }

    $text = str_replace(["\r\n", "\r"], "\n", $sent);                        // A browser sends 2 characters for a line break, but its own length check counts 1.
    return preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', "", $text) ?? $text;   // Takes every kind of space off both ends.
}

// On call with the value sent as the diet id, reads it: Returns it as a whole number when it is a text of digits, or null for anything else, so it reads as no diet.
function read_diet_id($sent)
{
    return is_string($sent) && ctype_digit($sent) && strlen($sent) < 10 ? (int) $sent : null;   // "abc", "-1", an empty id, a very long number, & a list all give null.
}

// On call with the value sent as "foods" (the ticked boxes), reads it: Returns the ids as a list of whole numbers (no repeats), an empty list when no box is ticked, or null when the value is not a list of whole numbers.
function read_diet_food_ids_sent($sent)
{
    if ($sent === null) {
        return [];   // A browser sends nothing when no box is ticked.
    }
    if (!is_array($sent)) {
        return null;   // "foods=2" is not what the form sends.
    }

    $ids = [];   // The food ids read so far.
    foreach ($sent as $id) {
        if (!is_string($id) || !ctype_digit($id)) {
            return null;   // One wrong value refuses the whole send, so nothing is half saved.
        }
        $ids[] = (int) $id;   // A huge number becomes the biggest whole number, which no food has, so it is refused later.
    }
    return array_values(array_unique($ids));
}

// On call with the value sent as a filter text, reads it: Returns the text without spaces at both ends & cut to the longest filter, or an empty text for no text.
function read_diet_filter_text($sent)
{
    return is_string($sent) ? mb_substr(trim($sent), 0, DIET_FILTER_MAX_LENGTH) : "";   // A list sent as the filter gives an empty text.
}

// On call with the address values, reads the list's filter: Returns the name part & the description part. The phone's one search box (search) counts as the name part.
function read_diet_filter($get)
{
    $name = read_diet_filter_text($get["diet"] ?? "");   // The wide screen's Diet box.
    return [
        "name" => $name !== "" ? $name : read_diet_filter_text($get["search"] ?? ""),
        "description" => read_diet_filter_text($get["description"] ?? ""),
    ];
}

// On call with the address values, reads the page a delete started on: Returns "edit" for Edit Diet (from=edit), or "list" for any other value, so only a known page is ever gone back to.
function read_diet_delete_from($get)
{
    return ($get["from"] ?? "") === "edit" ? "edit" : "list";
}

// On call with a filter text, builds the pattern for LIKE: Returns the text with % & _ made plain characters, * turned into any letters, ? into one letter, & a % at both ends.
function diet_like_pattern($text)
{
    $plain = escape_like($text);                                      // The characters that mean something in LIKE become plain letters.
    return "%" . str_replace(["*", "?"], ["%", "_"], $plain) . "%";   // The filter's own wildcards.
}

/* ========== The page's addresses ========== */

// On call with a filter, builds the part of an address after the "?": Returns the filter's parts that are not empty, or an empty text.
function diet_filter_query($filter)
{
    $parts = [];   // The values the address carries.
    if ($filter["name"] !== "") {
        $parts["diet"] = $filter["name"];
    }
    if ($filter["description"] !== "") {
        $parts["description"] = $filter["description"];
    }
    return http_build_query($parts);
}

// On call with a filter, builds the address of the Diets list: Returns "diets.php" with the filter.
function diets_list_address($filter)
{
    $query = diet_filter_query($filter);   // The parts of the address that are not empty.
    return "diets.php" . ($query === "" ? "" : "?" . $query);
}

// On call with a diet id (null for a new diet) & a filter, builds the address of the Edit Diet page: Returns "diet_edit.php" with the id, so Save & Cancel go back to the same filtered list.
function diet_edit_address($id, $filter)
{
    $query = diet_filter_query($filter);            // The parts of the address that are not empty.
    $parts = ($id === null ? [] : ["id=" . $id]);   // The id comes first, when there is one.
    $parts = $query === "" ? $parts : array_merge($parts, [$query]);
    return "diet_edit.php" . ($parts === [] ? "" : "?" . implode("&", $parts));
}

// On call with a diet id, a filter, & the page the popup sits on ("edit" for Edit Diet, any other value for the list), builds the address a Delete popup sends to: Returns "diet_delete.php" with the id & the filter, & with from=edit for Edit Diet, so a wrong password goes back to the page that holds the popup.
function diet_delete_address($id, $filter, $from = "list")
{
    $query = diet_filter_query($filter);   // The parts of the address that are not empty.
    $parts = ["id=" . $id];                // The id comes first.
    if ($query !== "") {
        $parts[] = $query;
    }
    if ($from === "edit") {
        $parts[] = "from=edit";
    }
    return "diet_delete.php?" . implode("&", $parts);
}

/* ========== The checks ========== */

// On call with a connection, the name read by read_diet_name(), the description read by read_diet_description(), the food ids read by read_diet_food_ids_sent(), & the id of the diet being saved (null for a new diet), checks them all: Returns the messages by field (name, description, foods), or an empty list when every value is fine.
function check_diet_values($connect, $name, $description, $foodIds, $ownId)
{
    $errors = [];   // The messages found so far, by field.

    $problem = check_diet_name($name);
    $problem = $problem === "" ? check_diet_name_free($connect, $name, $ownId) : $problem;   // A name that is wrong is not looked up.
    if ($problem !== "") {
        $errors["name"] = $problem;
    }
    $problem = check_diet_description($description);
    if ($problem !== "") {
        $errors["description"] = $problem;
    }
    $problem = check_diet_foods($connect, $foodIds);
    if ($problem !== "") {
        $errors["foods"] = $problem;
    }
    return $errors;
}

// On call with a name read by read_diet_name(), checks it: Returns a message for an empty or too long name, or an empty text when the name is fine.
function check_diet_name($name)
{
    if ($name === "") {
        return diet_name_missing_message();
    }
    if (mb_strlen($name) > DIET_NAME_MAX_LENGTH) {
        return "A diet name can have up to " . DIET_NAME_MAX_LENGTH . " characters.";
    }
    return "";
}

// On call with a connection, a name, & the id of the diet being saved (null for a new diet), checks the name is free: Returns a message when another diet has it, or an empty text.
function check_diet_name_free($connect, $name, $ownId)
{
    $found = read_diet_by_name($connect, $name);   // The diet with this name, in any capital or small letters, with or without accents, or null.

    // The diet's own name is free for it, so "gluten-free" can become "Gluten-free".
    if ($found !== null && (int) $found["id"] !== $ownId) {
        return diet_taken_message();
    }
    return "";
}

// On call with a description read by read_diet_description() (or null), checks it: Returns a message for a wrong or too long description, or an empty text. An empty description is fine.
function check_diet_description($description)
{
    if ($description === null) {
        return "Please enter the description as text.";
    }
    if (mb_strlen($description) > DIET_DESCRIPTION_MAX_LENGTH) {
        return "A description can have up to " . DIET_DESCRIPTION_MAX_LENGTH . " characters.";
    }
    return "";
}

// On call with a connection & the food ids read by read_diet_food_ids_sent() (or null), checks them: Returns a message for a wrong value, no food, or a food that doesn't exist, or an empty text.
function check_diet_foods($connect, $foodIds)
{
    if ($foodIds === null) {
        return diet_foods_wrong_message();
    }
    if ($foodIds === []) {
        return "Please tick at least 1 food.";
    }

    $known = array_map("intval", array_column(read_diet_foods($connect), "id"));   // The ids of the foods that exist, as whole numbers.
    if (array_diff($foodIds, $known) !== []) {
        return diet_foods_wrong_message();
    }
    return "";
}

// On call with a connection, the logged-in admin's id, & the value sent as the password, checks it: Returns a message for no password or a wrong one, or an empty text when it is the admin's own.
function check_diet_delete_password($connect, $accountId, $sent)
{
    if (!is_string($sent) || $sent === "") {
        return "Please enter your password.";   // A list sent as the password (password[]=x) counts as none.
    }

    $hash = read_admin_password_hash($connect, $accountId);   // The hash saved for the admin, or null when the account is gone.
    if ($hash === null || !password_verify($sent, $hash)) {
        return "Incorrect password.";
    }
    return "";
}

/* ========== A problem with a delete, kept for the page it goes back to ========== */

// On call with the kind of problem ("refused" or "password"), the diet's id, & the text, keeps them in the session: Diets shows them once, after the delete goes back to it.
function keep_diet_delete_problem($kind, $dietId, $text)
{
    $_SESSION["diet_delete_problem"] = ["kind" => $kind, "id" => $dietId, "text" => $text];
}

// On call, takes the problem kept by keep_diet_delete_problem(): Returns it, or null when none was kept, & removes it so the next page load doesn't show it again.
function take_diet_delete_problem()
{
    $problem = $_SESSION["diet_delete_problem"] ?? null;   // The kept problem, or null when there is none.
    unset($_SESSION["diet_delete_problem"]);               // Removes the problem, so it shows once.

    return is_array($problem) ? $problem : null;
}

// On call with the problem taken by take_diet_delete_problem() (or null) & a diet's id, picks the password message for that diet's popup: Returns it for a wrong password sent from this diet's popup, or an empty text for any other diet.
function diet_password_error($problem, $dietId)
{
    if ($problem === null || $problem["kind"] !== "password" || (string) $problem["id"] !== (string) $dietId) {
        return "";
    }
    return $problem["text"];
}

/* ========== The messages ========== */

// Returns the message for a name that another diet has.
function diet_taken_message()
{
    return "This diet already exists.";
}

// Returns the message for an empty diet name, which the server & the browser's checks both show.
function diet_name_missing_message()
{
    return "Please enter a diet name.";
}

// Returns the message for an id that no diet has: a diet deleted since the page was opened, or an id typed by hand.
function diet_missing_message()
{
    return "This diet doesn't exist.";
}

// Returns the message for a food value that the form can't send: a food that doesn't exist, or a value that is not a list of whole numbers.
function diet_foods_wrong_message()
{
    return "Please choose the foods from the list.";
}

// On call with a diet's name & the number of foods it excludes, returns the text of its Delete popup: what goes & what stays.
function diet_delete_text($name, $foodCount)
{
    $foods = $foodCount === 1 ? "The 1 food it excludes stays" : "The " . $foodCount . " foods it excludes stay";   // The count with its verb, in the singular for 1.
    return "\"" . $name . "\" is deleted for good. " . $foods . ", and so do the other diets. The recipe filter no longer shows it.";
}
