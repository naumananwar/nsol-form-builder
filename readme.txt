=== NSOL Form Builder ===
Contributors: naumananwar
Donate link: https://profiles.wordpress.org/naumananwar/
Tags: form builder, contact form, drag and drop, gutenberg, elementor
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Modern, lightweight drag-and-drop form builder with Gutenberg support, conditional logic, multi-step forms, and comprehensive entry management.

== Description ==

**NSOL Form Builder** is a powerful, free WordPress form builder plugin that lets you create professional forms with an intuitive drag-and-drop interface. Build contact forms, surveys, registration forms, booking forms, and more with ease.

= Key Features =

* **Drag & Drop Builder** - Intuitive visual form builder with live preview. Add, reorder, duplicate, and configure fields easily.
* **20+ Field Types** - Text, Email, Number, Phone, URL, Textarea, Dropdown, Radio, Checkbox, Multi-Select, Date, Time, File Upload, Rating, Heading, Paragraph, HTML, Divider, Hidden, Math CAPTCHA, and Page Break.
* **15+ Pre-built Templates** - Contact Form, Newsletter, Registration, Booking, Survey, Quote Request, Job Application, Event RSVP, Feedback, Donation, Support Ticket, Order Form, Quiz, Volunteer Signup, and Waitlist.
* **Conditional Logic** - Show or hide fields based on user input to create dynamic forms.
* **Multi-Step Forms** - Create multi-page forms with progress bar and navigation buttons.
* **Gutenberg Block** - Native block support with live preview inside the Block Editor.
* **Elementor Widget** - Dedicated Elementor widget for seamless page building.
* **Shortcode Support** - Simple shortcode `[nsol_form id="123"]` for any page or post.
* **Form Entries Management** - Store all submissions in the database with search, filter, and bulk actions.
* **CSV & JSON Export** - Export form entries for analysis or record-keeping.
* **Email Notifications** - Admin notifications and user auto-responder emails with smart tags support.
* **Spam Protection** - Honeypot anti-spam and Math CAPTCHA fields built in.
* **Form Scheduling** - Set start and end dates for your forms.
* **Entry Limits** - Restrict the total number of submissions.
* **Login Required** - Restrict forms to logged-in users only.
* **Form Import/Export** - Export and import entire form configurations as JSON.
* **Responsive Design** - Mobile-friendly, modern form layouts.
* **Developer Friendly** - Hooks and filters for extension, clean code following WordPress standards.
* **Translation Ready** - Full internationalization support with POT file included.

= Display Forms Anywhere =

* **Shortcode:** `[nsol_form id="123"]`
* **Gutenberg Block:** Search for "NSOL Form" in the Block Editor.
* **Elementor Widget:** Search for "NSOL Form" in Elementor widgets.
* **PHP Code:** `<?php echo do_shortcode('[nsol_form id="123"]'); ?>`

= Smart Tags =

Smart tags dynamically populate content in email notifications and subjects:

* `{form_title}` - The form title
* `{form_id}` - The form ID
* `{entry_id}` - The submission entry ID
* `{all_fields}` - All form fields in an HTML table
* `{site_name}` - Your site name
* `{site_url}` - Your site URL
* `{admin_email}` - WordPress admin email
* `{date}` - Current date
* `{time}` - Current time
* `{field_id}` - Value of any specific field

= Available Hooks =

* `nsol_form_submission_success` - Fires after a form is submitted successfully.
* `nsol_form_before_render` - Fires before a form is rendered.
* `nsol_form_field_html` - Filter the HTML output of a rendered field.
* `nsol_form_email_headers` - Filter email notification headers.
* `nsol_form_trusted_proxy_headers` - Filter: server variables (e.g. `HTTP_CF_CONNECTING_IP`) trusted to carry the visitor IP behind a proxy/CDN.
* `nsol_form_rate_limit` / `nsol_form_rate_limit_window` - Filters: submissions allowed per visitor (default 5) per window in seconds (default 60). Return 0 to disable.
* `nsol_form_max_value_length` - Filter: maximum characters accepted per text value (default 10000).
* `nsol_form_recaptcha_v3_threshold` - Filter: minimum reCAPTCHA v3 score (default 0.5).
* `nsol_form_autoresponder_limit` - Filter: auto-responder emails per recipient per hour (default 3, 0 disables the limit).

== Installation ==

1. Upload the `nsol-form-builder` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to the **NSOL Forms** menu in your WordPress admin.
4. Click **Add New** to create your first form.
5. Drag fields from the left panel into the form preview area.
6. Save your form and copy the shortcode to display it on your site.

