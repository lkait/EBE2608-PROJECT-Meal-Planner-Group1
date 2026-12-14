<?php
/* ========== Unit read: the units the Units page shows, the unit a name or an id points to, & the password hash for a delete ========== */

require_once __DIR__ . "/user_checks.php";   // Loads like_pattern(), which turns a typed filter into a pattern for LIKE.

// On call with a connection & a search text (empty for every unit), reads the units whose name holds the text, with the number of recipes that use each: Returns rows with the id, the name, & the count, in the order of their names.
function read_units($connect, $search)
{
    // A unit that no ingredient uses still comes back, with a count of 0 (LEFT JOIN).
    $sql = "SELECT units.id, units.name, COUNT(DISTINCT ingredients.recipe_id) AS used_count
            FROM units
            LEFT JOIN ingredients ON ingredients.unit_id = units.id
            WHERE units.name LIKE ?
            GROUP BY units.id, units.name
            ORDER BY units.name";
    $pattern = like_pattern($search);                                       // "%cup%", or "%%" (every unit) when nothing is typed.
    $stmt = mysqli_prepare($connect, $sql);                                 // Prepares the query, with a placeholder (?) for the pattern.
    mysqli_stmt_bind_param($stmt, "s", $pattern);                           // Puts the pattern into the placeholder, as text.
    mysqli_stmt_execute($stmt);                                             // Runs the query.
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);   // The units, as a list of rows.
}

// On call with a connection & a unit id, reads the unit with the number of recipes that use it: Returns the row, or null for no id or an id no unit has.
function read_unit($connect, $id)
{
    if ($id === null) {
        return null;
    }

    $sql = "SELECT units.id, units.name, COUNT(DISTINCT ingredients.recipe_id) AS used_count
            FROM units
            LEFT JOIN ingredients ON ingredients.unit_id = units.id
            WHERE units.id = ?
            GROUP BY units.id, units.name";
    $stmt = mysqli_prepare($connect, $sql);                          // Prepares the query, with a placeholder (?) for the unit id.
    mysqli_stmt_bind_param($stmt, "i", $id);                         // Puts the unit id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                                      // Runs the query.
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));        // The unit's row, or null when no unit has this id.
}

// On call with a connection & a name, reads the unit with that name: Returns the row, or null for no unit. Capital & small letters count the same, as the database's own check does.
function read_unit_by_name($connect, $name)
{
    $stmt = mysqli_prepare($connect, "SELECT id, name FROM units WHERE name = ?");   // Prepares the query, with a placeholder (?) for the name.
    mysqli_stmt_bind_param($stmt, "s", $name);                                       // Puts the name into the placeholder, as text.
    mysqli_stmt_execute($stmt);                                                      // Runs the query.
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));                        // The unit's row, or null when no unit has this name.
}

// On call with a connection & an admin's account id, reads the hash of the admin's password: Returns the hash, or null when no account has this id.
function read_admin_password_hash($connect, $accountId)
{
    $stmt = mysqli_prepare($connect, "SELECT password FROM users WHERE id = ?");   // Prepares the query, with a placeholder (?) for the account id.
    mysqli_stmt_bind_param($stmt, "i", $accountId);                                // Puts the account id into the placeholder, as a whole number.
    mysqli_stmt_execute($stmt);                                                    // Runs the query.
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));                      // The account's row, or null when no account has this id.
    return $row === null ? null : $row["password"];                                // The hash, never the password as typed.
}
