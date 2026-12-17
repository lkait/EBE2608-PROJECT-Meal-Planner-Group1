<?php
/* ========== Recipe checks: the basics, the image, the rows, the recipe id, who may change a recipe, & the delete's password & popup text ========== */

require_once __DIR__ . "/recipe_read.php";   // Loads read_account_password_hash(), which reads the hash a delete checks the password against.

// The server checks the same rules as the browser, because a browser check can be switched off.

/* ========== Settings ========== */

const TITLE_MAX_LENGTH = 100;                                   // The most characters in a recipe name, as the database column allows.
const SERVINGS_MIN = 1;                                         // The fewest servings.
const SERVINGS_MAX = 255;                                       // The most servings, as the database column allows.
const MINUTES_MIN = 1;                                          // The shortest cooking time, in minutes.
const MINUTES_MAX = 65535;                                      // The longest cooking time, in minutes, as the database column (SMALLINT UNSIGNED) allows.
const IMAGE_MAX_MB = 2;                                         // The largest image, in megabytes.
const BYTES_PER_MB = 1024 * 1024;                               // One megabyte, counted as PHP counts its upload limit.
const IMAGE_MIN_BYTES = 12;                                     // The smallest file whose type PHP can read, since a shorter file has no header.
const IMAGE_TYPES = [                                           // Each allowed image type, with the ending its saved file gets.
    "image/jpeg" => "jpg",
    "image/png" => "png",
    "image/webp" => "webp",
];
const QUANTITY_MIN = 0.001;                                     // The smallest quantity: more than 0, in the column's 3 decimals.
const QUANTITY_MAX = 99999.999;                                 // The largest quantity the column (DECIMAL(8,3)) holds.
const QUANTITY_DECIMALS = 3;                                    // The most decimals of a quantity, as the column keeps them.
const STATE_MAX_LENGTH = 50;                                    // The most characters in an ingredient's state, as the column allows.
const INSTRUCTION_MAX_LENGTH = 2000;                            // The most characters in one step.
const INGREDIENTS_MAX = 99;                                     // The most ingredient rows in a recipe.
const INSTRUCTIONS_MAX = 250;                                   // The most steps in a recipe, within what a step's number (TINYINT) allows.

/* ========== Typed numbers ========== */

// On call with a typed number, removes its thousands commas: "1,000.5" becomes "1000.5", & "1,5" stays as typed.
function remove_thousands_commas($typed)
{
    $hasThousands = preg_match("/^-?\d{1,3}(,\d{3})+(\.\d+)?\z/", $typed) === 1;   // A comma before each group of 3 digits.
    return $hasThousands ? str_replace(",", "", $typed) : $typed;
}

// On call with a typed number, returns it as a whole number: Returns null for anything but digits with an optional minus sign, after the spaces & thousands commas are dropped.
function read_whole_number($typed)
{
    $text = remove_thousands_commas(trim($typed));
    if (preg_match("/^-?\d+\z/", $text) !== 1) {
        return null;
    }
    return (int) $text;   // A number too big for PHP becomes its largest value, so it is still out of range.
}

/* ========== Typed steps ========== */

// On call with a typed step, turns each line break of 2 characters into 1: The browser counts 1 & sends 2, so both count the same.
function join_line_breaks($typed)
{
    return str_replace("\r\n", "\n", $typed);
}

/* ========== Checks ========== */

// On call with a typed recipe name, checks it: Returns a message for an empty, badly encoded, or too long name, or an empty text when the name is fine.
function check_title($title)
{
    $name = trim($title);
    if ($name === "") {
        return "Please enter the recipe name.";
    }
    if (!mb_check_encoding($name, "UTF-8")) {
        return "Incorrect recipe name. Please enter it again.";
    }
    if (mb_strlen($name, "UTF-8") > TITLE_MAX_LENGTH) {
        return "Recipe name can have up to " . TITLE_MAX_LENGTH . " characters.";
    }
    return "";
}

// On call with a typed number, its name in messages, & its range, checks it: Returns a message for an empty field or anything but a whole number in range, or an empty text.
function check_whole_number($typed, $name, $min, $max)
{
    if (trim($typed) === "") {
        return "Please enter the " . $name . ".";
    }

    // Digits only, with an optional minus sign, as the browser checks it, so both show the same message.
    $number = read_whole_number($typed);
    if ($number === null || $number < $min || $number > $max) {
        return "Please enter a whole number from " . number_format($min) . " to " . number_format($max) . ".";
    }
    return "";
}

// On call with the typed servings, checks them: Returns a message, or an empty text when the servings are fine.
function check_servings($servings)
{
    return check_whole_number($servings, "servings", SERVINGS_MIN, SERVINGS_MAX);
}

// On call with the typed cooking time, checks it: Returns a message, or an empty text when the cooking time is fine.
function check_minutes($minutes)
{
    return check_whole_number($minutes, "cooking time", MINUTES_MIN, MINUTES_MAX);
}