== Frequently Asked Questions ==

= Can I use reCAPTCHA? =

Yes, go to NSOL Forms > Settings and enter your reCAPTCHA site and secret keys. Then enable reCAPTCHA in each form's settings.

= How do I limit the number of entries? =

Open your form in the builder, click Form Settings, go to the Restrictions tab, and set the entry limit.

= How do I schedule a form? =

In the Form Settings > Restrictions tab, set a start and end date/time for your form.

= How do I export entries? =

Go to NSOL Forms > Entries, select a form, and click the Export CSV or Export JSON button.

= Can I use this with WooCommerce? =

Yes, you can add forms to product pages using shortcodes, and use the contact/order form templates for lead generation.

= Does it work with page builders? =

Yes, NSOL Form Builder works with Elementor, Gutenberg, Classic Editor, and any page builder that supports shortcodes.

= Is the plugin translation-ready? =

Yes, the plugin is fully internationalized and includes a POT file for translation.

== Changelog ==

= 1.2.0 =
* Fix: forms with an email field could not be submitted; field errors were not displayed; hidden conditional fields blocked submission.
* Fix: copy, export, bulk and delete buttons outside the builder; entries JSON export; reCAPTCHA toggle; multi-step progress; filtered pagination.
* Improvement: redesigned builder toolbar, click-to-add, field search, undo, unsaved-changes warning, keyboard shortcuts, notifications.
* Improvement: clearer forms list and entries screens; better front-end validation and mobile layout.
* Security: auto-responder anti-abuse (no links, rate limited), uploaded files deleted with entries, option to not store IP addresses.

= 1.1.0 =
* Security: Math CAPTCHA is now verified with a signed, expiring, single-use token. Previously the expected answer was sent to the browser and could be bypassed.
* Security: reCAPTCHA (v2 and v3) is now actually rendered and verified server-side when enabled for a form.
* Security: Login-required, entry-limit and schedule restrictions are now enforced when a form is submitted, not only when it is displayed.
* Security: Removed the unauthenticated `nsol_upload_file` AJAX endpoint (unused, allowed anonymous uploads).
* Security: File uploads are validated by real file type, blocked-extension list (including double extensions) and stored in a protected `nsol-form-uploads` folder with randomised file names. Rejected submissions delete their files.
* Security: Imported form JSON is now sanitized like builder input and limited to 2 MB.
* Security: CSV export neutralises spreadsheet formula injection.
* Security: Per-visitor rate limiting on submissions.
* Security: Visitor IP uses `REMOTE_ADDR` unless proxy headers are explicitly trusted via a filter (prevents IP spoofing).
* Security: Submitted values validated server-side: choice fields must match defined options, URL validation, max length, array/scalar type checks, signature format.
* Security: Field IDs, field types, layouts and CSS classes are whitelisted/sanitized when saving forms; allowed upload types can no longer include executable extensions.
* Security: Escaped field values in the admin builder preview (stored XSS) and replaced `.html()` with `.text()` for front-end status messages.
* Security: The reCAPTCHA secret key is no longer printed into the settings page.
* Security: Email sender name/address hardened against header injection.
* Fix: Required file upload fields no longer fail validation when a file was provided.
* Fix: Multiple-file upload fields are now handled correctly.
* Fix: Front-end i18n strings were being overwritten by a duplicate script localization.
* Fix: Form schedules now respect the site timezone.
* Improvement: Added `Security` helper class; new filters for rate limiting, trusted proxy headers and value length.

= 1.0.0 =
* Initial release.
* Drag & drop form builder with 20+ field types.
* 15+ pre-built form templates with one-click import.
* Conditional logic for dynamic forms.
* Multi-step forms with progress bar.
* Gutenberg block and Elementor widget.
* Form entries storage and management.
* CSV and JSON export.
* Email notifications with smart tags.
* Honeypot and Math CAPTCHA spam protection.
* Form scheduling and entry limits.
* Form import and export.
* Responsive, mobile-friendly design.
* WordPress coding standards compliant.
* Full internationalization.

== Upgrade Notice ==

= 1.2.0 =
Fixes a bug that stopped forms with email fields from being submitted, plus interface and security improvements.

= 1.1.0 =
Security release. Fixes CAPTCHA bypass, enforces form restrictions on submit, hardens uploads and import. Updating is strongly recommended.

= 1.0.0 =
Initial release of NSOL Form Builder.
