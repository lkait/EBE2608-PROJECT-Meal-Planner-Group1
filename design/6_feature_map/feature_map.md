# Feature map

Sections 2–4 & every drawing come from the same model as the ERD, so the map & the ERD can't disagree.

## 0. How to read it

| Part | What it answers | Where |
|---|---|---|
| **The CRUD matrix** | For every field of the 14 Must tables: which process creates (C), reads (R), updates (U), or deletes (D) it, & the verdict | `images/crud_matrix.png`, & section 3 as a table |
| **The stage plan** | Each stage's processes, & every table & field each one brings in | Section 2 |
| **A feature map per process** | The process step by step, in lanes (User · Page · PHP · Session · Files · Database), each check as a diamond, each database step with its fields | `feature_map.drawio` (23 tabs), `images/feature_map_p1.png` … `p22.png` |
| **Each process as a table** | Every step, & every field with its reason | Section 4 |
| **Where each value comes from** | In every database box, a tag beside each field whose source isn't plain typing: auto, session, seed list, list: a table, copy of a field, upload, date picker, hashed, system, this recipe, this meal, this dish, this account. Each user step has an example | The drawings |
| **The data dictionary** | Every column's MySQL type (each foreign key with its delete rule), an example, & its full source, & every list table with its rows | `../5_database/data_dictionary.md` |
| **One worked example** | The rows one recipe leaves in every Must table, from the form into a meal of 2 dishes | Tab "Example: one recipe", `images/feature_map_example.png` |

**The verdicts:**
- **Needed now:** a Must process writes it & another reads it for a purpose.
- **Written, never read:** a Must process writes it, but nothing shows or uses it. Drop it, give it a reader, or move it to a later group. A read that only fills the field's own edit form doesn't count.
- **Later:** only a Should or Could process uses it. Ignored until that stage, & already in the ERD, so no new approval.
- **Missing:** a process needs it, but the ERD lacks it. **None found.**

Should & Could processes are listed with their fields only. Their drawings are made when their stage starts.

![CRUD matrix](images/crud_matrix.png)

## 1. What the map found

**Counts (of the 81 fields in the 14 Must tables):** 53 needed now · 8 written, never read · 18 later (columns of a later group inside a Must table) · 2 later only (Must columns only a Should process uses) · 0 missing. The other 24 tables are Should or Could, & every one is used by a later process. Every column of the ERD is named by at least one process: none is unnamed.

**Processes:** P0–P22 are Must (23), & P1–P22 are drawn (22 drawings & the example). 21 Should processes (S1–S21) & 16 Could processes (C1–C16) list their fields only.

**Written, never read in Must (8):** `dishes.sort_order` & `dish_recipes.sort_order` (Must writes 1, so a dish or recipe added later goes after it, S18) · `accounts.created_at`, `recipes.updated_at`, & `meals.created_at` (written, but no story reads them) · `people.id` (only Should tables point to it: `profiles`, `diners`) · `units.dimension` & `units.base_amount` (only nutrition reads them, & nutrition is Should). `recipes.created_at` is read only for "newest first", which no story says yet.

**Later only (2):** `meals.title` & `dishes.title`, shown & set only by S18. The columns stay in Must, so nothing is rebuilt.

**Nothing needs a new table.** Every Must field depends only on its own table's key. The one copy (`dish_recipes.recipe_title`) is the named exception: the plan keeps a removed recipe's title.

## 2. The stage plan

### Must (23 processes)

| Process | Stories | Tables & fields it uses |
|---|---|---|
| P0 Set up the database | setup (SQL) | `roles`: id, name · `meal_times`: id, name, sort_order · `units`: id, name, symbol, dimension, base_amount · `diets`: id, name · `foods`: id, name, created_at · `food_diets`: food_id, diet_id · `accounts`: id, email, password_hash, status, created_at · `people`: id, account_id, role_id, first_name, last_name |
| P1 Sign up | US1 | `accounts`: email, id, password_hash, status, created_at · `roles`: id, name · `people`: id, account_id, role_id, first_name, last_name |
| P2 Log in | US2 | `accounts`: email, password_hash, status, id |
| P3 Log out | US3 | no fields |
| P4 Open any page (access check) | US3, US20, US26 | `accounts`: id, status · `people`: account_id, role_id · `roles`: id, name |
| P5 Find a recipe (browse, search, filter) | US4, US6, US7 | `diets`: id, name · `recipes`: id, title, image, created_at, account_id · `ingredients`: recipe_id, food_id · `food_diets`: food_id, diet_id · `instructions`: recipe_id, minutes, hands_on · `accounts`: id · `people`: account_id, role_id, first_name, last_name · `roles`: id, name |
| P6 See a recipe | US5, US14 | `recipes`: title, description, servings, image, account_id · `accounts`: id · `people`: account_id, role_id, first_name, last_name · `roles`: id, name · `ingredients`: recipe_id, sort_order, quantity, unit_id, food_id · `foods`: name · `units`: id, symbol · `instructions`: recipe_id, sort_order, instruction, minutes, hands_on · `food_diets`: food_id, diet_id · `diets`: id, name |
| P7 Add a recipe | US8–US10, US22 | `units`: id, name, symbol · `foods`: id, name · `recipes`: id, account_id, title, description, servings, image, created_at, updated_at · `ingredients`: id, recipe_id, food_id, quantity, unit_id, sort_order · `instructions`: id, recipe_id, sort_order, instruction, minutes, hands_on |
| P8 Edit a recipe | US11, US21 | `recipes`: account_id, title, description, servings, image, updated_at · `ingredients`: id, recipe_id, food_id, quantity, unit_id, sort_order · `instructions`: id, recipe_id, sort_order, instruction, minutes, hands_on · `people`: account_id, role_id · `roles`: id, name · `dish_recipes`: recipe_id, recipe_title |
| P9 Delete a recipe | US12, US21 | `recipes`: account_id, id · `people`: account_id, role_id · `roles`: id, name · `ingredients`: recipe_id · `instructions`: recipe_id · `dish_recipes`: recipe_id |
| P10 Add a missing food | US13 | `foods`: name, id, created_at |
| P11 Plan a meal | US15 | `meal_times`: id, name, sort_order · `recipes`: title, servings · `meals`: id, account_id, meal_date, meal_time_id, created_at · `dishes`: id, meal_id, sort_order · `dish_recipes`: id, dish_id, recipe_id, recipe_title, servings, sort_order |
| P12 See my week | US16 | `accounts`: id · `meals`: id, account_id, meal_date, meal_time_id · `meal_times`: id, name, sort_order · `dishes`: id, meal_id · `dish_recipes`: dish_id, recipe_id, recipe_title, servings · `recipes`: title |
| P13 Change a planned meal | US17 | `meals`: account_id, meal_date, meal_time_id · `dishes`: id, meal_id · `dish_recipes`: id, dish_id, recipe_id, recipe_title, servings · `meal_times`: id, name · `recipes`: id, title |
| P14 Remove a meal from my planner | US18 | `meals`: id, account_id · `dishes`: id · `dish_recipes`: id |
| P15 Update my profile | US19 | `accounts`: id, email · `people`: account_id, role_id, first_name, last_name · `roles`: id, name |
| P16 Admin: see every user | US23 | `accounts`: id, email, status · `people`: account_id, first_name, last_name, role_id · `roles`: id, name |
| P17 Admin: create a user | US24 | `roles`: id, name · `accounts`: email, id, password_hash, status, created_at · `people`: id, account_id, role_id, first_name, last_name |
| P18 Admin: edit a user | US25 | `accounts`: id, email, status · `people`: account_id, first_name, last_name, role_id · `roles`: id, name |
| P19 Admin: block or unblock | US26 | `accounts`: id, status |
| P20 Admin: see every meal plan | US27 | `meals`: id, account_id, meal_date, meal_time_id · `meal_times`: id, name, sort_order · `dishes`: id, meal_id · `dish_recipes`: dish_id, recipe_id, recipe_title, servings · `recipes`: title · `accounts`: id · `people`: account_id, first_name, last_name, role_id · `roles`: id, name |
| P21 Admin: set a food's diets | US28 | `foods`: id, name, created_at · `food_diets`: food_id, diet_id · `diets`: id, name |
| P22 Admin Panel | US29 | `foods`: id · `food_diets`: food_id |

