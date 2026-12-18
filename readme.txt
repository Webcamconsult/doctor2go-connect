=== Doctor2Go Connect ===
Contributors: doctor2go, playfield-media
Tags: online practice, doctors, appointments, telemedicine, booking
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.3
Stable tag: 1.0.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect your WordPress site to doctor2go.online: doctor profiles, online booking, e-mail advice and a patient dashboard.

== Description ==

Doctor2Go Connect turns your WordPress site into the public front end of an online medical practice. It connects your site to [doctor2go.online](https://doctor2go.online), the online practice software by Webcamconsult BV, where appointments, payments, video consultations and patient files are managed.

Patients find a doctor on your site, book a video, physical or walk-in consultation, request written e-mail advice and manage their appointments in a personal dashboard. Doctors keep their public profile up to date directly from the front end.

A doctor2go.online subscription is required. Patient and appointment data is processed and stored by doctor2go.online, see the External Services section below.

= Features =

* **Doctor profiles:** unlimited public doctor profiles with specialty, languages, locations, prices, education, experience, publications and a booking calendar.
* **Doctor overview with search:** filter by specialty, language, country and name.
* **Online booking:** video, physical and walk-in consultations based on the availability in doctor2go.online, with different prices per time slot.
* **E-mail advice:** patients request a written assessment, including photos and medical history.
* **Payments:** handled securely by doctor2go.online (including Stripe and PayPal), with optional VAT on consultation prices.
* **E-mail notifications:** doctors and patients are notified about bookings. All e-mail templates can be customised.
* **Patient area:** registration, login, password reset, appointment overview, favourite doctors, intake questionnaires and access to the secure doctor2go.online patient portal with chat and medical records.
* **Front-end profile editor:** doctors edit their public profile and availability without access to wp-admin.
* **Shortcodes:** place every part (doctor listing, search, calendar, forms, patient pages) on any page.
* **Multilingual:** compatible with Polylang and WPML.

= Manuals =

Step-by-step manuals (PDF) with screenshots:

* [Website admin manual](https://demo-plugin.doctor2go.online/app/uploads/2026/12/Doctor2Go-Connect-Website-Admin-Manual.pdf): connection, pages and shortcodes, all settings, adapting the look.
* [Doctor manual](https://demo-plugin.doctor2go.online/app/uploads/2026/12/Doctor2Go-Connect-Doctor-Manual.pdf): the public profile and the front-end profile editor.
* [Patient manual](https://demo-plugin.doctor2go.online/app/uploads/2026/12/Doctor2Go-Connect-Patient-Manual.pdf): finding a doctor, booking, e-mail advice and the patient account.

A working demo is available at [demo-plugin.doctor2go.online](https://demo-plugin.doctor2go.online/).

= Doctor accounts =

Doctor users and their public profiles are created and updated automatically by doctor2go.online, so the connection details of each doctor are always set correctly. Doctors can log in to your site directly from doctor2go.online (single sign-on), if this option is enabled.

What doctor2go.online can do on your site, after you have entered your organisation API token:

* create new doctor accounts, always with the Doctor role;
* update the doctor profiles (name, prices, booking rules, vacation periods) and take them online or offline;
* log doctors in with a signed link that works once and for 60 seconds, only when single sign-on is enabled.

It can only change or log in accounts that have nothing but the Doctor role. Administrators, editors and every other account with more rights, also when they have the Doctor role as well, are never changed or logged in from doctor2go.online. It never changes the e-mail address or the password of an existing account, and it cannot install, change or remove plugins, themes or settings. Every request is signed with your API token.

= Patient accounts =

The plugin includes its own registration, login and password reset forms that can be placed on any page with a shortcode. They include the required consent checkboxes linked to your terms and conditions, privacy policy and disclaimer pages, and can optionally be protected with Google reCAPTCHA or ALTCHA.

You can also use the standard WordPress registration and login. In that case, enable registration and set the **New User Default Role** (Settings → General) to **Patient**.

Some features are optional and need to be enabled on the plugin settings page.

= Works well with =

* Yoast SEO
* Polylang and WPML
* Solid Security, recommended for medical and privacy-sensitive websites
* Google reCAPTCHA v2 and ALTCHA

== Installation ==

1. In wp-admin, go to Plugins → Add New and search for "Doctor2Go Connect".
2. Click **Install Now** and then **Activate**.
3. Go to **Doctor2Go Connect** in the admin menu and enter the API details of your doctor2go.online account.
4. Place the shortcodes on your pages. An overview of all shortcodes is available under **Doctor2Go Connect → Shortcodes info**.
5. Optional: import sample texts for all e-mail templates. Go to **Tools → Import → WordPress** and upload `sample-emails.xml` from the plugin folder, then adapt the texts under **D2GC E-mail**.

To install manually, upload the `doctor2go-connect` folder to `/wp-content/plugins/` and activate the plugin on the Plugins screen.

== External Services ==

This plugin connects to the external services listed below. For each service you will find what it is used for, which data is sent and when, and links to its terms of service and privacy policy.

= doctor2go.online (Webcamconsult) API =

This plugin is the WordPress front end of the doctor2go.online online practice software by Webcamconsult BV, and a doctor2go.online subscription is required. Doctors, appointments, payments, video consultations and patient files are managed in doctor2go.online. The plugin communicates with the API URL that you enter in the plugin settings.

Data is exchanged in the following situations:

* Doctor profiles: when a doctor account is created or changed in doctor2go.online, doctor2go.online sends the doctor's name, e-mail address, organisation, locations and tariffs to your site, where the WordPress user and the public doctor profile are created or updated.
* Doctor availability: every 15 minutes for each doctor connected to doctor2go.online, and when a doctor profile, doctor listing or booking calendar is shown or a booking is made, the plugin requests the doctor's available time slots. Only the doctor's key is sent, no visitor data.
* Booking an appointment (video, physical or walk-in consultation): the patient's name, e-mail address, phone number, date of birth, salutation, country, language, time zone and reason for the consultation are sent, together with the chosen doctor, date, location and price. The patient is looked up by e-mail address in doctor2go.online and a patient record is created there if it does not exist yet.
* E-mail advice (written consultation): the patient's details listed above, plus the health information entered in the form: description of the complaint, location on the body, when it was first noticed, medical and treatment history, an optional AI assessment, and the uploaded photos and PDF files.
* Patient dashboard: when a logged-in patient opens the dashboard, the patient's appointments and portal links are requested. Registering an account on your site only creates a WordPress user and sends nothing to doctor2go.online.
* Lead forms (optional): when a visitor leaves an e-mail address to receive a link by e-mail, the e-mail address, the link, the page or doctor it belongs to, the language, the wish for a reminder and the consent (with date and version of the text) are sent. doctor2go.online sends the e-mail.
* Cancelling an appointment: the appointment ID is sent.
* Doctors editing their availability in the front end: the booking rules are sent.
* Patients are taken to doctor2go.online for payment, the video waiting room, intake questionnaires and the patient portal.

Terms of service: [https://doctor2go.online/Algemene%20voorwaarden-Webcamconsult-EN.pdf](https://doctor2go.online/Algemene%20voorwaarden-Webcamconsult-EN.pdf)
Privacy policy: [https://doctor2go.online/en/privacy-policy](https://doctor2go.online/en/privacy-policy)

= Google reCAPTCHA (optional) =

Only active when you enter your own reCAPTCHA keys in the plugin settings. It protects the registration, login, booking, walk-in and e-mail advice forms against spam. Without keys, nothing is loaded from or sent to Google.

* Data sent: the reCAPTCHA script is loaded from Google on pages with these forms, which sends the visitor's IP address and browser data to Google. When a form is submitted, the reCAPTCHA token is sent to Google for verification.
* Terms of service: [https://policies.google.com/terms](https://policies.google.com/terms)
* Privacy policy: [https://policies.google.com/privacy](https://policies.google.com/privacy)

= Google Maps (embedded map) =

On doctor profile pages with practice locations, the visitor can show each location on an embedded Google Maps map. Nothing is loaded from Google until the visitor clicks "Show map"; the box explains that Google then receives the visitor's IP address. A link opens the address on the Google Maps website instead. The booking form shows the same "Show map" button for time slots at a practice location.

* Data sent: only after the click, the address of the location is sent to Google to show the map, and Google receives the visitor's IP address and browser data.
* Terms of service: [https://maps.google.com/help/terms_maps/](https://maps.google.com/help/terms_maps/)
* Privacy policy: [https://policies.google.com/privacy](https://policies.google.com/privacy)

= OpenAI API (optional, admin only) =

Used by the translate box on the doctor edit screen in wp-admin, to translate a doctor profile into another language. Only available when the constant `D2GC_AI_API_KEY` with your own OpenAI API key is defined in wp-config.php, and only used when an editor starts a translation.

* Data sent: the texts of the doctor profile that is being translated: job title, subtitle, city, organisation, country of registration, education, work experience and publications, and optionally the profile title and description. No patient data is sent.
* Terms of use: [https://openai.com/policies/terms-of-use](https://openai.com/policies/terms-of-use)
* Privacy policy: [https://openai.com/policies/privacy-policy](https://openai.com/policies/privacy-policy)

= ALTCHA (optional, via the ALTCHA plugin) =

If the separate ALTCHA plugin is active, its widget is shown on the login, registration and lost password forms. Verification is handled entirely by the ALTCHA plugin. Doctor2Go Connect does not send any data to ALTCHA itself.

== Third-party libraries ==

The following libraries are bundled, all under GPL-compatible licenses. They run in the browser and do not send data anywhere.

* Bootstrap 5.3.8 (MIT): [https://getbootstrap.com](https://getbootstrap.com). The stylesheet is an own build from the Bootstrap 5.3 source files ([https://github.com/twbs/bootstrap](https://github.com/twbs/bootstrap)), with a small addition for WordPress blocks. The readable version is included: `public/css/bootstrap.css`.
* FullCalendar 6.1.22 with the Moment Timezone plugin (MIT): [https://fullcalendar.io](https://fullcalendar.io)
* Moment Timezone 0.6.6 (MIT): [https://momentjs.com/timezone/](https://momentjs.com/timezone/)
* Select2 4.2.0 (MIT): [https://select2.org](https://select2.org)
* jQuery ScrollTo 2.1.3 (MIT): [https://github.com/flesler/jquery.scrollTo](https://github.com/flesler/jquery.scrollTo)

The icon font (`public/fonts/d2gc-custom-font`) and the images in this plugin are own designs of the plugin authors, released under the GPLv2 or later like the plugin itself. The font file was generated with the IcoMoon app.

== Frequently Asked Questions ==

= Do I need a doctor2go.online account? =

Yes. Doctor2Go Connect is the WordPress front end of doctor2go.online. Appointments, payments, video consultations and patient files are handled there. Visit [doctor2go.online](https://doctor2go.online) for more information.

= Where do I find the available shortcodes? =

In wp-admin under **Doctor2Go Connect → Shortcodes info** you find all shortcodes with a short description and their options.

= Does it work with my theme? =

Doctor2Go Connect works with any theme. The plugin ships with its own Bootstrap based styling, which you can switch off in the settings if your theme already loads Bootstrap or if you prefer your own styles. Templates can be overridden in your theme.

= Can I use it together with WooCommerce or other booking plugins? =

Yes. Consultations are paid through doctor2go.online, so there is no conflict with the cart or checkout of other plugins.

= Which payment methods are supported? =

Payments are processed by doctor2go.online, which supports among others Stripe and PayPal.

= Where can I get support? =

Please use the support forum of this plugin on WordPress.org.

== Screenshots ==

1. Doctor overview with search filters and the consultations each doctor offers.
2. Doctor profile page with the consultation offers and the e-mail advice form.
3. Booking calendar for video consultations, with the free days from doctor2go.online.
4. The patient's appointments, with pay, join and cancel buttons.
5. Front-end profile editor for doctors.
6. Plugin settings in wp-admin.

== Changelog ==

= 1.0.6 =
* Privacy: Google Maps on doctor profiles only loads after the visitor clicks "Show map".
* Security: doctor2go.online can only change or log in accounts that have nothing but the Doctor role, never an administrator or another account with more rights. It no longer changes the e-mail address of an existing account.
* New: names and icons of the three consult types in the settings (Display tab). Video and physical consults on appointment share one button and one tab, "Consult on appointment", with a calendar icon.
* Changed: the doctor cards in the overview no longer have a "start a consult" button.
* New: own text for the info popup of the consult types (settings, Display tab). Empty = the standard texts. A new installation gets an updated text right away.
* Security: the "Send me the link" form checks a security token, also on cached pages.
* Security: publishing a doctor in wp-admin checks the security token first and then the permission of the user.
* Security: data from doctor2go.online and OpenAI is cleaned before it is stored, also lists such as tariffs and locations.
* Privacy: the pages Privacy policy, Terms and conditions and Disclaimer are created as drafts, so no placeholder text goes online. Until they are published, the consent boxes show their names without a link and warn editors. Existing pages are not changed.
* Privacy: the booking form shows the location of a time slot on a map only after a click on "Show map".
* Changed: the "Send me the link" form uses the same consent box as the consult forms, with links to the terms and conditions, privacy policy and disclaimer. The setting for its own consent text is removed.
* New: prices are shown with the currency symbol, e.g. € 55. Currencies without a symbol show the code behind the price. The filter `d2gc_currency_symbols` adds symbols.
* New: the doctor overview can be filtered on video consults and physical consults separately.
* New: optionally "(video / physical)" behind the consult on appointment, on the doctor cards and the doctor page (setting in the Display tab, on for new installations).
* Fixed: when doctor2go.online does not answer, a doctor shows as not available instead of offering an empty calendar. The sync and the calendar store the availability the same way, for all translations of a doctor.
* Fixed: the back to overview button is centred, and the short e-mail advice form no longer shows the yellow notice.
* Fixed: a patient's time zone is only saved when it is a valid time zone.
* Changed: the search data (schema.org) of a doctor page lists video consults and physical consults as separate offers, each with its own prices; physical consults name the practice. The walk-in offer no longer shows a live available / not available state.
* Changed: the texts of the AI translate box in wp-admin can be translated.

= 1.0.5 =
* Changed: everything the plugin stores has the prefix d2gc_: also the fields of doctors, pages and e-mail templates, and the image sizes. The filter `d2gc_name` lets a website that started with an older version keep its stored names.
* Changed: the old names from before version 1.0.2 ([d2g_*] shortcodes, d2g_* options, hooks and template variables) are no longer part of the plugin.
* Changed: patients after registration and doctors with a login link are logged in with the standard WordPress login cookie, without a filter on the login check.
* Changed: the settings page no longer hides notices of WordPress and other plugins.
* Fixed: the doctors in wp-admin can be sorted by first and last name.
* Fixed: the cancel button no longer shows the loading circle before it is clicked.
* Removed: the icon font in wp-admin (WordPress' own icons are used) and inline scripts. The readable Bootstrap stylesheet is included.
* Changed: new placeholder picture for doctors without a photo.

= 1.0.4 =
* Security: the doctor role is never taken from a registration request, only an administrator can add doctors locally.
* Security: the login link from doctor2go.online is refused when no organisation API token is set.
* Security: new signatures for requests and login links from doctor2go.online, valid for exactly one request. Login links work once and for 60 seconds. The old signatures are no longer accepted.
* Security: booking rules and vacation periods are cleaned completely before they are saved and sent.
* Security: names and comments are escaped in e-mails, links are escaped as URLs.
* Admin CSS and JS are only loaded on the screens of the plugin.
* Changed: prefixes for all global variables, script names, JavaScript objects and classes. The shortcode is now [d2gc_user_name], [d2g_user_name] still works. Template overrides in themes keep working.
* Fixed: monthly booking rules (advanced editor) were saved as weekly rules on the website.
* Fixed: PHP warnings for new pages, the users list, patients without bookings and doctors without data.
* Fixed: the placeholder image for doctors without a photo.
* Security: saving doctors, pages and e-mail templates in wp-admin also checks the permission of the user.
* Security: new passwords need at least 12 characters with upper and lower case letters, a number and a special character, in all forms. Existing passwords keep working.
* Fixed: passwords with special characters work after registration, password reset and in the account settings.
* Fixed: you stay logged in after changing your password in the account settings.
* Fixed: the 2FA button works on every website, also when WordPress is not in the folder /wp.
* Fixed: e-mails are also sent when no sender is set, with the site title and the admin e-mail address as sender.
* Fixed: the pages for login, registration and password stay empty instead of showing the shortcode when these forms are switched off.
* Fixed: the cancellation e-mail when the timezone of the patient is unknown.
* Fixed: escaping of attributes, map address and structured data, and typos in several texts.
* Changed: the browser stores the timezone of the visitor itself, without a request to the website.
* Changed: the texts for patients speak of a doctor. Websites with dermatologists only keep the old texts with the filter `d2gc_dermatology_texts`.
* Changed: prefixes for the cron jobs and the debug setting, existing websites switch by themselves.
* Security: the price of a video booking is taken from the time slot in doctor2go.online, not from the browser.
* Security: the booking form only updates the account of the logged-in patient.
* Security: the doctor profile form only saves the fields of the profile. Themes with extra fields add them with the filter `d2gc_doctor_profile_fields`.
* Security: uploaded photos and PDF files of the e-mail advice are checked as strictly as those of a booking.
* Security: the booking calendar only loads for published doctors.
* Changed: the names of the post types, user roles, user fields and filters have the prefix d2gc_.
* Changed: only doctors and patients are kept out of wp-admin, other user roles are no longer affected.
* Fixed: booking and e-mail advice work without reCAPTCHA keys on new websites, and the keys can be left empty.
* Fixed: registration, confirmation and cancellation e-mails are always sent as HTML.
* Fixed: the submit button of the booking form works again after a missing field or an error.
* New: translations in Italian, French and Portuguese.
* Fixed: the password reset link for user names with special characters.
* Updated: Select2 4.2.0, Moment Timezone 0.6.6 and FullCalendar 6.1.22. Removed unused files and code.
* Translations completed: Romanian, German, Spanish and Dutch.

= 1.0.3 =
* New: sample e-mail templates (`sample-emails.xml`) for import, and links to the admin, doctor and patient manuals on the settings page.
* Light style: cleaner doctor overview, profile pages, tabs, booking calendar (whole day clickable, time slots in a panel below the calendar) and appointment cards.
* Consult forms: photo uploads with preview and clear labels in all e-mail advice and intake forms, price shown in the e-mail advice form, gender field with select2, field borders kept after input.
* Compatibility: theme styles no longer change the checkboxes, switches and close buttons of the plugin.
* Fix: availability sync no longer stops with an error when doctor2go.online returns an error instead of time slots.
* Fix: no PHP warnings for doctor profiles without meta data and for pages without a page identifier.
* Fix: typos in the profile editor.
* Security: e-mail templates are no longer public, their texts can only be seen in wp-admin. They stay translatable with Polylang and WPML.

= 1.0.2 =
* Prefix: shortcodes, options, hooks and functions now use the d2gc_ prefix. Old [d2g_*] shortcodes, d2g_* options and d2g_* hooks keep working.
* Security: prepared SQL with %i for table names, no interpolated SQL, more escaping and nonces; the debug log is only written with WP_DEBUG.
* New: e-mail layout as a template, responsive, with a translatable footer, optionally for all site e-mails.
* New: plugin e-mail templates are chosen in the visitor's language with Polylang and WPML.
* Fixed: plugin pages are no longer created a second time when the plugin is activated again.
* Fixed: the doctor detail page shows the theme header and footer with block themes (e.g. Twenty Twenty-Five).
* Fixed: [d2g_user_name] in the Navigation block of block themes.
* Fixed: imgix parameters were added to the profile picture although imgix was off.
* Fixed: PHP warnings for visitors who aren't logged in, and small template bugs.

= 1.0.1 =
* Security: profile, profile picture, booking rule and vacation updates are only possible for the doctor who owns the profile (or an editor/administrator).
* Security: appointments can only be cancelled, and cancellation e-mails only be sent, by the patient of that appointment.
* Security: reCAPTCHA on the plugin login form no longer blocks logins via wp-login.php.
* New: price and currency per booking rule (simple and advanced editor), loader and messages when saving.
* New: vacation periods in the profile editor, synchronised with doctor2go.online; e-mail advice is paused and a notice is shown during a vacation.
* Replaced fancyBox with Bootstrap modals (licence), removed unused libraries and fonts.
* Fixed: walk-in form data, unclosed HTML tags in the booking rule editor, option names in the walk-in flow, price display with several prices.
* The sidebar detail layout (v1) is no longer offered, existing sites fall back to the full width layout (v2).

= 1.0.0 =
* Initial release.
