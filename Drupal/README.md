# School Term Dates (Drupal 10.2+ / 11)

Package: Multimedia Star One. Author: Simon Gray. Licence: GPL-2.0-or-later (https://www.gnu.org/licenses/old-licenses/gpl-2.0.html; drupal.org packaging adds LICENSE.txt).

A Drupal version of the School Term Dates Jadu Homepage widget.

## What it does

Installing the module creates a **School Term Dates** content type.

- **Create a page:** Content > Add content > School Term Dates. Create as many pages as you need.
- **URL alias:** a page gets an alias from its title (for example `/primary-schools-2026-27`, with `-1`, `-2` added if it is taken). Type your own in the URL alias box to override it. An alias that is already set is never changed, and clearing it makes a new one from the title when you save.
- **List pages:** Content > School term dates in the admin menu (the Content list filtered to this type), or the "Add School Term Dates" button on the Content page.

### Page fields

- **Content above the term dates** and **Content below the term dates**: optional formatted text.
- **School years**: see below.
- **Related content**: optional, one or more links (title and internal or external address), shown after the content below.

### Entering school years (the page edit form)

1. **Add new school year**: enter the start and end of Term A and Term B for the Autumn, Spring and Summer terms, then select **Add school year**. There is no half-term field: the half term is the gap between Term A and Term B. The school year itself runs from the start of Autumn Term A to the end of Summer Term B. Dates are validated (order, valid dates, no overlap with another school year on the page).
2. **Existing school years**: a table below lists the years already entered, each with **Edit** and **Delete**. Edit loads the year into the form above ("Update school year" / "Cancel edit").
3. Changes are held on the form and saved when you save the page, as with any Drupal content. If you type dates but forget to add them, saving is stopped with a message.

### What visitors see

- **Infobox** (white text on green by default): during term time, the next school holiday and a countdown; during a holiday, the next half term / term period and a countdown. Days up to 14 days away, then weeks.
- **Cards** for the current school year: Autumn, Spring and Summer, each with Term A, Half term and Term B shown as a definition list with `<time>` elements, and a coloured heading.
- **Add to calendar**: a button with the classes `btn btn-start` (plus Drupal's `use-ajax`, which opens the modal). It opens a modal offering **Add to my calendar** (also `btn btn-start`; a `webcal://` link that opens the visitor's calendar app; on phones and tablets that can share files, the calendar file is shared so the calendar app is offered straight away) and **Save the .ics file** as the fallback. Events are all-day and marked free: one for each term start, one for each term end and a multi-day half-term event.
- **Future school years** and **Past school years** in twisters (`<details>`); past years have no calendar button.
- "Today" is the date in the site's time zone (Configuration > Regional settings). The output expires at midnight so the infobox stays correct. Drupal's Internal Page Cache ignores a page's max-age, so pages with these dates are kept out of it (they are still cached by the Dynamic Page Cache, which expires them at midnight) and are sent with no-cache headers.

## Configuration

Configuration > Content authoring > School Term Dates (permission "Administer School Term Dates settings"):

- Infobox wording for term time and holiday time, and the infobox colours.
- Heading colours for the Autumn, Spring and Summer cards (defaults #c2570c, #b7d2ff and #ffff88), and the card background.
- **Custom CSS**, added after the default styles so it overrides them. The settings page lists the selectors and CSS custom properties.

Templates can be overridden in your theme: `school-term-dates.html.twig`, `school-term-dates-year.html.twig` and `school-term-dates-calendar.html.twig`.

## Install

1. Copy the `school_term_dates` folder to `modules/custom/`.
2. Enable it: `drush en school_term_dates` (or Extend in the admin UI).
3. Give editors the "School Term Dates: Create new content" and "Edit" permissions.

If you installed an earlier version of this module, uninstall it first (delete the School Term Dates content and content type, run cron, then uninstall), because the stored fields changed. Settings are only installed with the module, so an existing site keeps its saved colours until you change them under Configuration.

Requires the core modules Node, Field, Text, Link, Path and Path alias.

## Tests

```
vendor/bin/phpunit -c web/core modules/custom/school_term_dates/tests
```

The unit tests have no Drupal dependency; the Kernel test needs a Drupal install.

## AI Transparency

This module was created with the help of Claude