### Should (21 processes)

| Process | Stories | Tables & fields it uses |
|---|---|---|
| S1 Change my password | US30 | `accounts`: password_hash |
| S2 Rate a recipe | US31 | `ratings`: id, account_id, recipe_id, stars, created_at |
| S3 Filter by cooking time or calories | US32 | `instructions`: minutes, hands_on · `food_nutrients`: food_id, nutrient_id, amount_per_100g |
| S4 See nutrition per serving & per day | US33, US34 | `nutrients`: id, name, symbol, sort_order · `food_nutrients`: food_id, nutrient_id, amount_per_100g · `foods`: grams_per_piece · `units`: dimension, base_amount · `techniques`: reference_grams · `ingredients`: food_id, quantity, unit_id · `dish_recipes`: servings |
| S5 Search by ingredient | US35 | `ingredients`: food_id · `foods`: name, normalized_name · `synonyms`: food_id, name, normalized_name |
| S15 The planner opens after login | US36 | no fields |
| S6 Check new foods | US37 | `foods`: added_by_id, checked_at, name, grams_per_piece, checked_by_id, source_id, source_food_code · `sources`: id, name, url, license, checked_on · `food_nutrients`: food_id, nutrient_id, amount_per_100g · `labels`: source_id |
| S16 Content labels on foods | US37, US38, US43 | `labels`: id, name · `food_labels`: food_id, label_id |
| S17 A food inside a wider food (after grading) | US38 AC5 | `foods`: parent_id |
| S7 Correct, merge, & delete foods | US38 | `foods`: name, normalized_name, grams_per_piece, merged_into_id, parent_id, id · `ingredients`: food_id · `synonyms`: id, food_id, name, normalized_name · `pantry_items`: food_id · `rule_clauses`: food_id |
| S8 Instruction details | US39 | `instructions`: technique_id, difficulty · `techniques`: id, name, hands_on, default_difficulty, default_minutes, reference_grams · `ingredient_instructions`: instruction_id, ingredient_id |
| S9 Post a recipe without my name | US46 | `recipes`: show_author |
| S10 Plan for family & guests | US40 | `people`: id, account_id, role_id, first_name, last_name · `roles`: name |
| S11 Hold public rules for a person | US41 | `rules`: id, name, rule_status_id · `rule_statuses`: id, name · `profiles`: person_id, rule_id · `labels`: id, name · `parent_labels`: label_id, parent_id |
| S12 Admin: look after public rules | US42 | `rules`: id, name, reason_id, logic_id, scope_id, rule_status_id · `rule_clauses`: id, rule_id, label_id, diet_id, nutrient_id, food_id, comparison_id, quantity, unit_id · `diets`: id, name · `labels`: id, name · `nutrients`: id, name · `foods`: id, name · `units`: id, symbol · `logics`: id, name · `comparisons`: id, symbol, name · `scopes`: id, name, sort_order · `reasons`: id, name, sort_order · `rule_statuses`: id, name · `profiles`: rule_id |
| S13 Who eats each dish | US43 | `diners`: dish_id, person_id · `profiles`: person_id, rule_id · `rules`: id, scope_id, logic_id · `rule_clauses`: rule_id, label_id, diet_id, nutrient_id, food_id, comparison_id, quantity, unit_id · `food_labels`: food_id, label_id · `parent_labels`: label_id, parent_id · `food_diets`: food_id, diet_id · `food_nutrients`: food_id, nutrient_id, amount_per_100g |
| S18 Plan a meal of several dishes | US44 | `meals`: title · `dishes`: title, sort_order, id, meal_id · `dish_recipes`: sort_order, id, dish_id, recipe_id, recipe_title, servings |
| S14 An "Other" meal with a title | US45 | `meal_times`: name |
| S19 Admin: delete an account | US47 | `accounts`: password_hash, status, id · `people`: role_id, id · `meals`: id · `recipes`: account_id · `ratings`: account_id · `foods`: added_by_id, checked_by_id |
| S20 Admin: look after the diets list | US48 | `diets`: id, name · `food_diets`: diet_id · `rule_clauses`: diet_id |
| S21 Admin: look after content labels | US49 | `labels`: id, name · `parent_labels`: label_id, parent_id · `food_labels`: label_id · `rule_clauses`: label_id |

### Could (16 processes)

