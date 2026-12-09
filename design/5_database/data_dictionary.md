# Data dictionary

## A. Every column of every table

Each table's group follows its name, & a column of a later group is marked. "Typed by hand" means free text the user types. Each foreign key names its delete rule.


### `accounts` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 7 | set by the database |
| `email` | Must | VARCHAR(254), UNIQUE | sam@example.test | typed by hand |
| `password_hash` | Must | VARCHAR(255) | $2y$10$… | password_hash() of the typed password |
| `status` | Must | ENUM('active','blocked'), DEFAULT 'active' | active | set by the system, changed by an admin |
| `created_at` | Must | DATETIME, DEFAULT CURRENT_TIMESTAMP | 2026-12-07 18:30:00 | set by the database |

### `people` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 11 | set by the database |
| `account_id` | Must | INT UNSIGNED, FK → accounts.id, ON DELETE CASCADE | 7 | the account being saved |
| `role_id` | Must | INT UNSIGNED, FK → roles.id, ON DELETE RESTRICT | 1 | set by the system at sign up (User), chosen by an admin later |
| `first_name` | Must | VARCHAR(50) | Sam | typed by hand |
| `last_name` | Must | VARCHAR(50) | Example | typed by hand |
| `image` | Could | VARCHAR(255), NULL | p11_5d2a.jpg | upload, saved under a new name (Could) |

### `recipes` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 12 | set by the database |
| `account_id` | Must | INT UNSIGNED, NULL, FK → accounts.id, ON DELETE SET NULL | 7 | from the session, never from the form |
| `title` | Must | VARCHAR(100) | Fried potatoes | typed by hand |
| `description` | Must | VARCHAR(500), NULL | Crispy potatoes for a quick dinner. | typed by hand |
| `servings` | Must | TINYINT UNSIGNED | 2 | typed as a whole number, at least 1 |
| `image` | Must | VARCHAR(255), NULL | r12_8c1e.jpg | upload, saved under a new name |
| `show_author` | Should | TINYINT(1), DEFAULT 1 | 1 | ticked by the author (Should) |
| `status` | Could | ENUM('draft','published'), DEFAULT 'published' | published | set by the system (Could, drafts) |
| `created_at` | Must | DATETIME, DEFAULT CURRENT_TIMESTAMP | 2026-12-07 18:35:00 | set by the database |
| `updated_at` | Must | DATETIME, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP | 2026-12-08 09:10:00 | set by the database |
| `notes` | Could | TEXT, NULL | Try with rosemary? | typed by hand (Could) |

### `ingredients` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 31 | set by the database |
| `recipe_id` | Must | INT UNSIGNED, FK → recipes.id, ON DELETE CASCADE | 12 | the recipe being saved |
| `food_id` | Must | INT UNSIGNED, FK → foods.id, ON DELETE RESTRICT | 1 | picked from the list in foods |
| `quantity` | Must | DECIMAL(8,2) | 500 | typed as a number |
| `unit_id` | Must | INT UNSIGNED, FK → units.id, ON DELETE RESTRICT | 1 | picked from the list in units |
| `sort_order` | Must | TINYINT UNSIGNED | 1 | set by the system from the row's place |

### `instructions` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 51 | set by the database |
| `recipe_id` | Must | INT UNSIGNED, FK → recipes.id, ON DELETE CASCADE | 12 | the recipe being saved |
| `technique_id` | Should | INT UNSIGNED, NULL, FK → techniques.id, ON DELETE RESTRICT | 7 | picked from the list in techniques (Should) |
| `sort_order` | Must | TINYINT UNSIGNED | 1 | set by the system from the step's place |
| `instruction` | Must | TEXT | Peel & slice the potatoes, then fry them. | typed by hand |
| `minutes` | Must | SMALLINT UNSIGNED | 30 | typed as a number of minutes |
| `hands_on` | Must | TINYINT(1) | 1 | picked: hands-on (1) or waiting (0) |
| `difficulty` | Should | TINYINT UNSIGNED, NULL | 2 | picked on a scale (Should) |

