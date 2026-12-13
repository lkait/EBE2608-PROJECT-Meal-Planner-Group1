<?php
/* ========== Food search: the lookup of the ingredient rows, which answers with the foods whose name holds the typed text ========== */

require_once "../includes/db_connect.php";     // Opens the database connection.
require_once "../includes/access_check.php";   // The access check: who is logged in, checked against the database.
require_once "../includes/food_read.php";      // Finds the foods.
require_once "../includes/food_checks.php";    // Reads the typed text.

$connect = connect_database();
check_access($connect, "../", "user");   // Sends a Visitor to Log In: any logged-in User or Admin may look up foods.

// On a request with ?name=, answers with every matching food as JSON, like [{"id":1,"name":"Chickpeas"}]: A text below 2 letters, or one that is not a text, gets an empty list.
$text = read_food_lookup_text($_GET["name"] ?? "");         // The typed text without spaces at both ends, or an empty text.
$foods = $text === "" ? [] : find_foods($connect, $text);   // The foods that start with the text first, then the foods that hold it, or none.

header("Content-Type: application/json");
echo json_encode($foods);
