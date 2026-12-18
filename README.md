# Meal Planner

A website for planning a week of meals. Members save their own recipes, plan them into meals by day & time, & see which diets each recipe fits. Admins manage the users, the recipes, & the reference data (foods, units, & diets) that the diet labels are worked out from.

## Setup on XAMPP

1. Copy this folder into `htdocs`.
2. Start Apache & MySQL.
3. In phpMyAdmin, import `sql/database.sql`. It creates the database `meal_planner` with all tables & test data.
4. Open `http://localhost/EBE2608-PROJECT-Meal-Planner-Group1/`.

The connection in `includes/db_connect.php` uses `root` with an empty password.

## Test logins

Every account uses the password `MealPlan2026`.

| Account | Email | Good for |
|---|---|---|
| Petra Weiss (admin) | petra.weiss@example.com | Admin pages & a full meal plan |
| Leon Bauer (admin) | leon.bauer@example.com | A second admin, for role & delete checks |
| Daniel Huber | daniel.huber@example.com | The fullest meal plan & most recipes |
| Aylin Demir | aylin.demir@example.com | A full meal plan |
| Jana Novak | Jana.Novak@Example.com | An email saved with capitals |
| Siobhan O'Brien | siobhan.obrien@example.com | An apostrophe in a name & only past meals |
| Gerald Fuchs | gerald.fuchs@example.com | A blocked account that can't log in |
| Renée Lehner | renee.lehner@example.com | A new member with no recipes or meals |

## Test data

- 80 recipes, 2 of them with no author, & 631 foods with their diets.
- Meals from late November 2026 to March 2027, so the planner shows past, current, & future weeks.
- Search & sort cases: words in titles, capitals, accents, & symbols like "&" & "%".

## Folders

- `php/` the pages, `index.php` at the root.
- `includes/` the shared parts the pages load.
- `css/`, `js/`, & `images/` the styles, scripts, & pictures.
- `sql/` the database export (`database.sql`) & every SQL command used (`commands.txt`).
- `design/` the planning documents: vision, personas, database, site map, wireframes, & Styleguide.