### `ingredient_instructions` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `instruction_id` | Should | INT UNSIGNED, FK → instructions.id, ON DELETE CASCADE | 51 | the step being saved (Should) |
| `ingredient_id` | Should | INT UNSIGNED, FK → ingredients.id, ON DELETE CASCADE | 31 | ticked from the list in ingredients of the same recipe (Should) |

### `techniques` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Should | INT UNSIGNED, AUTO_INCREMENT | 7 | set by the database |
| `name` | Should | VARCHAR(50), UNIQUE | Bake | seed SQL, the list in section C |
| `hands_on` | Should | TINYINT(1) | 0 | seed SQL: hands-on (1) or waiting (0) |
| `default_difficulty` | Should | TINYINT UNSIGNED | 1 | seed SQL: 1 to 3 |
| `default_minutes` | Should | SMALLINT UNSIGNED | 25 | seed SQL |
| `reference_grams` | Should | DECIMAL(8,2), NULL | 500 | seed SQL: the weight the minutes are for |

### `units` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 1 | set by the database |
| `name` | Must | VARCHAR(30), UNIQUE | gram | seed SQL, the list in section C |
| `symbol` | Must | VARCHAR(10) | g | seed SQL |
| `dimension` | Must | ENUM('mass','volume','count') | mass | seed SQL |
| `base_amount` | Must | DECIMAL(10,3) | 1 | seed SQL: grams or milliliters in 1 unit |

### `foods` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 1 | set by the database |
| `name` | Must | VARCHAR(100), UNIQUE | Potatoes | seed SQL, or typed by hand for a missing food |
| `normalized_name` | Should | VARCHAR(100) | potato | set by the system from the name (Should) |
| `grams_per_piece` | Should | DECIMAL(8,2), NULL | 150 | seed SQL (Should) |
| `source_id` | Should | INT UNSIGNED, NULL, FK → sources.id, ON DELETE RESTRICT | 3 | picked by an admin (Should) |
| `source_food_code` | Should | VARCHAR(50), NULL | 11-123 | typed by hand (Should) |
| `added_by_id` | Should | INT UNSIGNED, NULL, FK → accounts.id, ON DELETE SET NULL | 7 | from the session, never from the form (Should) |
| `checked_by_id` | Should | INT UNSIGNED, NULL, FK → accounts.id, ON DELETE SET NULL | 2 | from the session, never from the form (Should) |
| `checked_at` | Should | DATETIME, NULL | 2026-12-08 10:00:00 | set by the database (Should) |
| `created_at` | Must | DATETIME, DEFAULT CURRENT_TIMESTAMP | 2026-12-01 08:00:00 | set by the database |
| `merged_into_id` | Should | INT UNSIGNED, NULL, FK → foods.id, ON DELETE RESTRICT | 1 | picked by an admin (Should) |
| `parent_id` | Should | INT UNSIGNED, NULL, FK → foods.id, ON DELETE RESTRICT | 4 | picked by an admin (Should) |

### `nutrients` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Should | INT UNSIGNED, AUTO_INCREMENT | 1 | set by the database |
| `name` | Should | VARCHAR(50), UNIQUE | Protein | seed SQL |
| `symbol` | Should | VARCHAR(10) | g | seed SQL |
| `sort_order` | Should | TINYINT UNSIGNED | 2 | seed SQL |

### `food_nutrients` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `food_id` | Should | INT UNSIGNED, FK → foods.id, ON DELETE CASCADE | 1 | the food being checked (Should) |
| `nutrient_id` | Should | INT UNSIGNED, FK → nutrients.id, ON DELETE RESTRICT | 2 | picked from the list in nutrients (Should) |
| `amount_per_100g` | Should | DECIMAL(8,2) | 2.00 | typed as a number, or seed SQL (Should) |

### `labels` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Should | INT UNSIGNED, AUTO_INCREMENT | 1 | set by the database |
| `name` | Should | VARCHAR(50), UNIQUE | Nuts | seed SQL, the list in section C |
| `source_id` | Should | INT UNSIGNED, NULL, FK → sources.id, ON DELETE RESTRICT | 3 | picked from the list in sources (Should) |

