# UML class diagram

The 10 tables of the Meal Planner database, with every column, its type, every link between the tables, & what happens when a row is deleted.

**Files:** `uml.drawio`, `uml.pdf`, & `images/uml.png`.

![UML class diagram](images/uml.png)

## How to read it

- **Each box is one table.** The top line is the table's name. Below it is one line per column, then a separator line, then the table's operations.
- **A column line** reads `name: type, NULL or NOT NULL, DEFAULT, UNIQUE, PK, FK → table.id`. NULL means the column can be empty, & NOT NULL means it must be filled. PK is the primary key. `FK → table.id` is a foreign key that points to the `id` of that table. `CHECK` is a rule the database enforces on every row.
- **Operations** are the `+` rows: create, find, update, & delete. They are the actions the pages need on that table.
- **A line between 2 boxes** is a link. Each end shows how many rows can sit there: `1` is exactly 1, `0..1` is none or 1, `1..*` is 1 or more, & `0..*` is none or more.
- **The verb on a line** is read from the `1` end, in the direction of the small triangle. For example, "a meal contains 1 or more meals_recipes rows".
- **The delete rule** (`ON DELETE …`) sits at the foreign key's end of the line. CASCADE deletes the row with the row it points to. RESTRICT refuses to delete the row it points to. SET NULL empties the link & keeps the row.
- **A `UNIQUE (…)` line** in a box means no 2 rows can share that set of values. In meals, a user has only 1 meal for each date & meal time. In instructions, no 2 steps of one recipe share a number.
- **The yellow line** in the foods box marks `foods.category`, a Should feature. The legend in the picture repeats these points.
- **The 3 notes** under the legend explain the join tables & list the 14 category names.

## The tables

| Table | What it holds | Columns | Links to |
|---|---|---|---|
| `users` | Each person who signs up, with the login & the role | 7 | recipes, meals |
| `recipes` | Each recipe, with its author, its picture, & the time it was saved | 7 | users, meals_recipes, ingredients, instructions |
| `meals` | A user's planned meal on a date & a meal time | 4 | users, meals_recipes |
| `meals_recipes` | One recipe inside one meal, with its servings. A join table | 3 | meals, recipes |
| `ingredients` | One line of a recipe: a food, a quantity, & a unit | 6 | recipes, foods, units |
| `instructions` | One numbered step of a recipe | 4 | recipes |
| `units` | The units a quantity can be in | 2 | ingredients |
| `foods` | The foods an ingredient can be, each in a category | 3 | ingredients, foods_diets |
| `diets` | The diets users filter recipes by | 3 | foods_diets |
| `foods_diets` | The foods that each diet excludes. A join table | 2 | foods, diets |

## What was decided, & why

### Column types

| Column | Type | Why |
|---|---|---|
| Every `id` & foreign key | INT UNSIGNED NOT NULL (`recipes.user_id` is NULL). A table's own `id` is AUTO_INCREMENT | Whole numbers that are never negative, the same in every table, so a key always fits the key it points to. `recipes.user_id` is emptied when its author is deleted |
| `users.first_name`, `last_name` | VARCHAR(50) NOT NULL | Names are short & always required |
| `users.email` | VARCHAR(254) NOT NULL, UNIQUE | 254 characters is the longest possible email address, & 1 account belongs to 1 email |
| `users.password` | VARCHAR(255) NOT NULL | Holds the hash that PHP's `password_hash()` returns, which can grow past 60 characters. The typed password is never saved |
| `users.role` | ENUM('user','admin') NOT NULL, DEFAULT 'user' | A fixed list of 2 values. A new account is a user |
| `users.status` | ENUM('active','blocked') NOT NULL, DEFAULT 'active' | A fixed list of 2 values. A new account starts active, & an admin can block it |
| `recipes.title` | VARCHAR(100) NOT NULL | A recipe always has a short title |
| `recipes.servings`, `meals_recipes.servings` | TINYINT UNSIGNED NOT NULL, CHECK (servings > 0) | 1 to 255 servings is enough. A scaled meal divides by the recipe's servings, so 0 is refused |
| `recipes.minutes` | SMALLINT UNSIGNED NOT NULL, CHECK (minutes > 0) | The brief shows a cooking time on every recipe. It holds up to 65,535 minutes, for slow cooking or dough that rests overnight. A recipe that takes 0 minutes makes no sense |
| `recipes.image` | VARCHAR(255) NULL | Empty when no picture was uploaded |
| `recipes.created_at` | DATETIME NOT NULL, DEFAULT CURRENT_TIMESTAMP | The database fills in the time the recipe was saved, so the newest recipes can be sorted first |
| `meals.meal_date` | DATE NOT NULL | The day of the meal |
| `meals.meal_time` | ENUM('Breakfast','Lunch','Dinner') NOT NULL | 3 fixed meal times |
| `ingredients.quantity` | DECIMAL(8,3) NOT NULL, CHECK (quantity > 0) | 3 decimals keep amounts like 0.125 kg exact. 0 or less makes no sense |
| `ingredients.state` | VARCHAR(50) NULL | A short word or 2 typed by the recipe's author (hot, cubed, finely chopped). Empty when left out |
| `instructions.sort_order` | TINYINT UNSIGNED NOT NULL, CHECK (sort_order > 0) | The step's number. 0 to 255 covers the limit of 250 steps, & the first step is 1 |
| `instructions.description` | TEXT NOT NULL | A step's text has no fixed length |
| `units.name` | VARCHAR(30) NOT NULL, UNIQUE | A unit is listed once |
| `foods.name` | VARCHAR(100) NOT NULL, UNIQUE | A food is listed once |
| `foods.category` | ENUM(14 names) NOT NULL | A fixed list of 14 names: Vegetables, Fruits, Herbs & spices, Grains & pasta, Fish & seafood, Meat, Dairy & eggs, Fats & oils, Bread & baked goods, Legumes, Nuts & seeds, Sauces & soups, Sweets, & Drinks |
| `diets.name` | VARCHAR(50) NOT NULL, UNIQUE | A diet is listed once |
| `diets.description` | VARCHAR(500) NULL | A few sentences. Empty is allowed for a diet whose name says it all ("No nuts") |

