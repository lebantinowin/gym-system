# Gym Management System

This Laravel 12 and Livewire 4 application is for gym administrators. Only administrators can sign in. They manage member records, daily attendance, sales, reports, site settings and the recycle bin. Member records have no portal or sign-in access.

## Attendance and member IDs

In **Members** or **Attendance**, select a member number to preview both sides in a popup. You can also open **View** and choose **Print member ID**. Use **Print ID** inside the preview to print. Escape or the close button returns to the same table, filters and page. Every existing and new member gets a unique number with check digits, derived from the member's database ID. No backfill is required. The number stays the same when the record is edited or restored.

Print at 100% on portrait paper with headers and footers off. For a double-sided 85.6 × 54 mm card, enable two-sided printing and flip on the long edge. For a single-sided printer, choose **Both sides on one sheet** and assemble the two cutouts back to back.

In **Attendance**, click **Scan or enter member ID**. Pair a Bluetooth QR scanner or plug in a USB reader, then set it to keyboard (HID) mode with an Enter suffix. The scanner types the card number and opens the confirmation window. The field refocuses after confirmation or cancellation. For readers without an Enter suffix, choose **Check in** after scanning. Staff can also type the printed number or search by name or email. The QR contains only the member number. The number identifies a member and grants no account access. Each member can be checked in once per day in the gym's time zone. The date filter changes only the displayed records.

QR generation uses BaconQrCode and PHP XMLWriter. The reader decodes QR codes directly. The application requests no camera access.

The login welcome appears once after a successful admin sign-in. The sidebar remembers its desktop width. The interface uses a local Lucide Static 0.545.0 SVG sprite and the license in `public/vendor/lucide`.

## Membership plans and renewals

1. Open **Memberships** and choose **Set duration** on a membership product, **Use a POS item** on another product, or **New plan**. Confirm the price and the number of calendar days. Monthly and quarterly product names suggest 30 and 90 days respectively. Until you save a duration, an existing product continues to record ordinary sales.
2. Search for a gym member and choose **Assign plan**. For an existing paid membership, enter the original start date and choose **Already paid** to avoid recording another sale. For a new payment, select its method. The screen previews the inclusive last day of coverage.
3. Choose **Renew** to review the plan history or extend coverage. An early renewal begins the day after the last paid day. An expired plan defaults to restarting today. Each term keeps its own dates, price, currency and sale reference even after the plan is edited or removed. The member's QR number stays the same.
4. Alternatively, sell a configured plan in **POS / Billing**. Select a gym member and review the coverage dates before completing the sale. A sale can include one plan and other products. POS saves the membership with the sale, so no separate enrollment is needed.

**Active now** includes plans expiring in the next seven calendar days, counting today. Scheduled plans start on their chosen date. Existing members with no payment history for a plan remain unassigned until an admin enters their dates. Scanning a card or selecting a member at check-in suggests **Covered** during active coverage. Expired and scheduled plans show a warning and keep the payment choice with the admin.

## Recording visits and payments

Create a regular customer under **Members → Add customer**. Choose **Non-member** to keep a searchable profile without a card. Changing a member to a non-member disables their card and QR code. Use the name or email search for manual check-in. **Add walk-in** records a name for a single visit without a profile or ID.

A scan or manual selection opens a confirmation window. Canceling leaves the records unchanged.

- **Pending** records attendance with an optional amount due. Use **Pending payments → Mark paid** to collect the payment later.
- **Paid** requires the amount received and payment method. Confirmation creates a single sale linked to the visit, customer and signed-in admin. Sales are counted on the day the payment is received.
- **Covered** records a prepaid visit without creating another sale. Use this for a membership or day pass already paid through POS. Older visits without payment information show **Not recorded**.

Use **POS / Billing** to sell other items to a saved customer or a walk-in. Search **Reports** by name or email to find transactions.

## Outstanding balances and receipts