| Process | Stories | Tables & fields it uses |
|---|---|---|
| C1 Cooking guide with timers | US50 | `instructions`: sort_order, instruction, minutes, hands_on |
| C2 What can I make from my pantry | US51 | `pantries`: id, account_id · `pantry_items`: pantry_id, food_id, quantity, unit_id, updated_at |
| C3 The price of a meal | US52 | `prices`: id, food_id, min_price, max_price, per_quantity, unit_id, source_id, observed_on |
| C4 The tools a recipe needs | US53 | `tools`: id, name · `technique_tools`: technique_id, tool_id |
| C5 My own meal times | US54 | `meal_times`: account_id, default_time |
| C6 Private recipes & drafts with notes | US57, US21 | `recipes`: notes, status, account_id, id · `dish_recipes`: recipe_id |
| C7 Missing foods looked up from an outside database | US58 | `foods`: source_id, source_food_code |
| C8 Mark a dish & rate each dish | US62, US63 | `dishes`: dish_status_id · `dish_statuses`: id, name, sort_order · `diners`: stars |
| C9 A picture for each person | US65 | `people`: image |
| C10 "May contain" on a food's label | US66 | `containments`: id, name · `food_labels`: containment_id |
| C11 A rule's waiting hours & a profile's dates | US67 | `rules`: hours · `profiles`: starts_on, ends_on |
| C12 Could stories with no new field | US55, US56, US59, US60, US61, US64, US68, US69, US72, US73 | no fields |
| C13 Consent to keep health data | US70 | `consents`: id, account_id, policy_version, granted_at, revoked_at |
| C14 Private rules & requests | US71, US42 | `rules`: id, name, reason_id, logic_id, scope_id, account_id, rule_status_id · `rule_clauses`: id, rule_id, label_id, diet_id, nutrient_id, food_id, comparison_id, quantity, unit_id · `profiles`: rule_id |
| C15 My own version of a recipe | US75 | `recipes`: id, account_id, title, description, servings, image · `ingredients`: id, recipe_id, food_id, quantity, unit_id, sort_order · `instructions`: id, recipe_id, sort_order, instruction, minutes, hands_on · `dish_recipes`: recipe_id, recipe_title |
| C16 Admin: look after the other lists | US74 | `units`: id, name, symbol, dimension, base_amount · `meal_times`: id, name, sort_order · `techniques`: name, default_difficulty, default_minutes, id · `nutrients`: id, name, symbol, sort_order · `ingredients`: unit_id · `meals`: meal_time_id · `instructions`: technique_id · `food_nutrients`: nutrient_id |

## 3. Every field & its verdict

C creates, R reads, U updates, D deletes. Columns: the Must processes. Whole tables of a later group are listed after.

