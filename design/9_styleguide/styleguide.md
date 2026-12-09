# Styleguide

The site's colors, font, sizes, & the look of its shared parts, as one CSS file of variables named by their job, so every page looks the same.

**Files in this folder:**
- `styleguide_variables.css`: every color, the font, & the sizes, named by their job, & the Bootstrap 5.3 parts pointed at them. The site's `css/style.css` holds the same rules.
- `styleguide_preview.html`: a page with every shared part, built with the real Bootstrap & this CSS. Open it in a browser.
- `images/styleguide_desktop.png` (1280 px) & `images/styleguide_phone.png` (375 px): that page, rendered.

The preview page & its pictures take the place of a drawing, since they show the actual Bootstrap parts.

## 1. Colors

| Job | Variable | Color | Contrast |
|---|---|---|---|
| Buttons, links, the header | `--color-main` | #2E7D32 green | white text 5.1:1 |
| A main button or link under the mouse | `--color-main-hover` | #1B5E20 | white text 7.9:1 |
| A main button while pressed | `--color-main-press` | #14532D | white text 9.1:1 |
| Diet chips & the rating star | `--color-accent` | #C2410C burnt orange | white text 5.2:1 |
| The page background | `--color-page` | #FAF7F2 cream | |
| Cards, form fields, popups | `--color-surface` | #FFFFFF | |
| All normal text | `--color-text` | #1F2937 | 13.7:1 on the page |
| Hints, the card's time & author, Cancel | `--color-text-muted` | #4B5563 | 7.1:1 on the page |
| The edge of a form field | `--color-field-border` | #8A8378 | 3.8:1 on white |
| Lines between parts, card edges | `--color-line` | #E5E0D8 | decoration only |
| Error messages, wrong fields, Delete | `--color-error` | #B91C1C | 6.5:1 on white |
| Delete under the mouse | `--color-error-hover` | #991B1B | white text 8.3:1 |

**Why green:** it says fresh food, & it stays clearly apart from the red of errors & Delete, so a wrong field never looks like a normal one.

**Every text color reaches at least 4.5:1** (WCAG 2.2 AA for normal text), & the edge of a form field reaches 3:1 (WCAG 1.4.11). Each ratio was measured with the WCAG formula. Success messages keep Bootstrap's own soft green, which is above 4.5:1.

## 2. Font

**Nunito**, for headings & text, in 3 weights: 400 (text), 600 (the open page in the header), & 700 (headings, diet chips). It loads once in the shared head from Google Fonts, & the device's own font shows while it loads. Headings are bold (700).

**Sizes:** Bootstrap's own scale (text 1rem, h1 2.5rem down to h6 1rem). Small text (hints, the card's time & author, diet chips) is 0.875rem.

## 3. Sizes & shapes

| Job | Variable | Value |
|---|---|---|
| Corners of buttons, fields, cards, & popups | `--radius` | 0.5rem |
| The edge of a wrong field | `--field-border-width-error` | 2px, so an error does not rely on color alone |
| The shape of every recipe image | `--card-image-ratio` | 4 / 3 |

Spacing uses Bootstrap's spacing classes (`mb-3`, `p-3`, `gap-2`).

## 4. Shared parts (from Wireframe W0)

| Part | How a page builds it |
|---|---|
| Navbar | `<nav class="navbar navbar-expand-lg site-header" data-bs-theme="dark">`: green, every link white. The open page is bold with a bar below it. On a phone the links sit behind the menu button. "+ New Recipe" & "Sign Up" are white-edged buttons (`btn btn-outline-light`), since a green button can't be seen on the green Navbar |
| Save Recipe | `btn btn-primary` |
| + Add Ingredient, Rate | `btn btn-outline-primary` |
| Cancel | `btn btn-outline-secondary` |
| Delete, Remove | `btn btn-danger` |
| Form field | `form-label` & `form-control` (or `form-select`). A hint: `form-text`. A wrong field: `is-invalid` & `invalid-feedback` |
| Messages after an action | `alert alert-success` & `alert alert-danger`, at the top of the page |
| Diet chip | `<span class="diet-chip">Vegan</span>` |
| Rating | `<span class="rating-star" aria-hidden="true">★</span> 4.6 (12)` |
| Recipe card | `recipe-card` with its image (4:3), title, diet chips, & `card-meta` (time & author) |
| Confirm popup | Bootstrap `modal` |
| Footer | `border-top`, small muted text |

## 5. Considered & not chosen

- A terracotta & olive palette was considered and rejected because its main color sits close to the red of errors.
- A teal & amber palette was considered and rejected because it looks like a tool rather than food.
- Poppins with Open Sans was considered and rejected because 2 font downloads slow the first page, & one rounded font reads well on phones.
- The device's own fonts were considered and rejected because the site would look plainer & differ between devices.

## 6. Checked

- **NFR1:** the preview page at 375 px & at 1280 px has no sideways scrolling, & the header turns into the menu button (see `images/`).
- **Contrast:** every pair in section 1. Two Bootstrap defaults failed & are changed: the header's dim links (about 2.5:1, now white, 5.1:1) & the Cancel button's grey (about 4.4:1, now 7.1:1).
