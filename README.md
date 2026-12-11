# School Term Dates: a Jadu widget and Drupal content type

A widget that shows school term and half-term dates to website visitors, with a countdown to the next holiday or the next return to school. Council and school staff maintain the dates in a simple admin form.

## What it does

**For website visitors **

- Shows a banner counting down to the next school holiday (when it is term time) or to the next return to school (when it is holiday time). The countdown is in days up to 14 days, then in rounded weeks.
- Shows the current school year as three cards (Autumn, Spring, Summer). Each card lists **Term A**, the **half-term** break, and **Term B**.
- Shows future and past school years, tucked away in expandable sections (native `<details>`).
- Has an **Add to calendar** button for the current and future years. It builds an `.ics` file in the browser with, for each term, a one-day "term starts" event, a one-day "term ends" event and a multi-day half-term event. All events are marked transparent, so they do not block the user's calendar.
- Moves on to the next school year automatically on the day after the current year's last day of term, as long as that year's dates have been entered.

**For CMS administrators **

- Add a school year with 12 dates: Term A and Term B start and end, for each of the three terms.
- Edit or delete any existing year.
- Validation with errors shown beside each field: all dates required, valid dates, Term A before the half-term break before Term B, terms in order, and no overlap with another school year.

A school year's own start and end dates are **derived**, not entered: the year runs from the start of Autumn Term A to the end of Summer Term B.

## AI Transparency

Both versions - Jadu and Drupal - were made with the help of Claude.
Released under the [MIT Licence](LICENSE).
