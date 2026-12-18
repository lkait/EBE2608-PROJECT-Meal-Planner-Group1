# Wireframes

The layout of every Must page, on a desktop (1280 px) & a phone (375 px), in gray. Colors, the font, & sizes come from the Styleguide (`../6_styleguide/`).

## How to read them

- **`wireframes.drawio`** holds one tab per page (W0 to W15), each with the desktop drawing & its phone drawing side by side. Every state, message, & open menu of a page is drawn inside that one drawing. **`images/`** holds a picture of every tab, & **`wireframes.pdf`** has every tab on its own page (18 tabs).
- **W0 Shared parts – Popups** holds every popup that is not a shared part: the confirm popups (with & without a password), the 2 slot popups of the Meal Page, Add User, & the phone's full-screen Filters.
- **Each element is drawn once.** Other pages name where it is drawn ("the password popup of W0's Popups tab", "the recipe list of W4").
- **Notes** beside each drawing give the fact & the story behind it (US8 AC3, NFR1). Notes that hold for every page are on W0, notes for every admin list on W9.
- **Dashed outline = Should or Could.** Every mouse drag is a dashed Could. A whole view that is a Could, such as the Cards view of Search Recipes, has a dashed frame.
- **Dates** read `14 Dec 2026`, times `45 min`.
- **Sample data** comes from the personas & from the test data in `../../sql/commands.txt`: 22 diets, 14 categories, 9 units, & 631 foods.
- **The Sitemap** (`../4_sitemap/`) shows how the pages link.

## Rules for every page

1. **Nothing jumps:** a button or link keeps its place in every state, grayed where it can't be used. Every field keeps one line under it for its hint or error, & every form & admin list keeps an empty message place at the top.
2. **The Navbar:** Search Recipes, Planner, + Add Meal, & + Add Recipe on the left, Admin Panel on the right for admins, then "Welcome, Name ▾" with Profile & Log Out.
3. **"+ Add …" for every create**, never "New" or "Create".
4. **Each button in its own place:** Save or any keeping action far left, Cancel in the middle & as the ✕ top right, Delete far right. A refused action shows a popup with only Close, in Cancel's place. No popup opens over another popup.
5. **Confirmations in 3 levels:** a popup with the password for a delete with a major impact (a recipe, a user, a food, a unit, a diet, an account), a popup without a password for a planned meal, & no popup for taking one recipe out of a meal.
6. **One recipe list everywhere:** Search Recipes (W4), the Profile (W3), the Meal Page (W8), & Admin Recipes (W10) show the same rows: picture, Recipe Name, Creator, Time, Serves, Diets, & Foods. The filters are the table's header, each with its title above it & as wide as its column. Apply & Clear sit on the line above.
7. **One word per thing:** "Recipe Name", "Creator", "Time", & "Serves" everywhere. A deleted creator reads "Creator removed".
8. **One week line everywhere:** "[Today] ‹ 07 Dec 2026 – 13 Dec 2026 ›". The dates open a calendar to jump to any week. Every week grid marks today.
9. **Keyboard focus:** every control gets a thick outline (drawn on W0).
10. **No pencil where a page views & edits:** the record's name opens it (Users, Diets, Admin Recipes). A pencil only where the row itself is edited (Foods, Units).
11. **On a phone**, each list has one search box & a Filters button for the other filters.
12. **One look for every dropdown:** the ▾ sits inside the field.

## The pages

The brief's key pages are **bold**.

| # | Page | Who | Stories |
|---|---|---|---|
| W0 | Shared parts: Navbar, buttons, icons, links, fields, messages, focus, week line, popups | Everyone | US3, US12, US16, US17, US19, US23, US28, US29 |
| W1 | Log In | Visitor | US2, US3 |
| W2 | Sign Up | Visitor | US1 |
| W3 | Profile: a user's own page, & an admin's view of any user | User & admin | US18 |
| W4 | **Search Recipes**: the filters & the recipe list, & the Cards view (a Could) | User | US4, US6, US7, US13 |
| W5 | **Recipe page**, with Add To Planner | User | US5, US11, US13, US14, US20 |
| W6 | **Recipe form**: Add & Edit Recipe | User & admin | US8–US12, US20, US21 |
| W7 | **Planner** | User | US14–US17 |
| W8 | Meal Page: add & edit a meal | User | US14, US16, US17 |
| W9 | **Admin Panel & Users** | Admin | US19, US22–US25, US28 |
| W10 | Admin Recipes | Admin | US20, US28 |
| W11 | Meal Plans (read only) | Admin | US26 |
| W12 | Foods | Admin | US27, US29 |
| W13 | Diets | Admin | US27, US29 |
| W14 | Edit Diet: Add & Edit Diet | Admin | US27, US29 |
| W15 | Units | Admin | US29 |

Every Must story, US1 to US29, has a page.

## What was decided, & why

| Decision | Where | Why |
|---|---|---|
| **Search Recipes is a list**, with the filters as the table's header. The cards are a Could | W4 | A list shows more recipes at once & lines every filter up with its column |
| **Every recipe on one page**, newest first, with no page numbers | W4 | The brief asks to browse all recipes, & the test data is small |
| **The filters go in the address (GET)** | W4 | A search can be reloaded, shared, & kept as a bookmark |
| **Add To Planner on the recipe page**: one click selects a slot, Add plans the recipe there | W5 | The user plans without leaving the recipe |
| **The Meal Page is its own page** for adding & editing a meal | W8 | Its menus & popups open inside it, & no popup opens over another |
| **A meal holds 1 or more recipes**, each with its own servings | W7, W8 | US14 AC2, US15 AC1 |
| **The week starts on Monday**, today is marked, & Today goes back to it. On a phone, the week is a list per day | W7 | US16, NFR1 |
| **Rows in the recipe form move with ↑ ↓** when their handle has focus. Dragging is a Could | W6 | It works with a keyboard & on a phone |
| **The Admin Panel opens on Users**, with summary boxes that open each admin view | W9 | One place to reach every admin feature (US28) |
| **Edit Diet is a page**, with a tick per food & a count per category | W14 | 631 foods don't fit a popup |
| **Every confirm is the site's own popup**, in 3 levels | W0 | NFR14, & a big delete asks for the password |
| **A refused action shows its reason**, with only Close | W0, W9 | The user always learns why |
| **After Log In, a user lands on Search Recipes & an admin on the Admin Panel** | W1, Sitemap | US1 AC7, US28 AC3 |

- Cards as the main view of Search Recipes were considered and kept as a Could, because the list lines the filters up with their columns.
- Drag & drop for the recipe rows was considered and kept as a Could, because it needs a mouse & extra code, & the arrow buttons do the same.
- A popup for Edit Diet was considered and rejected because its menus would open over the popup.
- Page numbers on the recipe list were considered and rejected because the brief asks to browse all recipes.

## Checked

| Check | Result |
|---|---|
| Every Must story US1–US29 has a page | ✅ |
| Every page has a desktop & a phone drawing (NFR1) | ✅ |
| Every delete asks in a popup first (NFR14) | ✅ W0 Popups |
| A refused action shows its reason | ✅ W0 |
| Every form shows a message under a wrong field (NFR2) | ✅ W1, W2, W6, W14, W15 |
| No page calls a recipe "safe" (NFR18) | ✅ |
| The sample counts match the test data | ✅ 631 foods, 14 categories, 22 diets |
| Every field on a Must page has a column in the database | ✅ |
