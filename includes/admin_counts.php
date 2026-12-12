<?php
// Counts the rows of one table: runs a query that returns one number (COUNT) & returns that number.
function count_rows($connect, $sql)
{
    $stmt = mysqli_prepare($connect, $sql);       // Prepares the query.
    mysqli_stmt_execute($stmt);                   // Runs the query.
    $result = mysqli_stmt_get_result($stmt);      // The rows the query found: one row with the count.
    $row = mysqli_fetch_assoc($result);           // That row, with the count under "total".

    return (int) $row["total"];
}

// On the Admin Panel, reads the count for each summary box: returns one list with the 6 counts (users, recipes, meals, foods, diets, units).
function read_admin_counts($connect)
{
    $counts = [];
    $counts["users"] = count_rows($connect, "SELECT COUNT(*) AS total FROM users");
    $counts["recipes"] = count_rows($connect, "SELECT COUNT(*) AS total FROM recipes");
    $counts["meals"] = count_rows($connect, "SELECT COUNT(*) AS total FROM meals");
    $counts["foods"] = count_rows($connect, "SELECT COUNT(*) AS total FROM foods");
    $counts["diets"] = count_rows($connect, "SELECT COUNT(*) AS total FROM diets");
    $counts["units"] = count_rows($connect, "SELECT COUNT(*) AS total FROM units");

    return $counts;
}
