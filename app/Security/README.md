# Security in ToolCycle

This folder holds the security code that ToolCycle adds on top of Laravel. Every protection has an automatic test.

Run the security tests:

```bash
php artisan test tests/Feature/Security
```

## Files in this folder

| File | What it does |
|---|---|
| `EnsureAdmin.php` | Only an administrator can open the admin panel |
| `EnsureCanList.php` | Only the admin, customers and approved shop owners can list products |
| `LogOutBlockedUser.php` | A blocked user is logged out on the next click |
| `LowercaseEmail.php` | `Ali@Mail.com` and `ali@mail.com` are the same account |
| `NotTemporaryEmail.php` | Refuses temporary email addresses |
| `OtpCode.php` | 6-digit email codes: used once, expire, and are cancelled after 5 wrong attempts |
| `RateLimits.php` | How many requests per minute each action allows |
| `SecurityHeaders.php` | Tells the browser to block frames, unknown scripts and file type tricks |
| `PhotoStore.php` | Saves photos as new WebP files, which removes the GPS location |

## Security code in other places

| Attack | Protection | Where |
|---|---|---|
| Guessing passwords | 5 attempts per account and 20 per IP address each minute | `app/Http/Requests/Auth/LoginRequest.php` |
| Stolen admin password | Second login step with an email code | `app/Http/Controllers/Auth/TwoFactorController.php` |
| Stolen session | Changing the password logs out other devices | `bootstrap/app.php` |
| Opening another person's order, cart or chat | Owner check on the server | `OrderController`, `CartController`, `ConversationController` |
| Changing the price in the browser | Price and total come from the database | `OrderController::store` |
| Registering as admin | The role is never accepted from a form | `RegisteredUserController`, `app/Models/User.php` |
| Ordering twice with a double click | Checkout token and a database lock | `OrderController::store` |
| SQL injection | Eloquent sends values separately from the query | All models |
| Script in a name or title (XSS) | Blade escapes all output | `resources/views` |
| Forged form (CSRF) | Laravel token in every form | `@csrf` in the views |
| Uploading a script as a photo | Type check, and scripts are blocked in the upload folder | `ManageProductController`, `storage/app/public/.htaccess` |
| Tricking the AI assistant | Fixed rules, no access to accounts, and a daily limit | `app/Support/GeminiClient.php` |
| Disguised link in an email | User text cannot create links | `AppServiceProvider` |
