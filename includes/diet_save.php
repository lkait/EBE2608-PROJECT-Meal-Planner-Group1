<?php
/* ========== Diet save: adds, saves, & deletes a diet with the foods it excludes, & answers with the message to show ========== */

require_once __DIR__ . "/diet_checks.php";   // Checks the name, the description, & the foods before each save.

// Each action returns the answer for the page, as ["type" => "success" or "error", "text" => the message, "errors" => the messages by field].

/* ========== The three actions ========== */

// On call with a connection, a name, a description (or null), & the food ids read by the read functions of diet_checks.php, adds the diet with its foods in one transaction: Returns the success answer, or an error answer when a value is wrong, the name is taken, or the save fails (then nothing is added).
function add_diet($connect, $name, $description, $foodIds)
{
    return store_diet($connect, null, $name, $description, $foodIds);
}

// On call with a connection, a diet read by read_diet() (or null), a name, a description, & the food ids, saves the diet & replaces its foods in one transaction: Returns the success answer, or an error answer when the diet is gone, a value is wrong, the name is taken, or the save fails (then nothing is changed).
function save_diet($connect, $diet, $name, $description, $foodIds)
{
    if ($diet === null) {
        return diet_answer("error", diet_missing_message(), []);
    }
    return store_diet($connect, $diet, $name, $description, $foodIds);
}

// On call with a connection & a diet read by read_diet() (or null), deletes the diet: Returns the success answer, or an error answer when the diet is gone or the delete fails. Its foods_diets rows go with it & the foods stay.
function delete_diet($connect, $diet)
{
    if ($diet === null) {
        return diet_answer("error", diet_missing_message(), []);
    }

    try {
        $stmt = mysqli_prepare($connect, "DELETE FROM diets WHERE id = ?");   // Prepares the query, with a placeholder (?) for the diet id.
        mysqli_stmt_bind_param($stmt, "i", $diet["id"]);                      // Puts the diet id in as a whole number.
        mysqli_stmt_execute($stmt);                                           // Runs the query: the database takes the diet's foods_diets rows with it.
        if (mysqli_stmt_affected_rows($stmt) === 0) {
            return diet_answer("error", diet_missing_message(), []);   // Another admin deleted the diet since it was read.
        }
    } catch (mysqli_sql_exception $error) {
        error_log("Diet delete failed: " . $error->getMessage());   // Keeps the reason for the team in the server's log, never on the page.
        return diet_answer("error", "The diet could not be deleted. Please try again.", []);
    }
    return diet_answer("success", "The diet \"" . $diet["name"] . "\" has been deleted.", []);
}

/* ========== The save ========== */

// On call with a type, a text, & the messages by field, builds the answer of an action: Returns the list the pages read.
function diet_answer($type, $text, $errors)
{
    return ["type" => $type, "text" => $text, "errors" => $errors];
}

// On call with a connection, the diet being saved (null for a new diet), & the values read, checks them & writes: Returns the success answer with the words of the change, or an error answer.
function store_diet($connect, $diet, $name, $description, $foodIds)
{
    $errors = check_diet_values($connect, $name, $description, $foodIds, $diet === null ? null : (int) $diet["id"]);   // The messages by field, or an empty list.
    if ($errors !== []) {
        return diet_answer("error", "Nothing was saved. Please correct the marked fields.", $errors);
    }

    $result = write_diet_in_transaction($connect, $diet, $name, $description, $foodIds);   // The result of the writes: ok, or a message.
    if (!$result["ok"]) {
        return diet_answer("error", $result["text"], []);
    }
    return diet_answer("success", diet_saved_text($diet, $name), []);
}

// On call with a connection, the diet (or null), & the checked values, writes the diet row & its food rows as one: Returns the list ["ok" => true, "text" => an empty text], or ["ok" => false, "text" => the message] when any write fails, after undoing all of them.
function write_diet_in_transaction($connect, $diet, $name, $description, $foodIds)
{
    mysqli_begin_transaction($connect);   // From here on, nothing is kept until the commit.
    try {
        $dietId = $diet === null ? insert_diet_row($connect, $name, $description) : update_diet_row($connect, (int) $diet["id"], $name, $description);
        write_diet_foods($connect, $dietId, $foodIds);
        mysqli_commit($connect);   // Keeps the diet & its foods together.
        return ["ok" => true, "text" => ""];
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($connect);   // Undoes the diet & its food rows together.
        return ["ok" => false, "text" => diet_write_problem($error)];
    } catch (RuntimeException $error) {
        mysqli_rollback($connect);
        return ["ok" => false, "text" => $error->getMessage()];   // The diet is gone since it was read.
    }
}

