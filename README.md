# Kavi Kavi barber shop website

A custom WordPress theme for Kavi Kavi, a barber shop on Rua de Alcântara in Lisbon. Visitors can see the services and prices, look through the gallery, find the shop and book a chair online, in English or European Portuguese.

![Home page of the Kavi Kavi website](screenshot.jpg)

## Features

- **Online booking.** Customers choose a service, a day and a free time. The calendar follows the opening hours, breaks, closed days and the number of barbers working, and two people confirming at the same moment can't get the same chair. Each booking gets a short reference and an email with a link to cancel online.
- **English and European Portuguese.** Every page exists in both languages, with Portuguese addresses under `/pt/` (for example `/pt/marcacoes/`). The EN/PT switch sits in the header, and visitors whose browser is set to Portuguese start in Portuguese. Customer emails go out in the language the booking was made in.
- **Pages:** home with a photo slideshow, About us, gallery with filters, booking, contact, testimonials, privacy and a 404 page.
- **Staff screens:** a Shop settings page for the address, phone, opening hours, breaks, holidays and booking rules. Bookings have their own list, with filters for upcoming, today and past. Services, gallery photos, testimonials and contact messages each have their own list too.
- **Motion:** GSAP for page and scroll animation, Lenis for smooth scrolling, and Three.js for the 3D photo ring on the home page, the photo drum on the gallery and the brass scissors.
- **Search and sharing:** page descriptions, `hreflang` links between the two languages, and the shop's details for Google as JSON-LD.

## Built with

- WordPress 6.5 or later and PHP 8.0 or later. It's a classic PHP theme with no build step.
- [Secure Custom Fields](https://wordpress.org/plugins/secure-custom-fields/) for the editable fields. Their definitions are in `acf-json/`.
- GSAP 3.15, Lenis 1.3 and Three.js, included in `assets/vendor/`.
- Rozha One and Hind fonts, served from `assets/fonts/`.

## Install

1. Put the theme in your site's themes folder:

   ```bash
   cd wp-content/themes
   git clone https://github.com/amineyousfii/Kavi-barber-shop-theme-.git kavi-theme
   ```

2. Install and activate the **Secure Custom Fields** plugin. Bookings need it.
3. Activate **Kavi Kavi** under *Appearance > Themes*.
4. Set *Settings > Permalinks* to **Post name**.
5. Create a home page and set it as the static front page under *Settings > Reading*. Then create the other pages with these slugs: `about-us`, `gallery`, `booking`, `contact`, `testimonials` and `privacy`.
6. Fill in **Shop settings** in the admin menu, then add your services and gallery photos.

## Where things are

| Path | What it holds |
|---|---|
| `front-page.php`, `page-*.php`, `page.php`, `404.php` | One template for each page |
| `header.php`, `footer.php`, `template-parts/` | Header with the EN/PT switch, footer, page banner and the "Book" band |
| `inc/booking-engine.php` | Free times, barbers' chairs and saving bookings |
| `inc/booking-mail.php` | Emails to the customer and the shop |
| `inc/rest-api.php` | Routes the booking page and forms call, under `/wp-json/kavi/v1/` |
| `inc/i18n.php`, `inc/lang/pt.php` | Language switch, `/pt/` addresses and the Portuguese texts |
| `inc/settings.php`, `inc/admin.php` | Shop settings page and staff screens |
| `inc/content-types.php` | Services, gallery, testimonials, bookings and messages |
| `inc/seo.php` | Descriptions, sharing tags and JSON-LD |
| `acf-json/` | Field definitions, loaded by Secure Custom Fields |
| `assets/css/main.css` | All the styles |
| `assets/js/` | Booking, gallery, forms, motion and the 3D scenes |

## Editing the Portuguese version

- **Page content** (titles, banners, slides, services, captions) has a "Portuguese:" field next to each English field in the admin. If one is left empty, the English text is shown.
- **Fixed text** in the theme (buttons, labels, error messages, emails) is translated in `inc/lang/pt.php`. Each English sentence is followed by its Portuguese version.

## Not in this repository

Page text, photos, services, prices and bookings are stored in WordPress's database and uploads folder, not in the theme. To move the site to a host, move those as well, for example with a migration plugin.

Booking emails are sent with WordPress's own mail. On a live host, set up SMTP sending so they reach customers' inboxes.
