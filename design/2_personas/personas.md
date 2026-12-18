# User Personas

## How to read this

- **4 personas**, one for each kind of user in the stories: a busy user, a user who writes recipes, a user with a diet (who starts as a visitor), & an admin.
- Each persona lists their **goals**, their **frustrations**, a **typical moment** with the app, & the **stories** they need (US numbers from the User Stories in `user_stories.md`).
- The frustrations come from the market research, so they are real problems, told through a made-up person.
- The personas add no new requirement. They only show who each story is for.
- Sofia in the Vision (`../1_vision/vision.md`) shows the vision. These 4 show the class project.
- **Short words:** US = user story, AC = acceptance criterion (a condition a story must meet), NFR = non-functional requirement (a rule for every page, in the stories file), Must, Should, Could, & Won't = the story's priority. **Future build** = a wish the 10 tables can't hold yet, so the app does not do it today.

## Overview

| # | Persona | Kind of user | Main goal | Device | Must stories |
|---|---|---|---|---|---|
| P1 | **Daniel**, 41, bus driver | Busy user | Plan the family's week so dinner isn't takeout | Phone | US14–US17 |
| P2 | **Aylin**, 27, student | User who writes recipes | Keep her family recipes in one place & share them | Laptop | US4, US5, US8–US12 |
| P3 | **Jana**, 23, office trainee | Visitor, then a user with a diet | Find vegan recipes fast & be sure they are vegan | Phone | US1–US7, US18 |
| P4 | **Petra**, 46, site admin | Admin | Keep the recipes, the foods, & the users clean | Desktop | US19–US29 |

## P1 — Daniel, the busy planner

**Who:** 41, bus driver in Vienna, works early & late shifts. Lives with his wife & 2 teenagers. He cooks on most weekdays.

**Quote:** "If I don't decide on Sunday what we eat, we order pizza on Wednesday."

**Goals:**
1. Plan the week's dinners on Sunday evening, in a few minutes. Choose how many servings of each planned recipe the family needs.
2. See on his phone what is planned for today.
3. Change the plan when a shift moves, without starting over.
4. On a late-shift day, pick a meal that takes little time in total. Hands-on & waiting time per step is a future build (Could, US71).

**Frustrations:**
- Apps with too many taps, & features he never uses.
- Paying for planning more than 1 day.
- A calendar that is hard to change once it is filled.

**A typical moment:** Sunday, 20:00, on the sofa. Daniel opens the planner, adds a recipe to each dinner from Monday to Friday. A late shift makes him try to move Thursday's fish to Friday's dinner, & the app refuses with "You already have a meal on this date at this meal time." Nothing is saved, so he adds the fish recipe to Friday's dinner, which holds both recipes, & removes it from Thursday. On Tuesday at 18:30 he opens the app on his phone, sees tonight's dinner, & cooks it.

**Stories he needs:**
- Must: US14 add to the planner (a recipe added to a slot that has a meal joins that meal, & the same recipe twice in one meal is refused), US15 see the week, US16 change a planned meal, US17 remove one.
- Should: US31 filter by cooking time (a maximum time, together with search & diets).
- Could: US71 hands-on & waiting time (future build: needs a minutes column per step).
- Won't: US75 the planner opens after login (a user lands on Recipes & an admin on the Admin Panel), & US78 a meal of several dishes (covered by adding several recipes to one meal, US14).
- His wish for a drag & drop week is US58 (Could).

**What he tests:** the planner on a phone (NFR1: a list per day on a phone), & the number of taps from login to tonight's dinner.

## P2 — Aylin, the recipe writer

**Who:** 27, master's student, shares a flat with 2 others. She cooks her mother's Turkish dishes & wants them written down before they are lost.

**Quote:** "My recipes are in 3 notebooks, 20 screenshots, & my mum's head."

**Goals:**
1. Type in her own recipes with ingredients, steps, a time, & a photo.
2. Correct a recipe after she cooks it again, or delete one that failed.
3. Share her recipes with everyone who logs in, & try other people's.
4. Rate the recipes she tried, so she remembers the good ones. This is a future build (Could, US73: needs a ratings table).

**Frustrations:**
- Recipe forms that demand every field before saving.
- Recipe pages full of life stories before the ingredients.
- Losing her recipes when an app closes, as with Mealime in October 2026.

**A typical moment:** Saturday afternoon at her laptop. Aylin adds "Mercimek soup": the title, a photo, 7 ingredients picked from the food list, 5 steps, & the total minutes. "Red lentils" is missing from the list, so she can't pick it. Aylin asks an admin to add it & picks a close food for now. A week later she changes the salt amount.

**Stories she needs:**
- Must: US8 the basics & the photo, US9 the ingredients, US10 the instructions, US11 edit her recipe, US12 delete it, US4 & US5 see other people's recipes.
- Should: US35 instruction details (future build: needs a minutes column per step).
- Could: US73 rate a recipe (future build: needs a ratings table).
- Won't: US74 add a missing food herself, since only admins add foods. She asks an admin or picks a close food.
- Could: US53 export her recipes (against her fear of losing them), & US51 private drafts (to save an idea before every field is ready).

**What she tests:** the recipe form (NFR2 & NFR3: form checks in the browser & on the server), image uploads, & that only she can edit her recipe (NFR6).

## P3 — Jana, the vegan newcomer

