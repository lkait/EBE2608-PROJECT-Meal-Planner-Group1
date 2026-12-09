# User Personas

## How to read this

- **4 personas**, one for each kind of user in the stories: a busy user, a user who writes recipes, a user with a diet (who starts as a visitor), & an admin.
- Each persona lists their **goals**, their **frustrations**, a **typical moment** with the app, & the **stories** they need (US numbers from the user stories).
- The frustrations come from the market research, so they are real problems, told through a made-up person.
- The personas add no new requirement. They only show who each story is for.
- Sofia in the vision shows the vision. These 4 show the class project.
- **Short words:** US = user story, AC = acceptance criterion (a condition a story must meet), NFR = non-functional requirement (a rule for every page, in the stories file), Must, Should, & Could = the story's priority.

## Overview

| # | Persona | Kind of user | Main goal | Device | Must stories |
|---|---|---|---|---|---|
| P1 | **Daniel**, 41, bus driver | Busy user | Plan the family's week so dinner isn't takeout | Phone | US14–US18 |
| P2 | **Aylin**, 27, student | User who writes recipes | Keep her family recipes in one place & share them | Laptop | US4, US5, US8–US13 |
| P3 | **Jana**, 23, office trainee | Visitor, then a user with a diet | Find vegan recipes fast & be sure they are vegan | Phone | US1–US7, US19 |
| P4 | **Petra**, 46, site admin | Admin | Keep the recipes, the foods, & the users clean | Desktop | US20–US29 |

## P1 — Daniel, the busy planner

**Who:** 41, bus driver in Vienna, works early & late shifts. Lives with his wife & 2 teenagers. He cooks on most weekdays.

**Quote:** "If I don't decide on Sunday what we eat, we order pizza on Wednesday."

**Goals:**
1. Plan the week's dinners on Sunday evening, in a few minutes.
2. See on his phone what is planned for today.
3. Change the plan when a shift moves, without starting over.
4. On a late-shift day, pick a meal that needs little work from him.

**Frustrations:**
- Apps with too many taps, & features he never uses.
- Paying for planning more than 1 day.
- A calendar that is hard to change once it is filled.

**A typical moment:** Sunday, 20:00, on the sofa. Daniel opens the planner, adds a recipe to each dinner from Monday to Friday, & moves Thursday's fish to Friday because of a late shift. On Tuesday at 18:30 he opens the app on his phone, sees tonight's dinner, & cooks it.

**Stories he needs:**
- Must: US15 add to the planner, US16 see the week, US17 change a planned meal, US18 remove one, US14 hands-on & waiting time.
- Should: US32 filter by cooking time, US36 the planner opens after login, US40 plan for family & guests, US43 say who eats each dish, US44 a meal of several dishes.
- His wish for a drag & drop week is US64 (Could).

**What he tests for us:** the planner on a phone (NFR1: a list per day on a phone), & the number of taps from login to tonight's dinner.

## P2 — Aylin, the recipe writer

**Who:** 27, master's student, shares a flat with 2 others. She cooks her mother's Turkish dishes & wants them written down before they are lost.

**Quote:** "My recipes are in 3 notebooks, 20 screenshots, & my mum's head."

**Goals:**
1. Type in her own recipes with ingredients, steps, a time, & a photo.
2. Correct a recipe after she cooks it again, or delete one that failed.
3. Share her recipes with everyone who logs in, & try other people's.
4. Rate the recipes she tried, so she remembers the good ones (Should, US31).

**Frustrations:**
- Recipe forms that demand every field before saving.
- Recipe pages full of life stories before the ingredients.
- Losing her recipes when an app closes, as with Mealime in October 2026.

