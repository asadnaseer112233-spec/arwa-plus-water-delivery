# Arwa Plus Water Ordering & Delivery

I built this ordering website for my own water-can business. Before it, customers had to call whenever they needed water. I was often out making deliveries and could miss a call, leaving people waiting or calling again. I made the site so customers can send an order whenever they need cans without first reaching me by phone.

## How it works

1. A customer chooses 5L or 19L cans and enters a mobile number, delivery area, and address.
2. The order is saved as Pending with a unique Order ID.
3. I review it, confirm availability, and assign a delivery rider.
4. The customer checks the saved status using the Order ID and mobile number.
5. Payment is cash on delivery, or through a monthly account after approval.

The contact page can show the business phone and WhatsApp details. Calls are available for questions, but are not required to place an order. The site does not log or place phone calls automatically.

## Stack

PHP 8.2+ | Laravel 12 | MySQL or MariaDB | Blade | JavaScript

## Run locally

1. Install PHP 8.2+, Composer, and MySQL or MariaDB.
2. Copy .env.example to .env and set the database connection.
3. Set ADMIN_EMAIL and a unique ADMIN_PASSWORD of at least 12 characters in .env.
4. Run:

~~~sh
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
~~~

The admin seeder has no shared default password; it uses the credentials you set locally.

Keep environment files, database exports, customer details, uploads, and production credentials out of Git.