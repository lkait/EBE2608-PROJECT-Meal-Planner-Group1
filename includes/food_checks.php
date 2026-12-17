<?php
/* ========== Food checks: the text, name, category, & id sent, the delete's password, & the messages of a wrong name, a food in use, or a diet's only food ========== */

require_once __DIR__ . "/food_read.php";     // Reads the food a name points to, & the diets a delete would empty.
require_once __DIR__ . "/unit_read.php";     // Reads the hash of the admin's password, which Units checks before a delete too.
require_once __DIR__ . "/food_filter.php";   // Loads food_filter_query_parts(), which puts the Category & Excluded By filters into a list's address.

// The server checks every value again, because a browser check can be switched off.

const FOOD_NAME_MAX_LENGTH = 100;    // The most characters in a food's name, as the database column allows.
const FOOD_LOOKUP_MIN_LETTERS = 2;   // The lookup answers from 2 typed letters on.

// The 14 categories a food can be in, in the order of the list. The database holds the same 14 in its column.
const FOOD_CATEGORIES = ["Vegetables", "Fruits", "Herbs & spices", "Grains & pasta", "Fish & seafood", "Meat", "Dairy & eggs", "Fats & oils", "Bread & baked goods", "Legumes", "Nuts & seeds", "Sauces & soups", "Sweets", "Drinks"];

// Returns the 14 categories A to Z, as the Category filter & a row's Category menu list them.
function food_categories_a_to_z()
{
    $categories = FOOD_CATEGORIES;
    sort($categories);
    return $categories;
}

/* ========== The values sent ========== */

// On call with the value sent as the lookup's text, reads it: Returns the text without spaces at both ends, or an empty text for a text below 2 letters, above the longest name, or not a text (so the lookup answers with no foods).
function read_food_lookup_text($sent)
{
    $text = is_string($sent) ? trim($sent) : "";   // A list sent as the text (name[]=x) gives an empty text.
    $length = mb_strlen($text);                    // The letters, counted as the person sees them.

    if ($length < FOOD_LOOKUP_MIN_LETTERS || $length > FOOD_NAME_MAX_LENGTH) {
        return "";   // No food has a shorter or a longer name to find.
    }
    return $text;
}

// On call with a food's name, makes its first letter a capital: Returns the name with a capital first letter (also an accented one), the rest as typed, or an empty text for an empty name.
function capitalize_food_name($name)
{
    return mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1);   // Only the first letter changes, so "Greek, thick" keeps its own letters.
}

// On call with the value sent as the name, reads it: Returns the name without spaces at both ends (also a no-break space or a tab) & with a capital first letter, or an empty text when it is not a text or not UTF-8, so it reads as no name.
function read_food_name($sent)
{
    if (!is_string($sent) || !mb_check_encoding($sent, "UTF-8")) {
        return "";   // A list sent as the name (name[]=x) or a text that is not UTF-8 gives an empty text.
    }

    $name = preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', "", $sent) ?? $sent;   // Takes every kind of space off both ends, as the database's own check does for the plain ones.
    return capitalize_food_name($name);
}

// On call with the value sent as the category, reads it: Returns the text, or an empty text when it is not a text, so it reads as no category.
function read_food_category($sent)
{
    return is_string($sent) ? $sent : "";   // A list sent as the category gives an empty text.
}

// On call with the value sent as the food id, reads it: Returns it when it is a text of digits, or null for anything else, so it reads as no food.
function read_food_id($sent)
{
    return is_string($sent) && ctype_digit($sent) ? $sent : null;   // "abc", "-1", an empty id, & a list all give null.
}

// On call with the value sent as "add", reads it: Returns true only for the text "1" (the Add Food box's address), so any other value or a list reads as no add row.
function read_food_add($sent)
{
    return $sent === "1";   // "abc", "0", an empty text, & a list (add[]=1) all give false.
}

// On call with the value sent as the search text, reads it: Returns the text without spaces at both ends & cut to the longest name, or an empty text for no text.
function read_food_search($sent)
{
    return is_string($sent) ? mb_substr(trim($sent), 0, FOOD_NAME_MAX_LENGTH) : "";   // A list sent as the search gives an empty text.
}

/* ========== The page's address ========== */

// On call with a search text & the filter (none for no filter), builds the address of the Foods list: Returns "foods.php" with the search & the filter, left out when empty.
function foods_list_address($search, $filter = FOOD_NO_FILTER)
{
    $query = food_list_query($search, $filter);   // The parts of the address that are not their default.
    return "foods.php" . ($query === "" ? "" : "?" . $query);
}

// On call with a food id, a search text, & the filter, builds the address a Delete popup sends to: Returns "food_delete.php" with the id, so the delete goes back to the same list.
function food_delete_address($id, $search, $filter = FOOD_NO_FILTER)
{
    $query = food_list_query($search, $filter);   // The parts of the address that are not their default.
    return "food_delete.php?id=" . $id . ($query === "" ? "" : "&" . $query);
}

// On call with a food id, a search text, & the filter, builds the address of the list with that food's row in edit mode: Returns "foods.php" with the search, the filter, & the id, & the row's anchor, so the list scrolls to it.
function food_edit_address($id, $search, $filter = FOOD_NO_FILTER)
{
    $query = food_list_query($search, $filter);   // The parts of the address that are not their default.
    return "foods.php?" . ($query === "" ? "" : $query . "&") . "edit=" . $id . "#food" . $id;
}

// On call with a search text & the filter, builds the address of the list with the empty Add row in edit mode: Returns "foods.php" with the search, the filter, & add=1, & the row's anchor, so a refused add comes back to its row.
function food_add_address($search, $filter = FOOD_NO_FILTER)
{
    $query = food_list_query($search, $filter);   // The parts of the address that are not their default.
    return "foods.php?" . ($query === "" ? "" : $query . "&") . "add=1#foodadd";
}

