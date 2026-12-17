<?php
// On every page that reads or saves data, opens the database connection: returns the connection, or stops the page with a plain message when it fails.
function connect_database()
{
    $hostname = "127.0.0.1";       // The database server on this computer.
    $username = "root";            // The default user on XAMPP.
    $password = "";                // The default password is empty.
    $dbname = "meal_planner";      // The database of this project.

    // Catches any error a page leaves uncaught, a database error included: keeps the reason in the server's log & shows a plain message with no path or query.
    set_exception_handler(function ($error) {
        error_log("Page failed: " . $error->getMessage());
        http_response_code(500);
        die("Something went wrong. Please try again later.");
    });

    // Opens the connection: when the server or the database can't be reached, keeps the reason in the server's log & stops the page with a plain message.
    try {
        $connect = mysqli_connect($hostname, $username, $password, $dbname);
    } catch (mysqli_sql_exception $e) {
        error_log("Connection failed: " . $e->getMessage());
        die("The site can't reach its database right now. Please try again later.");
    }

    mysqli_set_charset($connect, "utf8mb4");   // Sends and reads text as utf8mb4, so accents and emojis are saved as typed.

    return $connect;
}
