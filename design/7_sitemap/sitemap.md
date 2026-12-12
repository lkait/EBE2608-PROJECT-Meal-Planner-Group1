# Sitemap

Every page of the Meal Planner, who can open it, & where it leads.

**Files:** `sitemap.drawio` & `images/sitemap.png`.

![Sitemap](images/sitemap.png)

## How to read it

- **3 areas:** Visitor (not logged in), User (every admin too), & Admin only.
- **A line** shows where a page leads. Every logged-in page also reaches every Navbar link: Search Recipes, Planner, + Add Meal, + Add Recipe, Profile, Log Out, & Admin Panel for admins.
- **A dashed line** shows a step that happens on its own: after Log In an admin lands on the Admin Panel.
- **Each page's wireframe** is named under its title (W1 to W15, in `../8_wireframes/`).

## What was decided, & why

| Decision | Why |
|---|---|
| **A user lands on Search Recipes after Log In & Sign Up, an admin on the Admin Panel** | US1 AC7 & US28 AC3: each lands where their work starts |
| **The Admin Panel opens on Users**, & its summary boxes open every admin view | One way to reach every admin feature, & the Navbar stays the same for everyone |
| **Admin Recipes opens the normal recipe page & form** | US20, with no second set of recipe pages |
| **The Meal Page & Edit Diet are pages**, not popups | Their menus open inside them, & no popup opens over another |
| **Only admins open admin pages:** a visitor goes to Log In, a user to Search Recipes | US19 AC2 |