### `parent_labels` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `label_id` | Should | INT UNSIGNED, FK → labels.id, ON DELETE CASCADE | 5 | picked from the list in labels: the narrower label (Should) |
| `parent_id` | Should | INT UNSIGNED, FK → labels.id, ON DELETE RESTRICT | 1 | picked from the list in labels: the wider label (Should) |

### `food_labels` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `food_id` | Should | INT UNSIGNED, FK → foods.id, ON DELETE CASCADE | 6 | the food being checked (Should) |
| `label_id` | Should | INT UNSIGNED, FK → labels.id, ON DELETE RESTRICT | 1 | ticked from the list in labels (Should) |
| `containment_id` | Could | INT UNSIGNED, FK → containments.id, ON DELETE RESTRICT | 1 | picked from the list in containments, starts at Contains (Could) |

### `rules` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Should | INT UNSIGNED, AUTO_INCREMENT | 4 | set by the database |
| `name` | Should | VARCHAR(100) | Low salt | typed by hand |
| `reason_id` | Should | INT UNSIGNED, FK → reasons.id, ON DELETE RESTRICT | 2 | picked from the list in reasons (Should) |
| `logic_id` | Should | INT UNSIGNED, FK → logics.id, ON DELETE RESTRICT | 1 | picked from the list in logics (Should) |
| `scope_id` | Should | INT UNSIGNED, FK → scopes.id, ON DELETE RESTRICT | 4 | picked from the list in scopes (Should) |
| `account_id` | Should | INT UNSIGNED, NULL, FK → accounts.id, ON DELETE CASCADE | 7 | from the session, never from the form, empty for a public rule (Could, private rules) |
| `rule_status_id` | Should | INT UNSIGNED, FK → rule_statuses.id, ON DELETE RESTRICT | 3 | set by the system: Public for an admin's rule (Should) |
| `hours` | Could | TINYINT UNSIGNED, NULL | 6 | typed as a number of hours (Could) |

### `rule_clauses` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Should | INT UNSIGNED, AUTO_INCREMENT | 9 | set by the database |
| `rule_id` | Should | INT UNSIGNED, FK → rules.id, ON DELETE CASCADE | 4 | the rule being saved (Should) |
| `label_id` | Should | INT UNSIGNED, NULL, FK → labels.id, ON DELETE RESTRICT | 1 | picked from the list in labels (Should) |
| `diet_id` | Should | INT UNSIGNED, NULL, FK → diets.id, ON DELETE RESTRICT | 1 | picked from the list in diets (Should) |
| `nutrient_id` | Should | INT UNSIGNED, NULL, FK → nutrients.id, ON DELETE RESTRICT | 7 | picked from the list in nutrients (Should) |
| `food_id` | Should | INT UNSIGNED, NULL, FK → foods.id, ON DELETE RESTRICT | 6 | picked from the list in foods (Should) |
| `comparison_id` | Should | INT UNSIGNED, FK → comparisons.id, ON DELETE RESTRICT | 4 | picked from the list in comparisons (Should) |
| `quantity` | Should | DECIMAL(8,2), NULL | 5.00 | typed as a number (Should) |
| `unit_id` | Should | INT UNSIGNED, NULL, FK → units.id, ON DELETE RESTRICT | 1 | picked from the list in units (Should) |

### `logics` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Should | INT UNSIGNED, AUTO_INCREMENT | 1 | set by the database |
| `name` | Should | VARCHAR(50), UNIQUE | Limit | seed SQL, the list in section C |

### `comparisons` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Should | INT UNSIGNED, AUTO_INCREMENT | 4 | set by the database |
| `symbol` | Should | VARCHAR(10) | ≤ | seed SQL, the list in section C |
| `name` | Should | VARCHAR(50), UNIQUE | at most | seed SQL |

### `scopes` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Should | INT UNSIGNED, AUTO_INCREMENT | 4 | set by the database |
| `name` | Should | VARCHAR(50), UNIQUE | Day | seed SQL, the list in section C |
| `sort_order` | Should | TINYINT UNSIGNED | 4 | seed SQL |

### `containments` (Could)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Could | INT UNSIGNED, AUTO_INCREMENT | 1 | set by the database |
| `name` | Could | VARCHAR(50), UNIQUE | Contains | seed SQL, the list in section C |

