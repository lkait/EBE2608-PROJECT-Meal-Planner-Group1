<?php
/* ========== Form checks: the values every list & form reads the same way from the address or a form ========== */

const FILTER_MAX_LENGTH = 100;   // The most characters of a typed filter.

// On call with a value sent in the address or a form & the most characters to keep (null keeps every character), reads it as a typed filter: returns the text without spaces around it, cut to that length, or an empty text when none or no text was sent.
function read_filter_text($sent, $max = FILTER_MAX_LENGTH)
{
    return is_string($sent) ? mb_substr(trim($sent), 0, $max) : "";   // A list or other value counts as no text.
}
