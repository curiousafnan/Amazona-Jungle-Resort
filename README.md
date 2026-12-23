# Amazona Jungle Resort website

The website for Amazona Jungle Resort, a COCO Development Group resort in Kaba-Kaba, Cepaka, Tabanan, Bali.

- Live site: https://amazonajungleresort.com
- Repository: `curiousafnan/Amazona-Jungle-Resort`
- Type: static HTML, CSS and JavaScript, plus one PHP file that handles the forms

## Contact details

- Support and reservations email: booking@amazonajungleresort.com
- WhatsApp: +45 93 80 65 13
- Instagram: @amazonajungle_resort

The email is on the Contact page, in the footer of every page, next to the Register Interest form, in the Privacy Policy and Terms, and in the resort details for Google. If a form fails to send, visitors are offered WhatsApp or email.

## Pages

| Page | File |
|---|---|
| Home | `index.html` |
| About | `about.html` |
| Residences (overview) | `residences.html` |
| Cabana, Azoria, Kartika, Kartika Extended | `residences/*.html` |
| Wellness (ĀYLA, Prána) | `wellness.html` |
| Dining (Raíz, Embér) | `dining.html` |
| Pool & Garden (Lago, Aluna Garden) | `pool-garden.html` |
| Tierra Spa | `spa.html` |
| Booking | `booking.html` |
| Booking result (where DOKU sends guests back) | `booking-status.html` |
| Contact | `contact.html` |
| Guest check-in (registration at reception, not linked from the menu) | `amazona-jungle-resort-check-in.html`, also at `/amazona-jungle-resort-check-in` |
| Privacy Policy, Terms | `privacy.html`, `terms.html` |
| Not found | `404.html` |

## Folders

```
api/lead.php            form handler (sends leads to Zapier)
api/config.sample.php   template for the server-only settings file
assets/css/style.css    all styles
assets/js/main.js       all scripts
assets/img/             photos (WebP) and the share image og.jpg
assets/icons/           favicon and app icons
robots.txt, sitemap.xml, site.webmanifest, favicon.ico
```

## Deploying

1. Make the change and commit it.
2. Run `git push`. The host serves the files from the repository.
3. Open the live site with a hard refresh (Ctrl + F5) to check it.

The host must run PHP 8 or newer with the cURL extension, because `api/lead.php` needs it. Everything else is plain static files.

## Lead forms (Zapier to GoHighLevel)

Both forms send their data to `api/lead.php`, which checks it and forwards it to a Zapier Catch Hook. Zapier then creates or updates the contact in GoHighLevel.

- **Register interest** form: on `booking.html#register` while reservations are closed.
- **Booking request**: the last step of the booking flow once reservations are open.

### One-time setup on the server

1. In Zapier, create a Zap with the trigger **Webhooks by Zapier > Catch Hook** and copy the hook URL.
2. On the server, copy `api/config.sample.php` to `api/config.php`.
3. Paste the hook URL into `zapier_hook` in `config.php`.
4. Send a test from the live site, then map the fields in Zapier to the GoHighLevel action (Create/Update Contact, add tags, and an opportunity if you want one).

`api/config.php` is in `.gitignore`, so the hook URL never goes into GitHub. If the host supports environment variables, setting `AMZ_ZAPIER_HOOK` works instead of the file.

Until `config.php` exists, the form answers "The form is not connected yet" and offers the visitor a WhatsApp message with their details filled in. Nothing is lost, but nothing reaches GoHighLevel either.

### Fields sent to Zapier

| Group | Fields |
|---|---|
| Contact | `first_name`, `last_name`, `full_name`, `email`, `phone`, `marketing_opt_in` (yes/no) |
| Stay | `residence`, `residence_id`, `guests`, `check_in`, `check_out`, `nights`, `message` |
| Booking only | `rate_eur`, `discount_pct`, `total_eur`, `payment_method`, `booking_ref` (only used if the booking API is not set) |
| Tracking | `form_type`, `source`, `tags`, `page_url`, `referrer`, `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`, `gclid`, `fbclid`, `display_currency`, `timezone` |
| Server | `received_at`, `ip`, `user_agent` |