### `reasons` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Should | INT UNSIGNED, AUTO_INCREMENT | 2 | set by the database |
| `name` | Should | VARCHAR(50), UNIQUE | Medical | seed SQL, the list in section C |
| `sort_order` | Should | TINYINT UNSIGNED | 2 | seed SQL |

### `rule_statuses` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Should | INT UNSIGNED, AUTO_INCREMENT | 3 | set by the database |
| `name` | Should | VARCHAR(50), UNIQUE | Public | seed SQL, the list in section C |

### `profiles` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `person_id` | Should | INT UNSIGNED, FK → people.id, ON DELETE CASCADE | 11 | the person being edited (Should) |
| `rule_id` | Should | INT UNSIGNED, FK → rules.id, ON DELETE RESTRICT | 4 | picked from the list in rules (Should) |
| `starts_on` | Could | DATE, NULL | 2026-12-14 | picked in a date field (Could) |
| `ends_on` | Could | DATE, NULL | 2027-01-10 | picked in a date field (Could) |

### `meal_times` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 3 | set by the database |
| `name` | Must | VARCHAR(20), UNIQUE | Dinner | seed SQL, the list in section C |
| `sort_order` | Must | TINYINT UNSIGNED | 3 | seed SQL |
| `account_id` | Could | INT UNSIGNED, NULL, FK → accounts.id, ON DELETE CASCADE | 7 | from the session, never from the form (Could) |
| `default_time` | Could | TIME, NULL | 18:30:00 | typed by hand (Could) |

### `diners` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `dish_id` | Should | INT UNSIGNED, FK → dishes.id, ON DELETE CASCADE | 61 | the dish being edited (Should) |
| `person_id` | Should | INT UNSIGNED, FK → people.id, ON DELETE CASCADE | 11 | ticked from the list in people of the same account (Should) |
| `stars` | Could | TINYINT UNSIGNED, NULL | 4 | picked: 1 to 5 stars (Could) |

### `sources` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Should | INT UNSIGNED, AUTO_INCREMENT | 3 | set by the database |
| `name` | Should | VARCHAR(100), UNIQUE | USDA FoodData Central | typed by an admin (Should) |
| `url` | Should | VARCHAR(255) | https://fdc.nal.usda.gov | typed by an admin (Should) |
| `license` | Should | VARCHAR(100) | Public domain | typed by an admin (Should) |
| `checked_on` | Should | DATE | 2026-12-08 | picked in a date field (Should) |

### `ratings` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Should | INT UNSIGNED, AUTO_INCREMENT | 20 | set by the database |
| `account_id` | Should | INT UNSIGNED, NULL, FK → accounts.id, ON DELETE SET NULL | 7 | from the session, never from the form (Should) |
| `recipe_id` | Should | INT UNSIGNED, FK → recipes.id, ON DELETE CASCADE | 12 | the recipe being rated (Should) |
| `stars` | Should | TINYINT UNSIGNED | 4 | picked: 1 to 5 stars (Should) |
| `created_at` | Should | DATETIME, DEFAULT CURRENT_TIMESTAMP | 2026-12-08 19:00:00 | set by the database (Should) |

### `synonyms` (Should)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Should | INT UNSIGNED, AUTO_INCREMENT | 5 | set by the database |
| `food_id` | Should | INT UNSIGNED, FK → foods.id, ON DELETE CASCADE | 8 | the food being edited (Should) |
| `name` | Should | VARCHAR(100) | Aubergine | typed by an admin (Should) |
| `normalized_name` | Should | VARCHAR(100) | aubergine | set by the system from the name (Should) |

### `tools` (Could)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Could | INT UNSIGNED, AUTO_INCREMENT | 2 | set by the database |
| `name` | Could | VARCHAR(50), UNIQUE | Blender | seed SQL (Could) |

### `technique_tools` (Could)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `technique_id` | Could | INT UNSIGNED, FK → techniques.id, ON DELETE CASCADE | 7 | the technique being edited (Could) |
| `tool_id` | Could | INT UNSIGNED, FK → tools.id, ON DELETE RESTRICT | 2 | ticked from the list in tools (Could) |

