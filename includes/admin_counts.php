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

// On the Admin Panel, reads the counts of the summary boxes: returns one list with each box's main count & the count of its small line.
// "This week" is Monday to Sunday of the database server's today, as on every week line.
function read_admin_counts($connect)
{
    $counts = [];
    $counts["users"] = count_rows($connect, "SELECT COUNT(*) AS total FROM users");
    $counts["admins"] = count_rows($connect, "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'");
    $counts["blocked"] = count_rows($connect, "SELECT COUNT(*) AS total FROM users WHERE status = 'blocked'");
    $counts["recipes"] = count_rows($connect, "SELECT COUNT(*) AS total FROM recipes");
    $counts["new_recipes"] = count_rows($connect, "SELECT COUNT(*) AS total FROM recipes WHERE YEARWEEK(created_at, 3) = YEARWEEK(CURDATE(), 3)");
    $counts["week_meals"] = count_rows($connect, "SELECT COUNT(*) AS total FROM meals WHERE YEARWEEK(meal_date, 3) = YEARWEEK(CURDATE(), 3)");
    $counts["week_planners"] = count_rows($connect, "SELECT COUNT(DISTINCT user_id) AS total FROM meals WHERE YEARWEEK(meal_date, 3) = YEARWEEK(CURDATE(), 3)");
    $counts["foods"] = count_rows($connect, "SELECT COUNT(*) AS total FROM foods");
    $counts["categories"] = count_rows($connect, "SELECT COUNT(DISTINCT category) AS total FROM foods");
    $counts["diets"] = count_rows($connect, "SELECT COUNT(*) AS total FROM diets");
    $counts["excluded_foods"] = count_rows($connect, "SELECT COUNT(DISTINCT food_id) AS total FROM foods_diets");
    $counts["units"] = count_rows($connect, "SELECT COUNT(*) AS total FROM units");
    $counts["used_units"] = count_rows($connect, "SELECT COUNT(DISTINCT unit_id) AS total FROM ingredients");

    return $counts;
}