// On call with the typed recipe name, servings, & cooking time, checks all 3: Returns the message of each wrong field by its field name, & an empty list when every field is right.
function check_recipe_basics($title, $servings, $minutes)
{
    $checks = [
        "title" => check_title($title),
        "servings" => check_servings($servings),
        "minutes" => check_minutes($minutes),
    ];
    return array_filter($checks);   // Keeps only the fields that have a message.
}

// On call with an uploaded file, checks it: Returns a message for a failed upload, a file too large, or a file that is not a JPG, PNG, or WebP image, or an empty text.
function check_image($image)
{
    if ($image["error"] === UPLOAD_ERR_NO_FILE) {
        return "";
    }

    // PHP refuses a file over its own limit before the page runs.
    if ($image["error"] === UPLOAD_ERR_INI_SIZE || $image["error"] === UPLOAD_ERR_FORM_SIZE) {
        return "Image can be up to " . IMAGE_MAX_MB . " MB.";
    }
    if ($image["error"] !== UPLOAD_ERR_OK) {
        return "The image could not be uploaded. Please choose it again.";
    }
    if ($image["size"] > IMAGE_MAX_MB * BYTES_PER_MB) {
        return "Image can be up to " . IMAGE_MAX_MB . " MB.";
    }

    // A file under 12 bytes is too short to hold an image header, so it is refused before its type is read.
    if ($image["size"] < IMAGE_MIN_BYTES) {
        return "Please choose a JPG, PNG, or WebP image.";
    }

    // Reads the file's real type from its content, never from its name, which anyone can change.
    $imageInfo = getimagesize($image["tmp_name"]);
    if ($imageInfo === false || !isset(IMAGE_TYPES[$imageInfo["mime"]])) {
        return "Please choose a JPG, PNG, or WebP image.";
    }
    return "";
}

/* ========== Checks of the rows ========== */

// On call with the typed quantity, checks it: Returns a message for an empty quantity or anything but a number in range with up to 3 decimals, or an empty text.
function check_quantity($quantity)
{
    if ($quantity === "") {
        return "Please enter the quantity.";
    }

    // The same message the browser shows, so both say the same.
    $message = "Please enter a number with up to " . QUANTITY_DECIMALS . " decimals from " . number_format(QUANTITY_MIN, QUANTITY_DECIMALS) . " to " . number_format(QUANTITY_MAX, QUANTITY_DECIMALS) . ".";

    // Digits, with an optional minus sign & up to 3 decimals, trailing zeros aside: a 4th decimal would be rounded, so it is refused.
    $isNumber = preg_match("/^-?\d+(\.\d{1," . QUANTITY_DECIMALS . "}0*)?$/", $quantity) === 1;
    if (!$isNumber || (float) $quantity < QUANTITY_MIN || (float) $quantity > QUANTITY_MAX) {
        return $message;
    }
    return "";
}

// On call with one ingredient row, the units, & the ids of the foods that exist, checks the row: Returns the message for each wrong field, by field name, or an empty list when the row is fine.
function check_ingredient($ingredient, $units, $foodIds)
{
    $messages = [];

    // The food: typed & picked from the list, which fills the hidden food id with the id of a food that exists (a changed id or a food deleted meanwhile is refused).
    if ($ingredient["food_name"] === "") {
        $messages["food_name"] = "Please enter the food.";
    } elseif (preg_match("/^[1-9]\d*$/", $ingredient["food_id"]) !== 1 || !isset($foodIds[(int) $ingredient["food_id"]])) {
        $messages["food_name"] = "Please pick a food from the list.";
    }

    $quantityMessage = check_quantity($ingredient["quantity"]);
    if ($quantityMessage !== "") {
        $messages["quantity"] = $quantityMessage;
    }

    // The unit must be one of the choices in the list.
    if (!isset($units[$ingredient["unit_id"]])) {
        $messages["unit_id"] = "Please select the unit.";
    }

    if (mb_strlen($ingredient["state"]) > STATE_MAX_LENGTH) {
        $messages["state"] = "State can have up to " . STATE_MAX_LENGTH . " characters.";
    }
    return $messages;
}

// On call with one step's text, checks it: Returns a message for an empty or too long step, or an empty text.
function check_instruction($instruction)
{
    if ($instruction === "") {
        return "Please enter the instruction.";
    }
    if (mb_strlen($instruction) > INSTRUCTION_MAX_LENGTH) {
        return "A step can have up to " . number_format(INSTRUCTION_MAX_LENGTH) . " characters.";   // Message with the comma: 2,000.
    }
    return "";
}

