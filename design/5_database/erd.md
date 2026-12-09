# Database design: the ERD

The ERD shows every table the Meal Planner may use, in 5 tabs. Each table is colored by its group: **Must** (blue) is the first build, **Should** (yellow) comes next if time allows, & **Could** (purple) is for later. Every table that might be built is drawn now, so a later feature adds tables & never changes the ones already built. The mentor approved this ERD before the build started.

Files: `erd.drawio` (the drawing, one tab per area), `erd.pdf` (all 5 tabs), & one picture per tab in `images/`.

## How to read it

1. Each table box has one plain sentence on what the table holds.
2. Each diamond holds one verb. A small arrowhead shows the table it is read from: "Each account must keep 1 to many people."
3. The line ends show how many: a bar & a bar is 1 and only 1, a circle & a bar is 0 to 1, a bar & a crow's foot is 1 to many, & a circle & a crow's foot is 0 to many. A bar means "must", a circle means "may".
4. An underlined `id` is the primary key. A dashed oval is a foreign key.
5. A dashed box is a table drawn on another tab.

## The 5 tabs

### 1. Core: recipes & meals

Accounts, people & their roles, recipes, ratings, & the weekly planner (meals, dishes, & the recipes in each dish).

![Core: recipes & meals](images/erd_1_core.png)

### 2. Recipe details

A recipe's ingredients as rows (a food, a quantity, & a unit), & its instructions in order, with their minutes.

![Recipe details](images/erd_2_recipe_details.png)

### 3. Foods

The shared food list each ingredient picks from, the diets each food fits, & later each food's nutrition & prices.

![Foods](images/erd_3_foods.png)

### 4. Labels & rules

What a food contains (Nuts, Dairy), & food rules people can follow (Kosher, low salt).

![Labels & rules](images/erd_4_labels_rules.png)

### 5. Pantry & consent

A pantry of foods at home, & the record of consent to keep health data.

![Pantry & consent](images/erd_5_pantry_consent.png)

## Decisions

### 1. The user table is split into accounts & people

The brief asks for an "admin role in user table". The login is in `accounts` (email, password, & whether it is blocked). The name & the role are in `people`. An account & its person together make a user. The role (User, Admin, Family, Guest) sits on the person, since family members & guests are people an account plans meals for, with no login of their own. A new kind of person is a new row in `roles`, with no change to the tables.

One `users` table with the role on it was considered and rejected because family members & guests could not be told apart without a new column.

### 2. A meal holds dishes

A meal is a date & a meal time (Breakfast, Lunch, Dinner). It holds 1 or more dishes, & a dish combines 1 or more recipes, each with its own servings. The first build keeps the planner simple: each recipe added to the planner becomes a meal of 1 dish with that recipe. Meals of several dishes come later, with the same tables.

One planned-meal row per recipe was considered and rejected because a dinner of several dishes could not be stored as one meal, & moving it would change every row.

### 3. Foods & their diets are in Must, for the dietary filter

Each ingredient picks a food from a shared list, & each food fits 0 or more diets (Vegan, Vegetarian, Gluten-free, Halal). A recipe is listed under a diet when every one of its foods fits that diet. A food with no diet set yet hides its recipes, so the filter never shows a wrong recipe. Pages still say "Dietary Type", the brief's words.

A dietary type ticked on the recipe by its author was considered and rejected because nothing checks the tick, & it would be replaced once foods are built.

### 4. Names

Every table name is plural (`accounts`, `recipes`, `meal_times`), every column name singular, & every key ends in `_id`. Every name is checked against the reserved words of MySQL & MariaDB.
