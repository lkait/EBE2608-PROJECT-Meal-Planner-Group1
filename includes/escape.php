<?php
// On every page that prints a database or user value, makes the value safe to print: returns the text with quotes, <, >, and & as HTML codes, and an empty text for a null.
function esc_html($value)
{
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}