- Every table & column uses `utf8mb4` & `utf8mb4_general_ci`, & every table is InnoDB.
- Every foreign key is NOT NULL except `recipes.user_id`. It is emptied when the author's account is deleted, & the recipe stays.
- Each `CHECK` is also checked in the PHP forms, which show a message, so a user never sees a database error.
- TINYINT was considered for `recipes.minutes` and rejected because it stops at 255 minutes, which is 4 hours 15 minutes.
- A default for `foods.category` was considered and rejected because the database would then save the first name, Vegetables, whenever a form forgot to send one.
- A fixed list was considered for `ingredients.state` and rejected because it would be a fifth list for admins to keep, & only foods, units, diets, & foods_diets are lists.

### Delete rules

The principle: a row is deleted with another row only when it belongs to that row alone, & a row that other items still use is never deleted with another row.

| Foreign key | Rule | What is deleted & what stays |
|---|---|---|
| `recipes.user_id` → users | SET NULL | When a user is deleted, the user's recipes stay with no author, since other people's meals may use them. The page shows "Author removed" |
| `meals.user_id` → users | CASCADE | When a user is deleted, the user's meals go, & their meals_recipes rows with them. The recipes stay |
| `meals_recipes.meal_id` → meals | CASCADE | When a meal is deleted, its meals_recipes rows go. The recipes stay |
| `meals_recipes.recipe_id` → recipes | CASCADE | When a recipe is deleted, its meals_recipes rows go. The meals stay, except a meal left with no meals_recipes row, which the app deletes (rule 1 below) |
| `ingredients.recipe_id` → recipes | CASCADE | When a recipe is deleted, its ingredient rows go. The foods & units stay |
| `instructions.recipe_id` → recipes | CASCADE | When a recipe is deleted, its steps go |
| `ingredients.food_id` → foods | RESTRICT | A food that an ingredient row uses can't be deleted |
| `ingredients.unit_id` → units | RESTRICT | A unit that an ingredient row uses can't be deleted |
| `foods_diets.food_id` → foods | CASCADE | When a food is deleted, its foods_diets rows go. The diets stay |
| `foods_diets.diet_id` → diets | CASCADE | When a diet is deleted, its foods_diets rows go. The foods stay |

### Operations

The operations follow the brief's features, feature by feature.

| Table | Operations | Used by |
|---|---|---|
| `users` | create, find, update, delete | Sign up, login, the profile, & the admin's user list: edit, block, unblock, & delete |
| `recipes`, `ingredients`, `instructions` | create, find, update, delete | A user's own recipes, & an admin's full control of all recipes |
| `meals` | create, find, update, delete | Add a recipe to the planner on a date & a meal time, the weekly view, move a meal, & remove it |
| `meals_recipes` | create, find, update, delete | Add a recipe to a meal, see it, change its servings, & remove it |
| `units`, `foods`, `diets` | create, find, update, delete | Admins only. Users find diets for the recipe filter |
| `foods_diets` | create, find, delete | No update, since the table holds only its 2 keys. A change is a delete & a new row |

### Rules the app keeps

The database can't check these, so the app does.

1. A meal contains at least 1 meals_recipes row. The app deletes a meal when its last meals_recipes row is removed, which also happens when a recipe is deleted.
2. An admin can't delete their own account or the last active admin.
3. The admin page refuses to delete a food that is the only food a diet excludes, & shows a message. The admin deletes that diet first, & then the food.
4. A `foods_diets` row is a food that the diet excludes. A recipe fits a diet when none of the foods in its ingredients has a `foods_diets` row for that diet.
5. Servings, minutes, quantity, & step number must be larger than 0. The forms check each & show a message.
6. The first step is number 1, & no 2 steps of one recipe share a number. Saving an edited recipe deletes its steps & adds them again, so the numbers never clash.
7. `meals_recipes.servings` has no default. The app fills it with the recipe's servings, & the user can change it.
8. Every ingredient has a quantity & a unit. "2 eggs" uses a unit such as "piece", & "salt to taste" uses a unit such as "pinch", from the units list.
9. An ingredient has no order column, so ingredients show in the order they were saved. The limit of 99 ingredients is a form check.
10. The food form always sends a category & checks that it is one of the 14 names, with a message, since the database would save Vegetables when none is sent.
11. A recipe has at least 1 ingredient & 1 instruction. The recipe form checks both & shows a message.

## Counts

- **10** tables, **41** columns, & **10** links.
- **10** delete rules: 7 CASCADE, 2 RESTRICT, & 1 SET NULL.
- **4** columns can be empty: `recipes.user_id`, `recipes.image`, `ingredients.state`, & `diets.description`.
- **4** ENUM columns: `users.role`, `users.status`, `meals.meal_time`, & `foods.category`.
- **5** columns have a `CHECK` rule: `recipes.servings`, `recipes.minutes`, `meals_recipes.servings`, `ingredients.quantity`, & `instructions.sort_order`.
