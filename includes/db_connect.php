<?php
// On every page that reads or saves data, opens the database connection: returns the connection, or stops the page with the reason it failed.
function connect_database()
{
    $hostname = "127.0.0.1";       // The database server on this computer.
    $username = "root";            // The default user on XAMPP.
    $password = "";                // The default password is empty.
    $dbname = "meal_planner";      // The database of this project.

    // Opens the connection: stops the page with the server's reason when the server or the database can't be reached.
    try {
        $connect = mysqli_connect($hostname, $username, $password, $dbname);
    } catch (mysqli_sql_exception $e) {
        die("Connection failed: " . $e->getMessage());
    }

    mysqli_set_charset($connect, "utf8mb4");   // Sends and reads text as utf8mb4, so accents and emojis are saved as typed.

    return $connect;
}
