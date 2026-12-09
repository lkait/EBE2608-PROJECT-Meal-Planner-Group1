# Use Cases

## Evidence

- **The brief**: the core features, the admin features, & the general requirements.
- **The market research**: how real meal planners work.
- **The ERD** (`../5_database/erd.md`): the concepts below.
- Every step below that is not in the brief is marked **(research)** or **(decision)**, so the team can see what rests on the brief & what doesn't.
- Parts marked **(Should)** are not in the first build.

## Terminology

| Word | Meaning |
|---|---|
| Visitor | Anyone who isn't logged in |
| Account | A login: email, password, & status (Active or Blocked) |
| Person | Someone who eats, kept by one account, with a first name, a last name, & a role |
| Role | User, Admin, Family, or Guest, kept on the person. The **account holder** is the account's person with the role User or Admin. Only the holder logs in |
| User | An account whose holder has the role User. The brief calls their features "Customer Features" & says "users" elsewhere |
| Admin | An account whose holder has the role Admin ("admin role in user table") |
| Recipe | A title, a description, servings, an image, & an author, with its ingredients & instructions |
| Ingredient | One row of a recipe: a food from the list, a quantity, & a unit |
| Instruction | One step of a recipe, in order, with its text, its minutes, & whether it is hands-on (prep, active cooking) or waiting (baking). Never called a "step" |
| Food | One thing an ingredient can be (flour, kosher beef), kept once in a shared list. A food may sit inside one wider food (Flour inside Wheat flour) (Should) |
| Diet | A way of eating a food fits: Vegan, Vegetarian, Gluten-free, Halal. A food fits none, one, or several. A recipe fits a diet when every ingredient's food fits it |
| Label (content) | What a food holds: Nuts, Dairy, Meat, Gluten. "Label" means a content label only (Should) |
| Dietary type | The brief's own word for a diet, kept on pages: the diets shown in the filter |
| Meal time | Breakfast, lunch, or dinner. The brief's own word |
| Meal | A date & a meal time with 1 or more dishes, & an optional title. Several meals may share a slot. In the first build, each meal is 1 dish of 1 recipe (several dishes & titles: Should) |
| Dish | One part of a meal (the roast, the dessert), made of 1 or more recipes, in order |
| Planner | The week page with every meal. The brief's "weekly meal planner" |
| Rule (Should) | A dietary need shared by everyone who holds it: a name, a reason, a logic, a scope, & 1 or more clauses. Public (the system's, kept by admins) or private (its creator's) |
| Diner (Should) | A person who eats a dish |

Worked out, never stored: a recipe's diets, its hands-on, waiting, & total time (the brief's "cooking time"), & its nutrition (Should).

## Actors

| Actor | Wants | Source |
|---|---|---|
| **Visitor** | To join, or to log in | "User registration and login" |
| **User** | Good recipes, & a week of meals planned without stress | "helps users organize their recipes, schedule meals for the week, and browse recipes shared by others" |
| **Admin** | A clean site: correct recipes, users under control, correct food diets, & an overview of the plans | "an admin panel for managing recipes and users" |

## Coverage (actor × activity)

| | Make | Look at | Change | Use | Share |
|---|---|---|---|---|---|
| Visitor | UC1 (account) | n/a | n/a | UC2 | n/a |
| User | UC5 (recipe), UC7 (meal), UC18 (person, Should), UC19 (private rule, Should) | UC3, UC4, UC8 | UC5, UC6, UC9, UC10, UC19 (Should), UC21 (Should) | UC3 (search & filter), UC7 | UC5: every recipe is seen by all users. UC19: a private rule can be proposed as public (Should) |
| Admin | UC12 (user), UC20 (public rule, Should) | UC11, UC12, UC14, UC17 | UC11, UC12, UC13, UC17, UC20 (Should) | n/a | n/a |

## Brief → use case trace

