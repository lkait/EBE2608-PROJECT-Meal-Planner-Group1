# Sitemap

Every page of the Meal Planner, who can open it, & where it leads.

**Files:** `sitemap.drawio` & `images/sitemap.png`.

![Sitemap](images/sitemap.png)

## How to read it

- **3 areas:** Visitor (not logged in), User (every admin too), & Admin only.
- **A line** shows where a page leads. Every logged-in page also reaches every header link: Recipes, Planner, + New Recipe, Profile, Log Out, & Admin Panel for admins.
- **A dashed line** shows a step that happens on its own: after Log In an admin lands on the Admin Panel, & saving Add To Planner opens the Planner at the chosen week.
- **Each page's wireframe** is named under its title (W1 to W12, in `../8_wireframes/`).

## What was decided, & why

| Decision | Why |
|---|---|
| **A user lands on Recipes after Log In & Sign Up, an admin on the Admin Panel** | US1 AC7 & US29 AC5: each lands where their work starts |
| **Admin pages have their own row of links** (Admin Panel, Users, Meal Plans, Foods, Recipes) | One way to reach every admin feature, & the header stays the same for everyone |
| **Admins use the normal recipe pages** to edit & delete any recipe | US21, with no second set of pages |
| **Add To Planner & Edit Meal are popups**, not pages | The user stays on the page they came from |
| **Only admins open admin pages:** a visitor goes to Log In, a user to Recipes | US20 AC2 |

- A separate admin recipe list was considered and rejected because the normal list already shows an admin Edit & Delete on every recipe.
