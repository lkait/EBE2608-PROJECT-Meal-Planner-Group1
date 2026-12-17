<?php
/* ========== Search pattern: the typed text of a search made into a pattern for LIKE, which every query reads with ESCAPE '|' ========== */

// On call with a text, makes its % & _ plain characters for LIKE: Returns the text with a | in front of each |, %, & _ (the query's ESCAPE '|' reads them as themselves).
function escape_like($text)
{
    return str_replace(["|", "%", "_"], ["||", "|%", "|_"], $text);
}

// On call with a typed filter text, builds the pattern for LIKE: Returns the text with % & _ made plain characters, * turned into any letters, ? into one letter, & a % at both ends.
function like_pattern($text)
{
    $plain = escape_like($text);                              // The characters that mean something in LIKE become plain letters.
    $pattern = str_replace(["*", "?"], ["%", "_"], $plain);   // The filter's own wildcards.

    return "%" . $pattern . "%";
}