1. Open **Payments → Outstanding** or **Attendance → View balances**. Search by name, email or member ID. The balance includes pending check-ins with known prices. The missing amount count shows how many visits still need a price. Visits with no recorded payment status stay out of the balance.
2. Choose **Collect payment**. The dialog selects all pending visits for that profile and currency. Uncheck any dates to leave them pending. Enter missing prices, choose the payment method, verify the total and click **Record payment** once you receive the money. The system records a sale and links all selected visits to it. It does not process funds through a payment provider.
3. Choose **Receipt** to preview the itemized sale in a new tab. Use **Print receipt** to print or save a PDF. The print layout fits an 80 mm roll and centers on wider paper. For a single visit already covered by another payment, use **Attendance → Mark paid → Covered** instead.
4. Use **Payments → Payment history** to filter by receipt number, customer, description, payment method, local payment date or sale type. A POS purchase that includes a membership appears once under memberships. Select a customer's name or use **Members → View → Payment history** to see just that profile. Unlinked walk-ins always stay separate, even with identical names.

The receipt number is the sale number. Reprinting has no effect on sales. New receipts save the gym name, logo path, contact details, time zone and receipt footer from **Site Administration** when a sale is made. Keep uploaded logos available for reprints. Older sales use current settings. Names come from linked profiles, so a permanently removed customer appears as **Deleted customer**.

## Inventory and stock history

1. Create the product in **POS / Billing** if needed. Open **Inventory → Track stock** to enter the current physical count, cost per unit and low stock threshold. The default alert threshold is five units. Existing products stay untracked until this step. Leave services and day passes untracked. Configured membership plans are excluded.
2. In **Adjust stock**, choose **Receive more units** to add a delivery or **Correct the stock count** to enter a replacement count with a reason. Use **Change cost or low stock alert** to update future sales. You can stop tracking at zero units. A tracked product must stop tracking before it can become a membership plan.
3. Sales through POS deduct units at checkout, including sales with a membership. Adding items to a cart does not reserve them. If another desk sells the remaining stock first, the whole transaction is rejected. Review the available quantities and retry.
4. Click **Low stock** or **Out of stock** to filter items. **Stock history** shows adjustments, sale receipts, remaining counts, unit costs and the administrator who made each change. Restoring a product from the recycle bin keeps its count. Permanent product deletion leaves the history in place.

## Expenses and profit

- Open **Expenses → Add expense** to record an operating expense such as rent, maintenance or electricity. Use the payment date in the gym's time zone. To correct an entry, select **Void**, provide a reason and record a replacement if needed. The **Voided** filter retains the original entry and the reason.
- Select the reporting period or enter inclusive dates. The summary uses all sales and recorded expenses for that period and currency. Search, category and status narrow only the expense list. **Reports** shows the current month's estimate and a link to the same breakdown.
- **Estimated net profit** equals paid sales less the cost of tracked units sold and recorded expenses. Pending check-ins do not count as revenue. Each tracked unit uses the cost configured when sold. Updating the cost applies to future sales of all remaining units. Opening counts and restocks create no expense. Skip those purchases when entering operating expenses to avoid counting their costs twice.
- Untracked products and sales predating tracking have no saved product costs. Stock count corrections change quantities only. Missing expenses or costs can overstate profit. Currencies are reported separately. After a currency change, review selling prices and enter the new unit costs before selling tracked products.

## Recycle bin

Each deleted profile or POS item has a separate 30-day recovery window. Restoring and then deleting an entry starts a new window. Entries already in the bin when upgrading have at least 30 days from the upgrade. Select individual entries or **Select all** to review and confirm an early permanent deletion. Permanent deletion removes the profile and related personal data. Visit and sale records retain their amounts and show **Deleted customer**.

Laravel schedules `gym:purge-trash` hourly. For unattended cleanup, run Laravel's scheduler with `php artisan schedule:work` or schedule `php artisan schedule:run` every minute. Without the scheduler, the first admin page load each hour and opening the recycle bin also clear expired entries. No cleanup runs while the server is off.

## Table controls

Members, membership coverage, attendance records, balances, inventory, stock history, expenses and sales transactions open with 10 rows per page. Use **Rows per page** to choose 5, 10, 25 or 50. Changing the page size, filter or sort returns to the first page.

- In **Members**, search by name, email or ID and narrow the results by membership status. The reset button clears the filters and restores name order.
- In **Attendance**, use **Search records** and the date controls to filter past visits independently of the check-in search.
- In **Reports**, search by customer, transaction number, item description or payment method. Sort by date or amount. The summary cards and chart continue to show the overall figures.

## Upgrading an existing installation

