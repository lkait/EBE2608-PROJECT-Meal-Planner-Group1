# Vision

## 1. The vision, in plain words

A meal planner that knows the health needs of everyone who eats the meal, & makes cooking possible on a low-energy day & a small budget.

**Who it is built for, as a made-up persona:** Sofia, 38, works shifts at a care home. After a late shift she has little energy, so dinner must be quick, use few pots, & come from what is already at home. She has high blood pressure & cooks with little salt. Her partner Jonas is vegetarian, & her daughter Lena (9) has a nut allergy. The family has about €70 a week for food. On Sundays, Sofia's father comes for lunch. He has celiac disease, so his food must be gluten-free.

**Her cases:**
1. **A tired Tuesday:** Sofia gets home at 21:00. The planner shows tonight's dinner: 15 minutes of hands-on work, one pan, foods she already has, & little salt (V1, V5, V7, & V8).
2. **Sunday lunch for 4:** one meal that fits everyone at the table: vegetarian for Jonas, no nuts for Lena, gluten-free for her father, & little salt for Sofia. The planner warns when a recipe breaks one of these needs (V14, V15, & V16).
3. **The end of the month:** €15 is left for 4 days. The planner suggests cheap, filling meals from the pantry & shows each meal's price (V3, V5, & V6).
4. **Sunday evening:** Sofia plans the week from the meals the family liked, preps on her day off, & sees what to buy (V3, V4, V12, & V13).

The persona only shows what the vision is for. The project's personas are a separate deliverable.

## 2. The features, grouped

Each feature has an ID, so later documents can point to it.

| ID | Group | Feature |
|---|---|---|
| V1 | Calendar | A calendar with each meal of each day, shown on login |
| V2 | Calendar | Nutrition tracked from the calendar (what was eaten, per day & week) |
| V3 | Calendar | A guide to what to make or buy next |
| V4 | Calendar | Weekly & daily planning & prep |
| V5 | Recipes | Find recipes from the ingredients at home (a pantry) |
| V6 | Recipes | The price of each meal |
| V7 | Recipes | Effort: hands-on time (stirring, cutting) apart from waiting time (in the oven) |
| V8 | Recipes | Cleanup: how many pots & tools a recipe uses |
| V9 | Recipes | Search for recipes that match tastes & needs (a core feature) |
| V10 | Recipes | Own recipes, private or public |
| V11 | Recipes | A step-by-step walkthrough while preparing & cooking |
| V12 | Tastes | Track liked meals & how much they are liked |
| V13 | Tastes | Build a meal plan from those tastes |
| V14 | People | Profiles for other people: guests, family, & friends |
| V15 | People | Each profile's needs: allergies, diets (vegetarian, vegan), disliked foods, & health conditions (e.g. inflammation, Crohn's, celiac) |
| V16 | People | A meal planned for several people fits all of them |
| V17 | Needs | Needs from reliable, up-to-date sources & services (APIs) |
| V18 | Needs | New needs added as they come up, including the user's own custom ones with their own rules |
| V19 | Sharing | Share meals & ideas with other members |
| V20 | Sharing | Joint accounts (a family account with several members) |
| V21 | Use | However flexible, easy to navigate, manage, & use |
| V22 | Tech | Plain PHP, now & later |

## 3. What the research already shows

| Vision | Seen in the research |
|---|---|
| V6 price | Plan to Eat stores a cost on each recipe. Tandoor stores a price per food |
| V7 effort | Tandoor splits working time from waiting time. Mealie stores prep & cook time apart |
| V11 walkthrough | Paprika's & Eat This Much's cooking mode (big steps, ingredient check-offs, timers) |
| V2 nutrition | Eat This Much stores nutrition per serving & daily targets |
| V5 pantry | Paprika has a pantry. Mealie & Tandoor build shopping lists from ingredient rows |
| V15 & V18 needs | Tandoor's "property types" hold nutrition, allergen, price, & goal values per food, a flexible model close to V18. Samsung Food has allergens per recipe |
| V20 family | Mealie & Tandoor group users into households |

