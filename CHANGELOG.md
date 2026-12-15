# Changelog

All notable changes to NSOL Form Builder are documented here.
Format based on [Keep a Changelog](https://keepachangelog.com/); versions follow [SemVer](https://semver.org/).

## [1.2.0] - 2026-12-08

Usability, interface and security update.

### Fixed
- Forms containing an email field could not be submitted once an email was typed (front-end script error).
- Server-side field errors were never shown next to their fields.
- Required fields hidden by conditional logic blocked submission; conditions on checkbox fields did not work.
- Copy shortcode, export, bulk actions and entry delete buttons did nothing outside the builder screen.
- "Export JSON" on the Entries screen exported the form definition instead of the entries.
- reCAPTCHA could not be enabled from Form Settings (saving always turned it off).
- Multi-step progress text was hidden and the percentage was wrong; Submit showed on every step.
- Entry list pagination ignored the search and status filters.
- CSV export printed a PHP 8.4 deprecation notice into the download response, and included empty columns for layout blocks.

### Changed (interface)
- Builder: sticky toolbar, click or keyboard to add fields, field search, move up/down, undo after delete, "Unsaved changes" indicator and leave-page warning, Ctrl/Cmd+S, Esc closes dialogs, notifications for every action.
- "Save Settings & Form" saves immediately instead of requiring a second save.
- Forms list: WordPress-style row actions, unread count; the misleading "Views" column was removed.
- Entries: form overview cards, All/Unread/Read tabs, readable dates, signature images, export respects the status filter.
- Front end: inline validation, jump to first error, loading state, Enter moves to the next step, better mobile layout and focus outlines.

### Security
- Auto-responder: links and file URLs are removed from the copy sent to the visitor-supplied address, limited to 3 per address per hour (`nsol_form_autoresponder_limit`).
- Uploaded files are deleted with their entry or form (only files inside `uploads/nsol-form-uploads/`; files uploaded before 1.1.0 are left in place).
- New privacy setting to stop storing visitor IP and browser details.
- Conditional logic is evaluated on the server.
- Remaining unescaped values in the field settings dialog and entry view are escaped.
- The form delete action only deletes NSOL forms.

## [1.1.0] - 2026-11-21

Security release. Updating is strongly recommended.

### Security
- **Math CAPTCHA bypass fixed.** The expected answer was posted by the browser in a hidden field. It is now validated against an HMAC-signed, expiring (6h), single-use token.
- **reCAPTCHA now works.** The setting existed but nothing rendered or verified it. v2 (checkbox) and v3 (invisible, score threshold 0.5) are rendered and verified server-side with Google `siteverify`. Fails closed if enabled without keys.
- **Restrictions enforced on submit.** `require_login`, `limit_entries` and schedule start/end were only checked when rendering, so a direct POST bypassed them. Also rejects submissions to non-published forms.
- **Removed `nsol_upload_file` AJAX endpoint.** It was unauthenticated, unused by the plugin JS and left orphaned files.
- **Hardened file uploads:** real MIME/extension check (`wp_check_filetype_and_ext`), blocked executable/script extensions including double extensions (`shell.php.jpg`), `is_uploaded_file()` check, randomised file names, dedicated `uploads/nsol-form-uploads/` folder with `index.php` and a `.htaccess` that denies script execution, and cleanup of files from rejected submissions. Admins can no longer add executable extensions to a field's allowed types.
- **Import hardened:** uploaded form JSON is limited to 2 MB, depth-limited, and passed through the same sanitizers as the builder (previously stored raw).
- **CSV export formula injection** (`=`, `+`, `-`, `@`) neutralised.
- **Rate limiting:** 5 submissions / 60s per visitor per form (filterable).
- **IP spoofing:** `CF-Connecting-IP` / `X-Real-IP` were trusted unconditionally. Now only `REMOTE_ADDR` unless opted in via `nsol_form_trusted_proxy_headers`.
- **Server-side value validation:** choice fields must match configured options, URL validation, max-length, scalar/array type checks, PNG data-URL check for signatures.
- **Builder input:** field types whitelisted, IDs restricted to `[A-Za-z0-9_.-]` and de-duplicated, max 500 fields, form layout whitelist, CSS class sanitisation, heading tag whitelist, deep-sanitise depth limit.
- **XSS:** field values are escaped in the admin builder preview; front-end status messages use `.text()` instead of `.html()`.
- **Secrets:** reCAPTCHA secret key is no longer echoed into the settings page (blank = keep saved; checkbox to remove).
- **Email:** sender name/address sanitised against header injection.

### Fixed
- Required **file** fields wrongly failed validation even when a file was attached.
- **Multiple-file** upload fields (`max_files > 1`) were not processed correctly.
- Front-end i18n strings were overwritten by a second `wp_localize_script` call; merged.
- Schedules were compared in server time; now use the site timezone.
- Layout fields (heading, paragraph, html, divider) no longer create empty entry values.

### Added
- `NSOL_Form_Builder\Security` helper class.
- Filters: `nsol_form_trusted_proxy_headers`, `nsol_form_rate_limit`, `nsol_form_rate_limit_window`, `nsol_form_max_value_length`, `nsol_form_captcha_lifetime`, `nsol_form_recaptcha_v3_threshold`.

### Upgrade notes
- Entries saved before 1.1.0 keep working. Files uploaded earlier remain at their original URLs.
- If you use Cloudflare or another proxy and want real visitor IPs recorded, add:
  `add_filter( 'nsol_form_trusted_proxy_headers', fn() => array( 'HTTP_CF_CONNECTING_IP' ) );`
- Cached pages: forms rely on a nonce and a CAPTCHA token (6h). Exclude form pages from long-lived page caches.

## [1.0.0]
- Initial release.
