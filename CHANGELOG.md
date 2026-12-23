# Changelog

## December 2026

### Guest check-in form (23 December)
- New page `amazona-jungle-resort-check-in.html` (also `/amazona-jungle-resort-check-in`) with the same fields as Coco's guest registration: name, email, phone, country of residence (type to search), gender (optional), date of birth, how they heard about us (with "Other"), comments and a property-interest box. Sent to the booking system, which saves each registration in its database (Admin → Check-ins, with CSV) and then forwards it to its own Zapier hook (`ZAPIER_CHECKIN_HOOK`) for GoHighLevel, retrying if Zapier is down. See README, "Guest check-in form".
- "Register another guest" after sending, for families on one phone.
- Not in search: `noindex`, blocked in `robots.txt`, not in the sitemap.
- Privacy Policy lists what the registration form asks for.

### Tierra Spa treatment menu (23 December)
- The full menu from the client's Tierra Spa PDF is now on `spa.html`: the thermal circuit in order (sauna, steam, hot bath, cold bath, rest), then Thermal, Holistic Massage, Targeted Relief, Face Rituals, Body Polish with Hands & Feet, and Spa Journeys, with durations and IDR prices, add-ons and thermal day passes.
- No online booking for treatments: guests arrange them on WhatsApp (pre-filled message), by email, or with their host. The old placeholder menu and the "Book a treatment" button were replaced.
- The menu PDF is downloadable at `assets/docs/tierra-spa-menu.pdf` (compressed from 39 MB to 9 MB). Its last page has a "Book here" QR code that points to cocolifestyleresort.com.
- Photos from the menu: `tierra-pool.webp` (thermal pools) in the intro, and three full-width photo breaks with lines from the printed menu: `tierra-water.webp` after Thermal, `tierra-earth.webp` before Face Rituals, `tierra-float.webp` before Spa Journeys. Stylesheet version bumped on the spa page.

### Residence photos, round 2 (21 December)
- New renders from the "Amazona #2" Drive folder (Azoria 39, Cabana 37, Kartika 36 2Br, Kartika Long 12 2Br). Every residence now uses its own photos, no borrowing between residences.
- Files: `assets/img/u-<residence>-1..6.webp` plus `-t` thumbnails. New names so browsers and Cloudflare show the new photos straight away. The December `r-*` files are no longer used.
- Kartika Extended uses the "Kartika Long" folder. Residences page hero now shows Azoria bedroom, Cabana jacuzzi and Kartika living room.

### Booking closed until opened, PayPal (18 December)
- Online booking is closed until the owner opens it in the booking system's Admin. Every page starts closed: the booking page says "Online booking opens soon." with the register-interest form and WhatsApp, and the calculator says rates are a preview. When the API says booking is open, the booking steps come back by themselves (within 5 minutes of the switch). Nothing on the website needs changing to open.
- Step 3 asks "How would you like to pay?": Card (DOKU, in rupiah, 3% fee) or PayPal (in euros, 4.4% + €0.35 fee), each with its own total. The button reads "Continue to PayPal" when PayPal is picked. If only one method is switched on, no choice is shown.
- The result page says "Paid with PayPal, in euros." for PayPal bookings.
- Terms and Privacy mention PayPal next to DOKU.
- Script and stylesheet versions bumped.

