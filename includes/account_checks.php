<?php
/* ========== Account checks: the values sent by Sign Up & Log In, & the message of each wrong value ========== */

require_once __DIR__ . "/account_read.php";   // Reads the account that an email points to.

// The server checks every value again, because a browser check can be switched off.

const NAME_MAX_LENGTH = 50;        // The most characters in a first or last name, as the database column allows.
const EMAIL_MAX_LENGTH = 254;      // The most characters in an email, as the database column allows.
const PASSWORD_MIN_LENGTH = 8;     // The fewest characters in a new password.
const PASSWORD_MAX_LENGTH = 72;    // The most characters and the most bytes in a password, as the hash reads only its first 72 bytes.

/* ========== The values sent ========== */

// On call with a value sent as a name or an email, reads it: Returns the text without spaces at both ends, or an empty text when it is not a text, so it reads as empty.
function read_text($sent)
{
    return is_string($sent) ? trim($sent) : "";   // A list sent as the value (email[]=x) gives an empty text.
}

// On call with the value sent as a password, reads it: Returns the text with every space kept, or an empty text when it is not a text.
function read_password($sent)
{
    return is_string($sent) ? $sent : "";   // A password keeps its spaces, like the browser's check does.
}

// On call with a name read by read_text(), returns it with a capital at the start of each word & after each hyphen, the other letters as typed: "anna-lena mcDonald" becomes "Anna-Lena McDonald".
function capitalize_name($name)
{
    // A name with bytes that are not UTF-8 stays as sent, so check_name() can refuse it.
    if (!mb_check_encoding($name, "UTF-8")) {
        return $name;
    }

    return preg_replace_callback('/(^|[\s-])(\p{L})/u', function ($match) {
        return $match[1] . mb_strtoupper($match[2]);
    }, $name);
}

/* ========== The checks ========== */

// On call with a name read by capitalize_name() & its words ("first name"), checks it: Returns a message for a name with a character that can't be saved, an empty name, or a too long name, or an empty text when the name is fine.
function check_name($name, $words)
{
    // Bytes that are not UTF-8 (only a hand-made request sends them) can't be saved as a name.
    if (!mb_check_encoding($name, "UTF-8")) {
        return ucfirst($words) . " has a character that can't be saved. Please enter it again.";
    }
    if ($name === "") {
        return "Please enter your " . $words . ".";
    }
    if (mb_strlen($name) > NAME_MAX_LENGTH) {
        return ucfirst($words) . " can have up to " . NAME_MAX_LENGTH . " characters.";
    }
    return "";
}

// On call with an email read by read_text(), checks it: Returns a message for an empty, too long, or wrongly written email, or an empty text when the email is fine.
function check_email($email)
{
    if ($email === "") {
        return "Please enter your email address.";
    }
    if (mb_strlen($email) > EMAIL_MAX_LENGTH) {
        return "Email can have up to " . EMAIL_MAX_LENGTH . " characters.";
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return "Please enter an email address like name@example.com.";
    }
    return "";
}

// On call with a connection & an email that passed check_email(), checks it is free: Returns a message when an account has it, or an empty text.
function check_email_free($connect, $email)
{
    if (read_account_by_email($connect, $email) !== null) {
        return email_taken_message();
    }
    return "";
}

// On call with a new password read by read_password(), checks it: Returns the password rule as a message for a password that is too short or too long, or an empty text.
function check_new_password($password)
{
    $length = mb_strlen($password);   // The number of characters, so a letter with an accent counts once.

    // Over 72 bytes is refused too, since the hash ignores the end & a different password could then log in.
    if ($length < PASSWORD_MIN_LENGTH || $length > PASSWORD_MAX_LENGTH || strlen($password) > PASSWORD_MAX_LENGTH) {
        return password_rule_message();
    }
    return "";
}

// On call with the new password & the password typed again, checks they are the same: Returns a message when they differ, or an empty text.
function check_password_again($password, $again)
{
    if ($again !== $password) {
        return same_password_message();
    }
    return "";
}

// On call with the password typed at Log In, checks it: Returns a message for an empty or too long password, or an empty text.
function check_login_password($password)
{
    if ($password === "") {
        return "Please enter your password.";
    }
    if (mb_strlen($password) > PASSWORD_MAX_LENGTH || strlen($password) > PASSWORD_MAX_LENGTH) {   // The bytes count too, as in a new password.
        return "Password can have up to " . PASSWORD_MAX_LENGTH . " characters.";
    }
    return "";
}

/* ========== The messages ========== */

// Returns the message for an email that another account has.
function email_taken_message()
{
    return "An account with this email already exists.";
}

// Returns the password rule, which is the hint under the field & the message of a wrong password.
function password_rule_message()
{
    return "Please make sure your password has " . PASSWORD_MIN_LENGTH . " to " . PASSWORD_MAX_LENGTH . " characters.";
}

// Returns the message for 2 password fields that differ.
function same_password_message()
{
    return "Please enter the same password in both password fields.";
}

/* ========== The browser's rules ========== */

// The browser checks each field with the same limits & messages as the server, so a message reads the same before & after sending.

// On call with a name's words ("first name"), returns the rules of its field: required, the limit, & the message for an empty field.
function name_rules($words)
{
    return 'required maxlength="' . NAME_MAX_LENGTH . '" data-name="' . $words . '" data-empty-message="Please enter your ' . $words . '."';
}

// Returns the rules of an email field: required, the limit, & the message for an empty field.
function email_rules()
{
    return 'required maxlength="' . EMAIL_MAX_LENGTH . '" data-name="email" data-empty-message="Please enter your email address."';
}

// On call with the field's words ("password"), returns the rules of a new password's field: required, 8 to 72 characters, & the password rule as its message.
function new_password_rules($words)
{
    return 'required minlength="' . PASSWORD_MIN_LENGTH . '" maxlength="' . PASSWORD_MAX_LENGTH . '" data-name="' . $words . '" data-empty-message="' . password_rule_message() . '" data-length-message="' . password_rule_message() . '"';
}

// On call with the id of the new password's field, returns the rules of the field that repeats it: required, the same value, & the message when the 2 differ.
function password_again_rules($matchId)
{
    return 'required maxlength="' . PASSWORD_MAX_LENGTH . '" data-name="password again" data-match="' . $matchId . '" data-empty-message="' . same_password_message() . '" data-match-message="' . same_password_message() . '"';
}
