# Database design: the UML Class Diagram

The UML Class Diagram shows the same 41 tables as the ERD, in the same 5 tabs, with every column typed. Each table is colored by its group: **Must** (blue) is the first build, **Should** (yellow) comes next if time allows, & **Could** (purple) is for later. It adds no table & no column to the approved ERD, & renames none.

Files: `uml.drawio` (the drawing, one tab per area), `uml.pdf` (all 5 tabs), & one picture per tab in `images/`.

## How to read it

1. Each table is one box. A dashed box is a table drawn on another tab.
2. Each column is one line: `name: type NULL` or `NOT NULL`, then any other part (like `UNIQUE` or `DEFAULT`), then `PK` for the primary key & `FK → table.id` for a foreign key.
3. Below the line are the operations the app needs: `+ create()`, `+ find()`, `+ update()`, & `+ delete()`. An operation that only a later group needs says so, like `+ delete() (Should)`.
4. Each link is one line, drawn once. The count sits at each end (`1`, `0..1`, `1..*`, `0..*`), & the ERD's verb sits in the middle. A small triangle on the verb points away from the table at the "one" end, so the line reads as in the ERD: "accounts plan ▶ meals" is "each account may plan 0 to many meals".
5. The delete rule sits beside the end of the table that holds the foreign key, like `ON DELETE CASCADE`.

## The 5 tabs

### 1. Core: recipes & meals

Accounts, people & their roles, recipes, ratings, & the weekly planner (meals, dishes, & the recipes in each dish).

![Core: recipes & meals](images/uml_1_core.png)

### 2. Recipe details

A recipe's ingredients as rows (a food, a quantity, & a unit), & its instructions in order, with their minutes.

![Recipe details](images/uml_2_recipe_details.png)

### 3. Foods

The shared food list each ingredient picks from, the diets each food fits, & later each food's nutrition & prices.

![Foods](images/uml_3_foods.png)

### 4. Labels & rules

What a food contains (Nuts, Dairy), & food rules people can follow (Kosher, low salt).

![Labels & rules](images/uml_4_labels_rules.png)

### 5. Pantry & consent

A pantry of foods at home, & the record of consent to keep health data.

![Pantry & consent](images/uml_5_pantry.png)

## Decisions

### 1. Nothing is deleted while other items still use it

Every link has one delete rule. Of the 61 links, 24 are `CASCADE`, 31 are `RESTRICT`, & 6 are `SET NULL`. A food's own rows (its diets, labels, nutrients, synonyms, & prices) go with the food, & the diets & labels stay. A rule that people hold, a food that a recipe uses, & a list item that a row uses can't be deleted, so no row ever points to a missing one.

Deleting a shared item together with every row that uses it was considered and rejected, because one person's delete would then remove data that other people's recipes & plans still use.

### 2. A dish with no status is still planned

`dishes.dish_status_id` can be empty. An empty status means the dish is planned & nothing is marked yet, so a new dish needs no status row. The link reads `0..1`, as in the ERD.

### 3. Types follow one pattern

Keys are `INT UNSIGNED`, names are `VARCHAR(50)` or `VARCHAR(100)`, a day is a `DATE` (`meal_date`, & the columns ending in `_on`), a moment is a `DATETIME` (the columns ending in `_at`), & star ratings are `TINYINT UNSIGNED`. A column can be empty only where "no value" is a real state, like a label clause with no amount.

### 4. The operations come from the stories

Each table lists the creates, finds, updates, & deletes that the user stories need. A list the code reads (like `roles` or `dish_statuses`) has no `delete()`, since the code needs every one of its rows. A list item the users add (like a food or a unit) is deleted only when nothing uses it.

### 5. Names

Names follow the ERD: every table name is plural, every column name singular, & every key ends in `_id`.
