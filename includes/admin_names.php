<?php
/* ========== Names for the text filters of the admin tables ========== */

// On call with a list of texts, returns them A to Z with no repeat of the same spelling ("Pancakes" & "pancakes" stay 2 names, like on Search Recipes), as the names of a text filter's menu.
/**
 * @param array<int, mixed> $values
 * @return list<string>
 */
function distinct_names(array $values): array
{
    $names = [];   // Each spelling once, under its exact text.
    foreach ($values as $value) {
        $name = (string) $value;
        if ($name !== "") {
            $names[$name] = $name;
        }
    }
    $names = array_values($names);
    sort($names, SORT_STRING | SORT_FLAG_CASE);   // A to Z, capitals & small letters alike.

    return $names;
}