### `prices` (Could)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Could | INT UNSIGNED, AUTO_INCREMENT | 30 | set by the database |
| `food_id` | Could | INT UNSIGNED, FK → foods.id, ON DELETE CASCADE | 1 | picked from the list in foods (Could) |
| `min_price` | Could | DECIMAL(8,2) | 1.29 | typed as a number (Could) |
| `max_price` | Could | DECIMAL(8,2) | 1.99 | typed as a number (Could) |
| `per_quantity` | Could | DECIMAL(8,2) | 1.00 | typed as a number (Could) |
| `unit_id` | Could | INT UNSIGNED, FK → units.id, ON DELETE RESTRICT | 2 | picked from the list in units (Could) |
| `source_id` | Could | INT UNSIGNED, NULL, FK → sources.id, ON DELETE RESTRICT | 3 | picked from the list in sources (Could) |
| `observed_on` | Could | DATE | 2026-12-08 | picked in a date field (Could) |

### `pantries` (Could)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Could | INT UNSIGNED, AUTO_INCREMENT | 3 | set by the database |
| `account_id` | Could | INT UNSIGNED, UNIQUE, FK → accounts.id, ON DELETE CASCADE | 7 | from the session, never from the form (Could) |

### `pantry_items` (Could)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `pantry_id` | Could | INT UNSIGNED, FK → pantries.id, ON DELETE CASCADE | 3 | the user's own pantry (Could) |
| `food_id` | Could | INT UNSIGNED, FK → foods.id, ON DELETE RESTRICT | 1 | picked from the list in foods (Could) |
| `quantity` | Could | DECIMAL(8,2) | 2000 | typed as a number (Could) |
| `unit_id` | Could | INT UNSIGNED, FK → units.id, ON DELETE RESTRICT | 1 | picked from the list in units (Could) |
| `updated_at` | Could | DATETIME, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP | 2026-12-08 18:00:00 | set by the database (Could) |

### `consents` (Could)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Could | INT UNSIGNED, AUTO_INCREMENT | 2 | set by the database |
| `account_id` | Could | INT UNSIGNED, NULL, FK → accounts.id, ON DELETE SET NULL | 7 | from the session, never from the form, emptied when the account is deleted (Could) |
| `policy_version` | Could | VARCHAR(20) | 1.0 | set by the system: the policy shown (Could) |
| `granted_at` | Could | DATETIME, DEFAULT CURRENT_TIMESTAMP | 2026-12-08 18:05:00 | set by the database (Could) |
| `revoked_at` | Could | DATETIME, NULL | 2026-12-20 09:00:00 | set by the system when the consent is taken back (Could) |

### `diets` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 1 | set by the database |
| `name` | Must | VARCHAR(50), UNIQUE | Vegan | seed SQL, the list in section C |

### `food_diets` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `food_id` | Must | INT UNSIGNED, FK → foods.id, ON DELETE CASCADE | 1 | ticked by an admin, or seed SQL |
| `diet_id` | Must | INT UNSIGNED, FK → diets.id, ON DELETE RESTRICT | 1 | ticked from the list in diets |

### `meals` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 40 | set by the database |
| `account_id` | Must | INT UNSIGNED, FK → accounts.id, ON DELETE CASCADE | 7 | from the session, never from the form |
| `title` | Must | VARCHAR(100), NULL | Sunday lunch | typed by hand |
| `meal_date` | Must | DATE | 2026-12-07 | picked in a date field |
| `meal_time_id` | Must | INT UNSIGNED, FK → meal_times.id, ON DELETE RESTRICT | 3 | picked from the list in meal_times |
| `created_at` | Must | DATETIME, DEFAULT CURRENT_TIMESTAMP | 2026-12-06 20:00:00 | set by the database |

### `dishes` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 61 | set by the database |
| `meal_id` | Must | INT UNSIGNED, FK → meals.id, ON DELETE CASCADE | 40 | the meal being saved |
| `title` | Must | VARCHAR(100), NULL | Main | typed by hand |
| `sort_order` | Must | TINYINT UNSIGNED | 1 | set by the system, the dish goes last |
| `dish_status_id` | Could | INT UNSIGNED, NULL, FK → dish_statuses.id, ON DELETE RESTRICT | 2 | picked from the list in dish_statuses (Could), empty while the dish is still planned |