| Field | Group | P0 | P1 | P2 | P3 | P4 | P5 | P6 | P7 | P8 | P9 | P10 | P11 | P12 | P13 | P14 | P15 | P16 | P17 | P18 | P19 | P20 | P21 | P22 | Verdict | Later in | Note |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| `accounts.id` | Must | C | CR | R |  | R | R | R |  |  |  |  |  | R |  |  | R | R | C | R | R | R |  |  | Needed now | S19 |  |
| `accounts.email` | Must | C | CR | R |  |  |  |  |  |  |  |  |  |  |  |  | RU | R | CR | RU |  |  |  |  | Needed now |  |  |
| `accounts.password_hash` | Must | C | C | R |  |  |  |  |  |  |  |  |  |  |  |  |  |  | C |  |  |  |  |  | Needed now | S1, S19 |  |
| `accounts.status` | Must | C | C | R |  | R |  |  |  |  |  |  |  |  |  |  |  | R | C | R | U |  |  |  | Needed now | S19 |  |
| `accounts.created_at` | Must | C | C |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | C |  |  |  |  |  | Written, never read |  | Written, read by nothing in Must |
| `people.id` | Must | C | C |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | C |  |  |  |  |  | Written, never read | S10, S19 | Only Should tables point to it (profiles, diners) |
| `people.account_id` | Must | C | C |  |  | R | R | R |  | R | R |  |  |  |  |  | R | R | C | R |  | R |  |  | Needed now | S10 |  |
| `people.role_id` | Must | C | C |  |  | R | R | R |  | R | R |  |  |  |  |  | R | R | C | RU |  | R |  |  | Needed now | S10, S19 |  |
| `people.first_name` | Must | C | C |  |  |  | R | R |  |  |  |  |  |  |  |  | RU | R | C | RU |  | R |  |  | Needed now | S10 |  |
| `people.last_name` | Must | C | C |  |  |  | R | R |  |  |  |  |  |  |  |  | RU | R | C | RU |  | R |  |  | Needed now | S10 |  |
| `people.image` | Could |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | C9 |  |
| `recipes.id` | Must |  |  |  |  |  | R |  | C |  | D |  |  |  | R |  |  |  |  |  |  |  |  |  | Needed now | C6, C15 |  |
| `recipes.account_id` | Must |  |  |  |  |  | R | R | C | R | R |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C6, C15, S19 | The author's name comes from the account's holder person |
| `recipes.title` | Must |  |  |  |  |  | R | R | C | RU |  |  | R | R | R |  |  |  |  |  |  | R |  |  | Needed now | C15 |  |
| `recipes.description` | Must |  |  |  |  |  |  | R | C | RU |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C15 |  |
| `recipes.servings` | Must |  |  |  |  |  |  | R | C | RU |  |  | R |  |  |  |  |  |  |  |  |  |  |  | Needed now | C15 |  |
| `recipes.image` | Must |  |  |  |  |  | R | R | C | RU |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C15 |  |
| `recipes.show_author` | Should |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | S9 |  |
| `recipes.status` | Could |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | C6 |  |
| `recipes.created_at` | Must |  |  |  |  |  | R |  | C |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now |  | Read only for "newest first", which no story says yet |
| `recipes.updated_at` | Must |  |  |  |  |  |  |  | C | U |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Written, never read |  | Written, read by nothing in Must |
| `recipes.notes` | Could |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | C6 |  |
| `ingredients.id` | Must |  |  |  |  |  |  |  | C | CRD |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C15 |  |
| `ingredients.recipe_id` | Must |  |  |  |  |  | R | R | C | CR | D |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C15 |  |
| `ingredients.food_id` | Must |  |  |  |  |  | R | R | C | RU |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C15, S4, S5, S7 |  |
| `ingredients.quantity` | Must |  |  |  |  |  |  | R | C | RU |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C15, S4 |  |
| `ingredients.unit_id` | Must |  |  |  |  |  |  | R | C | RU |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C15, C16, S4 |  |
| `ingredients.sort_order` | Must |  |  |  |  |  |  | R | C | RU |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C15 |  |
| `instructions.id` | Must |  |  |  |  |  |  |  | C | CRD |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C15 |  |
| `instructions.recipe_id` | Must |  |  |  |  |  | R | R | C | CR | D |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C15 |  |
| `instructions.technique_id` | Should |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | C16, S8 |  |
| `instructions.sort_order` | Must |  |  |  |  |  |  | R | C | RU |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C1, C15 |  |
| `instructions.instruction` | Must |  |  |  |  |  |  | R | C | RU |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C1, C15 |  |
| `instructions.minutes` | Must |  |  |  |  |  | R | R | C | RU |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C1, C15, S3 |  |
| `instructions.hands_on` | Must |  |  |  |  |  | R | R | C | RU |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C1, C15, S3 | Hands-on or waiting: the recipe's times are worked out from it |
| `instructions.difficulty` | Should |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | S8 |  |
| `units.id` | Must | C |  |  |  |  |  | R | R |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C16, S12 |  |
| `units.name` | Must | C |  |  |  |  |  |  | R |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C16 |  |
| `units.symbol` | Must | C |  |  |  |  |  | R | R |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Needed now | C16, S12 |  |
| `units.dimension` | Must | C |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Written, never read | C16, S4 | Read only by nutrition (Should). |
| `units.base_amount` | Must | C |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Written, never read | C16, S4 | Read only by nutrition (Should). |
| `foods.id` | Must | C |  |  |  |  |  |  | R |  |  | C |  |  |  |  |  |  |  |  |  |  | R | R | Needed now | S7, S12 |  |
| `foods.name` | Must | C |  |  |  |  |  | R | R |  |  | CR |  |  |  |  |  |  |  |  |  |  | R |  | Needed now | S5, S6, S7, S12 |  |
| `foods.normalized_name` | Should |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | S5, S7 |  |
| `foods.grams_per_piece` | Should |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | S4, S6, S7 |  |
| `foods.source_id` | Should |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | C7, S6 |  |
| `foods.source_food_code` | Should |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | C7, S6 |  |
| `foods.added_by_id` | Should |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | S6, S19 |  |
| `foods.checked_by_id` | Should |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | S6, S19 |  |
| `foods.checked_at` | Should |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | S6 |  |
| `foods.created_at` | Must | C |  |  |  |  |  |  |  |  |  | C |  |  |  |  |  |  |  |  |  |  | R |  | Needed now |  |  |
| `foods.merged_into_id` | Should |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | S7 |  |
| `foods.parent_id` | Should |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | S7, S17 |  |
| `meal_times.id` | Must | C |  |  |  |  |  |  |  |  |  |  | R | R | R |  |  |  |  |  |  | R |  |  | Needed now | C16 |  |
| `meal_times.name` | Must | C |  |  |  |  |  |  |  |  |  |  | R | R | R |  |  |  |  |  |  | R |  |  | Needed now | C16, S14 |  |
| `meal_times.sort_order` | Must | C |  |  |  |  |  |  |  |  |  |  | R | R |  |  |  |  |  |  |  | R |  |  | Needed now | C16 |  |
| `meal_times.account_id` | Could |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | C5 |  |
| `meal_times.default_time` | Could |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | C5 |  |
| `diets.id` | Must | C |  |  |  |  | R | R |  |  |  |  |  |  |  |  |  |  |  |  |  |  | R |  | Needed now | S12, S20 |  |
| `diets.name` | Must | C |  |  |  |  | R | R |  |  |  |  |  |  |  |  |  |  |  |  |  |  | R |  | Needed now | S12, S20 |  |
| `food_diets.food_id` | Must | C |  |  |  |  | R | R |  |  |  |  |  |  |  |  |  |  |  |  |  |  | CRD | R | Needed now | S13 |  |
| `food_diets.diet_id` | Must | C |  |  |  |  | R | R |  |  |  |  |  |  |  |  |  |  |  |  |  |  | CRD |  | Needed now | S13, S20 |  |
| `meals.id` | Must |  |  |  |  |  |  |  |  |  |  |  | C | R |  | RD |  |  |  |  |  | R |  |  | Needed now | S19 |  |
| `meals.account_id` | Must |  |  |  |  |  |  |  |  |  |  |  | C | R | R | R |  |  |  |  |  | R |  |  | Needed now |  |  |
| `meals.title` | Must |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later only | S18 | Shown & set only with several dishes (US43, Should). The column stays, so nothing is rebuilt |
| `meals.meal_date` | Must |  |  |  |  |  |  |  |  |  |  |  | C | R | RU |  |  |  |  |  |  | R |  |  | Needed now |  |  |
| `meals.meal_time_id` | Must |  |  |  |  |  |  |  |  |  |  |  | C | R | RU |  |  |  |  |  |  | R |  |  | Needed now | C16 |  |
| `meals.created_at` | Must |  |  |  |  |  |  |  |  |  |  |  | C |  |  |  |  |  |  |  |  |  |  |  | Written, never read |  | Written, read by nothing in Must |
| `dishes.id` | Must |  |  |  |  |  |  |  |  |  |  |  | C | R | R | D |  |  |  |  |  | R |  |  | Needed now | S18 |  |
| `dishes.meal_id` | Must |  |  |  |  |  |  |  |  |  |  |  | C | R | R |  |  |  |  |  |  | R |  |  | Needed now | S18 |  |
| `dishes.title` | Must |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later only | S18 | Shown & set only with several dishes (US43, Should). The column stays, so nothing is rebuilt |
| `dishes.sort_order` | Must |  |  |  |  |  |  |  |  |  |  |  | C |  |  |  |  |  |  |  |  |  |  |  | Written, never read | S18 | Must writes 1 for the meal's only dish, so a dish added later (US43) goes after it |
| `dishes.dish_status_id` | Could |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | Later | C8 |  |
| `dish_recipes.id` | Must |  |  |  |  |  |  |  |  |  |  |  | C |  | R | D |  |  |  |  |  |  |  |  | Needed now | S18 |  |
| `dish_recipes.dish_id` | Must |  |  |  |  |  |  |  |  |  |  |  | C | R | R |  |  |  |  |  |  | R |  |  | Needed now | S18 |  |
| `dish_recipes.recipe_id` | Must |  |  |  |  |  |  |  |  | R | U |  | C | R | RU |  |  |  |  |  |  | R |  |  | Needed now | C6, C15, S18 |  |
| `dish_recipes.recipe_title` | Must |  |  |  |  |  |  |  |  | U |  |  | C | R | RU |  |  |  |  |  |  | R |  |  | Needed now | C15, S18 | A copy of recipes.title, the named 3NF exception: the plan survives a deleted recipe |
| `dish_recipes.servings` | Must |  |  |  |  |  |  |  |  |  |  |  | C | R | RU |  |  |  |  |  |  | R |  |  | Needed now | S4, S18 | Per recipe in a dish |
| `dish_recipes.sort_order` | Must |  |  |  |  |  |  |  |  |  |  |  | C |  |  |  |  |  |  |  |  |  |  |  | Written, never read | S18 | Must writes 1 for the dish's only recipe, so a recipe added later (US43) goes after it |
| `roles.id` | Must | C | R |  |  | R | R | R |  | R | R |  |  |  |  |  | R | R | R | R |  | R |  |  | Needed now |  |  |
| `roles.name` | Must | C | R |  |  | R | R | R |  | R | R |  |  |  |  |  | R | R | R | R |  | R |  |  | Needed now | S10 |  |

**Whole tables of a later group:**