| The brief asks for | Use case |
|---|---|
| User registration & login | UC1, UC2 |
| Browse all recipes (from all users) | UC3 |
| Recipe details: ingredients, instructions, cooking time, dietary type | UC4 |
| Create own recipes, edit & delete own recipes | UC5, UC6 |
| Recipe image uploads | UC5 |
| Add recipes to the weekly planner (date & meal time) | UC7 |
| View the weekly planner | UC8 |
| Edit & remove planned meals | UC9 |
| Filter recipes by dietary type | UC3 (the diet on every ingredient's food), UC17 (an admin sets the foods' diets) |
| Update or edit profile information | UC10 |
| Admin authentication (admin role in the user table) | UC2 |
| Full CRUD on all recipes | UC11 |
| User management: view, create, edit, block, & unblock | UC12, UC13 |
| View all meal plans | UC14 |
| Basic recipe search | UC3 |
| Responsive design, form validation, secure authentication, & authorization checks | Every case. Written as non-functional requirements in the User Stories |
| Nice-to-haves (up to 2) | UC15 & UC16 below |
| Beyond the brief, from the vision (Should) | UC18, UC19, UC20, UC21 below |

---

## UC1 — Create an account

| Field | |
|---|---|
| Actor | Visitor |
| Objective | Get an account of their own. |
| Why | Without an account, they can't keep recipes or plan meals. |
| Trigger | They want to save a recipe or plan their week. |
| Before | Nothing. |
| Steps | 1. Open Sign Up. 2. Enter first name, last name, email, & password twice. 3. Send the form. 4. The account is saved with its holder person, who gets the role User. 5. They are logged in & land on the recipes (decision). |
| What can go wrong | A field is empty or wrong → a message under that field, & the typed values stay. The email is already registered → "An account with this email already exists." The 2 passwords differ → a message. The password is too weak → the rule shown under the field. |
| Ends when | They are logged in with their new account. |
| **Settles** | The Sign Up page, the account's & the person's fields, & the password rule. |

![UC1 flow](images/uc1.png)

## UC2 — Log in & out

| Field | |
|---|---|
| Actor | Visitor (logging in), User & Admin (logging out) |
| Objective | Reach their own recipes & plans, & leave safely. |
| Why | Their plans & recipes must be theirs only. |
| Trigger | They come back to the site. |
| Before | An account (UC1). |
| Steps | 1. Open Log In. 2. Enter email & password. 3. The role is read from the account's holder person. A User lands on the recipes, an Admin also sees the admin links (decision). 4. Later: choose Log Out. |
| What can go wrong | Wrong email or password → one message for both, so nobody learns which emails exist. The account is blocked → "This account is blocked." (decision: the wording). A User opens an admin page by its address → sent away. A blocked user who is still logged in → logged out on their next page (research: our own design, no site shows this). |
| Ends when | They see their own pages, or the Log In page after logging out. |
| **Settles** | The Log In page, sessions, the role check, & the blocked check. |

![UC2 flow](images/uc2.png)

## UC3 — Find a recipe

| Field | |
|---|---|
| Actor | User |
| Objective | Find something they want to cook. |
| Why | With recipes from every user, scrolling alone doesn't find the right one. |
| Trigger | They are planning a meal, or looking for ideas. |
| Before | Recipes exist. |
| Steps | 1. Open the recipes: every recipe from every user, as cards. 2. **Search:** type a word, for example "curry". 3. **Filter:** tick a diet, for example Vegan. A recipe shows when every ingredient's food fits that diet. 4. Open a card (UC4). |
| What can go wrong | Nothing matches → a note & a way back to every recipe. A recipe has no image → a default picture. A recipe has an ingredient whose food has no diets yet → the recipe hides from every diet filter, so a wrong recipe is never shown (it fails safe). Search & filter work together & each on its own. Combinations like Kosher, & amounts over time like salt a day, are rules (Should, UC19). |
| Ends when | They open a recipe that fits. |
| **Settles** | The recipe list, the card, the search, & the dietary filter. |

![UC3 flow](images/uc3.png)

## UC4 — Look at a recipe

