<?php
/* ========== Food save: adds, saves, & deletes a food with its diet ticks, & answers with the message to show ========== */

require_once __DIR__ . "/food_read.php";     // Reads the food again after a refused delete.
require_once __DIR__ . "/food_checks.php";   // Checks the name, the category, & whether the food can go, before each save.
require_once __DIR__ . "/food_diets.php";    // Checks & writes the diet ticks of a food.

// Each action returns the message for the page, as ["type" => "success" or "error", "text" => ...].

/* ========== The three actions ========== */

// On call with a connection, a name read by read_food_name(), a category read by read_food_category(), & the diet ids read by read_diet_ids_sent(), adds the food with its diet rows in one transaction: Returns the success message, or the error message when the name, the category, or a diet is wrong, the name is taken, or the save fails (then nothing is added).
function add_food($connect, $name, $category, $dietIds)
{
    $problem = check_food_values($connect, $name, $category, null);   // A message for a wrong or taken name or a wrong category, or an empty text.
    if ($problem === "") {
        $problem = check_food_diets($connect, $dietIds, null);   // A message for a wrong diet value, or an empty text (a new food has no diet to lose).
    }
    if ($problem === "") {
        $problem = insert_food_with_diets($connect, $name, $category, $dietIds);   // A message when the save fails, or an empty text.
    }
    if ($problem !== "") {
        return ["type" => "error", "text" => $problem];
    }
    return ["type" => "success", "text" => "The food \"" . $name . "\" has been added."];
}

// On call with a connection, a food read by read_food() (or null), a name, a category, & the diet ids read by read_diet_ids_sent(), saves the food with its diet rows in one transaction: Returns the success message, or the error message when the food is gone, the name, the category, or a diet is wrong, the name is taken, a diet would be left with no food, or the save fails (then nothing is changed).
function save_food_with_diets($connect, $food, $name, $category, $dietIds)
{
    if ($food === null) {
        return ["type" => "error", "text" => food_missing_message()];
    }

    $problem = check_food_values($connect, $name, $category, $food["id"]);   // A message for a wrong or taken name or a wrong category, or an empty text.
    if ($problem === "") {
        $problem = check_food_diets($connect, $dietIds, $food);   // A message for a wrong diet value or a diet left with no food, or an empty text.
    }
    if ($problem === "") {
        $problem = update_food_with_diets($connect, $food["id"], $name, $category, $dietIds);   // A message when the save fails, or an empty text.
    }
    if ($problem !== "") {
        return ["type" => "error", "text" => $problem];
    }
    return ["type" => "success", "text" => food_saved_text($food, $name, $category)];
}

// On call with a connection & a food read by read_food() (or null), deletes the food: Returns the success message, or the error message when the food is gone, in use, a diet's only food, or the delete fails.
function delete_food($connect, $food)
{
    if ($food === null) {
        return ["type" => "error", "text" => food_missing_message()];
    }

    $problem = check_food_deletable($connect, $food);   // A message when a recipe uses the food or a diet has no other, or an empty text.
    if ($problem === "") {
        $problem = delete_food_row($connect, $food);   // A message when the delete is refused, or an empty text.
    }
    if ($problem !== "") {
        return ["type" => "error", "text" => $problem];
    }
    return ["type" => "success", "text" => "The food \"" . $food["name"] . "\" has been deleted."];
}

/* ========== The values & the message of a save ========== */

// On call with a connection, a name, a category, & the id of the food being saved (null for a new food), checks them: Returns the first message of a wrong name, a taken name, or a wrong category, or an empty text.
function check_food_values($connect, $name, $category, $ownId)
{
    $problem = check_food_name($name);   // A message for an empty or too long name, or an empty text.
    if ($problem === "") {
        $problem = check_food_name_free($connect, $name, $ownId);   // A message when another food has the name, or an empty text.
    }
    if ($problem === "") {
        $problem = check_food_category($category);   // A message for no category or one outside the 14, or an empty text.
    }
    return $problem;
}

// On call with the food as it was, the name sent, & the category sent, words what the save changed: Returns the text of the message, which names the rename, the new category, both, or only a save when nothing changed.
function food_saved_text($food, $name, $category)
{
    $renamed = $food["name"] !== $name;         // True when the name changed, also only in capital or small letters.
    $moved = $food["category"] !== $category;   // True when the category changed.

    if ($renamed && $moved) {
        return "The food \"" . $food["name"] . "\" has been renamed to \"" . $name . "\" and its category is now \"" . $category . "\".";
    }
    if ($renamed) {
        return "The food \"" . $food["name"] . "\" has been renamed to \"" . $name . "\".";
    }
    if ($moved) {
        return "The category of the food \"" . $name . "\" is now \"" . $category . "\".";
    }
    return "The food \"" . $name . "\" has been saved.";
}

/* ========== The database writes ========== */

