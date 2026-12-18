# User Stories

## How to read this

- **User Story (US):** "As a [user type], I want to [action], so that [benefit]."
- **Acceptance Criteria (AC)** say when a story is done. Each one can be tested with a clear yes or no by someone who didn't build it, & is numbered per story ("US8 AC3").
- **The 4 groups:** **Must** (the brief & a working app, built first), **Should** (high value, easy to build in the project's time), **Could** (the wishlist), & **Won't** (not built).
- **Non-Functional Requirements (NFR)** are rules for every page, & include what the app must never do.
- **Numbers run in group order, with no gaps:** every Must lower than every Should, every Should lower than every Could, & every Won't story last.

- **Terms** are the data model's: a recipe has **ingredients** (each picks a **food** from a shared list, with a quantity & a **unit**) & **instructions** (in order). A food has a category, & **diets** (Vegan, Gluten-free) exclude foods: a recipe fits a diet when none of its foods is excluded by that diet. A **dietary type** is the brief's word for a diet, kept on pages. A **meal** is a date & a meal time of one user, with 1 or more recipes, each with its servings. Only **users** have profiles, & a user's role is User or Admin. Connecting users, & sharing diets & meals between them, are future builds (US36, US37, & US39, Should).

## Overview

| Group | Numbers |
|---|---|
| **Must** | US1–US29 (29 stories) & NFR1–NFR19 |
| **Should** | US30–US43 (14 stories) |
| **Could** | US44–US73 (30 stories: 29 one-line stories, AC written when one is chosen, & 1 with its AC already written) |
| **Won't** | US74–US78 (5 stories with their reasons) & 15 items |

---

# MUST

## Visitor

### US1 — Create an account · Must

As a visitor, I want to create an account, so that I can save my own recipes & plan my meals.

**Acceptance Criteria (AC):**
- **AC1.** The Sign Up form asks for first name, last name, email, password, & password confirmation.
- **AC2.** An email that is already registered shows "An account with this email already exists.", & no second account is made.
- **AC3.** The password has 8 to 72 characters. One outside this is refused with a message under the field.
- **AC4.** First name & last name have up to 50 characters & the email up to 254. A longer value is refused with a message under the field, in the browser & on the server.
- **AC5.** In the database, the password is stored as a hash, never as typed.
- **AC6.** Signing up saves the account with the role User & the status Active.
- **AC7.** After signing up, I am logged in & see the recipe list.

### US2 — Log in · Must

As a user, I want to log in with my email & password, so that I can reach my own recipes & plans.

**Acceptance Criteria (AC):**
- **AC1.** Correct details log me in.
- **AC2.** A wrong email or a wrong password shows the same message, "Incorrect email or password.", which doesn't say which one was wrong.
- **AC3.** A blocked account is not logged in & sees "This account is blocked." after a correct password.
- **AC4.** After logging in, a user sees the user links & an admin sees the admin links.
- **AC5.** A logged-in person who opens Log In or Sign Up is sent to their first page: Recipes for a user, the Admin Panel for an admin.

### US3 — Log out · Must

As a user, I want to log out, so that nobody else on this computer can use my account.

**Acceptance Criteria (AC):**
- **AC1.** Log Out is on every page while I am logged in.
- **AC2.** After logging out, the browser's Back button & any saved address of a user page lead to Log In, with the message "Please log in to see this page."

## User: finding recipes

### US4 — Browse all recipes · Must

As a user, I want to see the recipes of every user, so that I can find new ideas to cook.

**Acceptance Criteria (AC):**
- **AC1.** The recipe list shows every recipe from every user as a card.
- **AC2.** Each card shows the image, title, cooking time, the diets the recipe fits, & the author's name.
- **AC3.** A recipe without an image shows the default picture.
- **AC4.** A visitor who opens the recipe list is sent to Log In, with the message "Please log in to see this page."
- **AC5.** The recipes are listed newest first.
- **AC6.** A recipe whose author was deleted shows "Author removed" as the author.

### US5 — See a recipe's details · Must

As a user, I want to see everything about a recipe, so that I can decide to cook it & follow it.

**Acceptance Criteria (AC):**
- **AC1.** The recipe page shows the image, title, servings, cooking time, diets, & the author. A recipe whose author was deleted shows "Author removed" as the author.
- **AC2.** It lists every ingredient with its quantity, unit, food, & state, & every instruction in order with its text.
- **AC3.** Diets are worked out from the ingredients, never typed in. A recipe fits a diet when none of its ingredients' foods is excluded by that diet.
- **AC4.** A wrong or deleted recipe address shows "This recipe doesn't exist.", not an error page.

### US6 — Search recipes · Must

As a user, I want to search for a word, so that I find a recipe without scrolling through all of them.

**Acceptance Criteria (AC):**
- **AC1.** Searching "curry" lists every recipe whose title contains "curry", in capital or small letters.
- **AC2.** No match shows a note & a way back to every recipe.
- **AC3.** The search word stays in the search field after the results load.
- **AC4.** An empty search lists every recipe.
- **AC5.** A search for % or _ finds only titles that contain it.

### US7 — Filter by dietary type · Must

As a user with a diet, I want to show only recipes of the dietary types I choose, so that I only see recipes that match my diets.

**Acceptance Criteria (AC):**
- **AC1.** The filter lists the diets (Vegan, Vegetarian, Gluten-free, & so on). I tick one or more.
- **AC2.** A recipe shows when none of its ingredients' foods is excluded by any ticked diet.
- **AC3.** A recipe is never shown for a diet that excludes one of its foods. Only an admin adds foods, & the diets that exclude a food are set in the same form (US29).
- **AC4.** The page says what was checked ("Every ingredient fits Vegan."), & never calls a recipe "safe".
- **AC5.** The filter works together with the search, stays visible, & can be cleared in one click.
- **AC6.** Several diets can be ticked at once. The Diets filter has 2 modes, Every Diet (the first choice) & Any Diet. In Every Diet a recipe must fit all the ticked diets (Vegan & Gluten-free shows only recipes that are both). In Any Diet a recipe must fit at least 1 of them.
- **AC7.** No match shows the same note & way back as the search (US6 AC2).

## User: writing recipes

### US8 — Add a recipe: the basics · Must

As a user, I want to add my own recipe with a title, servings, cooking time, & an image, so that I keep it on the site & others can cook it too.

**Acceptance Criteria (AC):**
- **AC1.** The form takes a title, servings, cooking time in minutes, & an image. My name is shown as the author.
- **AC2.** Title, servings, & cooking time are required. Title has up to 100 characters. Servings is a whole number from 1 to 255. Cooking time is a whole number from 1 to 65,535 minutes. A value outside these shows a message under the field, in the browser & on the server.
- **AC3.** A missing or wrong value shows a message under its field, & every typed value stays in the form, including every ingredient & instruction row.
- **AC4.** The image accepts only JPG, PNG, or WebP up to 2 MB (PHP's default upload limit). The server checks the file's real type & saves it under a new name.
- **AC5.** A recipe is saved with at least 1 ingredient (US9) & 1 instruction (US10). One without an ingredient or without an instruction is refused with a message under the list. The whole recipe is saved in one go: if any part fails, nothing is saved & the form keeps every value.
- **AC6.** After saving, the recipe shows in the recipe list, with me as its owner.
- **AC7.** The form says it is my responsibility to ensure that the image is my own or free to use.

### US9 — Add a recipe: the ingredients · Must

As a user, I want to pick each ingredient from the food list with a quantity & a unit, so that the recipe's diets can be worked out.

**Acceptance Criteria (AC):**
- **AC1.** Each ingredient row has a Foods menu that lists the foods by category (14 categories) & has a Search Foods box. Typing part of a food's name in Search Foods shows only the foods whose name contains it, & I pick one food.
- **AC2.** Each row has a quantity (above 0, up to 3 decimals, such as 0.125, & up to 99,999.999) & a unit from the unit list.
- **AC3.** I can add & remove ingredient rows. They show in the order I typed them. A recipe has up to 99 ingredient rows, checked in the browser & on the server, & the add button turns off at 99.
- **AC4.** A food that is not in the list can't be added here. A row with no food picked shows "Please pick a food from the list." under the Food field, in the browser & on the server.
- **AC5.** Every ingredient picks a food, & there is no typed name beside it. Each row can have a state of up to 50 characters, like "chopped" (optional).

### US10 — Add a recipe: the instructions · Must

As a user, I want to write the instructions of my recipe in order, so that others can follow it.

**Acceptance Criteria (AC):**
- **AC1.** Each instruction row has a text (required). The steps are numbered from 1 in the order shown.
- **AC2.** I can add, remove, & reorder instruction rows, & the order is kept. A recipe has up to 250 steps, checked in the browser & on the server, & the add button turns off at 250.
- **AC3.** A step's text can have up to 2,000 characters, checked in the browser & on the server. A longer text shows "A step can have up to 2,000 characters."
- **AC4.** Hands-on & waiting time per step are a Could story (US71).

### US11 — Edit my own recipe · Must

As a user, I want to change my own recipe, so that I can fix mistakes or improve it.

**Acceptance Criteria (AC):**
- **AC1.** Edit shows only on my own recipes.
- **AC2.** The form opens with every current value filled in, including every ingredient & instruction row, & keeps the old image if I choose no new one. I can also remove the image, & the default picture shows.
- **AC3.** Opening the edit address of someone else's recipe is refused on the server, unless I am an admin (US20), & nothing changes.
- **AC4.** The planner always shows the recipe's current title, because it reads the title from the recipe.
- **AC5.** The edit is saved in one go: the recipe, its ingredients, & its steps. If any part fails, the old recipe stays as it was & the form keeps every typed value.
- **AC6.** After the edit, the steps are numbered from 1 in the order shown.
- **AC7.** The checks of US8 apply, including at least 1 ingredient & 1 instruction.

### US12 — Delete my own recipe · Must

As a user, I want to delete my own recipe, so that a recipe I no longer want doesn't show to everyone.

**Acceptance Criteria (AC):**
- **AC1.** Delete shows on my own recipes. The owner or an admin can delete a recipe.
- **AC2.** Delete asks for confirmation in the site's own popup.
- **AC3.** After deleting, the recipe, its ingredients, its instructions, & its image are gone from every list, & a message confirms it.
- **AC4.** A deleted recipe is taken out of every planned meal that holds it. A meal left with no recipe is deleted. No plan shows a deleted recipe.
- **AC5.** Deleting someone else's recipe is refused on the server, even when the number in the form is changed. An admin can delete any recipe (US20).
- **AC6.** The confirm popup says how many planned meals hold the recipe, like "This recipe is in 3 planned meals. It will be taken out of them."

### US13 — See a recipe's cooking time · Must

As a user, I want to see how long a recipe takes, so that I can choose a meal that fits my day.

**Acceptance Criteria (AC):**
- **AC1.** Each card & the recipe page show the cooking time in minutes (the brief's "cooking time").
- **AC2.** The page says it is an estimate: "About 45 minutes."
- **AC3.** Editing the recipe changes the time.
- **AC4.** Hands-on & waiting time are a Could story (US71).

### US14 — Add a recipe to my planner · Must

As a user, I want to add a recipe to a date & a meal time, so that I can plan my week ahead (the brief's example: "my Monday dinner slot").

**Acceptance Criteria (AC):**
- **AC1.** Add To Planner on a recipe asks for a date, a meal time (Breakfast, Lunch, or Dinner), & servings, with the recipe's servings filled in. Servings is a whole number from 1 to 255.
- **AC2.** After saving, the recipe shows in my planner in that slot. A slot holds one meal, & a meal holds 1 or more recipes. When the slot has no meal yet, a new meal is made. When it already has a meal, the recipe joins that meal.
- **AC3.** A new meal & its recipe row are saved together. If one part fails, nothing is kept & a message says so.
- **AC4.** Any date can be chosen, past dates included, so a forgotten meal can be added afterwards. The date must be a real date.
- **AC5.** A recipe that is already in that meal is not added again, & a message says "This recipe is already in this meal."

### US15 — See my weekly planner · Must

As a user, I want to see my planned meals for a week, so that I know what to shop for & cook.

**Acceptance Criteria (AC):**
- **AC1.** The planner shows each meal on its date & meal time, with its recipes & their servings (the brief's own example: recipe name, date, & meal time).
- **AC2.** It shows one week with breakfast, lunch, & dinner for each day (the week starts on Monday. Choosing another first day is a Could, US67).
- **AC3.** I can move to the next & the previous week.
- **AC4.** It shows only my own meals.
- **AC5.** A week with no meals shows a note & a link to the recipes.

### US16 — Change a planned meal · Must

As a user, I want to change a planned meal, so that my plan follows my real week.

**Acceptance Criteria (AC):**
- **AC1.** Each meal has an Edit, which opens its date, its meal time, & its recipes with their servings. After saving, the whole meal shows in its new slot.
- **AC2.** I can change a recipe's servings (a whole number from 1 to 255), add a recipe, swap a recipe for another, or remove a recipe. A recipe that is already in the meal is refused with "This recipe is already in this meal."
- **AC3.** Someone else's meal can't be changed, even by its address.
- **AC4.** When the new date & meal time already hold another meal of mine, nothing is saved & a message says "You already have a meal on this date at this meal time."
- **AC5.** A meal left with no recipe is deleted, after a confirm popup that says so.
- **AC6.** The whole edit is saved in one go. If any part fails, the meal stays as it was.

### US17 — Remove a meal from my planner · Must

As a user, I want to remove a planned meal, so that my plan only shows what I will really cook.

**Acceptance Criteria (AC):**
- **AC1.** Each meal has a Remove, with a confirm popup. Each recipe in a meal has its own Remove, with a confirm popup.
- **AC2.** After removing, the planner no longer shows the meal, & the recipe itself is unchanged.
- **AC3.** When a meal is removed, its recipe rows go with it. The recipes themselves stay.
- **AC4.** Removing someone else's meal is refused on the server, even when the number in the form is changed.
- **AC5.** Removing the last recipe of a meal also deletes the meal, & the popup says so.

## User: profile

### US18 — Update my profile · Must

As a user, I want to change my first name, last name, & email, so that my account details stay correct.

**Acceptance Criteria (AC):**
- **AC1.** The Profile page shows my current first name, last name, & email in a form, with the same checks as Sign Up.
- **AC2.** An email that belongs to another account is refused with "An account with this email already exists."
- **AC3.** After saving, the new details show.

## Admin

### US19 — Admin access · Must

As an admin, I want admin pages that only admins can open, so that users can't change what isn't theirs.

**Acceptance Criteria (AC):**
- **AC1.** An admin logs in on the same Log In page & then sees the admin links.
- **AC2.** A visitor who opens an admin page by its address is sent to Log In, with the message "Please log in to see this page.", & a user to the recipe list.
- **AC3.** The role is read from the database on every page load, so a changed role takes effect on the next page load.
- **AC4.** The exported `.sql` holds at least 1 admin account, so admin login can be tested.
- **AC5.** A user who opens an admin page is sent to Recipes.
- **AC6.** An admin can also use the user pages: Recipes, their own planner, & their own Profile.

### US20 — Edit or delete any recipe · Must

As an admin, I want to edit or delete any user's recipe, so that wrong or unsuitable recipes can be fixed or deleted.

**Acceptance Criteria (AC):**
- **AC1.** Edit & Delete show on every recipe for an admin.
- **AC2.** They use the same form & popup as a user's own recipe.
- **AC3.** After an admin's edit, the recipe still belongs to its owner.
- **AC4.** Delete works as in US12.

### US21 — Add a recipe as admin · Must

As an admin, I want to add recipes too, so that the site has content from the start ("full CRUD on all recipes").

**Acceptance Criteria (AC):**
- **AC1.** New Recipe works for an admin as for a user (US8–US10), & the admin is the recipe's owner.

### US22 — See every user · Must

As an admin, I want a list of every user, so that I know who uses the site.

**Acceptance Criteria (AC):**
- **AC1.** The Users list shows each user's first & last name, email, role, & status (Active or Blocked).

### US23 — Create a user · Must

As an admin, I want to create an account for someone, so that I can help a person who can't sign up.

**Acceptance Criteria (AC):**
- **AC1.** The form has the same fields & checks as Sign Up, plus the role (User or Admin).
- **AC2.** Saving creates the account.
- **AC3.** The new user can log in with the password set, & isn't asked to change it.

### US24 — Edit a user · Must

As an admin, I want to correct a user's details, so that accounts stay correct.

**Acceptance Criteria (AC):**
- **AC1.** Edit opens the user's current details, with the same checks as the profile.
- **AC2.** The admin can change the user's role between User & Admin.
- **AC3.** The last active admin can't lose the admin role.

### US25 — Block or unblock a user · Must

As an admin, I want to block an account, & unblock it again, so that misuse can be stopped without losing the account.

**Acceptance Criteria (AC):**
- **AC1.** Block & Unblock ask for confirmation, & the list shows the new status.
- **AC2.** A blocked user can't log in. One who is logged in is logged out on the next page, sent to Log In, & sees "This account is blocked."
- **AC3.** An admin can't block their own account.

### US26 — See every meal plan · Must

As an admin, I want to see the planned meals of every user, so that I know what users are planning.

**Acceptance Criteria (AC):**
- **AC1.** The Meal Plans page shows each meal with the user's name, the date, the meal time, & its recipes with their servings.
- **AC2.** It can be narrowed by the user's name, the recipe's title, the meal time, the servings, & a Date filter (On, Until, From, or Between, with a calendar). It opens on the meals from today on.
- **AC3.** It is read only.
- **AC4.** It shows no email, password, or other account details, only what users are planning.

### US27 — Set a food's diets · Must

As an admin, I want to set which diets exclude a food, so that the diet filter shows the right recipes.

**Acceptance Criteria (AC):**
- **AC1.** The admin sees every food with the diets that exclude it.
- **AC2.** The admin can tick a diet to exclude a food & untick it again.
- **AC3.** After saving, the diet filter (US7) uses the change on the next page load.
- **AC4.** For the starter diets Vegetarian & Vegan, the form ticks Vegan when Vegetarian is ticked, & the starter list follows the same rule: every food that Vegetarian excludes is also excluded by Vegan.
- **AC5.** Deleting a food or a diet is part of the story that looks after foods, units, & diets (US29).
- **AC6.** The last food of a diet can't be unticked. The message says to add another food or delete the diet first.

### US28 — Admin Panel · Must

As an admin, I want one page with every admin task, so that I can manage recipes & users from one place (the brief: "an admin panel for managing recipes and users").

**Acceptance Criteria (AC):**
- **AC1.** The admin link in the Navbar opens the Admin Panel. Only admins see the link, & the server refuses everyone else (US19).
- **AC2.** It links to every admin page: users (US22), recipes (US20), meal plans (US26), foods' diets (US27), & foods, units, & diets (US29), & each Should admin page once it is built.
- **AC3.** After logging in, an admin lands on the Admin Panel.

### US29 — Look after foods, units, & diets · Must

As an admin, I want to add, change, & delete foods, units, & diets, so that the lists the recipe form & the diet filter use stay right. Built as 3 tasks: foods, units, & diets.

**Acceptance Criteria (AC):**
- **AC1.** The food list starts with about 600 common foods from USDA FoodData Central (SR Legacy, public domain), loaded by SQL. Each food is in one of the 14 categories & has a row for each diet that excludes it. The starter units include "piece" & "pinch".
- **AC2.** I can add a food with a name (up to 100 characters), a category, & a tick for each diet that excludes it. The category is one of 14: Vegetables, Fruits, Herbs & spices, Grains & pasta, Fish & seafood, Meat, Dairy & eggs, Fats & oils, Bread & baked goods, Legumes, Nuts & seeds, Sauces & soups, Sweets, or Drinks. A category outside these is refused with a message.
- **AC3.** I can rename a food, change its category, & change the diets that exclude it (US27).
- **AC4.** I can add & rename a unit (up to 30 characters).
- **AC5.** I can add a diet with a name (up to 50 characters), an optional description (up to 500 characters), & at least 1 food it excludes. I can rename a diet & change its description.
- **AC6.** A food or unit that a recipe uses can't be deleted. The message says how many recipes use it, like "Flour is used in 12 recipes, so it can't be deleted." A food that is the only food a diet excludes can't be deleted either, & the message says to change or delete the diet first.
- **AC7.** A diet can be deleted. Its exclusions go & the foods stay. A unit or food that nothing uses is gone for good.
- **AC8.** A name that exists already, ignoring capitals, accents, & spaces at the end, is refused with "This food already exists.", "This unit already exists.", or "This diet already exists."
- **AC9.** Only admins can open these pages (US19).

## Non-Functional Requirements (Must: the brief's General Requirements & what the app must never do)

Rules for every page, not stories. Each "Measurable as" works as its Acceptance Criteria. NFR1 to NFR10 are the brief's General Requirements. NFR11 to NFR19 are what the app must never do.

| # | Requirement | Measurable as |
|---|---|---|
| NFR1 | Responsive design | Every page works from 360 px to 1920 px wide with no sideways scrolling, & the planner turns into a list per day on a phone |
| NFR2 | Form validation in the browser | Every required field, format, length, & range is checked before sending, with a message under the field |
| NFR3 | Form validation on the server | Every check runs again on the server, so a form sent with the browser checks switched off is refused the same way. Number fields follow the database: servings (recipes & planned recipes) 1 to 255, cooking time 1 to 65,535 minutes, quantity above 0 with up to 3 decimals & at most 99,999.999, step number from 1. A value outside shows a message under the field, never a database error. Tested by sending 0, -1, 256, & 0.0001 with the browser checks switched off |
| NFR4 | Hashed passwords | `password_hash()` on save, `password_verify()` on login. A password is never stored or shown as typed |
| NFR5 | Session management | Login starts a new session id. Log Out ends the session. Every user page checks the session, & also reads the account's status from the database. No extra time-out: PHP's default session |
| NFR6 | Authorization checks | Every change checks on the server that the recipe, planned meal, or account belongs to the user, or that the user is an admin. Tested by changing the number in the address |
| NFR7 | Safe database queries | Every query uses prepared statements, from the first query |
| NFR8 | Safe output | Every value is saved as typed, & every database or user value is escaped when it is printed, through one shared function, in text, attributes, text boxes, choice lists, & numbers too. A value in an address is URL-encoded first. Tested by: the escape scan finds 0 prints outside the function, & a name like `O'Brien "Quote" <b>x</b> & Co` shows as typed on every page & Edit form, appears in the page source as `&#039; &quot; &lt;b&gt; &amp;`, & is stored as typed |
| NFR9 | Changes by POST | Every action that changes data is a form sent by POST. Links only show data. Log Out is a link: it ends the session & changes no data. No token against forged posts (a possible later addition) |
| NFR10 | Database | MySQL, with `utf8mb4` & `utf8mb4_general_ci`. The exported `.sql` is in the project folder |
| NFR11 | Private data kept to the minimum | No health data is stored. The diets a user ticks in the filter are not saved. All data in the course version is invented |
| NFR12 | No secret on a page | No password, token, or reset link is ever shown on a page |
| NFR13 | Information, not medical advice | Diet information is shown as information, never as medical advice |
| NFR14 | Confirm before delete | Every delete asks for confirmation first |
| NFR15 | Images & text with rights | Every image & text has permission or credit, with its source & license noted |
| NFR16 | No ads | No page shows ads |
| NFR17 | Users' data stays private | Users' data is never sold or passed on to anyone |
| NFR18 | Never "safe" | No page calls a meal "safe" for an allergy or condition |
| NFR19 | No silent data loss | No change or update wipes a user's recipes or plans without the user's own action. A recipe deleted by its author or an admin (US12, US20) is taken out of every plan that holds it, & the confirm popup says how many planned meals hold it |

---

# SHOULD

### US30 — Change my password · Should

As a user, I want to change my password, so that I can keep my account safe.

**Acceptance Criteria (AC):**
- **AC1.** The form asks for the current password, the new one, & a confirmation, with the Sign Up password rule.
- **AC2.** A wrong current password changes nothing & shows a message.

### US31 — Filter by cooking time · Should · brief nice-to-have

As a busy user, I want to show only recipes under a time limit, so that I find a meal that fits my evening.

**Acceptance Criteria (AC):**
- **AC1.** The Time filter offers Any, Up To 15 Minutes, Up To 30 Minutes, Up To 45 Minutes, Up To 1 Hour, Up To 2 Hours, & Over 2 Hours. Choosing one shows only recipes with a cooking time in that range, such as 30 minutes or less for Up To 30 Minutes (the brief's "cooking time", US13).
- **AC2.** The filter works together with search & the dietary type filter.

### US32 — See nutrition per serving · Should

As a user, I want to see a recipe's nutrition per serving, so that I can plan meals that fit my needs.

**Future build:** needs nutrient columns on foods, a weight of one piece for each food, & a base amount for each unit.

**Acceptance Criteria (AC):**
- **AC1.** The recipe page shows calories, protein, fat, carbohydrates, fiber, & sugar per serving, worked out from each food's amounts per 100 g.
- **AC2.** Each ingredient's amount is turned into grams by its unit's base amount, & "piece" by the food's weight of one piece.
- **AC3.** A food with no weight of one piece, used as "piece", or with no nutrient values, shows "Nutrition incomplete: 1 onion has no weight." instead of a wrong number.
- **AC4.** The values change when the recipe is edited.
- **AC5.** A short note says the values are estimates & not medical advice.

### US33 — Nutrition per day in the planner · Should

As a user, I want to see the total nutrition of each planned day, so that I can see how my week adds up.

**Future build:** needs the nutrient columns of US32.

**Acceptance Criteria (AC):**
- **AC1.** Each day in the planner shows its total calories, protein, fat, carbohydrates, fiber, & sugar.
- **AC2.** The totals count one serving of each recipe in a meal.

### US34 — Search by ingredient · Should

As a user, I want to search by an ingredient, so that I find recipes with food I already have.

**Acceptance Criteria (AC):**
- **AC1.** Searching "lentils" also lists recipes that use a food whose name contains the word "lentils".

### US35 — Instruction details · Should

As a user, I want to give each instruction a technique, a difficulty, & the ingredients it uses, so that the app can show how hard a recipe is.

**Future build:** needs a technique list, a technique column & a difficulty column on instructions, & a link between an instruction & the ingredients it uses.

**Acceptance Criteria (AC):**
- **AC1.** Each instruction row can have a technique from the technique list (wash, peel, cut, fry…), a difficulty (1 to 3), & the ingredients it works on.
- **AC2.** Choosing a technique fills in its suggested minutes & difficulty, & I can change both.
- **AC3.** An instruction can only use ingredients of the same recipe, checked on the server too. An instruction with no ingredients is allowed (heating the oven).
- **AC4.** The recipe page shows each instruction's technique & ingredients, & a difficulty for the recipe, worked out from its instructions.
- **AC5.** Removing an ingredient that an instruction works on is refused until the instruction no longer uses it.
- **AC6.** The recipe's difficulty is the highest difficulty of its instructions.

### US36 — Connect with another user · Should

As a user, I want to connect with another user & choose what I share with them, so that we can plan meals together.

**Future build:** needs a table for invites & permissions (the sharing build). Only users have profiles, so a person who doesn't log in has no home.

**Acceptance Criteria (AC):**
- **AC1.** I can invite another user, & the invited user can accept or decline.
- **AC2.** For each connected user, I choose what I share, like my dietary needs (US37).
- **AC3.** I can see my connections, change what I share with each one, & end a connection.
- **AC4.** A connected user sees only what I chose to share, checked on the server.
- **AC5.** Ending a connection asks for confirmation in the site's own popup, & says what stops being shared. Both accounts stay.
- **AC6.** A connection ends when either account is deleted.

### US37 — Share my dietary needs with a connected user · Should

As a user, I want to share my dietary needs with a connected user, so that their plan can consider what I can't or won't eat.

**Future build:** needs the table for invites & permissions of US36, & a place to keep each user's diets (the diets are ticked in the filter by hand today).

**Acceptance Criteria (AC):**
- **AC1.** I can choose which diets (Vegan, Gluten-free, & so on) I share with a connected user.
- **AC2.** I can stop sharing one diet or all of them. The diets themselves stay in the list.
- **AC3.** My shared diets are shown only to the connected users I chose, & to nobody else, admins included.
- **AC4.** The page says that the values are not medical advice.

### US38 — Look after public rules · Should

As an admin, I want to add, edit, & delete the public rules, so that everyone can hold the same well-made rule.

**Future build:** needs tables for rules, their clauses, & who holds a rule.

**Acceptance Criteria (AC):**
- **AC1.** The admin can add & edit a public rule: a name, a reason (Allergy, Medical, Ethical, or Taste), a logic (Limit, Preference, Aversion, or Exclusive), a scope (Serving, Dish, Meal, Day, or Week), & 1 or more clauses, & remove a clause, while 1 stays.
- **AC2.** A clause is about one content label, diet, nutrient, or food, with a comparison (=, <, >, ≤, ≥), a quantity, & a unit.
- **AC3.** An admin can delete a rule that nobody holds. Its clauses go with it. A rule that users hold can't be deleted: the popup says how many users hold it & offers only Close. Once private rules exist (US65), each holder gets a private copy instead.
- **AC4.** Delete asks for confirmation in the site's own popup, & says how many users hold the rule.

### US39 — Say which connected users eat a meal · Should

As a user, I want to say which connected users eat a meal, & see where the plan breaks a diet they shared, so that everyone at the table can eat what is served.

**Future build:** needs the table for invites & permissions of US36, & a table of who eats each meal.

**Acceptance Criteria (AC):**
- **AC1.** For a meal, I pick the connected users who eat it. Only my own connected users can be picked, checked on the server.
- **AC2.** I can take a user off a meal.
- **AC3.** The planner marks a meal that holds a recipe breaking a diet one of its diners shared. The mark says which user & which diet.
- **AC4.** A meal with no diners shows the note "No diners yet: not checked.", never no mark.
- **AC5.** A diner who shared no diets shows "Not checked: [name] has shared no diets.", never no mark.
- **AC6.** The page never calls a plan "safe" for an allergy.
- **AC7.** Removing a meal, or ending a connection, removes the diner rows with it.

### US40 — An "Other" meal with a title · Should

As a user, I want a meal time called Other with a title, so that I can plan a meal that isn't breakfast, lunch, or dinner.

**Future build:** needs "Other" in the meal time list & a title column on meals (the meal time is a list of 3 today).

**Acceptance Criteria (AC):**
- **AC1.** Add To Planner offers Other beside Breakfast, Lunch, & Dinner.
- **AC2.** An Other meal is named by an optional title on the meal, like "Afternoon snack".

### US41 — Post a recipe without my name · Should

As a user, I want to post a recipe as "Anonymous", so that I can share it without my name on it.

**Future build:** needs a column on recipes that hides the author's name.

**Acceptance Criteria (AC):**
- **AC1.** The recipe form has a choice to show my name or "Anonymous" as the author.
- **AC2.** Cards & the recipe page show "Anonymous" when it is chosen.
- **AC3.** I can still edit & delete the recipe, as its owner.
- **AC4.** An admin sees the real owner, because an admin can edit & delete any recipe (US20).

### US42 — Delete an account · Should

As an admin, I want to delete a user's account when its owner asks, so that the owner's data is erased. It is built only after every Must story works.

**Acceptance Criteria (AC):**
- **AC1.** Delete is in 2 places, each apart from the other buttons: the bin at the end of the user's row on the Users list, & the "Delete This User" row on the admin's view of the user's Profile.
- **AC2.** A popup asks for the admin's own password & says what goes & what stays: the account & its planned meals go. Its recipes stay, with "Author removed" as the author.
- **AC3.** The admin's own account & the last active admin can't be deleted: the popup says why & offers only Close.
- **AC4.** After the delete, the account can't log in, & a message confirms the delete.

### US43 — Look after content labels · Should

As an admin, I want to add & rename content labels & set which label sits inside which, so that a rule about a wide label (Nuts) catches every food inside it.

**Future build:** needs tables for content labels, for the labels of each food, & for a label inside a wider label.

**Acceptance Criteria (AC):**
- **AC1.** The admin can add a label & rename one. Each name is unique, ignoring capitals. A label that nothing uses can be deleted. A used one is refused, & the message says what uses it, like "Please take it off those foods first."
- **AC2.** The admin can put a label inside 1 or more wider labels (Peanuts inside Nuts & Legumes), & take a label out of a wider label again.
- **AC3.** A loop is refused with a message (Nuts inside Peanuts, while Peanuts is inside Nuts).

---

# COULD (the wishlist: Acceptance Criteria are written when a story is chosen)

| ID | Story |
|---|---|
| US44 | As a user, I want a cooking guide with timers, so that I can follow a recipe while I cook. Future build: needs a minutes column on instructions (US71). |
| US45 | As a user, I want to enter the foods I have at home & see recipes I can make, so that I waste less food. Future build: needs a table of the foods a user has at home. |
| US46 | As a user, I want to see the price of a meal, so that I stay within my budget. Future build: needs a price column on foods & a price per unit. |
| US47 | As a user, I want to see which tools a recipe needs, so that I know how much I must wash. Future build: needs a tools table linked to recipes. |
| US48 | As a user, I want my own meal times, so that I can plan snacks & other meals my way. Future build: needs a meal times table (the meal time is a list of 3 today) |
| US49 | As a user, I want the app to suggest a plan from my tastes & rules, so that planning takes less energy. Future build: needs the rules & sharing tables of US36 to US38. |
| US50 | As a user, I want a shopping list from my plan, so that I buy only what I need |
| US51 | As a user, I want private recipes & drafts with notes, so that some stay only mine & I can write down an idea before I have every detail. Future build: needs a visibility column & a notes column on recipes. When a private recipe exists, an admin's Delete offers 2 choices: "Remove from the public list" & "Remove everywhere" (for harmful, unlawful, or copied content) |
| US52 | As a user, I want missing foods looked up from an outside food database, so that food data stays up to date. Future build: needs a column on foods for the outside food's number. |
| US53 | As a user, I want to export & import my recipes & plans as a JSON file, so that I never lose them & can move them |
| US54 | As a user, I want to change a recipe's servings & see the amounts change, so that I can cook for more or fewer people |
| US55 | As a user, I want to copy a planned day, so that I can repeat a good day quickly |
| US56 | As a user, I want to mark a recipe in a meal cooked, eaten, skipped, or thrown away, so that I know what I really ate. Future build: needs a status column on meals_recipes. |
| US57 | As a user, I want to rate each recipe in a meal I ate, so that I remember which recipes were good. Future build: needs a ratings table. |
| US58 | As a user, I want to drag a meal to another slot, so that changing my week is quick |
| US59 | As a user, I want a picture on my profile, so that I am easy to tell apart. Future build: needs a picture column on users. |
| US60 | As a user, I want a "may contain" level on a food's content label, so that I know about traces. Future build: needs the label tables of US43. |
| US61 | As a user, I want a rule's waiting hours & a profile's dates, so that a rule can apply for a time only. Future build: needs the rules tables of US38. |
| US62 | As a user, I want to keep my connections & rules only on my own computer, so that my health data never leaves it. Future build: needs the connections of US36 & the rules of US38 first. |
| US63 | As a user, I want one family login shared by several family members, so that the whole family can use one account. Future build: needs profiles for people who don't log in (today only users have profiles) & a login for each family member. |
| US64 | As a user, I want my consent to keeping health data recorded with its date, & to take it back, so that I stay in control of my data. Future build: needs a table or a date column for a user's consent. |
| US65 | As a user, I want to write my own private rules for a connected user, & ask for one to be made public, so that a need no public rule covers is still respected (the same parts as a public rule, stored encrypted by the server, & never shown to others). A deleted public rule becomes a private copy for each user who holds it. Future build: needs the rules tables of US38. |
| US66 | As a user, I want to sort recipes by how many ratings they have, so that I find the recipes others cook most. Future build: needs the ratings table of US73. |
| US67 | As a user, I want to choose the day my week starts on, so that the planner shows my week the way I plan it |
| US68 | As an admin, I want to add, rename, & delete the items of the lists the forms offer (meal times, techniques, & nutrients), so that a missing item needs no developer. An item is deleted only when nothing uses it, & Breakfast, Lunch, & Dinner never. Units are in US29. Future build: needs those lists as tables |
| US69 | As a user, I want my own edited version of a recipe in my meal, so that the meal is made my way. A public recipe is never changed, so my version is saved as a new recipe of mine |
| US70 | As a user, I want to show only recipes under a calorie limit, so that I find a meal that fits my day. Future build: needs nutrient columns on foods (US32) |
| US71 | As a user, I want to see hands-on & waiting time for each step, so that I can choose a meal that takes little of my time. Future build: needs a minutes column on instructions & a hands-on or waiting choice |
| US72 | As a user, I want to add a description to my recipe, so that readers know what the recipe is. Future build: needs a description column on recipes |

### Could stories with Acceptance Criteria already written

### US73 — Rate a recipe · Could

As a user, I want to give a recipe 1 to 5 stars, so that I remember what I like & good recipes are easy to find.

**Future build:** needs a ratings table.

**Acceptance Criteria (AC):**
- **AC1.** Any logged-in user can rate a recipe on its page, at any time. A user rates each recipe once, & can change or remove the rating later. A removed rating no longer counts in the average.
- **AC2.** Cards & the recipe page show the average & the number of ratings.
- **AC3.** A user can't rate their own recipe.
- **AC4.** When an account is deleted, its stars still count, with no name.

---

# WON'T

Social features (following, comments, reviews) · Symfony, Angular, & TypeScript · Live shop prices · A 3rd brief nice-to-have (the brief allows 2) · Email of any kind, including password reset & reminders · Recipe import from website links · Reading ingredients from free text · Unit merging & conversion between systems · Photo text reading & barcode scanning · Automatic suggestions & automatically written recipes · Several languages · Calendar sync, outside logins, payments, & subscriptions · A phone app, offline mode, & live sync · Sharing by a public link · Themes, dark mode, & PDF export libraries.

Drag & drop in the planner is Could (US58). "May contain" on a food's content label is Could (US60).

## Stories that became Won't

A story that clashes with a decision stays here with its reason. Acceptance Criteria are not written for a Won't story.

### US74 — Add a missing food · Won't

As a user, I want to add a food that isn't in the list, so that I can still write my recipe.

**Why Won't:** Only admins add foods. A food a user adds has no diet that excludes it, so it fits every diet, & a recipe with chicken could show under Vegan. The recipe form has no way to type a new food, & a row with no food shows "Please pick a food from the list." (US9 AC4). Admins add foods in US29.

### US75 — The planner opens after login · Won't

As a user, I want to see my week right after logging in, so that I know what to cook today.

**Why Won't:** After logging in, a user lands on Recipes & an admin on the Admin Panel (US1 AC7, US28 AC3), by the access check.

### US76 — Check new foods · Won't

As an admin, I want to see who added each food & check it, so that I can trust the food list.

**Why Won't:** Only admins add foods, so no food from a user waits for a check. The foods table has no columns for who added a food, who checked it, or its source.

### US77 — Correct & merge foods · Won't

As an admin, I want to correct or merge foods & add their other names, so that values stay right & no food is listed twice.

**Why Won't:** Merging a food means pointing every ingredient to another food, & the 10 tables have no support for that. Editing & deleting foods is in US29. Other names for a food have no column.

### US78 — Plan a meal of several dishes · Won't

As a user, I want to plan a meal of several dishes, each made of 1 or more recipes, so that a whole dinner, like a roast with its sauce & potatoes, stays together as one meal.

**Why Won't:** Covered by adding several recipes to one meal (US14).

---

---

## Brief → story trace

| The brief asks for | Stories |
|---|---|
| Registration & login | US1, US2, US3 |
| Browse all recipes | US4 |
| Recipe details: ingredients, instructions, cooking time, dietary type | US5, US13 |
| Create own recipes, with images | US8, US9, US10 |
| Edit & delete own recipes | US11, US12 |
| Add recipes to the weekly planner | US14 |
| View the weekly planner | US15 |
| Edit & remove planned meals | US16, US17 |
| Filter by dietary type | US7, US27, US29 |
| Update or edit the profile | US18 |
| Admin authentication | US19 |
| Admin panel (the Admin Panel, a key page) | US28 |
| Full CRUD on all recipes | US20, US21 |
| User management | US22, US23, US24, US25 |
| View all meal plans | US26 |
| Responsive design | NFR1 |
| Form validation, client & server | NFR2, NFR3 |
| Basic recipe search | US6 |
| Secure authentication | NFR4, NFR5, US1 AC3 |
| Authorization checks | NFR6, US11, US12, US16, US17, US19 |
| Nice-to-haves (up to 2) | US31 (Should), US73 (Could, future build) |
| MySQL | NFR10 |
| At least 10 stories for user & admin roles (the course's kickoff) | 29 Must stories: 18 for visitors & users, 11 for admins |