| Field | |
|---|---|
| Actor | User |
| Objective | Know what a dish needs & how to make it. |
| Why | They decide to cook it, or plan it, from this page. |
| Trigger | They opened a recipe from the list, the planner, or a link. |
| Before | The recipe exists. |
| Steps | 1. See the image, title, author's name, servings, & diets, the diets worked out from the foods. (Should: the difficulty, & "Anonymous" as the author.) 2. See the hands-on time, the waiting time, & the total time, worked out from the instructions. (Should: the nutrition per serving.) 3. Read the ingredients: quantity, unit, & food. 4. Read the instructions in order, each with its text, its minutes, & whether it is hands-on or waiting. (Should: its technique.) 5. From here: Add To Planner (UC7), & Edit or Delete if the recipe is theirs (UC5, UC6). |
| What can go wrong | The recipe was deleted, or the address has a wrong number → a clear note, not an error page. |
| Ends when | They have read the recipe, or moved on to plan it. |
| **Settles** | The recipe page & which buttons show for whom. |

![UC4 flow](images/uc4.png)

## UC5 — Add or change own recipe

One case, since adding & editing share the same form.

| Field | |
|---|---|
| Actor | User |
| Objective | Keep their own recipe on the site, & keep it correct. |
| Why | Their own dishes are the ones they cook most, & others can find them too. |
| Trigger | They have a dish to add, or found a mistake in their own recipe. |
| Before | Logged in. For a change: the recipe is theirs. |
| Steps | 1. Choose New Recipe, or Edit on their own recipe. 2. Fill in the title, description, & servings. (Should: whether the author shows as their name or "Anonymous".) 3. Add ingredients, one row each: a quantity, a unit, & a food picked from the food list. Every ingredient picks a food, & a note like "sifted" or "chopped" goes in an instruction. A missing food is added by name only, with no diets, after the close names are shown. It hides its recipes from every diet filter until an admin sets its diets (UC17). 4. Add the instructions, one row each: the text, the minutes, & hands-on or waiting. (Should: a technique, the difficulty, & the ingredients each instruction uses.) 5. Choose an image. 6. Save. |
| What can go wrong | A required field is empty → a message under it, & the typed values stay. The image is the wrong type or too large → a message, & the rest of the form stays. They try to edit someone else's recipe by its address → refused on the server. No ingredient → a message. A new food's name is close to an existing food → the similar foods are shown first, so the same food isn't added twice. |
| Ends when | They see their recipe page with the new content. |
| **Settles** | The recipe form, the image upload, & the ownership check. |

![UC5 flow](images/uc5.png)

## UC6 — Delete own recipe

| Field | |
|---|---|
| Actor | User (the owner), or Admin |
| Objective | Take a recipe off the site. |
| Why | A recipe that is no longer wanted shouldn't show to everyone. |
| Trigger | The recipe is wrong, a duplicate, or no longer wanted. |
| Before | Logged in. The recipe is theirs, or they are an Admin. |
| Steps | 1. On the recipe, choose Delete. 2. Confirm in the site's own popup. 3. The recipe is gone. |
| What can go wrong | They cancel → nothing changes. The recipe sits in a dish of someone's planner → the dish keeps the copied title with "Recipe no longer exists." (decision). Someone else's recipe, & not an Admin → refused on the server. |
| Ends when | The recipe no longer shows in the list, with a message saying it was deleted. |
| **Settles** | The confirm popup & the delete rule for recipes in dishes. |

![UC6 flow](images/uc6.png)

## UC7 — Plan a meal