// On call with a search text & the filter, builds the part of an address after the "?": Returns the search & the filter as they are not their default, or an empty text.
function food_list_query($search, $filter)
{
    $parts = [];   // The values the address carries.

    if ($search !== "") {
        $parts["search"] = $search;
    }
    $parts = array_merge($parts, food_filter_query_parts($filter));   // The mode & the diets, or No Diets.
    return http_build_query($parts);
}

/* ========== The checks ========== */

// On call with a name read by read_food_name(), checks it: Returns a message for an empty or too long name, or an empty text when the name is fine.
function check_food_name($name)
{
    if ($name === "") {
        return "Please enter a food name.";
    }
    if (mb_strlen($name) > FOOD_NAME_MAX_LENGTH) {
        return "The food name can have up to " . FOOD_NAME_MAX_LENGTH . " characters.";
    }
    return "";
}

// On call with a category read by read_food_category(), checks it: Returns a message for no category or one outside the 14, or an empty text when it is one of them.
function check_food_category($category)
{
    if ($category === "") {
        return "Please choose a category.";
    }
    if (!in_array($category, FOOD_CATEGORIES, true)) {
        return "Please choose a category from the list.";
    }
    return "";
}

// On call with a connection, a name, & the id of the food being saved (null for a new food), checks the name is free: Returns a message when another food has it, or an empty text.
function check_food_name_free($connect, $name, $ownId)
{
    $found = read_food_by_name($connect, $name);   // The food with this name, in any capital or small letters, or null.

    // The food's own name is free for it, so "flour" can become "Flour".
    if ($found !== null && $found["id"] !== $ownId) {
        return food_taken_message();
    }
    return "";
}

// On call with a connection & a food read by read_food(), checks that the food can go: Returns the message when a recipe uses it or it is the only food a diet excludes, or an empty text.
function check_food_deletable($connect, $food)
{
    if ($food["used_count"] > 0) {
        return food_in_use_message($food["name"], $food["used_count"]);
    }
    if ($food["only_diets"] > 0) {
        return food_only_diet_message($food["name"], read_diets_left_empty($connect, $food["id"]));
    }
    return "";
}

// On call with a connection, the logged-in admin's id, & the value sent as the password, checks it: Returns a message for no password or a wrong one, or an empty text when it is the admin's own.
function check_food_delete_password($connect, $accountId, $sent)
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

// On call with the kind of problem ("refused" or "password"), the food's id, & the text, keeps them in the session: Foods shows them once, after the delete goes back to it.
function keep_food_delete_problem($kind, $foodId, $text)
{
    $_SESSION["food_delete_problem"] = ["kind" => $kind, "id" => $foodId, "text" => $text];
}

// On call, takes the problem kept by keep_food_delete_problem(): Returns it, or null when none was kept, & removes it so the next page load doesn't show it again.
function take_food_delete_problem()
{
    $problem = $_SESSION["food_delete_problem"] ?? null;   // The kept problem, or null when there is none.
    unset($_SESSION["food_delete_problem"]);               // Removes the problem, so it shows once.

    return is_array($problem) ? $problem : null;
}

// On call with the problem taken by take_food_delete_problem() (or null) & a food's id, picks the password message for that food's popup: Returns it for a wrong password sent from this food's popup, or an empty text for any other food.
function food_password_error($problem, $foodId)
{
    if ($problem === null || $problem["kind"] !== "password" || (string) $problem["id"] !== (string) $foodId) {
        return "";
    }
    return $problem["text"];
}

/* ========== A refused add or save, kept for the row it goes back to ========== */

// On call with the food's id ("add" for the empty Add row), the values sent (name, category, & diet ids), & the message, keeps them in the session: Foods opens the row again with them, once.
function keep_food_row_problem($foodId, $name, $category, $dietIds, $text)
{
    $_SESSION["food_row_problem"] = ["id" => $foodId, "name" => $name, "category" => $category, "diets" => $dietIds ?? [], "text" => $text];
}

// On call, takes the refused save kept by keep_food_row_problem(): Returns it, or null when none was kept, & removes it so the next page load doesn't show it again.
function take_food_row_problem()
{
    $problem = $_SESSION["food_row_problem"] ?? null;   // The kept save, or null when there is none.
    unset($_SESSION["food_row_problem"]);               // Removes the save, so it shows once.

    return is_array($problem) ? $problem : null;
}

/* ========== The messages ========== */

// Returns the message for a name that another food has.
function food_taken_message()
{
    return "This food already exists.";
}

// On call with a food's name & the number of recipes that use it, returns the message for a delete that is refused.
function food_in_use_message($name, $usedCount)
{
    $recipes = $usedCount === 1 ? "1 recipe" : $usedCount . " recipes";   // The count with its noun, in the singular for 1.
    return $name . " is used in " . $recipes . ", so it can't be deleted.";
}

// On call with a food's name & the names of the diets it is the only excluded food of, returns the message for a delete that is refused.
function food_only_diet_message($name, $dietNames)
{
    if (count($dietNames) === 1) {
        return $name . " is the only food that the diet \"" . $dietNames[0] . "\" excludes, so it can't be deleted. Please change or delete the diet first.";
    }
    return $name . " is the only food that these diets exclude: \"" . implode("\", \"", $dietNames) . "\", so it can't be deleted. Please change or delete the diets first.";
}

// Returns the message for an id that no food has: a food deleted since the page was opened, or an id typed by hand.
function food_missing_message()
{
    return "This food doesn't exist.";
}
