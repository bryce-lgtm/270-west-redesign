# Lead magnets: putting them on a host

Two offers from Ade's "Two lead magnets build plan" (Dec 2026). Each has a sign-up page, a thank-you page,
a Gravity Form and a fillable PDF.

| Offer | Sign-up page | Thank-you page | Form key / title | PDF |
|---|---|---|---|---|
| Medical paperwork guide | `/vac-medical-paperwork-guide/` | `/vac-medical-paperwork-guide-sent/` | `magnet_medical` / Lead Magnet: Medical Paperwork Guide | `assets/docs/medical-paperwork-preparation-guide.pdf` |
| Applicant statement worksheet | `/vac-applicant-statement-worksheet/` | `/vac-applicant-statement-worksheet-sent/` | `magnet_statement` / Lead Magnet: Applicant Statement Worksheet | `assets/docs/applicant-statement-preparation-worksheet.pdf` |

Each form emails the visitor a link to the PDF ("Guide Delivery" notification) and then redirects to the
thank-you page. Neither form notifies the team, feeds Creatio or counts as a GA4/Meta lead yet.

## Order of steps on a host

Run every step only with Bryce's go-ahead for that host. Never use GoDaddy's staging-to-production push,
because production has pages that staging does not.

1. **Ship the code first.** The theme (PDFs, cover images, `landing.css`, `[w270_lead_magnet]`) and
   `wordpress/build/` must be on the host before any import. `import.php` replaces `__W270_HOME__` and
   `__W270_THEME__` in the forms with the host's addresses. An older importer leaves the placeholders in,
   and re-running `--forms` does not repair forms that already exist (use `--refresh-forms=<key>`).
2. **Check for duplicate forms.** `--forms` walks every form in `gravity-forms.json` and matches by title.
   List the host's form titles first and confirm the other seven match, so nothing is created twice.
3. **Import the cover images:** `--media`. It skips files already in the media library.
4. **Create the forms:** `--forms`. Read back both forms' notification message and confirmation URL to
   confirm they hold real addresses, and open each PDF link.
5. **Create the pages:** `--pages --only=<slug>` for each of the four slugs (forms must exist first, or the
   form widget has no id), then `--chrome` for the landing header and footer.
6. **Set Yoast noindex** on all four pages by hand (`_yoast_wpseo_meta-robots-noindex = 1`), as for the
   other landing pages.
7. **Purge the cache** and test once per form: submit, land on the thank-you page, receive the email, open
   the PDF.

The PDF URLs can be cached for a long time. Give a revised PDF a new file name and update the form's
notification, rather than replacing the file in place.

## Reusable band

`[w270_lead_magnet guide="medical"]` or `[w270_lead_magnet guide="statement"]` in an Elementor Shortcode
widget shows the cover, a short pitch and that guide's form. Use it as a secondary offer on low-converting
pages. Never put it on that guide's own page: the page already holds the form, and one Gravity Form twice
on a page breaks. It renders nothing until the form has been imported.
