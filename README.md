# ShopZone

ShopZone is a small web shop with an admin panel, made as a school project in plain PHP and MySQL without a framework.

**This is a school project. You can place demo orders, but no real payments are taken and nothing is delivered.** ShopZone is a fictional name used for a school project and is not connected to any real company with a similar name.

Brand and product names belong to their owners. ShopZone is a school project and is not connected to, sponsored by or an authorised seller of any of these brands. The demo prices are made up.

## Features

**Shop**
- 156 demo products in 9 categories, each with a simple drawing made for this project (no brand logos or product photos)
- Pagination (12 products per page), sorting (newest, price low to high, price high to low, name), a category filter and search; the page, sorting, category and search are kept in the URL
- Cart that always uses current prices and stock, and demo orders
- Reviews with star ratings, only from customers whose order of that product was delivered
- Profile with order history, a download of your data (JSON) and account deletion; orders stay, without a link to the person
- Contact form with an optional image or PDF attachment
- Emails to the customer when a demo order is placed and when its status changes
- Optional AI shop assistant (NVIDIA NIM), off by default: answers questions about products and shop rules, and shows a logged-in customer their own orders. With each question it sends NVIDIA only the products that match it (at most 15), not the whole product list
- Privacy Policy, Terms, Cookie Notice, Returns and Credits pages
- Accessibility: built for WCAG 2.2 AA (keyboard use, visible focus, linked form errors, reduced motion); the pages were checked with axe-core at phone and desktop width

**Admin panel**
- Dashboard with totals and recent orders
- Add, edit and delete products and categories; the product list has pages, a name search and a category filter
- Change the order status (the customer gets an email; "Email not sent" shows when it failed), manage admin roles, read contact messages, remove abusive reviews

## Tech stack

- PHP 8 with mysqli prepared statements, no framework
- MySQL 8
- Apache with `.htaccess` (tested with [Laragon](https://laragon.org/) on Windows)
- [PHPMailer](https://github.com/PHPMailer/PHPMailer) for the emails (included in `phpmailer/`)
- Plain CSS and JavaScript; fonts, icons and images are stored in the project, so pages make no requests to other websites (no CDNs)

## Requirements

- PHP 8.1 or newer with `mysqli`, `mbstring`, `fileinfo`, `openssl` and `curl` (tested with PHP 8.3)
- MySQL 8 (tested with 8.4)
- Apache with `.htaccess` files enabled (`AllowOverride All`)

Laragon includes all of this.

## Installation with Laragon

1. Copy the project folder to `C:\laragon\www\BackEnd_Diar`.
2. Start Laragon and click **Start All** (Apache and MySQL).
3. Create the database: in Laragon, open **Database** (HeidiSQL) or phpMyAdmin and import `setup_database.sql`. It creates the database `ecommerce_diar` with all tables, the 9 categories and the 156 demo products. (If you skip this step, the first visit to the site creates the database from the same file.)
4. In the `config` folder, copy the two example files:
   - `mail_config.example.php` to `mail_config.php`. To send emails, fill in a Gmail address, a [Gmail app password](https://support.google.com/accounts/answer/185833) and the address that receives contact messages. Without it, the shop still works and contact messages are saved for the admin panel.
   - `ai_config.example.php` to `ai_config.php` (optional). To use the AI assistant, paste an API key from [build.nvidia.com](https://build.nvidia.com/) and set `AI_ENABLED` to `true`. Without it, the chat button is hidden.
5. If your MySQL login isn't `root` without a password, change it in `config/database.php`.
6. Open http://BackEnd_Diar.test (Laragon creates this address from the folder name).

`setup_database.sql` is safe to run more than once. After updating an older copy of the project, import it again to add new tables, columns, indexes and demo products. Running `setup_database.sql` again re-adds any demo product (or demo category) that was deleted; it never adds a second copy of one that still exists.

### AI assistant: testing only

The assistant uses NVIDIA's free trial API. Its terms allow it for testing and evaluation only, not for a public website, and let NVIDIA use chat messages to improve its models. **Set `AI_ENABLED` to `false` in `config/ai_config.php` before you put the site online publicly.** Settings are in `config/ai_config.php`; limits (500 characters per message, 20 messages per hour) are at the top of `includes/assistant.php`.

## Demo admin

The demo admin account is `admin@example.com`. Its password isn't published, so on a fresh install you set your own:

1. Print a hash of your new password (in Laragon, click **Terminal**):
   ```
   php -r "echo password_hash('your-new-password', PASSWORD_DEFAULT), PHP_EOL;"
   ```
2. Save the hash in the `users` table, in HeidiSQL or phpMyAdmin:
   ```sql
   UPDATE ecommerce_diar.users SET password = 'the-hash-from-step-1' WHERE email = 'admin@example.com';
   ```
3. Log in on the site with `admin@example.com` and your new password, and open the admin panel from the menu.

## Security and privacy

- Prepared statements for every database query, escaped output, and CSRF tokens on every form that changes something
- Passwords are stored only as hashes; logins pause for 10 minutes after 5 failed tries per email or 20 per IP address
- Only real images can be uploaded, under random file names, into a folder where PHP can't run
- An order and its stock change are saved in one transaction, and stock can't go below 0
- Errors go to `logs/error.log` (with email addresses masked) instead of the screen
- `.htaccess` blocks web access to `config/`, `logs/`, dot files and `.sql`, `.log`, `.md`, `.bak` and example files
- The mail password and the AI key stay in `config/mail_config.php` and `config/ai_config.php`, which are not in Git. The AI key never reaches the browser; the model never sees orders, email addresses or account details, and its answers are shown as plain text
- Customers can download their data or delete their account on the profile page; the Privacy Policy explains what is stored and why

## Folders

| Folder | Contents |
|---|---|
| `actions/` | Form handlers for the cart, orders, reviews, profile and contact form |
| `admin/` | Admin panel |
| `api/` | The AI assistant's endpoint, used by the chat box |
| `assets/` | CSS, JavaScript, font, icons, logo, product illustrations and one photo |
| `config/` | Database settings and the example mail and AI settings |
| `includes/` | Shared layout, shop name and notices (`site.php`), login, security, cart, email and assistant functions, policy page texts |
| `logs/` | Error log, blocked from the web |
| `phpmailer/` | PHPMailer library |
| `uploads/` | Product images uploaded in the admin panel, where PHP can't run |

## Credits

Everything is listed with its licence on the Credits page (`credits.php`):

- Product illustrations and the drawings on the home and About pages: made for this project (`assets/images/illustrations/`)
- [Inter](https://github.com/rsms/inter) font, SIL Open Font License 1.1 (see `assets/fonts/inter/LICENSE.txt`)
- [Font Awesome Free](https://fontawesome.com/) icons, CC BY 4.0, OFL 1.1 and MIT (see `assets/fontawesome/LICENSE.txt`)
- [PHPMailer](https://github.com/PHPMailer/PHPMailer), LGPL 2.1 (see `phpmailer/LICENSE`)
- One laptop photo on the home page, from [Unsplash](https://unsplash.com/license) (Unsplash License)
- AI answers (optional) by [NVIDIA NIM](https://build.nvidia.com/) with NVIDIA Nemotron 3.5 Lightning 30B A3B, OpenMDW License 1.1

## Author

Diar Kelmendi ([github.com/diar-kelmendi](https://github.com/diar-kelmendi))