// On call with a connection, a checked name, & a description, inserts the diet row: Returns the new id. A database error is thrown to the caller.
function insert_diet_row($connect, $name, $description)
{
    $stmt = mysqli_prepare($connect, "INSERT INTO diets (name, description) VALUES (?, ?)");   // Prepares the query, with placeholders (?) for the name & the description.
    $stored = $description === "" ? null : $description;                                       // No description is saved as no value, not as an empty text.
    mysqli_stmt_bind_param($stmt, "ss", $name, $stored);                                       // Puts both in as text.
    mysqli_stmt_execute($stmt);                                                                // Runs the query.
    return (int) mysqli_insert_id($connect);
}

// On call with a connection, a diet id, a checked name, & a description, updates the diet row: Returns the id. A database error is thrown to the caller, & a diet deleted since it was read throws a RuntimeException with the message.
function update_diet_row($connect, $id, $name, $description)
{
    $stmt = mysqli_prepare($connect, "SELECT id FROM diets WHERE id = ? FOR UPDATE");   // Locks the diet's row, so another admin's delete waits for this save.
    mysqli_stmt_bind_param($stmt, "i", $id);                                            // Puts the diet id in as a whole number.
    mysqli_stmt_execute($stmt);                                                         // Runs the query.
    if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) === null) {
        throw new RuntimeException(diet_missing_message());
    }

    $stmt = mysqli_prepare($connect, "UPDATE diets SET name = ?, description = ? WHERE id = ?");   // Prepares the query, with placeholders (?) for the name, the description, & the id.
    $stored = $description === "" ? null : $description;                                           // No description is saved as no value, not as an empty text.
    mysqli_stmt_bind_param($stmt, "ssi", $name, $stored, $id);                                     // Puts the name & the description in as text & the id as a whole number.
    mysqli_stmt_execute($stmt);                                                                    // Runs the query.
    return $id;
}

// On call with a connection, a diet id, & the checked food ids, replaces the diet's rows in foods_diets: Returns nothing. A database error is thrown to the caller, who undoes the transaction.
function write_diet_foods($connect, $dietId, $foodIds)
{
    $stmt = mysqli_prepare($connect, "DELETE FROM foods_diets WHERE diet_id = ?");   // Prepares the query, with a placeholder (?) for the diet id.
    mysqli_stmt_bind_param($stmt, "i", $dietId);                                     // Puts the diet id in as a whole number.
    mysqli_stmt_execute($stmt);                                                      // Runs the query: takes out every old row of the diet.

    $stmt = mysqli_prepare($connect, "INSERT INTO foods_diets (diet_id, food_id) VALUES (?, ?)");   // Prepares the query, with placeholders (?) for the diet & the food.
    foreach ($foodIds as $foodId) {
        mysqli_stmt_bind_param($stmt, "ii", $dietId, $foodId);   // Puts both ids in as whole numbers.
        mysqli_stmt_execute($stmt);                              // Runs the query: one row for each ticked food.
    }
}

// On call with the database's error, words it: Returns the message for a name that exists (error 1062) or a food that is gone (error 1452), or a plain message after logging any other error.
function diet_write_problem($error)
{
    if ($error->getCode() === 1062) {
        return diet_taken_message();   // The database's refusal of a name that exists (error 1062).
    }
    if ($error->getCode() === 1452) {
        return diet_foods_wrong_message();   // The database's refusal of a food that doesn't exist (error 1452).
    }
    error_log("Diet write failed: " . $error->getMessage());   // Keeps the reason for the team in the server's log, never on the page.
    return "The diet could not be saved. Please try again.";
}

/* ========== The message of a save ========== */

// On call with the diet as it was (null for a new diet) & the name saved, words what the save did: Returns the text for an add, a rename, or a save with the name kept.
function diet_saved_text($diet, $name)
{
    if ($diet === null) {
        return "The diet \"" . $name . "\" has been added.";
    }
    if ($diet["name"] !== $name) {
        return "The diet \"" . $diet["name"] . "\" has been renamed to \"" . $name . "\".";   // Also a change only in capital or small letters.
    }
    return "The diet \"" . $name . "\" has been saved.";
}