| Table | Group | Verdict | Used by |
|---|---|---|---|
| `ingredient_instructions` | Should | Later | S8 |
| `techniques` | Should | Later | C16, S4, S8 |
| `nutrients` | Should | Later | C16, S4, S12 |
| `food_nutrients` | Should | Later | C16, S3, S4, S6, S13 |
| `labels` | Should | Later | S6, S11, S12, S16, S21 |
| `parent_labels` | Should | Later | S11, S13, S21 |
| `food_labels` | Should | Later | C10, S13, S16, S21 |
| `rules` | Should | Later | C11, C14, S11, S12, S13 |
| `rule_clauses` | Should | Later | C14, S7, S12, S13, S20, S21 |
| `logics` | Should | Later | S12 |
| `comparisons` | Should | Later | S12 |
| `scopes` | Should | Later | S12 |
| `containments` | Could | Later | C10 |
| `reasons` | Should | Later | S12 |
| `rule_statuses` | Should | Later | S11, S12 |
| `profiles` | Should | Later | C11, C14, S11, S12, S13 |
| `diners` | Should | Later | C8, S13 |
| `sources` | Should | Later | S6 |
| `ratings` | Should | Later | S2, S19 |
| `synonyms` | Should | Later | S5, S7 |
| `tools` | Could | Later | C4 |
| `technique_tools` | Could | Later | C4 |
| `prices` | Could | Later | C3 |
| `pantries` | Could | Later | C2 |
| `pantry_items` | Could | Later | C2, S7 |
| `consents` | Could | Later | C13 |
| `dish_statuses` | Could | Later | C8 |

**Verdict counts (fields of the Must tables):** Later: 18 · Later only: 2 · Needed now: 53 · Written, never read: 8

**Later tables:** 27, of which unused: 0

**Fields a process names that the ERD lacks (missing):** none

**Columns of the ERD that no process names:** none

## 4. Every Must process, step by step

### P1 Sign up (US1)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Opens Sign Up & types first name, last name, email, password, & confirmation |  |
| 2 | Page | Checks required fields & lengths, then sends the form (POST) |  |
| 3 | PHP | Every field right? No: Message under each wrong field, values kept |  |
| 4 | Database | Looks for the email | `accounts.email` R: one account per email |
| 5 | PHP | Email free? No: "An account with this email already exists." |  |
| 6 | PHP | Hashes the password with password_hash() |  |
| 7 | Database | Reads the role User | `roles.id` R: the new person's role<br>`roles.name` R: finds the role called User |
| 8 | Database | Saves the new account | `accounts.id` C: set by the database, every link to the account uses it<br>`accounts.email` C: the login name, unique<br>`accounts.password_hash` C: checks the password at login, never the typed password<br>`accounts.status` C: set to active: lets an admin block the account<br>`accounts.created_at` C: when the account was made |
| 9 | Database | Saves the account's holder person | `people.id` C: set by the database<br>`people.account_id` C: the new account<br>`people.role_id` C: set to User: decides who opens admin pages<br>`people.first_name` C: the author's name on recipes, & the admin's user list<br>`people.last_name` C: the author's name on recipes, & the admin's user list |
| 10 | Database | Both saved? No: Nothing is kept (one transaction), message, values kept |  |
| 11 | Session | Stores the new account's id | `accounts.id` R: who is logged in |
| 12 | Page | Opens the recipe list |  |

### P2 Log in (US2)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Types email & password on Log In |  |
| 2 | Page | Sends the form (POST) |  |
| 3 | Database | Reads the account with that email | `accounts.email` R: finds the account<br>`accounts.password_hash` R: password_verify() compares the typed password<br>`accounts.status` R: a blocked account can't log in<br>`accounts.id` R: goes into the session |
| 4 | PHP | Email found & password right? No: "Incorrect email or password." (never says which) |  |
| 5 | PHP | Account active? No: "This account is blocked." |  |
| 6 | Session | Stores the account's id |  |
| 7 | Page | Opens the recipe list |  |

### P3 Log out (US3)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Clicks Log Out |  |
| 2 | Session | Empties & ends the session |  |
| 3 | Page | Opens Log In |  |

### P4 Open any page (access check) (US3, US20, US26)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Opens a page that needs a login |  |
| 2 | Session | Reads the account's id |  |
| 3 | PHP | Logged in? No: Sends a visitor to Log In |  |
| 4 | Database | Reads the account & its holder's role | `accounts.id` R: finds the logged-in account from the session's id<br>`accounts.status` R: an account blocked since login is logged out on the next page<br>`people.account_id` R: finds the account's person<br>`people.role_id` R: the holder is the person with the role User or Admin<br>`roles.id` R: joins the person to the role<br>`roles.name` R: User or Admin, read fresh on every page, so a changed role works at once |
| 5 | PHP | Account active? No: Ends the session, sends to Log In |  |
| 6 | PHP | Admin page: is an admin? No: Sends a user to the recipe list |  |
| 7 | Page | Shows the page, with the admin links for admins |  |

### P5 Find a recipe (browse, search, filter) (US4, US6, US7)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Opens Recipes, may type a word (curry) & tick 1 or more diets (Vegan, Gluten-free) |  |
| 2 | Page | Sends the word & the ticked diets in the address (GET) |  |
| 3 | Database | Reads the diets for the filter | `diets.id` R: the filter's value<br>`diets.name` R: the filter's choices |
| 4 | Database | Reads the recipes that match: every ingredient's food is set to every ticked diet | `recipes.id` R: the card's link to the recipe<br>`recipes.title` R: the card's title, & what the search looks in<br>`recipes.image` R: the card's picture (the default picture when empty)<br>`recipes.created_at` R: newest recipes first<br>`ingredients.recipe_id` R: the filter: every ingredient of the recipe<br>`ingredients.food_id` R: the filter: each ingredient's food<br>`food_diets.food_id` R: the filter: the diets of each food<br>`food_diets.diet_id` R: the filter: every food must be set to every ticked diet, & a food with no diets hides its recipes<br>`diets.name` R: the card's diets: those that every ingredient's food fits<br>`instructions.recipe_id` R: the card's times<br>`instructions.minutes` R: the card's total time, the brief's cooking time<br>`instructions.hands_on` R: the card's hands-on time<br>`recipes.account_id` R: the author's account<br>`accounts.id` R: joins the account to its person<br>`people.account_id` R: finds the account's person<br>`people.role_id` R: the author is the account's person with the role User or Admin<br>`roles.id` R: joins the person to the role<br>`roles.name` R: User or Admin picks the holder, not a Family person or a Guest<br>`people.first_name` R: the author on the page<br>`people.last_name` R: the author on the page |
| 5 | PHP | Any recipe found? No: "No recipe matches." & a link to every recipe |  |
| 6 | Page | Shows the recipe cards, the word & the filter kept |  |