**The pattern:** almost every vision feature hangs on one thing, **a shared list of foods.** Price, nutrition, allergens, disliked foods, the pantry, & "what can I make" all attach to a food, not to a typed ingredient name.

## 4. Honest limits

1. **Health rules have no reliable ready-made source.** Food data exists (below), but no source I know of turns "Crohn's" or "IBS" into a reliable list of foods to avoid. Advice differs by person & by doctor. So the app should let a person (or their doctor or dietitian) enter each need's rules, show where a rule came from, & never present itself as medical advice. V18 (custom needs with their own rules) is the safe core of V17.
2. **Food data sources** (checked 26.11.2026):
   - **Open Food Facts:** free, worldwide, strong on packaged products & allergens. Its license (ODbL) requires naming the source & sharing changes to the data ([Open Food Facts data](https://world.openfoodfacts.org/data)).
   - **USDA FoodData Central:** free, public domain (CC0), strong on basic foods' nutrition, & a free key with 1,000 requests an hour. A third-party source states this ([Food Info](https://food-info.org/data-sources)). The USDA's own license page has not been checked.
   - Austrian food prices: no open price source is known, so prices may have to be entered by hand.
3. **Health data is protected by law.** Under the GDPR, "data concerning health" is a special category & may only be processed with the person's explicit consent for a stated purpose ([GDPR Art. 9](https://gdpr-info.eu/art-9-gdpr/)). Guest profiles hold other people's health data. A public version later needs consent & care built in. **The class project uses invented data only.**
4. **Scope:** the vision is many months of work. The class project has 3 sprints, 3 people, & a fixed brief that sets what is built.

## 5. What the class project builds

The brief stays the scope. The vision decides **how** the brief's parts are designed, & which 2 nice-to-haves are chosen.

| Brief feature | How the vision shapes it |
|---|---|
| Recipe details: ingredients, instructions, cooking time, dietary type | Ingredients from a shared food list (decision A). Steps as rows (decision B, revised). The cooking time shown is the one time typed for the recipe |
| Weekly planner (date & meal time) | Built as the base of V1. Later: what was eaten, for whom, & nutrition |
| Filter by dietary type | The brief's diet list. Later the start of V15 |
| Search | Title & ingredients, so it already searches by food: a first step toward V5 |
| Profile | The user's own details only. People profiles come later |

**Nice-to-haves that match the vision:**
- **Filter by cooking time:** the start of V7 (effort). It uses the recipe's one cooking time.
- **Star ratings:** the start of V12 & V13. Not built in the class project (see Future Goals).

## 6. What the database must allow now (the decisions)

Each decision below first shows the original plan, then what the final 10-table database & the site do now (marked Revised). Everything not built is listed in section 7, Future Goals.

### A. Ingredients come from a shared food list

**Original plan:** a shared `foods` table, & each ingredient row points to one food, with a quantity & a unit. Price, nutrition, allergens, dislikes, the pantry, & "what can I make" all need the food list (section 3), & adding it later would mean merging typed names like "onion", "Onion", & "onions" by hand. A missing food can be added from the recipe form.
- Typed ingredient names were considered & rejected, because the recipe's diets could not be worked out from them & the names would need merging later.

**Revised:** the `foods` table & the ingredient rows are built as planned. Each row in `ingredients` points to one food & one unit, & has a quantity (above 0, up to 3 decimals) & an optional state like chopped. A missing food can **not** be added from the recipe form: only admins add foods, so every food gets its diets. The recipe form shows a Foods menu to pick from.

### B. Instructions are rows with hands-on & waiting minutes

**Original plan:** one row per instruction, each with its minutes & a choice of hands-on or waiting. The brief's "cooking time" becomes the sum, & a later cooking guide & the effort of a recipe need the rows.
- One text box for all instructions was considered & rejected, because it cannot hold minutes per step.

**Revised:** `instructions` has one row per step, with a step number (`sort_order`) & its text. There are no minutes per step & no hands-on or waiting choice. The recipe has one cooking time in minutes (`recipes.minutes`), typed by its author.

### C. Every recipe is public in the class project

**Original plan:** the brief says "browse all recipes (view recipes from all users)", so every recipe is public. A status column for drafts & private recipes is drawn in the ERD as a later feature, so adding it later changes no built table. A recipe's author or an admin can delete it.
- Hiding private recipes in the class project was considered & rejected, because it could read as missing the brief's "all recipes" point.
- Leaving the status column out of the ERD was considered & rejected, because drawing it now means a later feature needs no new approval.

**Revised:** every recipe is public, as planned. The database has no status column, so there are no drafts or private recipes. A recipe's author or an admin can delete it. When an author's account is deleted, the recipe stays with no author.

### D. Login accounts & people are separate tables

**Original plan:** a login (`accounts`) is not the same as a person who eats (`people`). The brief's "user" is an account & its person together, & the role sits on the person. This is built now, so that family members & guests, who have no login, can be added later as new people with no change to a built table. Several people sharing one login is a later feature.
- One `users` table with the role on it was considered & rejected, because family members & guests could not be told apart without a new column.

**Revised:** one `users` table holds the person & the login: first name, last name, email, password hash, a role (`user` or `admin`), & a status (`active` or `blocked`). There is no `accounts` or `people` table.

### E. Diets now, & every other kind of need later

**Original plan:** the brief's dietary type is a `diets` table with a link table to foods, so a recipe is listed under a diet when all its foods fit it. Other needs come later as content labels (Nuts, Dairy) & food rules (Kosher, low salt), which sit beside the diets & change no built table.
- A single general `need` table for diets, allergies, conditions, & dislikes was considered & rejected, because it grew into a system of its own, beyond the brief's dietary filter.
- A dietary type ticked on the recipe by its author was considered & rejected, because nothing checks the tick.

**Revised:** `diets` & the link table `foods_diets` are built as planned: a recipe fits a diet when none of its foods is excluded by that diet. There are no content labels & no food rules.

### F. Pots & tools come later

**Decision:** an equipment table with a link to techniques is drawn in the ERD but not built now. Nothing in the brief uses it, & adding it later only adds tables.
- Building the equipment table in the class project was considered & rejected, because no brief feature needs it.

**Revised:** not built & not drawn. The final ERD has no equipment table. See Future Goals.

### G. The planner as a food diary comes later

**Decision:** a status on each dish (cooked, eaten, skipped, or thrown away) is drawn in the ERD but not built now. The planner already holds the date, the meal time, & the servings of each recipe, so the diary only adds a status list & a column.
- Building the diary in the class project was considered & rejected, because no brief feature needs it.

**Revised:** not built & not drawn. A planned meal holds its date, meal time (Breakfast, Lunch, or Dinner), & its recipes with their servings (`meals` & `meals_recipes`). There is no status on a dish. See Future Goals.

**Outcome:** the current tables are in the ERD (`../3_database/erd.pdf`) & the UML (`../3_database/uml.md`).

## 7. Future Goals

Everything from the original plan that the final database & site do not build:

1. **Minutes for each instruction step,** with a hands-on or waiting choice, & a cooking guide built on them (B).
2. **Private recipes & drafts,** with a status column on recipes (C).
3. **People who have no login** (family members & guests), several people on one login, & profiles apart from accounts (D).
4. **Other kinds of need:** content labels (Nuts, Dairy), food rules (Kosher, low salt), allergies, conditions, & dislikes, beside the diets (E).
5. **Pots & tools:** an equipment table linked to techniques (F).
6. **The planner as a food diary:** a status on each dish (cooked, eaten, skipped, or thrown away) (G).
7. **Adding a missing food from the recipe form** by a user, once a way to give it diets exists (A).
8. **Price, nutrition, allergens, the pantry, & "what can I make"** (the pattern in section 3).
9. **Star ratings** on recipes (section 5).
