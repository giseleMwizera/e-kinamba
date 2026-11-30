# E-KINAMBA — Web (plain PHP)

The public landing page for E-KINAMBA, built with **plain PHP, plain CSS and plain JavaScript**.
No framework, no Node, no build step.

## Run it

From the repository root:

```bash
php -S 127.0.0.1:8000 -t web
```

Then open http://127.0.0.1:8000.

It also works under XAMPP/MAMP: put the project in `htdocs` and open `…/e-kinamba/web/`.

## Structure

```
web/
├── index.php                 # page: loads helpers, data, contact handler, then the sections
├── includes/
│   ├── helpers.php           # h() escaping, asset(), partial()
│   ├── data.php              # all page content: nav links, packages & prices, steps, subjects…
│   ├── icons.php             # icon('car') → inline SVG
│   ├── contact.php           # contact form: validation, CSRF, Post/Redirect/Get
│   └── partials/             # one file per section: header, hero, about, packages, …
└── assets/
    ├── css/style.css         # all styles (breakpoints: 640 / 768 / 1024px)
    ├── js/main.js            # active nav link, mobile menu, custom dropdown, form checks
    ├── img/                  # car-wash.jpg (hero), image.png (original), favicon
    └── fonts/                # Inter (used); Metropolis, Inter Tight, Montserrat (unused)
```

## Design

Warm off-white page, near-black ink, one lime accent used only as a small
"live" dot. Huge tightly-tracked headlines, small monospaced labels, dark pill
buttons, hairline borders. Every section uses the same heading
(`partials/section-title.php`). Colours, fonts and spacing are the tokens at
the top of `style.css`.

- Hero photo: `assets/img/car-wash.jpg` is `image.png` with the soap bubbles
  painted out (and compressed). Keep `image.png` as the original.
- The "Step 07 / 12 · Washing" card and the "RAB 204 C" plate on the photo are
  decorative examples, not live data.
- Font: Inter (variable, self-hosted in `assets/fonts/`, SIL Open Font License, from
  Fontsource). Monospace labels use the system monospace font.
  The Metropolis, Inter Tight and Montserrat files there are no longer used.

## Notes

- **Contact form is not connected yet.** The backend has no contact endpoint, so
  `send_contact_message()` in `includes/contact.php` only accepts the message.
  Connect it there once the backend adds one.
- Prices in `includes/data.php` match the backend seed data; the 3,000 RWF
  pickup & delivery fee matches `booking.default_collection_fee`.
- Every Book button (header, hero, package cards, phone menu) links to `sign-in.php`:
  customers sign in (or create an account) before booking. `sign-in.php` / `sign-up.php`
  talk to the API set in `API_URL` (`includes/data.php`).