### `dish_recipes` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 71 | set by the database |
| `dish_id` | Must | INT UNSIGNED, FK → dishes.id, ON DELETE CASCADE | 61 | the dish being saved |
| `recipe_id` | Must | INT UNSIGNED, NULL, FK → recipes.id, ON DELETE SET NULL | 12 | the recipe whose Add To Planner was clicked |
| `recipe_title` | Must | VARCHAR(100) | Fried potatoes | copied from recipes.title |
| `servings` | Must | TINYINT UNSIGNED | 2 | typed, starts at the recipe's servings |
| `sort_order` | Must | TINYINT UNSIGNED | 1 | set by the system, the recipe goes last |

### `dish_statuses` (Could)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Could | INT UNSIGNED, AUTO_INCREMENT | 2 | set by the database |
| `name` | Could | VARCHAR(50), UNIQUE | Eaten | seed SQL, the list in section C |
| `sort_order` | Could | TINYINT UNSIGNED | 2 | seed SQL |

### `roles` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 1 | set by the database |
| `name` | Must | VARCHAR(20), UNIQUE | User | seed SQL, the list in section C |

## C. The list tables & their rows


### `roles` (Must)

Seed SQL, never deleted, since the code reads it: every person points to one, & the brief names the admin role. Family & Guest are used by Should features.

| id | name |
|---|---|
| 1 | User |
| 2 | Admin |
| 3 | Family (Should) |
| 4 | Guest (Should) |

### `meal_times` (Must)

Seed SQL. Deleted only when nothing uses it (US74, Could), & never Breakfast, Lunch, or Dinner, which the brief names. A user's own meal time is a new row (Could).

| id | name | sort_order |
|---|---|---|
| 1 | Breakfast | 1 |
| 2 | Lunch | 2 |
| 3 | Dinner | 3 |
| 4 | Other (Should) | 4 |

### `units` (Must)

Seed SQL. Deleted only when nothing uses it (US74, Could).

| id | name | symbol | dimension | base_amount |
|---|---|---|---|---|
| 1 | gram | g | mass | 1 |
| 2 | kilogram | kg | mass | 1000 |
| 3 | milliliter | ml | volume | 1 |
| 4 | tablespoon | tbsp | volume | 15 |
| 5 | cup | cup | volume | 240 |
| 6 | piece | pc | count | 1 |

### `diets` (Must)

