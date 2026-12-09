# User Stories

## How to read this

- **User Story (US):** "As a [user type], I want to [action], so that [benefit]."
- **Acceptance Criteria (AC)** say when a story is done. Each one can be tested with a clear yes or no by someone who didn't build it, & is numbered per story ("US8 AC3").
- **The 4 groups:** **Must** (the brief & a working app, built first), **Should** (high value, easy in our time), **Could** (the wishlist), & **Won't** (not built).
- **Non-Functional Requirements (NFR)** are rules for every page, & include what the app must never do.
- **Numbers run in group order:** every Must lower than every Should, every Should lower than every Could. Inside a group: the visitor, the user, then the admin.
- **UC** names the use case the story comes from (`../3_usecases/usecases.md`).
- **Terms** are the data model's: a recipe has **ingredients** (each picks a **food** from a shared list, with a quantity & a unit) & **instructions** (in order, each hands-on or waiting). A food fits **diets** (Vegan, Gluten-free) & holds **content labels** (Nuts, Meat). "Label" means a content label only. A **dietary type** is the brief's word for a diet, kept on pages. A **meal** is a date & a meal time with 1 or more **dishes**, & a dish holds 1 or more recipes. In Must, every planned meal is 1 dish of 1 recipe, & several dishes come with US44 (Should). A **person** eats & has a **role** (User, Admin, Family, or Guest). A **rule** (Should) is a dietary need that people hold.

## Overview

| Group | Numbers |
|---|---|
| **Must** | US1–US29 (29 stories) & NFR1–NFR19 |
| **Should** | US30–US49 (20 stories) |
| **Could** | US50–US75 (26 one-line stories, AC written when one is chosen) |
| **Won't** | 15 items |

---

# MUST

## Visitor

### US1 — Create an account · Must · UC1

As a visitor, I want to create an account, so that I can save my own recipes & plan my meals.

**Acceptance Criteria (AC):**
- **AC1.** The Sign Up form asks for first name, last name, email, password, & password confirmation.
- **AC2.** An email that is already registered shows "An account with this email already exists.", & no second account is made.
- **AC3.** The password has at least 8 characters. A shorter one is refused with a message under the field.
- **AC4.** Every field has a maximum length, checked in the browser & on the server. The numbers are set in the UML step.
- **AC5.** In the database, the password is stored as a hash, never as typed.
- **AC6.** Signing up saves the account & its holder person (first name, last name, role User) in one go. If one part fails, nothing is saved.
- **AC7.** After signing up, I am logged in & see the recipe list.

### US2 — Log in · Must · UC2

As a user, I want to log in with my email & password, so that I can reach my own recipes & plans.

**Acceptance Criteria (AC):**
- **AC1.** Correct details log me in.
- **AC2.** A wrong email or a wrong password shows the same message, "Incorrect email or password.", which doesn't say which one was wrong.
- **AC3.** A blocked account sees a message saying the account is blocked, shown only after a correct password, & is not logged in.
- **AC4.** My role (User or Admin) is read from the account's holder person.

### US3 — Log out · Must · UC2

As a user, I want to log out, so that nobody else on this computer can use my account.

**Acceptance Criteria (AC):**
- **AC1.** Log Out is on every page while I am logged in.
- **AC2.** After logging out, the browser's Back button & any saved address of a user page lead to Log In.

## User: finding recipes

### US4 — Browse all recipes · Must · UC3

As a user, I want to see the recipes of every user, so that I can find new ideas to cook.

**Acceptance Criteria (AC):**
- **AC1.** The recipe list shows every recipe from every user as a card.
- **AC2.** Each card shows the image, title, total time, hands-on time, the diets that every ingredient's food fits, & the author's name.
- **AC3.** A recipe without an image shows the default picture.
- **AC4.** A visitor who opens the recipe list is sent to Log In.

### US5 — See a recipe's details · Must · UC4

As a user, I want to see everything about a recipe, so that I can decide to cook it & follow it.

**Acceptance Criteria (AC):**
- **AC1.** The recipe page shows the image, title, description, servings, diets, & the author.
- **AC2.** It lists every ingredient with its quantity, unit, & food, & every instruction in order with its text, its minutes, & whether it is hands-on or waiting.
- **AC3.** Diets are worked out from the ingredients' foods, never typed in: a recipe fits a diet when every ingredient's food fits it.
- **AC4.** A wrong or deleted recipe address shows "This recipe doesn't exist.", not an error page.

### US6 — Search recipes · Must · UC3

As a user, I want to search for a word, so that I find a recipe without scrolling through all of them.

**Acceptance Criteria (AC):**
- **AC1.** Searching "curry" lists every recipe whose title contains "curry", in capital or small letters.
- **AC2.** No match shows a note & a way back to every recipe.
- **AC3.** The search word stays in the search field after the results load.
- **AC4.** An empty search lists every recipe.
- **AC5.** A search for % or _ finds only titles that contain it.

### US7 — Filter by dietary type · Must · UC3

