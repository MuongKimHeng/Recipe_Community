# Test Plan - Recipe Community

Run `php artisan migrate:fresh --seed` and `php artisan serve` first. Demo accounts: `admin@example.com` and `user@example.com`, password `password`. Mark the **OK?** column with a tick when the expected result is observed.

Automated checks: `php artisan test` (47 feature tests, SQLite in memory). The manual scenarios below cover what the automated tests cannot see (browser behavior, CSRF, real file content).

## A. Functional scenarios

| # | Scenario | Steps | Expected | OK? |
|---|---|---|---|---|
| F1 | Register | Open /register, enter name, new email, password of 8+ characters, confirmation | Account created, logged in, flash "Welcome" shown | |
| F2 | Duplicate email | Register again with the same email | Error under the email field, no second account | |
| F3 | Register validation | Submit empty form; use a 3-character password | Per-field errors; form keeps typed name and email | |
| F4 | Login | Log in as user@example.com | Redirected to recipes, navbar shows the user name | |
| F5 | Wrong password | Log in with a wrong password | "These credentials do not match our records." | |
| F6 | Logout | Choose Log out in the user menu | Logged out, flash message, Log in link visible | |
| F7 | Create recipe | Log in, New recipe, fill all fields, 2 ingredients, 2 steps, tags, 2 images | Redirect to the recipe page, flash "Recipe created", data and images shown | |
| F8 | Create validation | Submit empty form; give an ingredient a name but no quantity | Per-field errors incl. `ingredients.0.quantity`; typed rows stay filled | |
| F9 | Edit own recipe | Edit one of recipes 1 to 5 (demo user), change the title, add a step | Flash "Recipe updated", changes visible | |
| F10 | Delete own recipe | Delete a recipe you created | Flash "Recipe deleted", recipe gone from the list | |
| F11 | Remove one image | On the edit page tick Remove on one image and save | Image gone from the page and from `storage/app/public` | |
| F12 | Favorite toggle | Open a recipe, click the heart twice | First click solid heart and count +1; second click outline and count -1; no page reload | |
| F13 | My favorites | Favorite 2 recipes, open My favorites | Both listed; un-favorited recipe disappears after reload | |
| F14 | Rate a recipe | Open a recipe you do not own, click the 4th star | Stars and average/count update without reload; green message | |
| F15 | Change rating | Click the 2nd star on the same recipe | Count unchanged, average changes; reload keeps your stars | |
| F16 | Own recipe rating | Click a star on your own recipe | Red message "You cannot rate your own recipe" (403) | |
| F17 | Guest rating | Log out, click a star | Red message "Please log in to do that." (401) | |
| F18 | Add comment | Post a comment on a recipe | Flash "Comment added", comment listed | |
| F19 | Empty comment | Submit an empty comment | Error under the comment box | |
| F20 | Edit/delete own comment | Use Edit then Delete on your comment | Flash messages; changes visible | |
| F21 | Keyword search | Search `chicken` | Only matching recipes; result count shown | |
| F22 | Category filter | Choose Dessert | Only desserts | |
| F23 | Tag filter | Tick Vegan, then also Quick | Result set shrinks (both tags required) | |
| F24 | Ingredient search | Search ingredient `egg` | Recipes with an egg ingredient | |
| F25 | Combined filters | Keyword `e` + Dinner + High-Protein | All three filters apply together | |
| F26 | Pagination | Search `e`, open page 2 | URL still has `q=e`; form still filled | |
| F27 | Cards | Look at the recipe grid | Average rating and count on each card ("No ratings yet" when none) | |

## B. Security self-check

| # | Scenario | Steps | Expected | OK? |
|---|---|---|---|---|
| S1 | SQL injection in search | Search `' OR 1=1 --` | "0 recipes found"; no error; not the whole table | |
| S2 | XSS in title | Create a recipe titled `<script>alert(1)</script>` | Title is shown as plain text everywhere; no alert | |
| S3 | XSS in comment | Post the comment `<script>alert(1)</script>` | Shown as text; no alert | |
| S4 | Missing CSRF | Run in PowerShell: `try { Invoke-WebRequest -Uri http://127.0.0.1:8000/recipes/1/favorite -Method POST -UseBasicParsing } catch { $_.Exception.Response.StatusCode.value__ }` | Prints `419` | |
| S5 | Passwords hashed | Run `php artisan tinker --execute="echo App\Models\User::first()->password, PHP_EOL;"` | Value starts with `$2y$`, not the plain password | |
| S6 | Cross-user recipe edit | As user@example.com open `/recipes/<id of another user's recipe>/edit` | 403 page | |
| S7 | Cross-user recipe delete | In the browser console send a DELETE form post for another user's recipe, or use a tool; or check there is no Delete button on it | No button; direct request returns 403 | |
| S8 | Cross-user comment edit | Open `/comments/<id of another user's comment>/edit` | 403 page | |
| S9 | Admin override | Log in as admin@example.com and edit/delete any recipe and comment | Allowed | |
| S10 | `.php` upload | Create `evil.php` (`Set-Content "$env:TEMP\evil.php" '<?php echo 1;'`) and upload it | Rejected with an error; nothing saved | |
| S11 | PHP code renamed to `.jpg` | Copy `evil.php` to `evil.jpg` and upload it | Rejected (content is checked, not the name) | |
| S12 | Oversized upload | Create a 3 MB file named `big.jpg` and upload it | Error "Each image must be 2 MB or smaller."; other fields stay filled | |
| S13 | Hashed file names | After a valid upload run `Get-ChildItem storage\app\public\recipes` | Random names, not the original file names | |
| S14 | Guest blocked | Logged out, open `/recipes/create`, `/favorites`, `/recipes/1/edit` | Each redirects to the login page | |
| S15 | Role cannot be forged | Register with the browser console adding `role=admin` to the form data | Account is a normal user (no admin badge) | |
| S16 | Invalid rating value | In the console send `score: 9` to the rating URL | HTTP 422 with an error message | |

## C. Automated test run

| # | Scenario | Steps | Expected | OK? |
|---|---|---|---|---|
| T1 | Full suite | `php artisan test` | `Tests: 47 passed` | |
| T2 | Dev data untouched | After T1 run `php artisan tinker --execute="echo App\Models\Recipe::count();"` | Still 23 recipes (tests use SQLite `:memory:`) | |

Tester: ____________  Date: ____________