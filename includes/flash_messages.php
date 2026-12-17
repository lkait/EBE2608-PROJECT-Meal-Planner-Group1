<?php
/* ========== Flash messages: a message or a refused action's problem, kept in the session for the next page load & shown once, & the way back to the page that shows it ========== */

/* ========== The page message ========== */

// On call with a message type ("success", or "error" & "danger" for the red bar) & its text, keeps the message in the session: the next page load shows it once.
function keep_message($type, $text)
{
    $_SESSION["message"] = ["type" => $type, "text" => $text];
}

// On every page load, takes the message a page saved after its action: returns the message once, or null when there is none.
// A page that prints the message in its own message place calls this before show_header(), so the header finds none left to print.
function take_message()
{
    $message = $_SESSION["message"] ?? null;   // The saved message, or null when there is none.
    unset($_SESSION["message"]);               // Removes the message, so the next page load doesn't show it again.

    return is_array($message) && isset($message["text"]) ? $message : null;
}

/* ========== A refused action's problem ========== */

// On call with a session key & the values of a refused action (like the kind of problem, the row's id, the values sent, & the message), keeps them in the session under that key: the page the action goes back to shows them once.
function keep_flash($key, $values)
{
    $_SESSION[$key] = $values;
}

// On call with a session key, takes the values keep_flash() kept under it: Returns them, or null when none were kept, & removes them so the next page load doesn't show them again.
function take_flash($key)
{
    $values = $_SESSION[$key] ?? null;   // The kept values, or null when there are none.
    unset($_SESSION[$key]);              // Removes the values, so they show once.

    return is_array($values) ? $values : null;
}

/* ========== Going back ========== */

// On call with the page to go back to, goes there: Nothing else runs.
function go_back($page)
{
    header("Location: " . $page);
    exit;
}

// On call with a session key, the values of a refused action, & the page to go back to, keeps the values for that page & goes back there: Nothing else runs.
function go_back_with_problem($key, $values, $page)
{
    keep_flash($key, $values);
    go_back($page);
}
