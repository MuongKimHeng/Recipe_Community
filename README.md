# Recipe Community

**Student:** Muong KimHeng 
**Course project:** Topic E - Recipe Community 

A community web application where visitors browse recipes and registered users publish their own, upload photo galleries, rate, comment and save favorites. Built with Laravel 12, Blade, Bootstrap 5 and vanilla JavaScript `fetch()`.

## Features (mapped to the requirements)

| Requirement | Where it is implemented |
|---|---|
| Registration, login, logout, hashed passwords | `Auth\RegisterController`, `Auth\LoginController`, `hashed` cast on `User` |
| Roles `admin` / `user` | `users.role` column (default `user`), `User::isAdmin()`; `role` is not mass-assignable |
| Server-side authorization | `RecipePolicy`, `CommentPolicy`, `auth` and `can:` route middleware; non-owners get 403 |
| Recipe CRUD (title, description, servings, category, tags, ingredients, steps) | `RecipeController`, `RecipeRequest`, `RecipeService` |
| Validation of every input incl. arrays | `RecipeRequest` (`ingredients.*.name`, `steps.*`, `tags.*` ...) |
| Categories (1-N) and dietary tags (N-N) | `categories`, `tags`, `recipe_tag` tables and Eloquent relations |
| Ratings 1-5, one per user per recipe | `ratings` table `unique(user_id, recipe_id)`, `updateOrCreate` in `RatingController` |
| Comments with edit/delete by owner or admin | `CommentController`, `CommentPolicy` |
| Favorites and "My favorites" page | `favorites` pivot, `FavoriteController` |
| Search and filter (keyword, category, tag, ingredient) | `Recipe::scopeFilter()`, `RecipeFilterRequest`, paginated with query string kept |
| Multiple image upload, hashed names, validation, cleanup | `RecipeImageService`, `Storage::disk('public')`, rules `image`, `mimes`, `max:2048` |
| AJAX with `fetch()` returning JSON (rating and favorite) | `public/js/recipe-ajax.js`, `RatingController`, `FavoriteController` |
| Responsive UI, flash messages, per-field errors | `layouts/app.blade.php`, `partials/flash.blade.php`, `@error` in every form |
| Migrations, factories, seeders | `database/migrations`, `database/factories`, `database/seeders` |
| Automated tests | `tests/Feature` (47 tests, SQLite in memory) |
| Test plan and security self-check | `TESTPLAN.md` |

## Tech stack and prerequisites

- PHP 8.2 or newer (extensions: `pdo_sqlite`, `mbstring`, `fileinfo`; `gd` is optional and used for seed images)
- Composer
- SQLite (no server needed)
- Git
- Bootstrap 5 is loaded from a CDN, so no Node/Vite build is required

## Setup (Windows PowerShell)

```powershell
git clone https://github.com/MuongKimHeng/Recipe_Community.git recipe-community
Set-Location recipe-community
composer install
Copy-Item .env.example .env
New-Item database\database.sqlite -ItemType File
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Open <http://127.0.0.1:8000>. Use exactly this address (not `localhost`) so uploaded image links match `APP_URL`.

Run the tests (they use an in-memory SQLite database and never touch your data):

```powershell
php artisan test
```

## Demo credentials

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.com` | `password` |
| User | `user@example.com` | `password` |

The demo user owns the first 5 seeded recipes (handy for showing edit/delete). The database also contains 8 more users, 23 recipes, ratings, comments and favorites.

## Project structure

```
app/
  Http/
    Controllers/        RecipeController, RatingController, FavoriteController,
                        CommentController, Auth/RegisterController, Auth/LoginController
    Requests/           RecipeRequest, RecipeFilterRequest, RatingRequest,
                        CommentRequest, Auth/RegisterRequest, Auth/LoginRequest
  Models/               User, Recipe, Category, Tag, Ingredient, RecipeStep,
                        RecipeImage, Rating, Comment
  Policies/             RecipePolicy, CommentPolicy
  Services/             RecipeService, RecipeImageService
database/
  migrations/           users (+role), categories, tags, recipes, ingredients,
                        recipe_steps, recipe_images, recipe_tag, ratings, comments, favorites
  factories/            one factory per model
  seeders/              Category, Tag, User, Recipe, Interaction, DatabaseSeeder
public/js/recipe-ajax.js   fetch() rating and favorite toggle
resources/views/        layouts, partials, auth, recipes, comments, favorites, errors
routes/web.php          all routes with auth / can middleware
tests/Feature/          Auth, Catalog, RecipeCrud, RecipeUpload, Rating, Favorite, Comment, Seeder tests
```

## Demo script (8-12 minutes)

1. **Intro (1 min).** Topic, stack, and the folder structure above.
2. **Database (1.5 min).** Open the migrations: foreign keys, `unique(user_id, recipe_id)` on ratings and favorites, cascade deletes. Run `php artisan migrate:fresh --seed`.
3. **Guest view (1 min).** Browse the grid, open a recipe, show that `/recipes/create` redirects to login.
4. **Authentication (1 min).** Register a new user, log out, log in. Show the hashed password in the database.
5. **Recipe CRUD (2 min).** Create a recipe with ingredient rows and steps. Submit invalid data to show per-field errors. Edit and delete.
6. **Authorization (1 min).** Log in as the demo user, try `/recipes/<other user's id>/edit` (403). Log in as admin and edit any recipe. Point at `RecipePolicy` and `can:update,recipe` in `routes/web.php`.
7. **Uploads (1 min).** Upload images, remove one on the edit page, try a `.php` file and a 3 MB file.
8. **Search and filter (1 min).** Combine keyword, category, tag and ingredient; show pagination keeping the filters.
9. **AJAX (1.5 min).** Rate with stars and toggle a favorite with DevTools Network open (`X-CSRF-TOKEN` header, JSON response). Show the 401 and 403 messages.
10. **Comments and favorites (0.5 min).** Post, edit, delete a comment; open "My favorites".
11. **Tests and Git (1 min).** Run `php artisan test`; show `git log --oneline` and the tag `v1.0`.

## Security notes

- Eloquent only; no raw SQL concatenation. Search input is passed as bound parameters.
- All user data is printed with Blade `{{ }}` (escaped). `@csrf` is on every state-changing form; the AJAX requests send `X-CSRF-TOKEN`.
- Uploaded files get random hashed names and are validated by content type and size.
- Authorization runs on the server (policies + route middleware); hidden buttons are only convenience.