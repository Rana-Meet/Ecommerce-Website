# Meet's Shop - Laravel 8 Electronics E-commerce

Customer store + secure admin panel. Laravel 8, MySQL, Blade, plain CSS/JS (no Node build needed).

## Run on Windows (XAMPP + VS Code)

1. Start **Apache** and **MySQL** in XAMPP. In phpMyAdmin create a database (e.g. `laravel`, or whatever your `.env` has).
2. Open the project folder in VS Code terminal and run:

```bat
:: add the new keys to your existing .env (see .env.example, section "Shop settings")
:: and set  MAIL_MAILER=log

php artisan optimize:clear
php artisan migrate
php artisan db:seed
rmdir /s /q public\storage
php artisan storage:link
php artisan serve
```

3. Open http://127.0.0.1:8000  (store)  and  http://127.0.0.1:8000/admin/login  (admin).

Admin login (from `.env`, default): `admin@gmail.com` / `Admin@12345` - change it.

Optional demo products: `php artisan db:seed --class=DemoProductSeeder`

## Razorpay (online payment, TEST mode)
Put your test `RAZORPAY_KEY_ID` / `RAZORPAY_KEY_SECRET` in `.env`, then `php artisan config:clear`.
Without keys, only Cash on Delivery is offered. Test card: 4111 1111 1111 1111, any future date, any CVV.

## Password-reset emails
With `MAIL_MAILER=log` the reset link is written to `storage/logs/laravel.log`.

## Abandoned online orders
`php artisan orders:release-unpaid` cancels unpaid online orders older than 30 min and returns the stock
(runs automatically if you run `php artisan schedule:work`).

## Tests
`php artisan test`  (uses an in-memory SQLite DB, never touches your MySQL data)


new update comming soon....