### P6 See a recipe (US5, US14)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Clicks a recipe card |  |
| 2 | Page | Sends the recipe's id in the address (GET) |  |
| 3 | Database | Reads the recipe & its author | `recipes.title` R: the page title<br>`recipes.description` R: what the dish is<br>`recipes.servings` R: how many people the amounts feed<br>`recipes.image` R: the picture<br>`recipes.account_id` R: the author's account<br>`accounts.id` R: joins the account to its person<br>`people.account_id` R: finds the account's person<br>`people.role_id` R: the author is the account's person with the role User or Admin<br>`roles.id` R: joins the person to the role<br>`roles.name` R: User or Admin picks the holder, not a Family person or a Guest<br>`people.first_name` R: the author on the page<br>`people.last_name` R: the author on the page |
| 4 | Database | Reads the ingredients in order | `ingredients.recipe_id` R: this recipe's rows<br>`ingredients.sort_order` R: the rows in order<br>`foods.name` R: the ingredient's name, from its food<br>`ingredients.quantity` R: the amount<br>`ingredients.unit_id` R: joins the unit<br>`units.id` R: joins the ingredient to its unit<br>`units.symbol` R: the unit shown, like g |
| 5 | Database | Reads the instructions in order | `instructions.recipe_id` R: this recipe's steps<br>`instructions.sort_order` R: the steps in order<br>`instructions.instruction` R: the step's text<br>`instructions.minutes` R: the step's minutes<br>`instructions.hands_on` R: hands-on (prep, active cooking) or waiting (baking) |
| 6 | PHP | Works out the hands-on, waiting, & total time |  |
| 7 | Database | Reads the diets from the foods | `ingredients.food_id` R: each ingredient's food<br>`food_diets.food_id` R: the diets each food fits<br>`food_diets.diet_id` R: a diet shows when every food is set to it<br>`diets.id` R: joins the diet<br>`diets.name` R: brief: dietary type, worked out from the foods |
| 8 | PHP | Recipe exists? No: "This recipe doesn't exist." |  |
| 9 | Page | Shows the recipe, with Edit & Delete for its owner & admins |  |

### P7 Add a recipe (US8–US10, US22)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Clicks New Recipe |  |
| 2 | Database | Reads the units & the foods for the lists | `units.id` R: the unit choice's value<br>`units.name` R: the unit choice's label<br>`units.symbol` R: the unit choice's short label<br>`foods.id` R: the food choice's value<br>`foods.name` R: the food choice's label |
| 3 | User | Types title, description, servings (2), ingredient rows (a food, 500, g, potatoes), & instruction rows (text, minutes, hands-on or waiting), & chooses an image |  |
| 4 | Page | Checks required fields & lengths, then sends the form (POST) |  |
| 5 | PHP | Every field right? No: Message under each wrong field, values kept |  |
| 6 | PHP | Image JPG, PNG, or WebP & small enough? No: Message under the image field, values kept |  |
| 7 | Files | Saves the image under a new name |  |
| 8 | Database | Saves the recipe | `recipes.id` C: set by the database<br>`recipes.account_id` C: the owner, from the session: only the owner & admins edit it<br>`recipes.title` C: the name<br>`recipes.description` C: a short text about the dish<br>`recipes.servings` C: the default servings when planned<br>`recipes.image` C: the saved file's name<br>`recipes.created_at` C: newest first in the list<br>`recipes.updated_at` C: when the recipe last changed |
| 9 | Database | Saves the ingredient rows | `ingredients.id` C: set by the database<br>`ingredients.recipe_id` C: the new recipe<br>`ingredients.food_id` C: the food picked from the list<br>`ingredients.quantity` C: the amount<br>`ingredients.unit_id` C: the unit picked from the list<br>`ingredients.sort_order` C: the row's place |
| 10 | Database | Saves the instruction rows | `instructions.id` C: set by the database<br>`instructions.recipe_id` C: the new recipe<br>`instructions.sort_order` C: the step's place<br>`instructions.instruction` C: the step's text<br>`instructions.minutes` C: the step's minutes<br>`instructions.hands_on` C: hands-on or waiting |
| 11 | Database | All saved? No: Nothing is kept (one transaction) & the image file is removed, message, values kept |  |
| 12 | Page | Opens the new recipe's page |  |

### P8 Edit a recipe (US11, US21)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Clicks Edit on a recipe |  |
| 2 | Database | Reads the recipe, its rows, & the editor's role | `recipes.account_id` R: only the owner or an admin may edit<br>`recipes.title` R: fills the form<br>`recipes.description` R: fills the form<br>`recipes.servings` R: fills the form<br>`recipes.image` R: fills the form<br>`ingredients.id` R: which row each change updates or removes<br>`instructions.id` R: which row each change updates or removes<br>`ingredients.recipe_id` R: fills the form<br>`ingredients.food_id` R: fills the form<br>`ingredients.quantity` R: fills the form<br>`ingredients.unit_id` R: fills the form<br>`ingredients.sort_order` R: fills the form<br>`instructions.recipe_id` R: fills the form<br>`instructions.sort_order` R: fills the form<br>`instructions.instruction` R: fills the form<br>`instructions.minutes` R: fills the form<br>`instructions.hands_on` R: fills the form<br>`people.account_id` R: finds the account's person<br>`people.role_id` R: the holder is the person with the role User or Admin<br>`roles.id` R: joins the person to the role<br>`roles.name` R: User or Admin, read fresh on every page, so a changed role works at once |
| 3 | PHP | Owner or admin? No: Refused, nothing changes |  |
| 4 | User | Changes the values, rows, or image & saves |  |
| 5 | PHP | Every field right? No: Message under each wrong field, values kept |  |
| 6 | Files | Saves a new image, if one was chosen, & removes the old file |  |
| 7 | Database | Updates the recipe | `recipes.title` U: the new name<br>`recipes.description` U: the new text<br>`recipes.servings` U: the new servings<br>`recipes.image` U: the new file's name<br>`recipes.updated_at` U: when the recipe last changed |
| 8 | Database | Changes, adds, & removes ingredient rows | `ingredients.food_id` U: the changed row<br>`ingredients.quantity` U: the changed row<br>`ingredients.unit_id` U: the changed row<br>`ingredients.sort_order` U: the changed row<br>`ingredients.id` C: an added row<br>`ingredients.recipe_id` C: an added row<br>`ingredients.id` D: a removed row |
| 9 | Database | Changes, adds, & removes instruction rows | `instructions.sort_order` U: the changed step<br>`instructions.instruction` U: the changed step<br>`instructions.minutes` U: the changed step<br>`instructions.hands_on` U: the changed step<br>`instructions.id` C: an added step<br>`instructions.recipe_id` C: an added step<br>`instructions.id` D: a removed step |
| 10 | Database | Refreshes the title in the dishes that use the recipe | `dish_recipes.recipe_id` R: finds the dishes of this recipe<br>`dish_recipes.recipe_title` U: the copy keeps the newest title for when the recipe is removed |
| 11 | Page | Shows the recipe |  |