### New photos (16 December)
- Each residence now has its own six photos from the new renders (`D:\COCO Dev New Site\_photos\amazona`): Cabana, Azoria, Kartika and Kartika Extended galleries, their cards on the home, residences, booking and residence pages, and the booking page's selected-residence image. Files: `assets/img/r-<residence>-1..6.webp` plus `-t` thumbnails.
- Kartika only had bedroom and living-kitchen renders, so its jacuzzi, bathroom and amenity photos (and Kartika Extended's) are borrowed from the Azoria and Cabana sets. They are labelled "representative", as before.
- New exterior renders in the slots the Canva mock-up marked as missing: the building on the home and about pages and in the pool gallery, building with pool (pool & garden and dining heroes), round stone fire pits (dining hero), sunset deck with yoga mats (wellness hero).
- Renders with a Netflix logo on the TV were left out.
- No longer used, safe to delete: `res-01` to `res-13` (and their `-t` thumbnails), `kartika-01`, `kartika-01-t`, `lobby-02`, `ember-01`, `ember-05`, `ayla-aerial2`, and the old `01.jpg` to `28.jpg`.

## November 2026

### New prices (30 November)
- Prices from the client's new price list: Cabana €75 a night (€465 for 7 nights, €660 for 10, €870 for 14, €1,810 for 30), Azoria €100 (€610, €865, €1,140, €2,370), Kartika €125 (€785, €1,115, €1,470, €3,060).
- Kartika Extended, not on the list, cut by the others' average: €110 a night (€675, €960, €1,265, €2,625).
- Long stays now use the list's fixed 7, 10, 14 and 30-night prices instead of the old 10/11/16/26% discounts. A stay in between is charged at the nightly rate of the shorter tier (8 nights of Cabana = 8 x 465 / 7). The calculator, booking summary and lead form all use the same sum as the booking API, which sends these prices in `/api/residences`.
- "Save x%" badges now differ per residence (Cabana 11%, Azoria 12%, Kartika 10%, Kartika Extended 12%, rounded down). Discount lines read "Long-stay rate". FAQ, Terms and the calculator hint reworded to match.
- Script version bumped so visitors get the new prices.

### Logos (19 November)
- Client logo artwork in place: green logo in the header on every page, cream logo in the footer and the pop-up menu.
- New favicon and app icons from the logo's "A" (cream on brand green), and a new share image (cream logo on the palm photo) for WhatsApp, Facebook and other link previews.
- Stylesheet version bumped so visitors get the new styles.

### Support email (18 November)
- booking@amazonajungleresort.com added as the support and reservations email: Contact page, footer on every page, next to the Register Interest form, Privacy Policy, Terms, resort details for Google, and the fallback message when a form fails to send.

### Live availability on the booking page (18 November)
- Step 2 now checks the chosen residence, dates and guests with the booking system as soon as they're set: "Available for these dates" (with the number of residences for a group), or the reason it isn't and a WhatsApp link. Nothing is held until payment. Quick changes wait a moment and repeat answers aren't asked again.
- "Continue to payment" stays on step 2 when the dates are known to be taken.
- When the booking system can't price the stay, the payment button stays off with "Try again" and a WhatsApp link. It no longer says "you can still continue".

### Two-step staff sign-in and lighter page loads (18 November)
- Booking admin: the owner and staff who can move money (refunds, commission payouts, fee settings) now enter a code from their email after the password. "Trust this browser" skips it for 30 days.
- Prices and exchange rates are now kept by the visitor's browser for 5 and 15 minutes, so browsing the site costs about 2 server requests per visit instead of 2 per page.

### Security (18 November)
- New `.htaccess`: HTTPS forced, HSTS, no framing by other sites, no folder listings, and `.git`, notes and settings files are never served.
- Booking API hardened: caps on unpaid bookings holding rooms (per email and per visitor), password guessing limited across connections, sessions ended when staff are reset or switched off, strict Content-Security-Policy on signed-in pages, safer spreadsheet exports, and a pre-launch `amazona:security-check`.

### Booking open, stays from 15 December (18 November)
- Booking is open now. Guests can book any stay that starts on or after 15 December 2026, the opening day. The date pickers start there, earlier days are greyed out, and a typed-in earlier date gets a clear message. The booking API refuses earlier stays too.
- The green top bar now says "Now booking stays from 15 December 2026" with a "Book your stay" link. It removes itself on the opening day.
- Terms (Reservations) updated to match.

### Group bookings (18 November)
- A group bigger than one residence can now book several of the same type in one booking and one payment, as at Coco: 5 guests in Cabanas get 3 Cabanas. The guest picker goes up to 4 residences' worth (shown as "5 Guests (3 residences)"), and the price, summary and payment step show the count.
- If not enough are free for the dates, the page says how many are left.

### Codes and live prices (16 November)
- Booking page: a "Code (optional)" field for ambassador discount codes. Links like `booking.html?code=MARINE10` fill it in. The price at step 3 shows the code's discount; a code that doesn't work says why and the guest fixes or clears it before paying.
- Prices now come from the booking API (`/api/residences`), so a rate change on the server shows everywhere on the site without editing the pages.
- The summary bar on the payment step shows the server's final total (code and fee included).

### Prices in euros (16 November)
- All rates are now set in euros: Cabana €113, Azoria €148, Kartika €191, Kartika Extended €164 a night. The currency switcher opens on EUR, with IDR and USD as options.
- IDR and USD now use the booking API's live rates instead of fixed ones, so the rupiah price shown is the rupiah price charged.
- The payment step shows the price in euros and, when a few more nights would cost less (27 to 29 nights against the 30-night rate), offers the longer stay with one button.
- Booking API address changed to `book.amazonajungleresort.com`.
- The payment result page no longer passes the booking link on to other sites (no-referrer).
- Terms, Privacy and the booking page copy updated for euros. Lead fields `rate_usd` / `total_usd` are now `rate_eur` / `total_eur`: update the Zapier mapping.

### Online booking (16 November)
- Booking page now books for real through the new booking API: live availability from Guesty, the exact price shown before paying, and card payment on DOKU's secure page. Bank transfer and "Hold my dates" are gone from the payment step.
- Phone / WhatsApp is now required on the booking form, with the country code, because DOKU needs it.
- New `booking-status.html`: where DOKU sends the guest back. It checks the real payment status and shows confirmed, payment received, not completed (with Pay now) or expired.
- Terms (Rates and Payment) and Privacy Policy (DOKU and Guesty named) updated to match.

### Booking and forms
- New brand-coloured date picker for Arrival and Departure on the Register Interest and booking forms, replacing the browser's blue calendar. Works with the keyboard, shades the nights between the two dates, and stays on screen on phones.
- Register Interest and booking request forms now send leads through `api/lead.php` to Zapier, which passes them on to GoHighLevel. If sending fails, the visitor gets a WhatsApp link with their details filled in.
- Spam protection on the form handler: honeypot, minimum time on page, same-domain check, rate limit.

### Reservations
- Reservations are shown as closed until 15 December 2026 (Bali time): top bar, Register Interest form on the booking page, and calculator buttons that lead to it. The site switches to the full booking flow by itself on the opening date.

### Legal
- Wrote the Privacy Policy (Indonesian PDP Law 27/2022, GDPR rights, HighLevel and Zapier named) and the Terms (under construction notice, reservations, rates and currency, payment, cancellations, liability, Indonesian law).
- Removed the "Indicative visuals / front-end demonstration" note from the footer.

### Production readiness
- Canonical links, Open Graph and Twitter share tags, share image, favicon set and web manifest on every page.
- Resort details for Google (JSON-LD) on the home page.
- `robots.txt`, `sitemap.xml` and a branded 404 page.
- Heading order and link labels fixed for screen readers.
- Phone audit scores after the fixes: home page Performance 91, Accessibility 100, Best Practices 96, SEO 100.

### Photos and speed
- Photos placed per the client's Canva mock-up, using the new photos from the Drive folders (palm hero, singing bowls, outdoor cinema and others).
- All photos converted to WebP and compressed. The home hero has a lighter 780px crop for phones.
- Photos below the fold load as you scroll, and the hero and first residence photo are preloaded.
- Azoria page: the main photo now loads in 2.6s on phones, down from 5.1s.

### Design
- Dark overlay on the home page hero so the text reads clearly.
- Hero subtitle: "Water" now sits on the same line as the second sentence (the break is hidden on phones).

### Repository
- Kept the main (non-Minimal) design live. The Minimal version that had been pushed was overridden with `git merge -s ours`.