`tags` is "Amazona website, Register interest" or "Amazona website, Booking request", so you can split the two in GoHighLevel.

### Spam protection

A hidden honeypot field, a minimum time on the page before sending, a check that the form was sent from this domain, and a limit of 6 sends per visitor every 10 minutes (change `rate_limit` in `config.php`).

## Guest check-in form

`amazona-jungle-resort-check-in.html` (short address `https://amazonajungleresort.com/amazona-jungle-resort-check-in`, via `.htaccess`) is the registration form guests fill in on arrival, usually from a QR code at reception. Same fields as Coco Lifestyle Resort's check-in:

| Field | Required | Sent to Zapier as |
|---|---|---|
| Full name | yes | `full_name`, plus `first_name` and `last_name` (everything after the first word) |
| Email | yes | `email` |
| WhatsApp / phone, with country code | yes | `phone` (as typed) and `phone_e164` (`+` and digits) |
| Country of residence (type to search, from a fixed list) | yes | `country` |
| Gender (Female, Male, Other; default "Prefer not to say") | no | `gender` (empty when not given) |
| Date of birth (day, month, year) | yes | `date_of_birth`, `YYYY-MM-DD` |
| How did you hear about us? | yes | `heard_about`: Booking.com, AirBnB, Agoda / Google Maps / Instagram / Website / Outdoor Advertisement / Friends Recommendation / Other |
| Where did you hear about us? (only for Other) | yes, if Other | `heard_about_other` |
| Comments | no | `comments` |
| I'm considering buying a property in Bali | no | `property_interest` (`yes` / `no`) |

Also sent: `form_type` = `guest_checkin`, `source` = "Amazona guest check-in", `tags` = "Amazona website, Guest check-in" (plus ", Property interest" when ticked), `checked_in_on` (Bali date), `received_at`, `page_url`, `ip`, `user_agent`. The "heard about" wording matches Coco's exactly so both resorts report the same way; add options rather than rewording live ones.

