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

### `recipes` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 12 | set by the database |
| `account_id` | Must | INT UNSIGNED, NULL, FK → accounts.id, ON DELETE SET NULL | 7 | from the session, never from the form |
| `title` | Must | VARCHAR(100) | Fried potatoes | typed by hand |
| `description` | Must | VARCHAR(500), NULL | Crispy potatoes for a quick dinner. | typed by hand |
| `servings` | Must | TINYINT UNSIGNED | 2 | typed as a whole number, at least 1 |
| `image` | Must | VARCHAR(255), NULL | r12_8c1e.jpg | upload, saved under a new name |
| `created_at` | Must | DATETIME, DEFAULT CURRENT_TIMESTAMP | 2026-12-07 18:35:00 | set by the database |
| `updated_at` | Must | DATETIME, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP | 2026-12-08 09:10:00 | set by the database |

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
| `sort_order` | Must | TINYINT UNSIGNED | 1 | set by the system from the step's place |
| `instruction` | Must | TEXT | Peel & slice the potatoes, then fry them. | typed by hand |
| `minutes` | Must | SMALLINT UNSIGNED | 30 | typed as a number of minutes |
| `hands_on` | Must | TINYINT(1) | 1 | picked: hands-on (1) or waiting (0) |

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
| `created_at` | Must | DATETIME, DEFAULT CURRENT_TIMESTAMP | 2026-12-01 08:00:00 | set by the database |

### `meal_times` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 3 | set by the database |
| `name` | Must | VARCHAR(20), UNIQUE | Dinner | seed SQL, the list in section C |
| `sort_order` | Must | TINYINT UNSIGNED | 3 | seed SQL |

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

### `dish_recipes` (Must)

| Column | Group | MySQL type | Example | Where the value comes from |
|---|---|---|---|---|
| `id` | Must | INT UNSIGNED, AUTO_INCREMENT | 71 | set by the database |
| `dish_id` | Must | INT UNSIGNED, FK → dishes.id, ON DELETE CASCADE | 61 | the dish being saved |
| `recipe_id` | Must | INT UNSIGNED, NULL, FK → recipes.id, ON DELETE SET NULL | 12 | the recipe whose Add To Planner was clicked |
| `recipe_title` | Must | VARCHAR(100) | Fried potatoes | copied from recipes.title |
| `servings` | Must | TINYINT UNSIGNED | 2 | typed, starts at the recipe's servings |
| `sort_order` | Must | TINYINT UNSIGNED | 1 | set by the system, the recipe goes last |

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

### `meal_times` (Must)

Seed SQL. Deleted only when nothing uses it (US74, Could), & never Breakfast, Lunch, or Dinner, which the brief names. A user's own meal time is a new row (Could).

| id | name | sort_order |
|---|---|---|
| 1 | Breakfast | 1 |
| 2 | Lunch | 2 |
| 3 | Dinner | 3 |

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
