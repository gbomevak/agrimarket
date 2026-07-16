# AgriMarket — Digital Market Price Information System

A self-contained agricultural commodity market platform for the Cameroonian
context. Live simulated FCFA prices, a trading floor with an order book,
trader ↔ farmer negotiations with chat, role-based dashboards, and a full
admin back office — all in **pure PHP 8 + SQLite**, with **zero setup**.

---

## 1. Quick Start

```bash
unzip agrimarket.zip
cd agrimarket
php -S localhost:8000 router.php
```

Then open **http://localhost:8000** in your browser.

> **Important:** launch the server *from inside* the `agrimarket/` folder, and
> include `router.php` at the end of the command. The router serves CSS/JS with
> the correct MIME type — without it, PHP's built-in server can occasionally
> serve `style.css` as plain text, so the page loads unstyled.
> A plain `php -S localhost:8000` also works as long as you are inside the
> `agrimarket/` folder (so `/assets/css/style.css` resolves).

The SQLite database (`database/agrimarket.sqlite`) is created and seeded
automatically on the first request — no migrations, no config, no npm,
no Composer.

> Requires PHP 8.0+ with the `pdo_sqlite` extension (bundled with PHP by default).

---

## 2. Demo Accounts

| Role   | Email                   | Password    |
|--------|-------------------------|-------------|
| Admin  | `admin@agrimarket.cm`   | `Admin123!` |
| Trader | `trader@agrimarket.cm`  | `Trader123!`|
| Farmer | `farmer@agrimarket.cm`  | `Farmer123!`|

Two extra seeded accounts (`marie@agrimarket.cm` / trader,
`grace@agrimarket.cm` / farmer, same password pattern) exist so negotiations
have more than one counterpart.

---

## 3. How Simulated Prices Work

Prices follow a **random walk with mean reversion**, a common toy model for
commodity dynamics:

- Each tick draws a normally-distributed shock (Box–Muller transform) scaled
  by the commodity's `volatility`.
- A mean-reversion term gently pulls the price back toward its `base_price`,
  so values wander realistically without drifting to zero or infinity.
- Per-tick movement is clamped to ±10%, and prices never fall below 25% of base.

**Auto-refresh:** if the most recent tick is older than 90 seconds, the next
price API request generates a fresh tick automatically — so the market keeps
moving without any cron job during normal use.

**Live UI:** market and trading pages poll `?tick=1` every few seconds and
animate changed cells green (up) or red (down); charts append new points in
real time.

---

## 4. Setting Up Real Cron (optional, for production)

For a steady tick cadence independent of traffic, schedule the CLI updater:

```cron
*/5 * * * * php /path/to/agrimarket/cron/update_prices.php >> /var/log/agrimarket.log 2>&1
```

It prints one line per run:

```
[2025-07-15 14:30:00] Market tick — 14 commodities updated.
```

---

## 5. Project Structure

```
agrimarket/
├── index.php            Public home (live ticker + market preview)
├── login.php            register.php
├── market.php           Live market board (public + auth)
├── compare.php          Side-by-side price comparison + sparklines
├── dashboard.php        Role-aware dashboard
├── trading.php          Trading floor: order book + live chart
├── offers.php           Negotiations + integrated chat
├── profile.php          Profile + change password
├── notifications.php    Notification inbox
│
├── admin/               Admin back office (role-guarded)
│   ├── users.php          Manage accounts
│   ├── commodities.php    Manage commodities
│   ├── prices.php         Manual price entry + CSV import
│   ├── negotiations.php   Oversight of all threads
│   └── reports.php        Stats + 7-day activity chart
│
├── api/                 JSON endpoints (auth, prices, products, offers,
│                        messages, users, notifications, simulate, orders)
│
├── includes/            config.php, db.php, auth.php, market_engine.php,
│                        header.php, footer.php
│
├── assets/              css/style.css, js/app.js
├── cron/                update_prices.php (CLI)
├── database/            SQLite file auto-created here
└── README.md
```

---

## 6. Production Security Checklist

- [ ] Set `ini_set('display_errors','0')` (already the default here) and keep
      `log_errors` on with a private log path.
- [ ] Serve over **HTTPS** and add the `secure` flag to the session cookie in
      `includes/config.php`.
- [ ] Change every demo account password and remove unused seed accounts.
- [ ] Ensure the web root points at the project folder so `.htaccess` rules
      for `/includes/`, `/database/` and `/cron/` are enforced (Apache). On
      Nginx, add equivalent `location` deny rules for those directories.
- [ ] Keep the SQLite file outside the document root, or rely on the shipped
      `database/.htaccess` deny rule (Apache) / an Nginx deny block.
- [ ] Put the app behind rate limiting / a WAF if publicly exposed.
- [ ] Back up `database/agrimarket.sqlite` regularly.

---

### Notes

- **Currency:** all values are CFA Francs, formatted `1 750 FCFA`
  (reference rate 1 USD = 655 FCFA, BCEAO).
- **Passwords:** hashed with bcrypt (`password_hash`).
- **Sessions:** `session_regenerate_id(true)` on login; HttpOnly + SameSite=Lax.
- **SQL:** PDO prepared statements throughout.
