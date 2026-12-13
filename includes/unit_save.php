<?php
/* ========== Unit save: adds, renames, & deletes a unit, & answers with the message to show ========== */

require_once __DIR__ . "/unit_read.php";     // Reads the unit again after a refused delete.
require_once __DIR__ . "/unit_checks.php";   // Checks the name & whether the unit is in use, before each save.

// Each action returns the message for the page, as ["type" => "success" or "error", "text" => ...].

/* ========== The three actions ========== */

// On call with a connection & a name read by read_unit_name(), adds the unit: Returns the success message, or the error message when the name is wrong, taken, or the save fails.
function add_unit($connect, $name)
{
    $problem = check_unit_name($name);                            // A message for an empty or too long name, or an empty text.
    if ($problem === "") {
        $problem = check_unit_name_free($connect, $name, null);   // A message when another unit has the name, or an empty text.
    }
    if ($problem === "") {
        $problem = insert_unit($connect, $name);                  // A message when the save fails, or an empty text.
    }
    if ($problem !== "") {
        return ["type" => "error", "text" => $problem];
    }
    return ["type" => "success", "text" => "The unit \"" . $name . "\" has been added."];
}

// On call with a connection, a unit read by read_unit() (or null), & a name read by read_unit_name(), renames the unit: Returns the success message, or the error message when the unit is gone, the name is wrong or taken, or the save fails.
function rename_unit($connect, $unit, $name)
{
    if ($unit === null) {
        return ["type" => "error", "text" => unit_missing_message()];
    }

    $problem = check_unit_name($name);                                   // A message for an empty or too long name, or an empty text.
    if ($problem === "") {
        $problem = check_unit_name_free($connect, $name, $unit["id"]);   // A message when another unit has the name, or an empty text.
    }
    if ($problem === "") {
        $problem = update_unit_name($connect, $unit["id"], $name);       // A message when the save fails, or an empty text.
    }
    if ($problem !== "") {
        return ["type" => "error", "text" => $problem];
    }

    // The same name typed again changes nothing, so the message says it was saved.
    if ($unit["name"] === $name) {
        return ["type" => "success", "text" => "The unit \"" . $name . "\" has been saved."];
    }
    return ["type" => "success", "text" => "The unit \"" . $unit["name"] . "\" has been renamed to \"" . $name . "\"."];
}

// On call with a connection & a unit read by read_unit() (or null), deletes the unit: Returns the success message, or the error message when the unit is gone, in use, or the delete fails.
function delete_unit($connect, $unit)
{
    if ($unit === null) {
        return ["type" => "error", "text" => unit_missing_message()];
    }

    $problem = check_unit_unused($unit);               // A message when an ingredient row uses the unit, or an empty text.
    if ($problem === "") {
        $problem = delete_unit_row($connect, $unit);   // A message when the delete is refused, or an empty text.
    }
    if ($problem !== "") {
        return ["type" => "error", "text" => $problem];
    }
    return ["type" => "success", "text" => "The unit \"" . $unit["name"] . "\" has been deleted."];
}

/* ========== The database writes ========== */

// On call with a connection & a checked name, inserts the unit: Returns an empty text, or a message when another unit has the name (a second guard after the check) or the insert fails.
function insert_unit($connect, $name)
{
    try {
        $stmt = mysqli_prepare($connect, "INSERT INTO units (name) VALUES (?)");   // Prepares the query, with a placeholder (?) for the name.
        mysqli_stmt_bind_param($stmt, "s", $name);                                 // Puts the name into the placeholder, as text.
        mysqli_stmt_execute($stmt);                                                // Runs the query.
        return "";
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() === 1062) {
            return unit_taken_message();                    // The database's refusal of a name that exists (error 1062).
        }
        error_log("Unit add failed: " . $error->getMessage());   // Keeps the reason for the team in the server's log, never on the page.
        return "The unit could not be added. Please try again.";
    }
}

// On call with a connection, a unit id, & a checked name, changes the unit's name: Returns an empty text, or a message when another unit has the name (a second guard after the check) or the update fails.
function update_unit_name($connect, $id, $name)
{
    try {
        $stmt = mysqli_prepare($connect, "UPDATE units SET name = ? WHERE id = ?");   // Prepares the query, with placeholders (?) for the name & the id.
        mysqli_stmt_bind_param($stmt, "si", $name, $id);                              // Puts the name in as text & the id in as a whole number.
        mysqli_stmt_execute($stmt);                                                   // Runs the query.
        return "";
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() === 1062) {
            return unit_taken_message();                       // The database's refusal of a name that exists (error 1062).
        }
        error_log("Unit rename failed: " . $error->getMessage());   // Keeps the reason for the team in the server's log, never on the page.
        return "The unit could not be saved. Please try again.";
    }
}

// On call with a connection & a unit read by read_unit(), deletes its row: Returns an empty text, or a message when an ingredient row uses the unit (a second guard after the check) or the delete fails.
function delete_unit_row($connect, $unit)
{
    try {
        $stmt = mysqli_prepare($connect, "DELETE FROM units WHERE id = ?");   // Prepares the query, with a placeholder (?) for the unit id.
        mysqli_stmt_bind_param($stmt, "i", $unit["id"]);                      // Puts the unit id into the placeholder, as a whole number.
        mysqli_stmt_execute($stmt);                                           // Runs the query.
        return "";
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() === 1451) {
            // An ingredient row began to use the unit after the page was read: reads the unit again for the true count (error 1451).
            $current = read_unit($connect, $unit["id"]);
            return $current === null ? unit_missing_message() : unit_in_use_message($current["name"], $current["used_count"]);
        }
        error_log("Unit delete failed: " . $error->getMessage());   // Keeps the reason for the team in the server's log, never on the page.
        return "The unit could not be deleted. Please try again.";
    }
}