| Field | |
|---|---|
| Actor | User |
| Objective | Decide what they will eat, & when. |
| Why | A plan stops repeated meals & last-minute takeaway (the brief's overview). |
| Trigger | They found a recipe they want to cook, or they are filling their week. |
| Before | Logged in. The recipe exists. |
| Steps | 1. On a recipe, choose Add To Planner. 2. Choose the date & the meal time. 3. Choose the servings for this recipe (research). 4. Save. The meal, its 1 dish, & the recipe are saved together as a new meal. **(Should)** 5. If the slot already has a meal, choose to add the recipe to it as a new dish, or to start a new meal. 6. Later, in the planner: add a dish, add a recipe to a dish, or give the meal or a dish an optional title. |
| What can go wrong | No date or meal time → a message. The slot already holds a meal → several meals may share a slot (decision), so the recipe never replaces one. A save fails part way → nothing is kept, & a message says so. |
| Ends when | The meal shows in their week (UC8). |
| **Settles** | The Add To Planner form, & the meal, dish, & recipe rows it saves together. **(Should)** When the slot already has a meal, the user chooses. |

![UC7 flow](images/uc7.png)

## UC8 — See the week's plan

| Field | |
|---|---|
| Actor | User |
| Objective | See what they will eat this week. |
| Why | Shopping & cooking need the whole week at a glance. |
| Trigger | They are shopping, cooking, or planning ahead. |
| Before | Logged in. |
| Steps | 1. Open the Weekly Planner: the current week, with each day's breakfast, lunch, & dinner. 2. See each meal's recipes & their servings. **(Should)** Each meal's title & its dishes, each dish with its recipes. 3. Move to the next or the previous week. 4. Open a planned recipe (UC4). |
| What can go wrong | An empty week → empty slots & a hint on how to plan a meal. A deleted recipe → "Recipe no longer exists." in its place. |
| Ends when | They know their meals for the week. |
| **Settles** | The planner layout (desktop grid, phone list, research) & the week navigation. The week starts on Monday. |

![UC8 flow](images/uc8.png)

## UC9 — Change or remove a planned meal

| Field | |
|---|---|
| Actor | User |
| Objective | Keep their plan true when life changes. |
| Why | Plans change, & a wrong plan is worse than none. |
| Trigger | They will eat out, swap days, or cook for more people. |
| Before | A meal of their own in the planner. |
| Steps | 1. In the planner, choose a meal. 2. **Change:** move the meal to a new date or meal time, change its servings, or swap its recipe for another, then Save. **Remove:** remove the whole meal, & confirm. Its dish & recipe row go with it, & the recipe stays. 3. **(Should)** In a meal of several dishes, choose a dish or a recipe in a dish: swap one recipe of a dish, or remove a recipe or a dish. Removing the last recipe of a dish removes the dish, & removing the last dish of a meal removes the meal. |
| What can go wrong | Someone else's meal by its address → refused on the server. They cancel → nothing changes. |
| Ends when | The planner shows the meal changed or gone. |
| **Settles** | The edit form for a meal, with its recipe choice, & the remove popup. **(Should)** The edit form for a dish & a recipe in a dish, & the rule for emptied dishes & meals. |

![UC9 flow](images/uc9.png)

## UC10 — Update profile

| Field | |
|---|---|
| Actor | User & Admin |
| Objective | Keep their details correct. |
| Why | A wrong email means they can't log in or be reached. |
| Trigger | A name or email changed. |
| Before | Logged in. |
| Steps | 1. Open Profile. 2. Change the holder's first name or last name, or the account's email (decision: a picture too). 3. Save. 4. (Should) Change Password as its own part. |
| What can go wrong | The email belongs to another account → a message. A field is empty → a message under it. |
| Ends when | The profile shows the new details. |
| **Settles** | The profile page & whether a password change is part of it. |

![UC10 flow](images/uc10.png)

## UC11 — Look after every recipe

| Field | |
|---|---|
| Actor | Admin |
| Objective | Keep every recipe on the site correct & suitable. |
| Why | Users make mistakes, & some recipes shouldn't stay. |
| Trigger | A recipe is wrong, a duplicate, or unsuitable. |
| Before | Logged in as Admin. |
| Steps | 1. Open any recipe. 2. Edit it with the same form as UC5, or Delete it with the same popup as UC6. 3. Add a new recipe (the brief's "full CRUD"). |
| What can go wrong | The same as UC5 & UC6. The recipe's owner stays the same after an admin's edit (decision). |
| Ends when | The recipe is corrected or gone. |
| **Settles** | That admins use the users' forms, with the ownership check letting admins through. |

![UC11 flow](images/uc11.png)

## UC12 — Manage users

| Field | |
|---|---|
| Actor | Admin |
| Objective | Know who uses the site, & add or correct accounts. |
| Why | Accounts sometimes need help, & the admin needs an overview. |
| Trigger | A new account is needed, or details are wrong. |
| Before | Logged in as Admin. |
| Steps | 1. Open the Admin Panel, the admin's first page after login: a link to every admin page (Users, Recipes, Meal Plans, & Foods), & how many foods have no diets yet. 2. Open Users: every user with the holder's name, email, role, & status. 3. **Create:** the same fields as Sign Up, plus the role. An account & its holder person are saved. 4. **Edit:** change a user's details. |
| What can go wrong | The email is already taken → a message. An admin removes the admin role from the last active admin → refused (decision). |
| Ends when | The Users list shows the new or changed account. |
| **Settles** | The Admin Panel, the Users list, & the admin's user form. The brief has no user delete, so blocking replaces deleting. |

![UC12 flow](images/uc12.png)

## UC13 — Block or unblock a user

| Field | |
|---|---|
| Actor | Admin |
| Objective | Stop an account from using the site, or let it back in. |
| Why | Misuse must be stopped without losing the account's history. |
| Trigger | A user misuses the site, or a block was a mistake. |
| Before | Logged in as Admin. |
| Steps | 1. In Users, choose Block (or Unblock) on an account. 2. Confirm in the popup. 3. The status changes. |
| What can go wrong | An admin blocks themselves → refused. The blocked user is logged in right now → logged out on their next page (UC2). Their recipes stay visible (decision). |
| Ends when | The Users list shows the new status. |
| **Settles** | The status column & the confirm popup. |

![UC13 flow](images/uc13.png)

## UC14 — Look at every meal plan

| Field | |
|---|---|
| Actor | Admin |
| Objective | See what users are planning. |
| Why | The brief: "see what users are planning". It shows which recipes are used. |
| Trigger | The admin checks the site's use. |
| Before | Logged in as Admin. |
| Steps | 1. Open Meal Plans. 2. Choose a user, or see all users' meals for a week (decision: the layout). Each meal shows its recipes. **(Should)** Its title & its dishes. 3. Move between weeks. |
| What can go wrong | Nobody has planned anything → a note. |
| Ends when | The admin has seen the plans. Read only (decision: the brief says "view"). |
| **Settles** | The admin's plans page. |

![UC14 flow](images/uc14.png)

---

## UC17 — Set a food's diets

| Field | |
|---|---|
| Actor | Admin |
| Objective | Make sure every food has the right diets. |
| Why | The dietary filter reads the diets. A food with no diets hides its recipes from every diet filter, & a wrong diet shows a wrong recipe. |
| Trigger | A user added a food by name only (UC5), so it has no diets yet. Or the admin sees a wrong diet. |
| Before | Logged in as Admin. |
| Steps | 1. Open Foods: every food with its diets, the foods with no diets yet first. 2. Set the food's diets: add or remove diets. 3. Save. (Should: set its content labels, who added the food & who checked it, with when. Correct a food's name, merge 2 foods that are the same, & put a food inside one wider food.) |
| What can go wrong | The admin can't tell a diet → the food stays as it is, & its recipes stay out of the diet filters it can't be proven for. **(Should)** A food or a diet is deleted only when nothing uses it (US38, US48): a used one is refused, & the message says what uses it. |
| Ends when | The food's recipes show under its diets. |
| **Settles** | The foods page, & that a food with no diets never counts for a diet. In the first build the food list is seeded (SQL) with common foods & their diets. |

![UC17 flow](images/uc17.png)

---

## Nice-to-haves (Should: the brief's 2)

### UC15 — Rate a recipe (if star ratings are chosen)

| Field | |
|---|---|
| Actor | User |
| Objective | Say how good a recipe is, & see what others think. |
| Why | With many recipes, ratings show which are worth cooking. |
| Trigger | They cooked a recipe, or want to say what they think of it. |
| Before | Logged in. |
| Steps | 1. On the recipe's page, at any time, choose 1 to 5 stars. 2. The average & the number of ratings show on the card & page. 3. They can change their rating. |
| What can go wrong | They rate again → their old rating is replaced, never counted twice (one rating per person per recipe). |
| Ends when | Their stars show, & the average includes them. |
| **Settles** | The rating table & the stars on cards. |

![UC15 flow](images/uc15.png)

### UC16 — Filter by calories or cooking time (if chosen)

| Field | |
|---|---|
| Actor | User |
| Objective | Find a recipe that fits their time or their diet goal. |
| Why | A busy evening needs a quick meal. |
| Trigger | They have little time, or count calories. |
| Before | Recipes with cooking time & calories. Calories need the foods' nutrients (Should). |
| Steps | 1. In the recipe list, choose a maximum time (e.g. 30 minutes) or a calorie range. 2. The list shows only the matching recipes, together with search & the diet filter. |
| What can go wrong | A recipe has no calories → it doesn't show under a calorie filter (decision). |
| Ends when | They see recipes that fit. |
| **Settles** | 2 more filters on the recipe list. |

![UC16 flow](images/uc16.png)

---

## Should cases: people & rules

These 4 cases come from the vision, not the brief. Their tables are in the ERD in the Should color. They are built only after every Must case works.

## UC18 — Plan for family & guests

| Field | |
|---|---|
| Actor | User |
| Objective | Keep the people they cook for on their account. |
| Why | A family dinner or a guest has needs of their own, & the plan can't know them otherwise. |
| Trigger | They cook for more people than themselves. |
| Before | Logged in. |
| Steps | 1. Open the account's people. 2. Choose Add Person. 3. Enter the first name, the last name, & the role Family or Guest. 4. Save. The person is kept by the account. |
| What can go wrong | A field is empty → a message under it, & the typed values stay. |
| Ends when | The person shows with the account's people. |
| **Settles** | The people page & the person's fields. |

![UC18 flow](images/uc18.png)

## UC19 — Set a person's dietary rules

| Field | |
|---|---|
| Actor | User |
| Objective | Tell the site what a person can't, or won't, eat. |
| Why | An allergy, a faith, or a doctor's limit must be known before a plan can be checked against it (UC21). |
| Trigger | A person has a dietary need. |
| Before | Logged in. A person of the account (UC18, or their own). |
| Steps | 1. Choose a person. 2. **Hold a public rule**, for example Vegan or Kosher. Or **write a private rule**: a name, a reason, a logic, a scope, & 1 or more clauses. 3. Save. A private rule is stored encrypted by the server. 4. Optionally ask for a private rule to be made public. The admins answer in UC20. |
| What can go wrong | A field or a clause is empty → a message under it. |
| Ends when | The person's rules show. |
| **Settles** | The rule form, the clauses, & the profile that links a person to a rule. |

![UC19 flow](images/uc19.png)

## UC20 — Look after public rules

| Field | |
|---|---|
| Actor | Admin |
| Objective | Keep the shared rules correct, & answer requests to share a private one. |
| Why | A public rule is held by many people, so a mistake in it reaches all of them. |
| Trigger | A rule is wrong, a new one is needed, or a user asked for a private rule to become public. |
| Before | Logged in as Admin. |
| Steps | 1. Open Public Rules: the rules & the requests. 2. Add a public rule, or edit one: a name, a reason, a logic, a scope, & clauses. 3. Or answer a request: accept or decline it. |
| What can go wrong | A field or a clause is empty → a message under it. |
| Ends when | The rule is saved, or the request is answered. |
| **Settles** | The admin's rules page & the request list. |

![UC20 flow](images/uc20.png)

## UC21 — Say who eats each dish

| Field | |
|---|---|
| Actor | User |
| Objective | Know who eats what, & whether the plan suits them. |
| Why | A plan only helps when it fits the people at the table. |
| Trigger | They plan a dish for more than themselves, or want the plan checked. |
| Before | Logged in. A dish in the planner (UC7). People & their rules (UC18, UC19). |
| Steps | 1. In the planner, choose a dish. 2. Choose its diners one by one, or choose "everyone eats everything" to mark every person of the account in one step. 3. Save. 4. The planner marks a dish, a meal, a day, or a week that breaks a diner's rule. |
| What can go wrong | Nothing breaks a diner's rule → no mark shows. |
| Ends when | The planner shows who eats each dish, & what breaks a rule. |
| **Settles** | The diners on a dish, & the planner's marks at each level (dish, meal, day, week). |

![UC21 flow](images/uc21.png)
