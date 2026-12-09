# Wireframes

The layout of every Must page, on a desktop (1280 px) & a phone (375 px), in gray. Colors, the font, & sizes come from the Styleguide (`../9_styleguide/`).

## How to read them

- **`wireframes.drawio`** holds one tab per page & device, plus a tab for each popup or special state (no match, empty week, errors). **`images/`** holds a picture of every tab, & **`wireframes.pdf`** has every tab on its own page (43 tabs).
- **Notes** beside each frame give the story & acceptance criterion behind each part (US8 AC3, NFR1).
- **Dashed outline = Should.** The page already has room for it, so nothing is redrawn when it is built.
- **Sample data** comes from the personas: Daniel plans his week, Aylin writes recipes, Jana eats vegan, & Petra is the admin.
- **The Sitemap** (`../7_sitemap/`) shows how the pages link.

## The pages

The brief's 5 key pages are **bold**.

| # | Page | Who | Tabs | Stories |
|---|---|---|---|---|
| W0 | Shared parts: headers, buttons, links, fields, messages, card, popups, phone menus | Everyone | Desktop, Phone menu, Phone menu: Visitor, Popup: confirm, Popup: refused | US3, US20, US29, NFR2, NFR14 |
| W1 | Log In | Visitor | Desktop, Phone, State: blocked | US2, US20, US26, US29 |
| W2 | Sign Up | Visitor | Desktop, Phone, State: errors | US1 |
| W3 | **Recipe list**: browse, search, & the Dietary Type filter | User | Desktop, Phone, State: no match | US4, US6, US7 |
| W4 | **Recipe page** | User | Desktop, Phone, Popup: Add To Planner, Popup: Delete recipe, State: no such recipe | US5, US11, US12, US14, US15, US21 |
| W5 | **Recipe form**: New & Edit Recipe | User | Desktop, Phone, State: errors, Popup: Add A Food | US8–US11, US13, US22 |
| W6 | **Weekly planner** | User | Desktop, Phone, Popup: Edit Meal, State: empty week | US15–US18 |
| W7 | Profile | User | Desktop, Phone | US19 |
| W8 | **Admin Panel** | Admin | Desktop, Phone | US20, US29, links to US22–US28 |
| W9 | Users | Admin | Desktop, Phone, State: dropdown open, Popup: Block, Popup: Unblock | US23–US26 |
| W10 | User form: Create & Edit User | Admin | Desktop, Phone, State: Edit User | US24, US25 |
| W11 | Meal Plans (read only) | Admin | Desktop, Phone | US27 |
| W12 | Foods: set a food's Dietary Types | Admin | Desktop, Phone | US28 |

Every Must story, US1 to US29, has a page. Admins edit & delete any recipe on the normal recipe page & form (US21), so there is no separate admin recipe page.

## What was decided, & why

| Decision | Where | Why |
|---|---|---|
| **Every recipe on one page**, newest first, with no page numbers | W3 | The brief asks to browse all recipes, & the test data is small |
| **The Dietary Type filter as tick boxes**, several at once, 2 by 2 on a phone. The line above the cards names every ticked diet & never says "safe" | W3 | US7 AC1 & AC6, NFR18 |
| **The diets on the recipe page as one line**: "Every ingredient fits Vegan & Gluten-free." | W4 | One fact once per page, & it says what was checked |
| **Add To Planner & Edit Meal are popups**, not their own pages | W4, W6 | Fewer pages, & the user stays where they were |
| **Edit Meal can pick another recipe**, also for a meal whose recipe was deleted | W6 | US17 AC4, & a deleted recipe leaves the user a way to fix the meal |
| **"+ Add" in an empty planner slot opens Recipes for that slot**, & Add To Planner opens with the date & meal time filled in | W6, W3 | A meal is always planned from a recipe (US15) |
| **The week starts on Monday**, today is marked, & This Week goes back to it. On a phone, the week is a list per day | W6 | US16 AC2 & AC3, NFR1 |
| **Ingredient & instruction rows move with ↑ ↓ buttons** | W5 | They work with a keyboard & on a phone |
| **The Admin Panel is the admin's start page**, with counts, the foods waiting for a Dietary Type, & links to every admin page | W8 | US29, the brief's admin panel |
| **A row of admin links** (Admin Panel, Users, Meal Plans, Foods, Recipes) on every admin page | W8–W12 | One way to reach every admin feature |
| **One dropdown per user: User, Admin, or Blocked.** User & Admin mean Active. Choosing Blocked, or leaving it, asks in a popup first | W9 | US23 AC1, US25 AC2, US26 AC1. The database keeps the role & the status apart, so Unblock gives the old role back |
| **Every confirm is the site's own popup**: the action on the left, then Cancel. A refused action shows a popup with the reason & only Close | W0, W4, W6, W9 | NFR14, & the user always learns why |
| **No page heading where the Navbar already names the page** | Every page | One fact once per page |
| **After Log In, a user lands on Recipes & an admin on the Admin Panel** | W1, Sitemap | US1 AC7, US29 AC5 |

- Drag & drop for the recipe rows was considered and rejected because it needs a mouse & extra code, & the arrow buttons do the same.
- Separate pages for Add To Planner & Edit Meal were considered and rejected because a popup keeps the user on the page they came from.
- One Dietary Type at a time, from a list, was considered and rejected because a person often follows 2 diets at once (US7 AC6).
- Page numbers on the recipe list were considered and rejected because the brief asks to browse all recipes.

## Checked

| Check | Result |
|---|---|
| Every Must story US1–US29 has a page | ✅ |
| The brief's 5 key pages exist | ✅ W3, W4, W5, W6, W8 |
| Every page has a desktop & a phone tab (NFR1) | ✅ W1–W12. W0 has both phone menus |
| Every delete, remove, block, & unblock asks in a popup first (NFR14) | ✅ recipe (W4), meal (W0), block & unblock (W9) |
| A refused action shows its reason | ✅ W0, Popup: refused |
| Every form shows a message under a wrong field (NFR2) | ✅ W1, W2, W5, W7, W10, & W0 |
| No page calls a recipe "safe" (NFR18) | ✅ W3 & W4 say what was checked |
| Every field on a Must page has a column in the database | ✅ |