**Who:** 23, trainee in an office, vegan for 2 years. She found the site through a friend & has no account yet.

**Quote:** "'Vegetarian' is not vegan. If one ingredient is wrong, the whole recipe is useless to me."

**Goals:**
1. Sign up fast & safely.
2. See only vegan recipes, & trust that they really are vegan.
3. Search for a dish by name, & later by an ingredient she has ("chickpeas", Should, US34).
4. Keep her profile up to date.

**Frustrations:**
- Diet labels that are wrong, or a filter that shows a recipe with a food she can't eat.
- Weak search that doesn't find what she typed.
- Forced accounts & worries about her data being sold.

**A typical moment:** On the tram, on her phone. Jana signs up, which logs her in at once (US1 AC7), ticks "Vegan" in the filter (she can tick several diets at once, & a recipe must fit all of them, US7 AC6), & searches "curry". She opens a chickpea curry, reads the ingredients & the time, & adds it to Thursday's lunch. A recipe shows under "Vegan" only when none of its foods is excluded by the Vegan diet, & the page never calls a recipe "safe" (US7 AC4).

**Stories she needs:**
- Must: US1 create an account, US2 log in, US3 log out, US4 browse, US5 recipe details, US6 search, US7 filter by dietary type, US18 update her profile.
- Should: US30 change her password, US34 search by ingredient.

**What she tests:** sign-up & login security (NFR4 hashed passwords, NFR5 sessions), & the dietary filter's rule that a recipe fits a diet only when none of its foods is excluded by that diet.

**A question she raises, now settled:** can a visitor see recipes before signing up? No: US4 AC4 says a visitor who opens the recipe list is sent to Log In. This is the "forced account" Jana dislikes, so Sign Up asks only for what US1 AC1 lists.

## P4 — Petra, the admin

**Who:** 46, runs the Meal Planner site part-time for a small food association. She checks it most mornings at her desk.

**Quote:** "One spam account or one recipe wrongly shown as 'gluten-free', & people stop trusting the whole site."

**Goals:**
1. Fix or delete any recipe that breaks the rules or is wrong.
2. Create, edit, block, & unblock user accounts.
3. Set which diets exclude each food.
4. See what users plan, to know how the site is used.

**Frustrations:**
- Wrong or duplicate food data in lists anyone can edit.
- Showing a recipe under a diet it doesn't fit, since mistakes can hurt people.

**A typical moment:** Monday, 9:00, at her desktop. Petra opens the foods list & adds 3 foods that users asked for over the weekend. She marks "honey" as excluded by the Vegan diet, so every recipe with honey leaves the Vegan filter from the next search or page load (US27 AC2 & AC3), & blocks an account that posts adverts.

**Stories she needs:**
- Must: US19 admin access, US28 the Admin Panel (her first page after login, US28 AC3), US20 edit or delete any recipe, US21 add a recipe as admin, US22 see every user, US23 create a user, US24 edit a user, US25 block or unblock, US26 see every meal plan, US27 set a food's diets, US29 look after foods, units, & diets.
- Won't: US77 merge foods. She would like to merge "chick peas" into "chickpeas", but pointing every ingredient to another food has no support.

**What she tests:** that the admin pages are closed to normal users (US19 AC2, NFR6), & that a blocked user can't log in (US25 AC2).

## Coverage: every Must feature of the brief has a persona

| Brief feature (Must) | Persona | Story |
|---|---|---|
| Registration & login | P3 Jana | US1, US2, US3 |
| Browse all recipes | P2 Aylin, P3 Jana | US4 |
| Recipe details (ingredients, instructions, cooking time, dietary type) | P3 Jana | US5 (Must) |
| Create own recipes | P2 Aylin | US8, US9, US10 (Must), US74 (Won't: only admins add foods) |
| Edit & delete own recipes | P2 Aylin | US11, US12 |
| Recipe image uploads | P2 Aylin | US8 |
| Add recipes to the weekly planner | P1 Daniel, P3 Jana | US14 |
| View the weekly planner | P1 Daniel | US15 |
| Edit & remove planned meals | P1 Daniel | US16, US17 |
| Filter by dietary type | P3 Jana, P2 Aylin, P4 Petra | US7, US27, US29 (Must) |
| Update profile | P3 Jana | US18 |
| Admin authentication | P4 Petra | US19 |
| Admin panel (dashboard) | P4 Petra | US28 |
| Full CRUD on all recipes | P4 Petra | US20, US21 |
| User management (view, create, edit, block) | P4 Petra | US22–US25 |
| View all meal plans | P4 Petra | US26 |
| Responsive design | P1 Daniel & P3 Jana (phone), P2 Aylin (laptop), P4 Petra (desktop) | NFR1 |
| Form validation | P2 Aylin | NFR2, NFR3 |
| Basic recipe search | P3 Jana | US6 |
| Secure authentication | P3 Jana | NFR4, NFR5 |
| Authorization checks | P2 Aylin, P4 Petra | NFR6 |
| Nice-to-have: cooking time filter | P1 Daniel | US31 (Should) |
| Nice-to-have: star ratings | P2 Aylin | US73 (Could, future build: needs a ratings table) |

**Result:** every Must feature & the cooking time filter (Should, US31) have at least 1 persona. Star ratings, the other nice-to-have, are a future build (Could, US73). The dietary filter needs 2 people: Jana uses it, & Petra sets which diets exclude each food (US27). A story with no mark is Must.