Seed SQL (the brief's examples first). Deleted only when nothing uses it (US48, Should).

| id | name |
|---|---|
| 1 | Vegan |
| 2 | Vegetarian |
| 3 | Gluten-free |
| 4 | Halal |

### `foods` (Must)

Seed SQL with common foods. A user adds a missing food by name only (US13), & an admin sets its diets (US28). Deleted only when nothing uses it (US38, Should). A duplicate is merged.

| id | name |
|---|---|
| 1 | Potatoes |
| 2 | Onions |
| 3 | Olive oil |
| 4 | Wheat flour |
| 5 | Chicken breast |
| 6 | Peanuts |

### `food_diets` (Must)

Seed SQL for the seeded foods, then an admin's ticks. A food with no row here hides its recipes from every diet filter.

| food_id | diet_id |
|---|---|
| 1 Potatoes | 1 Vegan |
| 1 Potatoes | 2 Vegetarian |
| 1 Potatoes | 3 Gluten-free |
| 4 Wheat flour | 1 Vegan |
| 4 Wheat flour | 2 Vegetarian |
| 5 Chicken breast | 3 Gluten-free |
| 5 Chicken breast | 4 Halal |
| 6 Peanuts | 1 Vegan |
| 6 Peanuts | 2 Vegetarian |
| 6 Peanuts | 3 Gluten-free |

### `labels` (Should)

Seed SQL (Should). What a food can contain, set apart from the diets. Deleted only when nothing uses it (US49).

| id | name |
|---|---|
| 1 | Nuts |
| 2 | Dairy |
| 3 | Meat |
| 4 | Gluten |

### `techniques` (Should)

Seed SQL (Should). Deleted only when nothing uses it (US74, Could).

| id | name | hands_on |
|---|---|---|
| 1 | Wash | 1 |
| 3 | Slice | 1 |
| 7 | Bake | 0 |

### `logics` (Should)

Seed SQL (Should), never deleted, since the code reads it. How a rule's clauses are read.

| id | name |
|---|---|
| 1 | Limit |
| 2 | Preference |
| 3 | Aversion |
| 4 | Exclusive |

### `comparisons` (Should)

Seed SQL (Should), never deleted, since the code reads it. A clause's sign.

| id | symbol | name |
|---|---|---|
| 1 | = | equal to |
| 2 | < | less than |
| 3 | > | more than |
| 4 | ≤ | at most |
| 5 | ≥ | at least |

### `scopes` (Should)

Seed SQL (Should), never deleted, since the code reads it. Where a rule applies.

| id | name | sort_order |
|---|---|---|
| 1 | Serving | 1 |
| 2 | Dish | 2 |
| 3 | Meal | 3 |
| 4 | Day | 4 |
| 5 | Week | 5 |

### `reasons` (Should)

Seed SQL (Should), never deleted, since the code reads it. Why a rule exists.

| id | name | sort_order |
|---|---|---|
| 1 | Allergy | 1 |
| 2 | Medical | 2 |
| 3 | Ethical | 3 |
| 4 | Taste | 4 |

### `rule_statuses` (Should)

Seed SQL (Should), never deleted, since the code reads it. Whether a rule is the user's own, asked for, or the system's.

| id | name |
|---|---|
| 1 | Private |
| 2 | Requested |
| 3 | Public |

### `dish_statuses` (Could)

Seed SQL (Could), never deleted, since the code reads it. A dish with no status is still planned.

| id | name | sort_order |
|---|---|---|
| 1 | Cooked | 1 |
| 2 | Eaten | 2 |
| 3 | Skipped | 3 |
| 4 | Thrown away | 4 |

### `containments` (Could)

Seed SQL (Could), never deleted, since the code reads it. How sure a food's label is.

| id | name |
|---|---|
| 1 | Contains |
| 2 | May contain |

## D. One worked example

The tab "Example: one recipe" in the feature map follows one recipe from the form into a meal of 2 dishes: Sam writes "Fried potatoes" (500 g potatoes, one instruction of 30 hands-on minutes), the food Potatoes is set to the diet Vegan, & Sam plans the recipe as the Main dish of a dinner on Monday 07.12.2026, beside a Dessert of another recipe. Each arrow is a link from a row's field to the row it points to.

| Row | Values |
|---|---|
| `accounts` 7 | email = sam@example.test, status = active |
| `people` 11 | account_id = 7, role_id = 1, first_name = Sam, last_name = Example |
| `roles` 1 | name = User |
| `recipes` 12 | account_id = 7, title = Fried potatoes, description = Crispy potatoes for a quick dinner., servings = 2, image = r12_8c1e.jpg |
| `ingredients` 31 | recipe_id = 12, food_id = 1, quantity = 500, unit_id = 1, sort_order = 1 |
| `foods` 1 | name = Potatoes |
| `units` 1 | name = gram, symbol = g, dimension = mass, base_amount = 1 |
| `instructions` 51 | recipe_id = 12, sort_order = 1, instruction = Peel, slice, & fry the potatoes., minutes = 30, hands_on = 1 |
| `diets` 1 | name = Vegan |
| `food_diets` 1 + 1 | food_id = 1, diet_id = 1 |
| `meal_times` 3 | name = Dinner, sort_order = 3 |
| `meals` 40 | account_id = 7, meal_date = 2026-12-07, meal_time_id = 3 |
| `dishes` 62 | meal_id = 40, title = Dessert, sort_order = 2 |
| `dishes` 61 | meal_id = 40, title = Main, sort_order = 1 |
| `dish_recipes` 72 | dish_id = 62, recipe_id = 13, recipe_title = Apple compote, servings = 2, sort_order = 1 |
| `dish_recipes` 71 | dish_id = 61, recipe_id = 12, recipe_title = Fried potatoes, servings = 2, sort_order = 1 |
| `recipes` 13 | title = Apple compote |