1. Back up the database, `.env`, `storage/app` and any `legacy-app/uploads` files. Keep the backups outside the web root. Test a restore into a separate database.
2. Keep the existing `APP_KEY`, account data and connection settings. Check that `APP_URL` points to the current install and the public storage link resolves to this project's `storage/app/public`.
3. Run the following from the project root.

   ```sh
   composer install
   php artisan migrate:status
   php artisan migrate
   composer test
   ```

4. Compare existing records and files with the backup. Check admin sign-in, the dashboard, a member record and attendance.

The upgrade supports Laravel databases with the earlier migrations recorded, including the imported gym schema. For a standalone legacy database with no Laravel migration history, reconcile the schema on a copy first. The old `scratch/mark_existing_migrations.php` script skips migrations and is unsuitable for upgrades.

The two December 18 repair migrations retain the original records. They complete placeholder tables, use the existing singular `attendance` and `user_activity` names, and add missing Laravel account columns and support tables. An existing signup date is kept. If a historical signup date is unknown, it stays unknown. New users receive creation timestamps automatically.

The December 20 upgrades add membership terms, receipt settings, optional product counts, stock movements and expense records. Several visits can share a sale number. Daily attendance uniqueness and existing sale links are preserved.

These repairs are forward-only. Their rollback steps leave data in place. Do not run `migrate:fresh`, `migrate:refresh`, `migrate:reset`, the legacy setup script or a key generator on a populated installation. For recovery, restore the backup into a separate database and verify it before switching connections.

## New installation

Use PHP 8.2 or later, Composer and a blank MySQL or MariaDB database with PDO MySQL. The application also supports SQLite with PDO SQLite. Enable the PHP fileinfo extension for image uploads.

1. Run `composer install` and copy `.env.example` to `.env` only if it does not exist.
2. Set `APP_URL` and database options in `.env`. For MySQL, set `DB_CONNECTION=mysql` and supply the host, port, database, username and password. For SQLite, create an empty `database/database.sqlite` file and keep `DB_CONNECTION=sqlite`.
3. Generate an application key **once for a new installation** and prepare the database.

   ```sh
   php artisan key:generate
   php artisan migrate
   php artisan storage:link
   php artisan serve
   ```

4. Open the address printed by Artisan. With Apache, use the `public` folder as the document root. A local XAMPP subfolder install on port 8080 uses `http://localhost:8080/gym-system/public`. The active layout loads fonts, icons and Tailwind from CDNs.
5. For a new installation, provision the first administrator locally. Run `php artisan tinker` and enter the following commands. Use your own name and email. The password prompt hides input.

   ```php
   $name = Laravel\Prompts\text('Administrator name', required: true);
   $email = Laravel\Prompts\text('Administrator email', required: true);
   $password = Laravel\Prompts\password('Choose a strong password', required: true);
   App\Models\User::create(compact('name', 'email', 'password') + ['role' => 'admin']);
   unset($password);
   ```

Member photos and logos are served through `public/storage`. On imports, copy referenced legacy images into `storage/app/public` at the relative paths in `users.profile_picture`. Retain the originals and compare files before replacing any existing upload.

## Tests

Run `composer test` from the project root. Tests force SQLite in memory and refuse to refresh any other database. XAMPP's PDO SQLite driver is enabled for the test process when available. For a direct run on Windows with the driver disabled in php.ini, use `php -d extension=pdo_sqlite vendor/bin/phpunit`.

Tests cover admin-only access, removal of member routes, data-preserving upgrades, daily attendance, notifications, member edits, payment status, manual visits, combined payments, receipt reprints, stock deductions, expense corrections, profit calculations, timed expiry, recovery, permanent deletion and sales.

## Code map

- `routes/web.php` defines web routes. The admin middleware protects management endpoints. `app/Livewire/AdminComponent.php` rechecks access on component requests.
- `resources/views/pages` contains page entry points. Livewire components live in `resources/views/components` and share `components/layouts/app.blade.php`.
- `app/Http/Controllers/UpdateMemberController.php` handles member edits. Personal profile settings remain separate.
- `app/Models` and `database/migrations` define the application data model.
- `legacy-app` contains the original standalone PHP site and its uploads. Web access to that archive is disabled under Apache. The active Laravel entry point is `public/index.php`.
