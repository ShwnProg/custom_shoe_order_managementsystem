# Interface icons

VELTRA uses Font Awesome Free 6.7.2 from cdnjs. The shared head include is
`views/layouts/components/icons.php`; sizes and alignment live in
`src/css/icons.css`. The online stylesheet and its web fonts require internet
access to cdnjs.cloudflare.com. No Font Awesome kit or account is required.

Use `customer_icon($name, $optionalClass)` for PHP interface icons. Names are
mapped centrally in `views/customer/components/icon.php`. Keep an adjacent
text label, or an accessible name on an icon-only button. Icons themselves
are decorative and hidden from assistive technology.

Admin navigation uses chart-pie for Dashboard, clipboard-list for Manage
Orders, cube for 3D orders, box for ready-made orders, pen-ruler for custom
requests, credit-card for payments, hammer for production, truck for
fulfillment, shoe-prints for products, swatchbook for templates, chart-column
for reports, clock-rotate-left for activity, gear for settings, and
user-shield for staff access.

Use regular icons for notifications, profile, saved designs and bookmarks;
use solid icons for navigation and actions. Preserve the official VELTRA and
Google brand artwork.
