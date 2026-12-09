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
   - **USDA FoodData Central:** free, public domain (CC0), strong on basic foods' nutrition, & a free key with 1,000 requests an hour. Third-party sources state this ([AIFitnessAPI](https://aifitnessapi.com/compare/usda-fooddata-central-vs-open-food-facts), [Food Info](https://food-info.org/data-sources)). USDA's own license page wasn't read yet.
   - Not researched yet: Austrian food prices. I don't know of an open price source, so prices may have to be entered by hand.
3. **Health data is protected by law.** Under the GDPR, "data concerning health" is a special category & may only be processed with the person's explicit consent for a stated purpose ([GDPR Art. 9](https://gdpr-info.eu/art-9-gdpr/)). Guest profiles hold other people's health data. A public version later needs consent & care built in. **The class project uses invented data only.**
4. **Scope:** the vision is many months of work. The class project has 3 sprints, 3 people, & a fixed brief that the trainer checks against.

## 5. What the class project builds

The brief stays the scope. The vision decides **how** the brief's parts are designed, & which 2 nice-to-haves are chosen.

| Brief feature | How the vision shapes it |
|---|---|
| Recipe details: ingredients, instructions, cooking time, dietary type | Ingredients from a shared food list (decision A). Steps as rows with hands-on & waiting minutes (decision B). The cooking time shown is the sum |
| Weekly planner (date & meal time) | Built as the base of V1. Later: what was eaten, for whom, & nutrition |
| Filter by dietary type | The brief's diet list. Later the start of V15 |
| Search | Title & ingredients, so it already searches by food: a first step toward V5 |
| Profile | The user's own details only. People profiles come later |

**Nice-to-haves that match the vision:**
- **Star ratings:** the start of V12 & V13.
- **Filter by cooking time:** the start of V7 (effort), & it can use hands-on time.

## 6. What the database must allow now (the decisions)

Each decision is a choice for the class ERD.

### A. Ingredients from a shared food list

- **Options:**
  - **Typed names**: a simpler form.
  - **A shared `food` table**: each ingredient row points to a food.
- **For the food table:** price, nutrition, allergens, dislikes, the pantry, & "what can I make" all need it (section 3). Adding it later means merging typed names like "onion", "Onion", & "onions" by hand.
- **Against:** the recipe form needs "pick a food, or add a new one". That is the heaviest part of the form, & one more table to explain.
- **Recommendation: the food table now.**

### B. Steps as rows with hands-on & waiting minutes

- **Options:** one text box, or step rows each with `active_minutes` & `waiting_minutes`.
- **For rows:** the walkthrough (V11) & effort (V7) need them, & the brief's "cooking time" becomes the sum.
- **Against:** a repeating form & 2 numbers per step.
- **Recommendation: rows now.**

### C. Private or public recipes

- **Options:** a `visibility` column now (default public), or later.
- **The brief's catch:** it says "browse all recipes (view recipes from all users)". Hidden private recipes could read as not meeting that. This is the institute's main concern.
- **Recommendation:** the column now, always public in the class version, & the private choice in the future version. Or leave the column out entirely. Adding one column later is a small change.

### D. Login accounts & people profiles

- **The vision:** a login (`user`) isn't the same as a person who eats. A family account has several people, & guests have no login.
- **Later:** a `household` (the shared account), a `person` (each eater, with or without a login), & planned meals linked to the people they are for.
- **Now:** the brief's `user` table only. Adding these later only adds tables & links, & changes no existing column.
- **Recommendation: nothing now.**

### E. Diets now, & every kind of need later

- **Now:** the brief's dietary type, as a `diet` table with a link table.
- **Later:**
  - A general `need` (diet, allergy, condition, dislike, or the user's own) with its rules. For example: "avoid food X", "limit nutrient Y", or "prefer high protein".
  - Linked to people, & checked against foods.
  - Tandoor's property types are the research model for this.
- **Recommendation:** keep the brief's `diet` now, & name it as the brief does. The later need model sits beside it, & a diet becomes one kind of need then.

### F. Pots & tools

- **Options:** an `equipment` table with a recipe link (V8), now or later.
- **Recommendation: later.** Nothing in the brief uses it, & adding it later is only new tables.

### G. The planner as a food diary

- **Later:** an "eaten" mark, the servings eaten, & for whom (V2 & V16). The planned meal already has date, meal time, & servings, so these are extra columns & a link table.
- **Recommendation: nothing now.**

**Outcome:** these decisions were settled in the ERD drafts that followed. The current tables are in the ERD (`../5_database/erd.md`).