### P9 Delete a recipe (US12, US21)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Clicks Delete on a recipe |  |
| 2 | User | Sure? (popup) No: Nothing changes |  |
| 3 | Database | Reads the recipe's owner & the deleter's role | `recipes.account_id` R: only the owner or an admin may delete<br>`people.account_id` R: finds the account's person<br>`people.role_id` R: the holder is the person with the role User or Admin<br>`roles.id` R: joins the person to the role<br>`roles.name` R: User or Admin, read fresh on every page, so a changed role works at once |
| 4 | PHP | Owner or admin? No: Refused, nothing changes |  |
| 5 | Database | Deletes the recipe: its rows go too, & dishes keep their title | `recipes.id` D: the recipe is gone<br>`ingredients.recipe_id` D: the ingredient rows go with the recipe (ON DELETE CASCADE)<br>`instructions.recipe_id` D: the instruction rows go with the recipe (ON DELETE CASCADE)<br>`dish_recipes.recipe_id` U: emptied by the database (ON DELETE SET NULL), so the plan stays |
| 6 | Files | Deletes the image file |  |
| 7 | Page | Shows the recipe list with "Recipe deleted." |  |

### P10 Add a missing food (US13)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Can't find a food in the list of the recipe form, clicks Add A Food, & types its name (Quinoa) |  |
| 2 | Page | Checks the name's length, then sends it (POST) |  |
| 3 | PHP | Name right? No: Message under the field |  |
| 4 | Database | Looks for the name | `foods.name` R: one row per food |
| 5 | PHP | Food new? No: "This food is already in the list." |  |
| 6 | Database | Saves the food, with no diets | `foods.id` C: set by the database<br>`foods.name` C: the typed name<br>`foods.created_at` C: an admin finds the newest foods first |
| 7 | Page | Returns to the recipe form with the food picked, & a note that its recipes stay out of every diet filter until an admin sets its diets |  |

### P11 Plan a meal (US15)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Clicks Add To Planner on a recipe |  |
| 2 | Database | Reads the meal times & the recipe | `meal_times.id` R: the choice's value<br>`meal_times.name` R: the choice's label<br>`meal_times.sort_order` R: the choices in the day's order<br>`recipes.title` R: the title to copy<br>`recipes.servings` R: fills in the servings |
| 3 | User | Picks a date (07.12.2026) & a meal time (Dinner) from the list, & types servings (2) |  |
| 4 | PHP | Date, meal time, & servings right? No: Message under each wrong field |  |
| 5 | Database | Saves the meal, always a new one (a slot can hold several meals) | `meals.id` C: set by the database<br>`meals.account_id` C: whose plan, from the session<br>`meals.meal_date` C: the day<br>`meals.meal_time_id` C: the slot: breakfast, lunch, or dinner<br>`meals.created_at` C: when it was planned |
| 6 | Database | Saves the meal's 1 dish | `dishes.id` C: set by the database<br>`dishes.meal_id` C: the meal<br>`dishes.sort_order` C: 1, the meal's only dish, so a later dish (Should) goes after it |
| 7 | Database | Saves the recipe in the dish | `dish_recipes.id` C: set by the database<br>`dish_recipes.dish_id` C: the dish<br>`dish_recipes.recipe_id` C: what is cooked<br>`dish_recipes.recipe_title` C: a copy, shown if the recipe is removed<br>`dish_recipes.servings` C: how many people this recipe is for<br>`dish_recipes.sort_order` C: 1, the dish's only recipe, so a later recipe (Should) goes after it |
| 8 | Database | All saved? No: Nothing is kept (one transaction), message |  |
| 9 | Page | Opens the planner at that week |  |

### P12 See my week (US16)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Opens Planner, or the next or previous week |  |
| 2 | Page | Sends the week in the address (GET) |  |
| 3 | Session | Reads the account's id | `accounts.id` R: whose planner |
| 4 | Database | Reads the user's meals from Monday to Sunday, with their dishes & recipes | `meals.id` R: joins each meal to its dish, & Edit & Remove for each meal<br>`meals.account_id` R: only the user's own meals<br>`meals.meal_date` R: the day<br>`meals.meal_time_id` R: the meal time<br>`meal_times.id` R: joins each meal to its meal time<br>`meal_times.name` R: the meal time's label<br>`meal_times.sort_order` R: the meal times in the day's order<br>`dishes.id` R: joins each dish to its recipes<br>`dishes.meal_id` R: the dish's meal<br>`dish_recipes.dish_id` R: the recipe's dish<br>`dish_recipes.recipe_id` R: the link to the recipe, empty when the recipe was deleted<br>`dish_recipes.recipe_title` R: the copied title, shown with "Recipe no longer exists." when the recipe is gone<br>`dish_recipes.servings` R: shown beside the recipe, like Pasta (for 4)<br>`recipes.title` R: the live title while the recipe exists |
| 5 | PHP | Any meals this week? No: A note & a link to the recipes, with the empty week |  |
| 6 | Page | Shows 7 days × meal times, each meal with its dishes & recipes, & "Recipe no longer exists." where a recipe is gone |  |

### P13 Change a planned meal (US17)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Clicks Edit on a meal in the planner |  |
| 2 | Database | Reads the meal, its recipe, & the meal times | `meals.account_id` R: only the user's own meal<br>`meals.meal_date` R: fills the form<br>`meals.meal_time_id` R: fills the form<br>`dishes.id` R: joins the meal's dish to its recipe row<br>`dishes.meal_id` R: the meal's dishes<br>`dish_recipes.id` R: which row each change touches<br>`dish_recipes.dish_id` R: the dish's recipes<br>`dish_recipes.recipe_id` R: fills the form<br>`dish_recipes.recipe_title` R: fills the form<br>`dish_recipes.servings` R: fills the form<br>`meal_times.id` R: the choice's value<br>`meal_times.name` R: the choices |
| 3 | PHP | The user's own meal? No: Refused, nothing changes |  |
| 4 | Database | Reads the recipes for the recipe choice | `recipes.id` R: the choice's value<br>`recipes.title` R: the choice's label, & the title to copy |
| 5 | User | Moves the meal to a new date or meal time, changes its servings, or picks another recipe (Potato soup) |  |
| 6 | PHP | Every field right & the recipe exists? No: Message under each wrong field |  |
| 7 | Database | Updates the meal (1 row) | `meals.meal_date` U: the new day<br>`meals.meal_time_id` U: the new slot |
| 8 | Database | Updates the meal's recipe row (1 row) | `dish_recipes.servings` U: the new servings<br>`dish_recipes.recipe_id` U: the recipe picked instead<br>`dish_recipes.recipe_title` U: a copy of the new recipe's title |
| 9 | Page | Shows the planner at the meal's week |  |

### P14 Remove a meal from my planner (US18)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Clicks Remove on a meal |  |
| 2 | User | Sure? (popup) No: Nothing changes |  |
| 3 | Database | Reads the owner | `meals.id` R: the chosen meal<br>`meals.account_id` R: only the user's own meal |
| 4 | PHP | The user's own meal? No: Refused, nothing changes |  |
| 5 | Database | Deletes the meal: its dish & recipe row go with it, & the recipe stays | `meals.id` D: the meal leaves the planner<br>`dishes.id` D: deleted with the meal by the database<br>`dish_recipes.id` D: deleted with the dish by the database, the recipe itself is unchanged |
| 6 | Page | Shows the planner |  |