// On call with the counts of ingredient rows & steps, checks them: Returns the message of each wrong list by its name ("ingredients" or "instructions"), shown under that list, or an empty list when both counts are right.
function check_row_counts($ingredientCount, $instructionCount)
{
    $messages = [];
    if ($ingredientCount === 0) {
        $messages["ingredients"] = "Please add at least 1 ingredient.";
    } elseif ($ingredientCount > INGREDIENTS_MAX) {
        $messages["ingredients"] = "Please keep to " . INGREDIENTS_MAX . " ingredients.";
    }
    if ($instructionCount === 0) {
        $messages["instructions"] = "Please add at least 1 instruction.";
    } elseif ($instructionCount > INSTRUCTIONS_MAX) {
        $messages["instructions"] = "Please keep to " . INSTRUCTIONS_MAX . " instructions.";
    }
    return $messages;
}

// On call with the ingredient rows, the units, & the ids of the foods that exist, checks every row: Returns each wrong row's messages, by the row's place, or an empty list when every row is fine.
function check_ingredient_rows($ingredients, $units, $foodIds)
{
    $rowMessages = [];
    foreach ($ingredients as $index => $ingredient) {
        $messages = check_ingredient($ingredient, $units, $foodIds);
        if ($messages !== []) {
            $rowMessages[$index] = $messages;
        }
    }
    return $rowMessages;
}

// On call with the steps, checks every step: Returns each wrong step's message, by the step's place, or an empty list when every step is fine.
function check_instruction_rows($instructions)
{
    $rowMessages = [];
    foreach ($instructions as $index => $instruction) {
        $message = check_instruction($instruction);
        if ($message !== "") {
            $rowMessages[$index] = $message;
        }
    }
    return $rowMessages;
}

/* ========== The recipe id & who may change the recipe ========== */

// On call with the value sent as the recipe id, checks it: Returns it when it is a text of digits, or null for anything else, so it reads as no recipe.
function read_recipe_id($sent)
{
    return is_string($sent) && ctype_digit($sent) ? $sent : null;   // "abc", "-1", an empty id, & a list all give null.
}

// On call with the logged-in account & a recipe, checks who may edit & delete the recipe: Returns true for the recipe's author & for every admin, false for anyone else.
function can_change_recipe($account, $recipe)
{
    return $account["is_admin"] || $recipe["user_id"] === $account["id"];   // A recipe whose author was deleted (no user id) only an admin may change.
}

/* ========== The delete: the password & the popup's text ========== */

// On call with a connection, the logged-in account's id, & the value sent as the password, checks it: Returns a message for no password or a wrong one, or an empty text when it is the account's own.
function check_recipe_delete_password($connect, $accountId, $sent)
{
    if (!is_string($sent) || $sent === "") {
        return "Please enter your password.";   // A list sent as the password (password[]=x) counts as none.
    }

    $hash = read_account_password_hash($connect, $accountId);   // The hash saved for the account, or null when the account is gone.
    if ($hash === null || !password_verify($sent, $hash)) {
        return "Incorrect password.";
    }
    return "";
}

// On call with a recipe & the number of planned meals that hold it, builds the popup's text: Returns what goes with the recipe & what the planner does.
function recipe_delete_text($recipe, $mealCount)
{
    // What goes with the recipe: the image too, when the recipe has one.
    $deletedParts = "its ingredients and its instructions";
    if ($recipe["image"] !== null && $recipe["image"] !== "") {
        $deletedParts = "its ingredients, its instructions, and its image";
    }

    // The planned meals: how many hold the recipe, & that it is taken out of them.
    $mealNote = "This recipe is in no planned meal.";
    if ($mealCount === 1) {
        $mealNote = "This recipe is in 1 planned meal. It will be taken out of it, and a meal with no other recipe is deleted too.";
    } elseif ($mealCount > 1) {
        $mealNote = "This recipe is in " . $mealCount . " planned meals. It will be taken out of them, and a meal with no other recipe is deleted too.";
    }

    return "\"" . $recipe["title"] . "\" is deleted with " . $deletedParts . ". " . $mealNote;
}

/* ========== A problem with a delete, kept for the page it goes back to ========== */

// On call with the kind of problem ("refused" or "password") & the text, keeps them in the session: the recipe page shows them once, after the delete goes back to it.
function keep_recipe_delete_problem($kind, $text)
{
    $_SESSION["recipe_delete_problem"] = ["kind" => $kind, "text" => $text];
}

// On call, takes the problem kept by keep_recipe_delete_problem(): Returns it, or null when none was kept, & removes it so the next page load doesn't show it again.
function take_recipe_delete_problem()
{
    $problem = $_SESSION["recipe_delete_problem"] ?? null;   // The kept problem, or null when there is none.
    unset($_SESSION["recipe_delete_problem"]);               // Removes the problem, so it shows once.

    return is_array($problem) ? $problem : null;
}

// On call with the problem taken by take_recipe_delete_problem() (or null) & the kind to look for, picks the text: Returns it when the problem is of that kind, or an empty text.
function recipe_problem_text($problem, $kind)
{
    if ($problem === null || $problem["kind"] !== $kind) {
        return "";
    }
    return $problem["text"];
}