As a user with a diet, I want to show only recipes of the dietary types I choose, so that I only see recipes that match my diets.

**Acceptance Criteria (AC):**
- **AC1.** The filter lists the diets (Vegan, Vegetarian, Gluten-free, & so on). I tick one or more.
- **AC2.** A recipe shows when every ingredient's food fits every ticked diet. Combinations (Kosher) & amounts over time (salt a day) are not part of this filter (they are rules, US41).
- **AC3.** A recipe with an ingredient whose food has no diets yet is never listed under any diet. A wrong recipe is never shown.
- **AC4.** The page says what was checked ("Every ingredient fits Vegan."), & never calls a recipe "safe".
- **AC5.** The filter works together with the search, stays visible, & can be cleared in one click.
- **AC6.** Several diets can be ticked at once, & a recipe must fit all of them (Vegan & Gluten-free shows only recipes that are both).
- **AC7.** No match shows the same note & way back as the search (US6 AC2), from the same shared part.

## User: writing recipes

### US8 — Add a recipe: the basics · Must · UC5

As a user, I want to add my own recipe with a title, description, servings, & an image, so that I keep it on the site & others can cook it too.

**Acceptance Criteria (AC):**
- **AC1.** The form takes a title, description, servings, & an image. My name is shown as the author.
- **AC2.** Title & servings are required. Servings is a whole number of at least 1. Every field has a maximum length or range, checked in the browser & on the server (set in the UML step).
- **AC3.** A missing or wrong value shows a message under its field, & every typed value stays in the form, including every ingredient & instruction row.
- **AC4.** The image accepts only JPG, PNG, or WebP up to 2 MB (PHP's default upload limit). The server checks the file's real type & saves it under a new name.
- **AC5.** A recipe is saved with at least 1 ingredient (US9) & 1 instruction (US10). The whole recipe is saved in one go: if any part fails, nothing is saved & the form keeps every value.
- **AC6.** After saving, the recipe shows in the recipe list, with me as its owner.
- **AC7.** The form says it is my responsibility to ensure that the image is my own or free to use.

### US9 — Add a recipe: the ingredients · Must · UC5

As a user, I want to pick each ingredient from the food list with a quantity & a unit, so that the recipe's diets can be worked out.

**Acceptance Criteria (AC):**
- **AC1.** While I type at least 2 letters of a food's name in an ingredient row, foods whose name contains them appear, & I pick one.
- **AC2.** Each row has a quantity (more than 0) & a unit from the unit list.
- **AC3.** I can add, remove, & reorder ingredient rows, & the order is kept.
- **AC4.** A missing food can be added from the form (US13).
- **AC5.** Every ingredient picks a food, & there is no typed name beside it. A note like "sifted" or "chopped" goes in an instruction (US39).

### US10 — Add a recipe: the instructions · Must · UC5

As a user, I want to write each instruction with its minutes & whether it is hands-on or waiting, so that the app works out how much time a recipe needs from me.

**Acceptance Criteria (AC):**
- **AC1.** Each instruction row has its text, its minutes, & a choice of hands-on (preparing, active cooking) or waiting (baking, resting).
- **AC2.** Text & minutes are required for every row, & minutes is a whole number.
- **AC3.** I can add, remove, & reorder instruction rows, & the order is kept.

### US11 — Edit my own recipe · Must · UC5

As a user, I want to change my own recipe, so that I can fix mistakes or improve it.

**Acceptance Criteria (AC):**
- **AC1.** Edit shows only on my own recipes.
- **AC2.** The form opens with every current value filled in, including every ingredient & instruction row, & keeps the old image if I choose no new one. I can also remove the image, & the default picture shows.
- **AC3.** Opening the edit address of someone else's recipe is refused on the server, & nothing changes.
- **AC4.** Planned dishes that use the recipe show its new title: saving an edit also updates the copied title in every dish that uses the recipe.

### US12 — Delete my own recipe · Must · UC6

As a user, I want to delete my own recipe, so that a recipe I no longer want doesn't show to everyone.

**Acceptance Criteria (AC):**
- **AC1.** Delete shows on my own recipes. The owner or an admin can delete a recipe.
- **AC2.** Delete asks for confirmation in the site's own popup.
- **AC3.** After deleting, the recipe, its ingredients, its instructions, & its image are gone from every list, & a message confirms it.
- **AC4.** A recipe in a planned dish stays in its dish with the title it had & the note "Recipe no longer exists.".
- **AC5.** Deleting someone else's recipe is refused on the server, even when the number in the form is changed. An admin can delete any recipe (US21).

### US13 — Add a missing food · Must · UC5

As a user, I want to add a food that isn't in the list, so that I can still write my recipe.

**Acceptance Criteria (AC):**
- **AC1.** The food list starts with common foods & their diets, loaded by SQL.
- **AC2.** A food that isn't in the list is added by its name only, & has no diets.
- **AC3.** Before it is saved, foods with a close name are shown (the same letters ignoring capitals & spaces, or up to 2 letters different: "Zuchini" finds Zucchini, "Tomatoe" finds Tomato, & "ONIONS " finds Onions), & I pick one or confirm a new food.
- **AC4.** A recipe that uses a food with no diets is hidden from every diet filter (US7) until an admin sets the food's diets (US28). The form tells me so.

### US14 — See hands-on & waiting time · Must · UC4, UC5

As a user with little energy, I want to see how much time a recipe needs from me, so that I can choose a meal I can manage today.

**Acceptance Criteria (AC):**
- **AC1.** Hands-on time is the sum of the hands-on instructions' minutes, & waiting time the sum of the waiting instructions'.
- **AC2.** The card shows the hands-on & total time. The recipe page shows the hands-on, waiting, & total time.
- **AC3.** The total time (the brief's "cooking time") counts instructions one after another, & the page says so.
- **AC4.** The times are worked out when shown, so they change when the recipe is edited.

## User: planner

### US15 — Add a recipe to my planner · Must · UC7

As a user, I want to add a recipe to a date & a meal time, so that I can plan my week ahead (the brief's example: "my Monday dinner slot").

**Acceptance Criteria (AC):**
- **AC1.** Add To Planner on a recipe asks for a date, a meal time (Breakfast, Lunch, or Dinner), & servings, with the recipe's servings filled in. Servings is a whole number of at least 1.
- **AC2.** After saving, the recipe shows in my planner in that slot as a new meal of 1 dish with this recipe. A slot can hold more than one meal. Several dishes in one meal come with US44 (Should).
- **AC3.** The meal, its dish, & the recipe's row are saved together: when one of them fails, none is kept, & a message says so.
- **AC4.** Any date can be chosen, past dates included, so a forgotten meal can be added afterwards. The date must be a real date.

### US16 — See my weekly planner · Must · UC8

As a user, I want to see my planned meals for a week, so that I know what to shop for & cook.

**Acceptance Criteria (AC):**
- **AC1.** The planner shows each meal on its date & meal time, with its recipes & their servings (the brief's own example: recipe name, date, & meal time). A meal's title & its dishes show with US44 (Should).
- **AC2.** It shows one week with breakfast, lunch, & dinner for each day (the week starts on Monday. Choosing another first day is a Could, US73).
- **AC3.** I can move to the next & the previous week.
- **AC4.** It shows only my own meals.
- **AC5.** A week with no meals shows a note & a link to the recipes.

### US17 — Change a planned meal · Must · UC9

As a user, I want to change a planned meal, so that my plan follows my real week.

**Acceptance Criteria (AC):**
- **AC1.** Each meal has an Edit, which opens its date, meal time, recipe, & servings. After saving, the whole meal shows in its new slot.
- **AC2.** I can change the servings of the meal's recipe. Servings is a whole number of at least 1.
- **AC3.** Someone else's meal can't be changed, even by its address.
- **AC4.** Edit can change the meal's recipe to another recipe, picked in the form, & the meal keeps its slot unless I change it. With US44 (Should), the same Edit reaches every dish & recipe of the meal.

### US18 — Remove a meal from my planner · Must · UC9

As a user, I want to remove a planned meal, so that my plan only shows what I will really cook.

**Acceptance Criteria (AC):**
- **AC1.** Each meal has a Remove, with a confirm popup. Removing a single dish or recipe comes with US44 (Should).
- **AC2.** After removing, the planner no longer shows the meal, & the recipe itself is unchanged.
- **AC3.** When a meal is removed, its dishes & their recipe rows go with it. The recipes themselves stay.
- **AC4.** Removing someone else's meal is refused on the server, even when the number in the form is changed.

## User: profile

### US19 — Update my profile · Must · UC10

As a user, I want to change my first name, last name, & email, so that my account details stay correct.

**Acceptance Criteria (AC):**
- **AC1.** The Profile page shows my current details in a form, with the same checks as Sign Up. The names are my holder person's, the email is the account's.
- **AC2.** An email that belongs to another account is refused with a message.
- **AC3.** After saving, the new details show.

## Admin

### US20 — Admin access · Must · UC2

As an admin, I want admin pages that only admins can open, so that users can't change what isn't theirs.

**Acceptance Criteria (AC):**
- **AC1.** An admin logs in on the same Log In page & then sees the admin links.
- **AC2.** A visitor who opens an admin page by its address is sent to Log In, & a user to the recipe list.
- **AC3.** The role is read from the database on every admin page, so a changed role takes effect on the next task performed: the next search, use of a filter, or page load.
- **AC4.** The exported `.sql` holds at least 1 admin account, so admin login can be tested.

### US21 — Edit or delete any recipe · Must · UC11

As an admin, I want to edit or delete any user's recipe, so that wrong or unsuitable recipes can be fixed or deleted.

**Acceptance Criteria (AC):**
- **AC1.** Edit & Delete show on every recipe for an admin.
- **AC2.** They use the same form & popup as a user's own recipe.
- **AC3.** After an admin's edit, the recipe still belongs to its owner.
- **AC4.** Delete works as in US12. Planned dishes keep the title.
- **AC5.** Once private recipes exist (US57, Could), Delete offers 2 choices: "Remove from the public list" (the recipe leaves every list & stays only for the people who planned it) & "Remove everywhere" (for harmful, unlawful, or copied content: it works as AC4). An admin can also delete a private recipe, but never a person's private rules or people.

### US22 — Add a recipe as admin · Must · UC11

As an admin, I want to add recipes too, so that the site has content from the start ("full CRUD on all recipes").

**Acceptance Criteria (AC):**
- **AC1.** New Recipe works for an admin as for a user (US8–US10), & the admin is the recipe's owner.

### US23 — See every user · Must · UC12

As an admin, I want a list of every user, so that I know who uses the site.

**Acceptance Criteria (AC):**
- **AC1.** The Users list shows each user's first & last name (the holder person's), email, role, & status (Active or Blocked).

### US24 — Create a user · Must · UC12

As an admin, I want to create an account for someone, so that I can help a person who can't sign up.

**Acceptance Criteria (AC):**
- **AC1.** The form has the same fields & checks as Sign Up, plus the role (User or Admin).
- **AC2.** Saving creates the account & its holder person together.
- **AC3.** The new user can log in with the password set, & isn't asked to change it.

### US25 — Edit a user · Must · UC12

As an admin, I want to correct a user's details, so that accounts stay correct.

**Acceptance Criteria (AC):**
- **AC1.** Edit opens the user's current details, with the same checks as the profile.
- **AC2.** The admin can change the user's role between User & Admin.
- **AC3.** The last active admin can't lose the admin role.

### US26 — Block or unblock a user · Must · UC13

As an admin, I want to block an account, & unblock it again, so that misuse can be stopped without losing the account.

**Acceptance Criteria (AC):**
- **AC1.** Block & Unblock ask for confirmation, & the list shows the new status.
- **AC2.** A blocked user can't log in, & one who is logged in is logged out on their next page.
- **AC3.** An admin can't block their own account.

### US27 — See every meal plan · Must · UC14

As an admin, I want to see the planned meals of every user, so that I know what users are planning.

**Acceptance Criteria (AC):**
- **AC1.** The Meal Plans page shows each meal with its user, date, meal time, & recipes. A meal's title & its dishes show with US44 (Should).
- **AC2.** It can be narrowed to one user, & shows one week at a time, with the planner's week buttons.
- **AC3.** It is read only.
- **AC4.** It shows no diners, rules, or other personal data, only what the brief names: what users are planning.

### US28 — Set a food's diets · Must · UC17

As an admin, I want to set which diets a food fits, so that the diet filter never relies on missing or wrong diets.

**Acceptance Criteria (AC):**
- **AC1.** The admin sees a list of every food that has no diets yet.
- **AC2.** The admin can set the diets of any food from the diet list, & take a diet off again.
- **AC3.** After saving, the recipes that use the food count for the diet filter (US7) on the next task performed: the next search, use of a filter, or page load.
- **AC4.** A food or a diet that nothing uses can be deleted, with Should's food & diet pages (US38, US48). A used one is refused, & the message says what uses it. A diet that is wrong for a food is taken off the food.
- **AC5.** Ticking Vegan also ticks Vegetarian. The starter list follows the same rule: every vegan food is also Vegetarian.
- **AC6.** A mistyped food name is corrected with the food check (US37, Should).

### US29 — Admin Panel · Must · UC12

As an admin, I want one page with every admin task & what waits for me, so that I can manage recipes & users from one place (the brief: "an admin panel for managing recipes and users").

**Acceptance Criteria (AC):**
- **AC1.** The admin link in the Navbar opens the Admin Panel. Only admins see the link, & the server refuses everyone else (US20).
- **AC2.** It links to every admin page: users (US23), recipes (US21), meal plans (US27), & foods' diets (US28), & each Should admin page once it is built.
- **AC3.** It shows how many items wait: foods with no diets, & in Should, foods to check (US37).
- **AC4.** The counts are read from the database each time the page opens.
- **AC5.** After logging in, an admin lands on the Admin Panel.

## Non-Functional Requirements (Must: the brief's General Requirements & what the app must never do)

Rules for every page, not stories. Each "Measurable as" works as its Acceptance Criteria. NFR1 to NFR10 are the brief's General Requirements. NFR11 to NFR19, & NFR4 & NFR6 to NFR9, say what the app must never do.

| # | Requirement | Measurable as |
|---|---|---|
| NFR1 | Responsive design | Every page works from 360 px to 1920 px wide with no sideways scrolling, & the planner turns into a list per day on a phone |
| NFR2 | Form validation in the browser | Every required field, format, length, & range is checked before sending, with a message under the field |
| NFR3 | Form validation on the server | Every check runs again on the server, so a form sent with the browser checks switched off is refused the same way |
| NFR4 | Hashed passwords | `password_hash()` on save, `password_verify()` on login. A password is never stored or shown as typed |
| NFR5 | Session management | Login starts a new session id. Log Out ends the session. Every user page checks the session, & also reads the account's status from the database. No extra time-out: PHP's default session, as in the classwork |
| NFR6 | Authorization checks | Every change checks on the server that the recipe, planned meal, account, person, person's rule, or dish's diners belong to the user, or that the user is an admin. Tested by changing the number in the address |
| NFR7 | Safe database queries | Every query uses prepared statements, from the first query |
| NFR8 | Safe output | Every value is saved as typed, & every database or user value is escaped when it is printed, through one shared function, in text, attributes, text boxes, choice lists, & numbers too. A value in an address is URL-encoded first. Tested by: the escape scan finds 0 prints outside the function, & a name like `O'Brien "Quote" <b>x</b> & Co` shows as typed on every page & Edit form, appears in the page source as `&#039; &quot; &lt;b&gt; &amp;`, & is stored as typed (Coding rules 8.7a, 13.12, & 13.13) |
| NFR9 | Changes by POST | Every action that changes data is a form sent by POST. Links only show data. Log Out is a link, as in the classwork: it ends the session & changes no data. No token against forged posts, as in the classwork (an expansion after grading) |
| NFR10 | Database | MySQL, as the trainer requires, with `utf8mb4` & `utf8mb4_general_ci`. The exported `.sql` is in the project folder (submission guidelines) |
| NFR11 | Private data kept to the minimum | Health data & a person's rules are stored on the server only for a feature that needs them (Should), only what the feature needs, never shared, & deleted with the account. The course version holds invented data only & never goes live. Consent comes before any live use (US70, after grading). Checked at the database design review |
| NFR12 | No secret on a page | No password, token, or reset link is ever shown on a page |
| NFR13 | Information, not medical advice | Nutrition & health information is shown as information, never as medical advice |
| NFR14 | Confirm before delete | Every delete asks for confirmation first |
| NFR15 | Images & text with rights | Every image & text has permission or credit, with its source & license noted |
| NFR16 | No ads | No page shows ads |
| NFR17 | Users' data stays with us | Users' data is never sold or passed on to anyone |
| NFR18 | Never "safe" | No page calls a meal "safe" for an allergy or condition |
| NFR19 | No silent data loss | No change or update wipes a user's recipes or plans without the user's own action. Until private recipes exist (US57), a recipe deleted by its author or an admin (US12, US21) leaves its copied title in every plan |

---

# SHOULD

### US30 — Change my password · Should · UC10

As a user, I want to change my password, so that I can keep my account safe.

**Acceptance Criteria (AC):**
- **AC1.** The form asks for the current password, the new one, & a confirmation, with the Sign Up password rule.
- **AC2.** A wrong current password changes nothing & shows a message.

### US31 — Rate a recipe · Should · UC15 · brief nice-to-have 1

As a user, I want to give a recipe 1 to 5 stars, so that I remember what I like & good recipes are easy to find.

**Acceptance Criteria (AC):**
- **AC1.** Any logged-in user can rate a recipe on its page, at any time. A user rates each recipe once, & can change or remove the rating later. A removed rating no longer counts in the average.
- **AC2.** Cards & the recipe page show the average & the number of ratings.
- **AC4.** When an account is deleted, its stars still count, with no name.

### US32 — Filter by cooking time or calories · Should · UC16 · brief nice-to-have 2

As a busy user, I want to show only recipes under a time or calorie limit, so that I find a meal that fits my evening.

**Acceptance Criteria (AC):**
- **AC1.** Choosing "30 minutes or less" shows only recipes with a total time of 30 minutes or less (the brief's "cooking time", US14 AC3).
- **AC2.** Choosing a calorie limit shows only recipes at or under it per serving (US33). A recipe with incomplete nutrition is left out.
- **AC3.** The filter works together with search & the dietary type filter.

### US33 — See nutrition per serving · Should · UC4

As a user, I want to see a recipe's nutrition per serving, so that I can plan meals that fit my needs.

**Acceptance Criteria (AC):**
- **AC1.** The recipe page shows calories, protein, fat, carbohydrates, fiber, & sugar per serving, worked out from each food's amounts per 100 g.
- **AC2.** Each ingredient's amount is turned into grams by its unit's base amount, & "piece" by the food's weight of one piece.
- **AC3.** A food with no weight of one piece, used as "piece", or with no nutrient values, shows "Nutrition incomplete: 1 onion has no weight." instead of a wrong number.
- **AC4.** The values change when the recipe is edited.
- **AC5.** A short note says the values are estimates & not medical advice.

### US34 — Nutrition per day in the planner · Should · UC8

As a user, I want to see the total nutrition of each planned day, so that I can see how my week adds up.

**Acceptance Criteria (AC):**
- **AC1.** Each day in the planner shows its total calories, protein, fat, carbohydrates, fiber, & sugar.

### US35 — Search by ingredient · Should · UC3

As a user, I want to search by an ingredient, so that I find recipes with food I already have.

**Acceptance Criteria (AC):**
- **AC1.** Searching "lentils" also lists recipes that use the food "lentils", or a food with "lentils" as another name (US38).

### US36 — The planner opens after login · Should · UC2

As a user, I want to see my week right after logging in, so that I know what to cook today.

**Acceptance Criteria (AC):**
- **AC1.** After logging in, a user lands on the planner's current week.

### US37 — Check new foods · Should · UC17

As an admin, I want to see who added each food & check it, so that I can trust the food list.

**Acceptance Criteria (AC):**
- **AC1.** Each food records who added it, who checked it, when it was checked, & the source of its data. Foods added before this story show "Added by: not recorded", & the seeded foods are marked checked.
- **AC2.** The admin sees a list of every food that isn't checked yet.
- **AC3.** The admin can correct a food's name, nutrient values, weight of one piece, diets, & content labels, & then confirm it.
- **AC4.** Confirming saves who checked it & when.
- **AC6.** The food page warns when a food's diets & content labels disagree (Gluten-free with the label Gluten).

### US38 — Correct & merge foods · Should · UC17

As an admin, I want to correct or merge foods & add their other names, so that values stay right & no food is listed twice.

**Acceptance Criteria (AC):**
- **AC1.** The admin can edit a food's name, nutrient values, weight of one piece, diets, & content labels.
- **AC2.** A food that nothing uses can be deleted. A used one is refused, & the message says what uses it. A duplicate is merged instead.
- **AC3.** Merging food A into food B moves every ingredient to B, & A points to B. A food can only be merged into a food that isn't merged itself. The confirm popup names both foods & how many recipes move. A merge can't be undone.
- **AC4.** The admin can add & remove other names of a food (eggplant & aubergine), & searching any of them finds the food.
- **AC5.** Putting a food inside a wider food (Flour → Wheat flour) waits until after grading. Its column stays, unused.

### US39 — Instruction details · Should · UC4, UC5

As a user, I want to give each instruction a technique, a difficulty, & the ingredients it uses, so that the app can show how hard a recipe is.

**Acceptance Criteria (AC):**
- **AC1.** Each instruction row can have a technique from the technique list (wash, peel, cut, fry…), a difficulty (1 to 3), & the ingredients it works on.
- **AC2.** Choosing a technique fills in its suggested minutes & difficulty, & I can change both.
- **AC3.** An instruction can only use ingredients of the same recipe, checked on the server too. An instruction with no ingredients is allowed (heating the oven).
- **AC4.** The recipe page shows each instruction's technique & ingredients, & a difficulty for the recipe, worked out from its instructions.

### US40 — Plan for family & guests · Should · UC18

As a user, I want to add the people I cook for, so that I can plan for everyone at the table.

**Acceptance Criteria (AC):**
- **AC1.** I can add a person to my account with a first name, a last name, & a role of Family or Guest.
- **AC2.** I can see, edit, & remove the people on my account.
- **AC3.** Removing a person removes the person's hold on every rule (the rules stay) & the person's diner rows (the dishes stay) (US41, US43).
- **AC4.** A person belongs to one account only, & is deleted with that account.
- **AC5.** Family & Guest people don't log in.
- **AC8.** Remove asks for confirmation in the site's own popup, & says which rules & diner rows go with the person.

### US41 — Hold dietary rules for a person · Should · UC19

As a user, I want to give a person a dietary rule, so that the plan can respect what that person can't or won't eat.

**Acceptance Criteria (AC):**
- **AC1.** For a person, I can hold a public rule from the public rule list (Vegan, Kosher, US42).
- **AC2.** A rule about a label also covers the labels inside it (a rule on Nuts covers peanuts).
- **AC3.** I can take a rule off a person. The rule stays.
- **AC4.** A person's rules are never shown to other users, admins included, & are deleted with the account.
- **AC5.** The page says that the values are not medical advice.
- **AC6.** Writing my own private rules, & asking for one to be made public, is a Could (US71).

### US42 — Look after public rules · Should · UC20

As an admin, I want to add, edit, & delete the public rules, so that everyone can hold the same well-made rule.

**Acceptance Criteria (AC):**
- **AC1.** The admin can add & edit a public rule: a name, a reason (Allergy, Medical, Ethical, or Taste), a logic (Limit, Preference, Aversion, or Exclusive), a scope (Serving, Dish, Meal, Day, or Week), & 1 or more clauses, & remove a clause, while 1 stays.
- **AC2.** A clause is about one content label, diet, nutrient, or food, with a comparison (=, <, >, ≤, ≥), a quantity, & a unit.
- **AC3.** An admin can delete a rule that nobody holds. Its clauses go with it. A rule that people hold can't be deleted: the popup says how many people hold it & offers only Close. Once private rules exist (US71), each holder gets a private copy instead.
- **AC4.** Delete asks for confirmation in the site's own popup, & says how many people hold the rule.

### US43 — Say who eats each dish · Should · UC21

As a user, I want to say who eats each dish, & see where the plan breaks someone's rules, so that every person at the table can eat what is served.

**Acceptance Criteria (AC):**
- **AC1.** For a meal, I pick the people who eat it, & they are added to every dish of the meal. Only people of my own account can be picked, checked on the server.
- **AC2.** I can take a person off one dish (Ben eats the main dish, but not the dessert).
- **AC3.** A dish added to a meal later gets the people of the meal's other dishes.
- **AC4.** The planner marks a dish, meal, day, or week that breaks a rule held by one of its diners, as the rule's scope says. The mark says which person & which rule.
- **AC5.** A meal with no diners shows the note "No diners yet: not checked.", never no mark.
- **AC6.** A food whose content labels aren't checked yet shows "Not checked: [food] has no labels yet.", never no mark. A food with only a wider label (Nuts) counts as "may break" a rule on a label inside it (Peanuts). A nutrient clause that meets a food with no values shows "Not checked: [food] has no values yet.", never no mark.
- **AC7.** The page never calls a plan "safe" for an allergy.
- **AC8.** Removing a dish or a person removes the diner rows with it.

### US44 — Plan a meal of several dishes · Should · UC7, UC9

As a user, I want to plan a meal of several dishes, each made of 1 or more recipes, so that a whole dinner, like a roast with its sauce & potatoes, stays together as one meal.

**Acceptance Criteria (AC):**
- **AC1.** When the slot already has a meal, Add To Planner lets me choose: the recipe joins that meal as a new dish, or starts a new meal.
- **AC2.** In the planner, I can add a dish to a meal, add a recipe to a dish, & give a meal or a dish an optional title, & change a title later. Each recipe in a dish has its own servings.
- **AC3.** I can swap a recipe in a dish for another recipe, & the other recipes of the dish stay.
- **AC4.** Each recipe in a dish & each dish has its own Remove, with a confirm popup.
- **AC5.** Removing the last recipe of a dish removes the dish, & removing the last dish of a meal removes the meal.
- **AC6.** The planner (US16) & Meal Plans (US27) show each meal's title & its dishes in order, each dish with its recipes.
- **AC7.** Meals planned before this story stay as they are: each shows as a meal of 1 dish, & nothing is saved again.
- **AC8.** Every part of a meal can be changed from its Edit: its date, meal time, & title, each dish's title & recipes (add, swap, or remove), & each recipe's servings.

### US45 — An "Other" meal with a title · Should · UC7

As a user, I want a meal time called Other with a title, so that I can plan a meal that isn't breakfast, lunch, or dinner.

**Acceptance Criteria (AC):**
- **AC1.** Add To Planner offers Other beside Breakfast, Lunch, & Dinner.
- **AC2.** An Other meal is named by the meal's title (US44 AC2), like "Afternoon snack".

### US46 — Post a recipe without my name · Should · UC4, UC5

As a user, I want to post a recipe as "Anonymous", so that I can share it without my name on it.

**Acceptance Criteria (AC):**
- **AC1.** The recipe form has a choice to show my name or "Anonymous" as the author.
- **AC2.** Cards & the recipe page show "Anonymous" when it is chosen.
- **AC3.** I can still edit & delete the recipe, as its owner.

### US47 — Delete an account · Should · UC12

As an admin, I want to delete a user's account when its owner asks, so that the owner's data is erased.

**Acceptance Criteria (AC):**
- **AC1.** Delete is on the admin's Edit User page (US25), apart from the other buttons.
- **AC2.** A popup asks for the admin's own password & says what goes & what stays: the account, its people, & its planned meals go. Its public recipes stay with "Anonymous" as the author, & its ratings stay with no name.
- **AC3.** The admin's own account & the last active admin can't be deleted: the popup says why & offers only Close.
- **AC4.** After the delete, the account can't log in, & a message confirms the delete.

### US48 — Look after the diets list · Should · UC17

As an admin, I want to add a diet & correct a diet's name, so that the diet filter lists every diet users need.

**Acceptance Criteria (AC):**
- **AC1.** The admin can add a diet & rename one. Each name is unique, ignoring capitals.
- **AC2.** A diet that nothing uses can be deleted. A used one is refused, & the message says what uses it: "Halal is set on 30 foods, so it can't be deleted. Please take it off those foods first."
- **AC3.** A new diet (Pescatarian) fits no food until an admin ticks it on foods (US28).

### US49 — Look after content labels · Should · UC17

As an admin, I want to add & rename content labels & set which label sits inside which, so that a rule about a wide label (Nuts) catches every food inside it.

**Acceptance Criteria (AC):**
- **AC1.** The admin can add a label & rename one. Each name is unique, ignoring capitals. A label that nothing uses can be deleted. A used one is refused, & the message says what uses it, like "Please take it off those foods first."
- **AC2.** The admin can put a label inside 1 or more wider labels (Peanuts inside Nuts & Legumes), & take a label out of a wider label again.
- **AC3.** A loop is refused with a message (Nuts inside Peanuts, while Peanuts is inside Nuts).

---

# COULD (the wishlist: Acceptance Criteria are written when a story is chosen)

| ID | Story |
|---|---|
| US50 | As a user, I want a cooking guide with timers, so that I can follow a recipe while I cook |
| US51 | As a user, I want to enter the foods I have at home & see recipes I can make, so that I waste less food |
| US52 | As a user, I want to see the price of a meal, so that I stay within my budget |
| US53 | As a user, I want to see which tools a recipe needs, so that I know how much I must wash |
| US54 | As a user, I want my own meal times, so that I can plan snacks & other meals my way. A meal time's name is unique for every account today, so the same name in 2 accounts needs a key on the account & the name, after grading |
| US55 | As a user, I want the app to suggest a plan from my tastes & rules, so that planning takes less energy |
| US56 | As a user, I want a shopping list from my plan, so that I buy only what I need |
| US57 | As a user, I want private recipes & drafts with notes, so that some stay only mine & I can write down an idea before I have every detail. A public recipe deleted while others plan it stays as one hidden row for their plans, & goes when the last plan lets go of it. The delete popup says how many people planned it & that they keep it |
| US58 | As a user, I want missing foods looked up from an outside food database, so that food data stays up to date |
| US59 | As a user, I want to export & import my recipes & plans as a JSON file, so that I never lose them & can move them |
| US60 | As a user, I want to change a recipe's servings & see the amounts change, so that I can cook for more or fewer people |
| US61 | As a user, I want to copy a planned day, so that I can repeat a good day quickly |
| US62 | As a user, I want to mark a dish cooked, eaten, skipped, or thrown away, so that I know what I really ate |
| US63 | As a user, I want to rate each dish I ate, so that I remember which dishes were good |
| US64 | As a user, I want to drag a meal to another slot, so that changing my week is quick |
| US65 | As a user, I want a picture for each person, so that my people are easy to tell apart |
| US66 | As a user, I want a "may contain" level on a food's content label, so that I know about traces |
| US67 | As a user, I want a rule's waiting hours & a profile's dates, so that a rule can apply for a time only |
| US68 | As a user, I want to keep my people & rules only on my own computer, so that my health data never leaves it |
| US69 | As a user, I want one family login shared by several people, so that the whole family can use one account |
| US70 | As a user, I want my consent to keeping health data recorded with its date, & to take it back, so that I stay in control of my data |
| US71 | As a user, I want to write my own private rules for my people, & ask for one to be made public, so that a need no public rule covers is still respected (moved from US41 & US42: the same parts as a public rule, stored encrypted by the server, & never shown to others). A deleted public rule becomes a private copy for each account whose people hold it |
| US72 | As a user, I want to sort recipes by how many ratings they have, so that I find the recipes others cook most |
| US73 | As a user, I want to choose the day my week starts on, so that the planner shows my week the way I plan it |
| US74 | As an admin, I want to add, rename, & delete the items of the lists the forms offer (units, meal times, techniques, & nutrients), so that a missing unit or technique needs no developer. An item is deleted only when nothing uses it, & Breakfast, Lunch, & Dinner never |
| US75 | As a user, I want my own edited version of a recipe in my meal, so that the meal is made my way. A public recipe is never changed, so my version is saved as a new recipe of mine |

---

# WON'T

Social features (following, comments, reviews) · Symfony, Angular, & TypeScript · Live shop prices · A 3rd brief nice-to-have (the brief allows 2) · Email of any kind, including password reset & reminders · Recipe import from website links · Reading ingredients from free text · Unit merging & conversion between systems · Photo text reading & barcode scanning · Automatic suggestions & automatically written recipes · Several languages · Calendar sync, outside logins, payments, & subscriptions · A phone app, offline mode, & live sync · Sharing by a public link · Themes, dark mode, & PDF export libraries.

Drag & drop in the planner is Could (US64). "May contain" on a food's content label moved from Won't to Could (US66, the ERD's design).

---

## Brief → story trace

| The brief asks for | Stories |
|---|---|
| Registration & login | US1, US2, US3 |
| Browse all recipes | US4 |
| Recipe details: ingredients, instructions, cooking time, dietary type | US5, US14 |
| Create own recipes, with images | US8, US9, US10, US13 |
| Edit & delete own recipes | US11, US12 |
| Add recipes to the weekly planner | US15 |
| View the weekly planner | US16 |
| Edit & remove planned meals | US17, US18 |
| Filter by dietary type | US7, US13, US28 |
| Update or edit the profile | US19 |
| Admin authentication | US20 |
| Admin panel (the Admin Panel, a key page) | US29 |
| Full CRUD on all recipes | US21, US22 |
| User management | US23, US24, US25, US26 |
| View all meal plans | US27 |
| Responsive design | NFR1 |
| Form validation, client & server | NFR2, NFR3 |
| Basic recipe search | US6 |
| Secure authentication | NFR4, NFR5, US1 AC3 |
| Authorization checks | NFR6, US11, US12, US17, US18, US20 |
| Nice-to-haves (up to 2) | US31, US32 |
| MySQL (the trainer) | NFR10 |
| At least 10 stories for user & admin roles (kickoff slides) | 29 Must stories: 19 for visitors & users, 10 for admins |