// On call with a connection, a checked name, a checked category, & the checked diet ids, inserts the food & its diet rows as one: Returns an empty text, or a message when any of them fails (then the food is not added).
function insert_food_with_diets($connect, $name, $category, $dietIds)
{
    mysqli_begin_transaction($connect);                   // From here on, nothing is kept until the commit.
    $problem = insert_food($connect, $name, $category);   // A message when the food is refused, or an empty text.
    if ($problem === "") {
        $problem = write_food_diets($connect, mysqli_insert_id($connect), $dietIds);   // A message when a diet row is refused, or an empty text.
    }
    return end_food_transaction($connect, $problem);
}

// On call with a connection, a food id, a checked name, a checked category, & the checked diet ids, changes the food & replaces its diet rows as one: Returns an empty text, or a message when any of them fails (then the food & its diets stay as they were).
function update_food_with_diets($connect, $id, $name, $category, $dietIds)
{
    mysqli_begin_transaction($connect);                        // From here on, nothing is kept until the commit.
    $problem = update_food($connect, $id, $name, $category);   // A message when the change is refused, or an empty text.
    if ($problem === "") {
        $problem = write_food_diets($connect, $id, $dietIds);   // A message when a diet row is refused, or an empty text.
    }
    return end_food_transaction($connect, $problem);
}

// On call with a connection & the message of the writes (an empty text for none), ends the transaction: Returns the message, after keeping all the writes when there is none or undoing all of them when there is one. A failed commit is logged & answered with a message.
function end_food_transaction($connect, $problem)
{
    if ($problem !== "") {
        mysqli_rollback($connect);   // Undoes the food & its diet rows together.
        return $problem;
    }

    try {
        mysqli_commit($connect);   // Keeps the food & its diet rows together.
        return "";
    } catch (mysqli_sql_exception $error) {
        error_log("Food commit failed: " . $error->getMessage());   // Keeps the reason for the team in the server's log, never on the page.
        return "The food could not be saved. Please try again.";
    }
}

// On call with a connection, a checked name, & a checked category, inserts the food: Returns an empty text, or a message when another food has the name (a second guard after the check), the category is outside the 14, or the insert fails.
function insert_food($connect, $name, $category)
{
    try {
        $stmt = mysqli_prepare($connect, "INSERT INTO foods (name, category) VALUES (?, ?)");   // Prepares the query, with placeholders (?) for the name & the category.
        mysqli_stmt_bind_param($stmt, "ss", $name, $category);                                  // Puts both in as text.
        mysqli_stmt_execute($stmt);                                                             // Runs the query.
        return "";
    } catch (mysqli_sql_exception $error) {
        return food_write_problem($error, "added");
    }
}

// On call with a connection, a food id, a checked name, & a checked category, changes the food: Returns an empty text, or a message when another food has the name (a second guard after the check), the category is outside the 14, or the update fails.
function update_food($connect, $id, $name, $category)
{
    try {
        $stmt = mysqli_prepare($connect, "UPDATE foods SET name = ?, category = ? WHERE id = ?");   // Prepares the query, with placeholders (?) for the name, the category, & the id.
        mysqli_stmt_bind_param($stmt, "ssi", $name, $category, $id);                                // Puts the name & the category in as text & the id in as a whole number.
        mysqli_stmt_execute($stmt);                                                                 // Runs the query.
        return "";
    } catch (mysqli_sql_exception $error) {
        return food_write_problem($error, "saved");
    }
}

// On call with a connection & a food read by read_food(), deletes its row: Returns an empty text, or a message when an ingredient row uses the food (a second guard after the check) or the delete fails.
function delete_food_row($connect, $food)
{
    try {
        $stmt = mysqli_prepare($connect, "DELETE FROM foods WHERE id = ?");   // Prepares the query, with a placeholder (?) for the food id.
        mysqli_stmt_bind_param($stmt, "i", $food["id"]);                      // Puts the food id in as a whole number.
        mysqli_stmt_execute($stmt);                                           // Runs the query.
        return "";
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() === 1451) {
            // An ingredient row began to use the food after the page was read: reads the food again for the true count (error 1451).
            $current = read_food($connect, $food["id"]);
            return $current === null ? food_missing_message() : food_in_use_message($current["name"], $current["used_count"]);
        }
        error_log("Food delete failed: " . $error->getMessage());   // Keeps the reason for the team in the server's log, never on the page.
        return "The food could not be deleted. Please try again.";
    }
}

// On call with the database's error & the word for the failed action ("added" or "saved"), words it: Returns the message for a name that exists (error 1062) or a category outside the 14 (error 1265), or a plain message after logging any other error.
function food_write_problem($error, $action)
{
    if ($error->getCode() === 1062) {
        return food_taken_message();   // The database's refusal of a name that exists (error 1062).
    }
    if ($error->getCode() === 1265) {
        return "Please choose a category from the list.";   // The database's refusal of a category outside the 14 (error 1265).
    }
    error_log("Food write failed: " . $error->getMessage());   // Keeps the reason for the team in the server's log, never on the page.
    return "The food could not be " . $action . ". Please try again.";
}