How it works: the page checks everything first, then posts to the booking system, `https://book.amazonajungleresort.com/api/check-ins` (the `data-endpoint` on the page's `<body>`). The booking system checks it all again (country from the same list as `assets/js/countries.js`, real dates only, nothing in the future), **saves it in its database**, then sends it to Zapier. Staff see every registration in the booking system's **Admin → Check-ins** (search, dates, CSV, property interest), whether or not Zapier worked. After sending, the guest sees "You're registered" and a "Register another guest" button, so one phone can register a whole family.

**Connect it to GoHighLevel:** in Zapier make a new Zap, trigger **Webhooks by Zapier → Catch Hook**, copy its URL and put it in the booking system's `.env` on the server, then `php artisan config:cache`:

```
ZAPIER_CHECKIN_HOOK=https://hooks.zapier.com/hooks/catch/...
```

Submit one test check-in, then add the GoHighLevel action **Create or update contact** and map the fields above (date of birth and country are standard GoHighLevel fields; gender, heard about and property interest need custom fields, or use the tags). The payload also has `check_in_id`, the row's number in Admin. If Zapier is down, the check-in stays saved and is sent again every 15 minutes; Admin shows "Not in GoHighLevel yet" and has a "Send to GoHighLevel again" button.

Protection (in the booking system): honeypot field, a minimum of 4 seconds on the page, posts from other websites refused, and 40 check-ins per connection every 10 minutes (guests on the resort Wi-Fi share one address; `CHECKIN_RATE_LIMIT`). If the booking system can't be reached, the guest is offered WhatsApp or reception. The page is `noindex`, blocked in `robots.txt` and left out of the sitemap.

Optional: put a WhatsApp group invite link in `data-group` on the page's `<body>` and guests are sent there 2.5 seconds after registering, as at Coco.

## Online booking and payment

Bookings are handled by the booking API, a separate Laravel app in `amazona-booking-api` (its own README covers the server). The website only talks to it from the browser:

1. **Step 2 to 3:** `booking.html` asks `POST /api/availability`. The API checks the dates in Guesty and returns the exact price, plus each payment method that is switched on with its own fee and total. If the dates don't work (taken, minimum stay, no arrivals that day), the guest goes back to step 2 with a sentence saying what to change.
2. **Choose how to pay:** with both methods on, step 3 shows "How would you like to pay?": Card (DOKU, charged in rupiah, 3% fee) or PayPal (charged in euros, 4.4% + €0.35 fee). The price box and the button ("Continue to secure payment" / "Continue to PayPal") follow the choice. With one method on, no choice is shown.
3. **Pay:** `POST /api/bookings` (with `payment_method`) holds the dates in Guesty and returns DOKU's page or PayPal's. The browser goes straight there.
4. **Back:** DOKU sends the guest to `booking-status.html?ref=...&t=...`; PayPal sends them to the API first, which takes the payment and then forwards them to the same page. That page asks the API what really happened and shows confirmed, payment received, not completed (with a Pay now button) or expired.

The API's address is the `data-api` attribute on the `<body>` of `booking.html` and `booking-status.html`. If you remove it, the booking page falls back to the old "booking request" form that goes to `api/lead.php`.

Prices: the residence cards and the calculator still work out prices in the browser, but the amount charged always comes from the API, and step 3 shows that figure before the guest pays. If a rate changes, change it in the API's `config/amazona.php` and on the website.

Guests no longer go to `api/lead.php` when they book. The API sends bookings to the same Zapier hook (if `ZAPIER_BOOKING_HOOK` is set) tagged "Amazona website, Booking started" and "Amazona website, Booking paid".

`booking.html`, `booking-status.html`, `assets/js/main.js` and `assets/css/style.css` were edited by hand for this (16 Nov 2026). If the pages are ever rebuilt with the Python generator, carry these changes into it first or they will be lost.

## Online booking Open / Closed

Online booking is **closed until the owner opens it** in the booking system's Admin → Settings → Online booking. Every page starts with `<body class="res-closed">`, so it shows the closed version straight away:

- `booking.html` shows "Online booking opens soon." with the register-interest form (to `api/lead.php`) and WhatsApp, instead of the booking steps,
- the home calculator and residence pages say "Online booking opens soon" and point to the form, with prices as a preview.

When the page loads, `main.js` reads `/api/residences`; if it says `bookings_open: true` the class comes off and the booking steps appear. A guest already on the booking page who tries to continue after the owner closes it is moved to the closed version. The API refuses bookings while closed anyway, so the page can't be worked around. Browsers keep `/api/residences` for up to 5 minutes, so a switch shows on the site within 5 minutes. No website change is needed to open or close.

If the API can't be reached at all, the page stays in the closed version (register interest), which is the safe side.

## Stays from 15 December 2026

Every page has `<body data-earliest="2026-12-15">`:

- the date pickers start at 15 December 2026 (or today, once that is later), and an earlier check-in is refused with a clear message,
- a green bar at the top says "Now booking stays from 15 December 2026"; it removes itself on the opening day (Bali time),
- the booking API refuses earlier check-ins too (`BOOKING_EARLIEST_CHECK_IN` in its `.env`), and `/api/residences` sends the date, which the page uses in place of the HTML value.

To move the opening day, change `BOOKING_EARLIEST_CHECK_IN` on the API and `data-earliest` on every page (and the date text in the bar and the Terms).

## Security (.htaccess)

`.htaccess` in the site root (Hostinger reads it): forces HTTPS with HSTS, stops other sites framing the pages, turns off folder listings, and never serves `.git`, `.md` notes, `api/config.php` or other settings files. Upload it with the pages. Tested on Apache: pages, scripts and the lead form still load.

## Brand rules

- Logos (client artwork, Nov 2026): `assets/img/logo-green.svg` in the header, `assets/img/logo-cream.svg` in the footer and the dark menu. The favicon and app icons use the "A" from the logo in cream on green. The share image `assets/img/og.jpg` is the cream logo on the palm photo.

- Colours: Ivory `#F1F0EB`, Ink `#23201A`, Ink Deep `#1B1813`, Old Money Green `#2F3B31`, Offwhite `#F8F7F3`. Do not use Clay `#8B7360`.
- Fonts: Cormorant Garamond (headings), Poppins (text), EB Garamond (ritual lines).
- Facility names, spelled exactly: Aluna Garden, Lago, ĀYLA, Prána, Embér, Raíz, Tierra Spa.
- Rates are set in euros (EUR). IDR and USD are shown at the booking API's live rates (`/api/fx/rates`); the IDR rate is the one a card is actually charged at. If the API can't be reached, backup rates in `main.js` are used (IDR 20,400 and USD 1.16 per euro).
- Prices come from the booking API: `main.js` reads `/api/residences` and rewrites every price tagged `data-res` / `data-n` (and the booking buttons and calculator). The figures in the HTML are only what shows if the API can't be reached, so keep them close to `config/amazona.php`.
- Groups: the guest picker goes up to 4 residences' worth of guests; a bigger group than one residence books several of the same type in one payment (the API decides how many and checks they are free).
- Ambassador codes: the booking page has a "Code (optional)" field, and a link like `booking.html?code=MARINE10` fills it in. The code is checked by the API at step 3.
- Long-stay rates: each residence has fixed prices for 7, 10, 14 and 30 nights (the client's price list). A stay of at least that length costs that price divided by its nights, per night, so 8 nights of Cabana is 8 x 465 / 7 = €531.43. `main.js` (`stayEur`) and the booking API work it out the same way, and the API's `stay_rates` replace the backup table in `main.js`. The "Save x%" badge next to each 7-night price is worked out from those figures and rounded down.

## Rates and capacity

Price list of 30 November 2026, in EUR:

| Residence | Guests | Night | 7 nights | 10 nights | 14 nights | 30 nights |
|---|---|---|---|---|---|---|
| Cabana | 2 | 75 | 465 | 660 | 870 | 1,810 |
| Azoria | 3 | 100 | 610 | 865 | 1,140 | 2,370 |
| Kartika | 4 | 125 | 785 | 1,115 | 1,470 | 3,060 |
| Kartika Extended | 5 | 110 | 675 | 960 | 1,265 | 2,625 |

Kartika Extended is not on the client's list: its prices were cut by the average of the other three (about a third). The prices live in the booking API (`config/amazona.php`); the figures in the HTML are the fallback.

## How the pages are made

The pages started out generated by a Python build script, but since 16 November 2026 they have been edited by hand (booking API, EUR prices, opening day, live availability, support email). **This repo is now the source of truth.** Do not regenerate the pages from the old build script: it does not have those changes and would undo them. Make changes directly in the HTML, `assets/css/style.css` and `assets/js/main.js`, and keep the header and footer the same on every page.

## Still to confirm before launch

- Zapier hook in `api/config.php` on the server (forms go to WhatsApp until then).
- Kartika Extended's prices are worked out from the others (see Rates), not from the client's list: confirm them with the client.
- Eight photos from the Canva mock-up were not in the Drive folders.
- Licence for the Adobe Stock spa photo (tierra-09).
- Azoria's main photo (res-13) shows a TV brand logo.
- Instagram handle and map pin.
- The booking@amazonajungleresort.com inbox is set up and checked. The booking API's `.env.example` uses `bookings@` (with an s), so use one address for both.
- Privacy Policy and Terms should be checked by a lawyer.