**A typical moment:** Saturday afternoon at her laptop. Aylin adds "Mercimek soup": the title, a photo, 7 ingredients picked from the food list (she adds "red lentils", since the list doesn't have them yet), 5 steps, & the hands-on & waiting minutes. A week later she changes the salt amount, & rates a flatmate's bread recipe 4 stars (Should, US31).

**Stories she needs:**
- Must: US8 the basics & the photo, US9 the ingredients, US10 the instructions, US11 edit her recipe, US12 delete it, US13 add a missing food, US4 & US5 see other people's recipes.
- Should: US31 rate a recipe, US39 instruction details.
- Could: US59 export her recipes (against her fear of losing them), & US57 private drafts (to save an idea before every field is ready).

**What she tests for us:** the recipe form (NFR2 & NFR3: form checks in the browser & on the server), image uploads, & that only she can edit her recipe (NFR6).

## P3 — Jana, the vegan newcomer

**Who:** 23, trainee in an office, vegan for 2 years. She found the site through a friend & has no account yet.

**Quote:** "'Vegetarian' is not vegan. If one ingredient is wrong, the whole recipe is useless to me."

**Goals:**
1. Sign up fast & safely.
2. See only vegan recipes, & trust that they really are vegan.
3. Search for a dish by name, & later by an ingredient she has ("chickpeas", Should, US35).
4. Keep her profile up to date.

**Frustrations:**
- Diet labels that are wrong, or recipes where an unknown ingredient counts as fine.
- Weak search that doesn't find what she typed.
- Forced accounts & worries about her data being sold.

**A typical moment:** On the tram, on her phone. Jana signs up, which logs her in at once (US1 AC7), ticks "Vegan" in the filter (she could tick several diets, US7 AC1), & searches "curry". She opens a chickpea curry, reads the ingredients & the time, & adds it to Thursday's lunch. A recipe with a food that has no diets yet never shows under "Vegan" (US7 AC3), & the page never calls a recipe "safe" (US7 AC4).

**Stories she needs:**
- Must: US1 create an account, US2 log in, US3 log out, US4 browse, US5 recipe details, US6 search, US7 filter by dietary type, US19 update her profile.
- Should: US30 change her password, US35 search by ingredient.

**What she tests for us:** sign-up & login security (NFR4 hashed passwords, NFR5 sessions), & the dietary filter's rule that a food with no diets yet keeps a recipe out of every diet (US7 AC3).

**A question she raises, now settled:** can a visitor see recipes before signing up? No. US4 AC4 settles it: "a visitor who opens the recipe list is sent to Log In". This is the "forced account" Jana dislikes, so Sign Up asks only for what US1 AC1 lists.

## P4 — Petra, the admin

**Who:** 46, runs the Meal Planner site part-time for a small food association. She checks it most mornings at her desk.

**Quote:** "One spam account or one wrong 'gluten-free' label, & people stop trusting the whole site."

**Goals:**
1. Fix or delete any recipe that breaks the rules or is wrong.
2. Create, edit, block, & unblock user accounts.
3. Set which diets each food fits, & check the foods users add (Should, US37).
4. See what users plan, to know how the site is used.

**Frustrations:**
- Wrong or duplicate food data in lists anyone can edit.
- Giving out a wrong diet label, since mistakes can hurt people.

**A typical moment:** Monday, 9:00, at her desktop. Petra opens the list of foods with no diets yet & sees 3 new foods from the weekend. She sets "red lentils" as vegan & gluten-free, takes "vegan" off the food "honey", so every recipe with honey leaves the Vegan filter from the next search or page load (US28 AC2 & AC3), merges "chick peas" into "chickpeas" (Should), & blocks an account that posts adverts.

**Stories she needs:**
- Must: US20 admin access, US29 the Admin Panel (counts & short lists, her first page after login, US29 AC5), US21 edit or delete any recipe, US22 add a recipe as admin, US23 see every user, US24 create a user, US25 edit a user, US26 block or unblock, US27 see every meal plan, US28 set a food's diets.
- Should: US37 check new foods, US38 correct & merge foods.

**What she tests for us:** that the admin pages are closed to normal users (US20 AC2, NFR6), & that a blocked user can't log in (US26 AC2).

## Coverage: every Must feature of the brief has a persona

| Brief feature (Must) | Persona | Story |
|---|---|---|
| Registration & login | P3 Jana | US1, US2, US3 |
| Browse all recipes | P2 Aylin, P3 Jana | US4 |
| Recipe details (ingredients, instructions, cooking time, dietary type) | P3 Jana | US5, US14 |
| Create own recipes | P2 Aylin | US8, US9, US10, US13 |
| Edit & delete own recipes | P2 Aylin | US11, US12 |
| Recipe image uploads | P2 Aylin | US8 |
| Add recipes to the weekly planner | P1 Daniel, P3 Jana | US15 |
| View the weekly planner | P1 Daniel | US16 |
| Edit & remove planned meals | P1 Daniel | US17, US18 |
| Filter by dietary type | P3 Jana, P2 Aylin, P4 Petra | US7, US13, US28 |
| Update profile | P3 Jana | US19 |
| Admin authentication | P4 Petra | US20 |
| Admin panel (dashboard) | P4 Petra | US29 |
| Full CRUD on all recipes | P4 Petra | US21, US22 |
| User management (view, create, edit, block) | P4 Petra | US23–US26 |
| View all meal plans | P4 Petra | US27 |
| Responsive design | P1 Daniel & P3 Jana (phone), P2 Aylin (laptop), P4 Petra (desktop) | NFR1 |
| Form validation | P2 Aylin | NFR2, NFR3 |
| Basic recipe search | P3 Jana | US6 |
| Secure authentication | P3 Jana | NFR4, NFR5 |
| Authorization checks | P2 Aylin, P4 Petra | NFR6 |
| Nice-to-have: cooking time filter | P1 Daniel | US32 |
| Nice-to-have: star ratings | P2 Aylin | US31 |

**Result:** every Must feature & both chosen nice-to-haves have at least 1 persona. The dietary filter needs 3 people: Jana uses it, Aylin adds new foods (US13), & Petra sets each food's diets (US28), as in the stories' brief trace.