### P15 Update my profile (US19)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | Opens Profile |  |
| 2 | Database | Reads the account & its holder's details | `accounts.id` R: finds the account<br>`accounts.email` R: fills the form<br>`people.account_id` R: finds the account's person<br>`people.role_id` R: the holder is the person with the role User or Admin<br>`roles.id` R: joins the person to the role<br>`roles.name` R: User or Admin picks the holder<br>`people.first_name` R: fills the form<br>`people.last_name` R: fills the form |
| 3 | User | Changes the details & saves |  |
| 4 | PHP | Every field right? No: Message under each wrong field, values kept |  |
| 5 | Database | Looks for the email on another account | `accounts.email` R: one account per email |
| 6 | PHP | Email free? No: "An account with this email already exists." |  |
| 7 | Database | Updates the holder & the account | `people.first_name` U: the new name<br>`people.last_name` U: the new name<br>`accounts.email` U: the new login name |
| 8 | Page | Shows the new details |  |

### P16 Admin: see every user (US23)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | The admin opens Users |  |
| 2 | Database | Reads every account with its holder & role | `accounts.id` R: Edit & Block for each account<br>`accounts.email` R: the list<br>`accounts.status` R: the list: active or blocked<br>`people.account_id` R: finds each account's person<br>`people.first_name` R: the list<br>`people.last_name` R: the list<br>`people.role_id` R: the list shows only the holder, with the role User or Admin<br>`roles.id` R: joins the person to the role<br>`roles.name` R: the list: the role |
| 3 | Page | Shows the user list |  |

### P17 Admin: create a user (US24)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | The admin types the Sign Up fields & picks a role (User or Admin) |  |
| 2 | Database | Reads the roles for the choice | `roles.id` R: the choice's value<br>`roles.name` R: the choice's label |
| 3 | PHP | Every field right & email free? No: Message under each wrong field, values kept | `accounts.email` R: one account per email |
| 4 | PHP | Hashes the password with password_hash() |  |
| 5 | Database | Saves the new account | `accounts.id` C: set by the database<br>`accounts.email` C: as at sign up<br>`accounts.password_hash` C: the password the admin set, hashed<br>`accounts.status` C: set to active<br>`accounts.created_at` C: when the account was made |
| 6 | Database | Saves the account's holder person | `people.id` C: set by the database<br>`people.account_id` C: the new account<br>`people.role_id` C: chosen by the admin<br>`people.first_name` C: as at sign up<br>`people.last_name` C: as at sign up |
| 7 | Database | Both saved? No: Nothing is kept (one transaction), message, values kept |  |
| 8 | Page | Shows the user list |  |

### P18 Admin: edit a user (US25)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | The admin clicks Edit on a user |  |
| 2 | Database | Reads the account, its holder, & the roles | `accounts.id` R: finds the account<br>`accounts.email` R: fills the form<br>`people.account_id` R: finds the account's person<br>`people.first_name` R: fills the form<br>`people.last_name` R: fills the form<br>`roles.id` R: the role choice's value<br>`roles.name` R: the role choice's label |
| 3 | User | The admin changes the details or the role |  |
| 4 | Database | Every field right, email free, & not the last active admin losing the role? No: Message, nothing changes | `accounts.email` R: one account per email<br>`people.role_id` R: counts the admins<br>`accounts.status` R: counts only active admins, so a blocked admin doesn't count |
| 5 | Database | Updates the account & its holder | `people.first_name` U: the corrected name<br>`people.last_name` U: the corrected name<br>`people.role_id` U: the new role<br>`accounts.email` U: the corrected email |
| 6 | Page | Shows the user list |  |

### P19 Admin: block or unblock (US26)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | The admin clicks Block or Unblock |  |
| 2 | User | Sure? (popup) No: Nothing changes |  |
| 3 | PHP | Not the admin's own account? No: Refused, nothing changes | `accounts.id` R: compared with the session's account |
| 4 | Database | Updates the status | `accounts.status` U: blocked or active |
| 5 | Page | Shows the list with the new status |  |

### P20 Admin: see every meal plan (US27)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | The admin opens Meal Plans |  |
| 2 | Database | Reads every meal with its dishes & recipes | `meals.id` R: joins each meal to its dish<br>`meals.account_id` R: whose plan<br>`meals.meal_date` R: the day<br>`meals.meal_time_id` R: the meal time<br>`meal_times.id` R: joins each meal to its meal time<br>`meal_times.name` R: the meal time's label<br>`meal_times.sort_order` R: the meal times in the day's order<br>`dishes.id` R: joins each dish to its recipes<br>`dishes.meal_id` R: the dish's meal<br>`dish_recipes.dish_id` R: the recipe's dish<br>`dish_recipes.recipe_id` R: the link to the recipe, empty when the recipe was deleted<br>`dish_recipes.recipe_title` R: the copied title, shown with "Recipe no longer exists." when the recipe is gone<br>`dish_recipes.servings` R: shown beside the recipe, like Pasta (for 4)<br>`recipes.title` R: the live title while the recipe exists<br>`accounts.id` R: joins the meal to its account<br>`people.account_id` R: finds the account's person<br>`people.first_name` R: the user's name<br>`people.last_name` R: the user's name<br>`people.role_id` R: the holder is the person with the role User or Admin<br>`roles.id` R: joins the person to the role<br>`roles.name` R: User or Admin picks the holder |
| 3 | Page | Shows every meal, read only |  |

### P21 Admin: set a food's diets (US28)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | The admin opens Foods |  |
| 2 | Database | Reads every food & its diets | `foods.id` R: the food's row<br>`foods.name` R: the list<br>`foods.created_at` R: newest first, so a new food waits at the top<br>`food_diets.food_id` R: the food's current diets<br>`food_diets.diet_id` R: the food's current diets<br>`diets.id` R: the tick's value<br>`diets.name` R: the tick's label |
| 3 | User | Ticks the diets a food fits (Vegan, Gluten-free) & saves |  |
| 4 | PHP | Every ticked diet exists? No: Message, nothing changes |  |
| 5 | Database | Saves the new ticks & removes the cleared ones | `food_diets.food_id` C: each newly ticked diet<br>`food_diets.diet_id` C: each newly ticked diet<br>`food_diets.food_id` D: each cleared diet<br>`food_diets.diet_id` D: each cleared diet |
| 6 | Page | Shows the food list |  |

### P22 Admin Panel (US29)

| # | Lane | Step | Fields: why |
|---|---|---|---|
| 1 | User | The admin clicks Admin Panel in the Navbar |  |
| 2 | PHP | Is an admin? No: Sends a user to the recipe list |  |
| 3 | Database | Counts the foods with no diets, fresh on every visit | `foods.id` R: counted when the food has no diet<br>`food_diets.food_id` R: a food with no row here has no diets |
| 4 | Page | Shows the count & the links to Users, Recipes, Meal Plans, & Foods |  |
