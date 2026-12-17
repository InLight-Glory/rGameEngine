# DESIGNSTANDARD.md
*Master Design Preferences — applies to all projects unless overridden in `.BuildDocs/project.config.md`*

> **Supersedes:** The responsive note in `STANDARDS.md §2` which references "tablet-first." This document is authoritative on layout philosophy. Desktop-first is the baseline. Mobile-ready is the requirement. Tablet adapts between them.

---

## 1. Layout Philosophy 🖥️

**Desktop-First. Mobile-Ready.**

Design starts at the largest viewport and scales *down* — never up.

- Full layouts are designed at desktop width first.
- Responsive breakpoints compress, stack, or hide regions to fit smaller viewports.
- Mobile must be fully functional — not a stripped-down afterthought.
- Tablet is a natural midpoint, not a separate design target.

**Why desktop-first?**
Most complex UIs lose clarity when designed mobile-first and scaled up. Starting at full width lets you make intentional decisions about what to *show*, then decide what to *collapse* — not the other way around.

---

## 2. Namespace & CSS Fingerprint 🔏

All custom CSS classes are scoped under a project namespace to prevent global pollution and create a recognizable fingerprint across projects.

### Base Namespace

The default namespace for all projects is `.AQstyles`:

```css
/* Base namespace applied to all custom structural classes */
.AQstyles.container { ... }
.AQstyles.card      { ... }
.AQstyles.nav       { ... }
```

### Project Override

Each project may define its own namespace in `.BuildDocs/project.config.md`. If a namespace override exists there, it replaces `.AQstyles` for that project only.

```
/* .BuildDocs/project.config.md — Namespace Override */
CSS_NAMESPACE: PROJECTstyles

/* Applied in that project as: */
.PROJECTstyles.container { ... }
.PROJECTstyles.card      { ... }
```

**Rule:** AI must read `.BuildDocs/project.config.md` at the start of any UI build task and apply the correct namespace. If no override is defined, use `.AQstyles`.

### Format

```
.[NAMESPACE].[module]
.[NAMESPACE].[module]--[modifier]
.[NAMESPACE].[module]__[element]
```

Examples:
```css
.AQstyles.card                   /* base card */
.AQstyles.card--highlighted      /* modifier */
.AQstyles.card__header           /* child element */
```

---

## 3. Breakpoint System 📐

All breakpoints are defined as CSS variables. Changing a value here propagates everywhere — no hunting through media queries.

```css
/* ============================================================
   BREAKPOINTS
   TWEAK: Adjust these to match the target device range for
   this project. All media queries must reference these —
   never use hardcoded pixel values in media queries.
   ============================================================ */

:root {
  --bp-mobile:  480px;    /* Phones portrait — single column, stacked regions */
  --bp-tablet:  768px;    /* Tablets / large phones landscape */
  --bp-desktop: 1024px;   /* Laptops and small desktops — full layout active */
  --bp-wide:    1440px;   /* Large monitors — max-width cap kicks in */
}
```

---

## 4. Macro Layout — Grid Regions 🗺️

The page is divided into **Regions** using `grid-template-areas`. Regions are the large structural zones (sidebar, header, main, panel, footer). All region variables live in one block — rearranging the layout means changing the template string, not the DOM.

### 4.1 Region Configuration Variables

```css
/* ============================================================
   REGION LAYOUT — GRID TEMPLATE
   TWEAK: Edit the template strings to rearrange entire regions.
   TWEAK: Edit column/row values to resize regions.

   WHY: grid-template-areas is used for macro layout because named
        regions can be repositioned without touching HTML or JS.
        Flexbox handles internal alignment within each region.
   ============================================================ */

:root {
  --desktop-layout:
    "header  header  header"
    "sidebar main    panel"
    "footer  footer  footer";

  --tablet-layout:
    "header  header"
    "sidebar main"
    "footer  footer";

  --mobile-layout:
    "header"
    "main"
    "footer";

  /* Column proportions — must match column count in --desktop-layout */
  --desktop-columns: 220px 1fr 280px;   /* sidebar | main | panel */
  --tablet-columns:  200px 1fr;
  --mobile-columns:  1fr;

  /* Row sizing */
  --header-height: 64px;
  /* TWEAK: Changing --header-height affects the grid row AND any
            position:sticky elements that use it as an offset. */

  --footer-height: 48px;
}
```

### 4.2 Region Visibility Controls

```css
/* ============================================================
   REGION VISIBILITY
   TWEAK: Set to 0 to hide a region at a given breakpoint.
          Set to 1 to show it.

   WHY: Visibility is controlled by variables, not scattered
        display:none rules, so AI can toggle regions from the
        config block without hunting through media queries.
   ============================================================ */

:root {
  --show-sidebar:        1;
  --show-panel:          1;
  --show-header:         1;
  --show-footer:         1;

  --show-sidebar-tablet: 1;
  --show-panel-tablet:   0;   /* Panel collapses into main on tablet */

  --show-sidebar-mobile: 0;   /* Sidebar becomes a drawer on mobile */
  --show-panel-mobile:   0;
}
```

---

## 5. Component Layout — Flexbox Sections 📦

Inside each Region, components and sections use `flexbox`. Flexbox handles internal flow, spacing, and wrapping — not structural positioning (that is the grid's job).

```css
/* ============================================================
   COMPONENT LAYOUT VARIABLES
   TWEAK: Adjust gaps, padding, and column counts here.
          These affect all sections and card grids app-wide.
   ============================================================ */

:root {
  --section-gap:      24px;   /* Vertical gap between stacked sections */
  --component-gap:    16px;   /* Gap between components within a section */
  --content-padding:  24px;   /* Inner padding of content regions */

  /* Card grid columns */
  --card-columns:        3;   /* TWEAK: Cards per row at desktop */
  --card-columns-tablet: 2;   /* TWEAK: Cards per row at tablet */
  --card-columns-mobile: 1;   /* TWEAK: Cards per row at mobile */

  /* Max item counts — enforced in the rendering function, not the template */
  --max-list-items:    20;    /* TWEAK: Cap feed length before pagination triggers */
  --max-card-items:    12;    /* TWEAK: Max cards before grid caps */
  --max-dropdown-items: 8;    /* TWEAK: Max dropdown items before it scrolls */
}
```

**Max item enforcement (JS):**
```javascript
// TWEAK: MAX_LIST_ITEMS controls feed length before pagination.
//        Increase for longer feeds, decrease for performance.
const MAX_LIST_ITEMS = parseInt(
  getComputedStyle(document.documentElement).getPropertyValue('--max-list-items')
) || 20;

function renderList(items) {
  const capped = items.slice(0, MAX_LIST_ITEMS);
  // render capped...
}
```

---

## 6. Component Patterns 🧩

All components follow a standard structure with clearly marked TWEAK zones. When a component pattern needs replacing, swap the function by name — the CSS variable contract stays the same.

### 6.1 Button

```css
/* ============================================================
   BUTTON VARIABLES
   TWEAK: Changing --btn-radius affects every button in the app.
   TWEAK: Changing --btn-primary-bg changes the primary action color.
   ============================================================ */

:root {
  --btn-padding-y:          10px;
  --btn-padding-x:          20px;
  --btn-font-size:          14px;
  --btn-font-weight:        600;
  --btn-radius:             6px;    /* TWEAK: 0 = sharp, 999px = pill */
  --btn-min-width:          120px;

  --btn-primary-bg:         #0055FF;
  --btn-primary-text:       #FFFFFF;
  --btn-primary-hover-bg:   #0044CC;

  --btn-secondary-bg:       transparent;
  --btn-secondary-text:     #0055FF;
  --btn-secondary-border:   #0055FF;

  --btn-danger-bg:          #CC2200;
  --btn-danger-text:        #FFFFFF;

  --btn-disabled-opacity:   0.45;   /* TWEAK: Applied to all disabled states */
}
```

```html
<button class="AQstyles btn btn--primary">Label</button>
<button class="AQstyles btn btn--secondary">Label</button>
<button class="AQstyles btn btn--danger">Confirm Delete</button>
<button class="AQstyles btn btn--primary" disabled>Loading...</button>
```

---

### 6.2 Card

```css
/* ============================================================
   CARD VARIABLES
   TWEAK: --card-radius and --card-shadow control card elevation feel.
   ============================================================ */

:root {
  --card-padding:       20px;
  --card-radius:        10px;
  --card-bg:            #FFFFFF;
  --card-border:        1px solid #E5E7EB;
  --card-shadow:        0 2px 8px rgba(0,0,0,0.06);
  --card-shadow-hover:  0 6px 20px rgba(0,0,0,0.12);
  --card-header-font-size:   16px;
  --card-header-font-weight: 600;
  --card-image-height:  200px;    /* TWEAK: Set to auto for fluid image height */
  --card-action-gap:    12px;
}
```

```html
<div class="AQstyles card">
  <div class="AQstyles card__image"><!-- optional --></div>
  <div class="AQstyles card__header">Title</div>
  <div class="AQstyles card__body">Content</div>
  <div class="AQstyles card__actions">
    <button class="AQstyles btn btn--primary">Action</button>
  </div>
</div>
```

---

### 6.3 Form

```css
/* ============================================================
   FORM VARIABLES
   TWEAK: --field-height minimum is 44px for touch targets.
          Do not go below this on mobile.
   TWEAK: --form-max-width prevents forms from over-stretching
          on wide screens. Adjust per layout context.
   ============================================================ */

:root {
  --field-height:         44px;
  --field-padding-y:      10px;
  --field-padding-x:      14px;
  --field-radius:         6px;
  --field-font-size:      14px;
  --field-bg:             #FFFFFF;
  --field-border:         #D1D5DB;
  --field-border-focus:   #0055FF;
  --field-text:           #111827;
  --field-placeholder:    #9CA3AF;
  --label-font-size:      13px;
  --label-font-weight:    500;
  --label-color:          #374151;
  --label-gap:            6px;
  --field-border-error:   #CC2200;
  --field-border-success: #16A34A;
  --form-gap:             20px;
  --form-max-width:       480px;    /* TWEAK: Widen for multi-column forms */
}
```

```html
<form class="AQstyles form" novalidate>
  <div class="AQstyles form__field">
    <label class="AQstyles form__label" for="email">Email</label>
    <input class="AQstyles form__input" type="email" id="email" />
    <span class="AQstyles form__error" aria-live="polite"></span>
  </div>
  <div class="AQstyles form__actions">
    <button class="AQstyles btn btn--primary" type="submit">Submit</button>
  </div>
</form>
```

**Rule:** Forms never submit directly from the View. Input is passed to a Connector which invokes the Engine. Per `STANDARDS.md §1.1`.

---

### 6.4 Modal

```css
/* ============================================================
   MODAL VARIABLES
   TWEAK: --modal-anim-duration: set to 0ms to disable animation.
   TWEAK: --modal-max-width: cap the dialog width on large screens.
   WHY: On mobile, modals become bottom sheets by default — this
        is a UX decision, not a styling shortcut. Bottom sheets
        feel native on touch devices; centered dialogs do not.
   ============================================================ */

:root {
  --modal-overlay-bg:       rgba(0, 0, 0, 0.5);
  --modal-overlay-blur:     4px;              /* TWEAK: Set to 0 to remove blur */
  --modal-max-width:        560px;
  --modal-padding:          32px;
  --modal-radius:           12px;
  --modal-bg:               #FFFFFF;
  --modal-shadow:           0 20px 60px rgba(0,0,0,0.2);
  --modal-anim-duration:    200ms;
  --modal-mobile-radius:    12px 12px 0 0;   /* Rounded top, flat bottom on mobile */
}
```

```html
<div class="AQstyles modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
  <div class="AQstyles modal__overlay"></div>
  <div class="AQstyles modal__dialog">
    <div class="AQstyles modal__header">
      <h2 class="AQstyles modal__title" id="modal-title">Modal Title</h2>
      <button class="AQstyles modal__close" aria-label="Close">×</button>
    </div>
    <div class="AQstyles modal__body"><!-- content --></div>
    <div class="AQstyles modal__footer">
      <button class="AQstyles btn btn--secondary">Cancel</button>
      <button class="AQstyles btn btn--primary">Confirm</button>
    </div>
  </div>
</div>
```

**Modal rules:**
- Controlled by Connectors, never opened from View logic directly.
- Escape key and overlay click always close the modal.
- Focus is trapped inside an open modal.
- On mobile, defaults to bottom-sheet behavior.

---

## 7. Typography Scale 🔤

```css
/* ============================================================
   TYPOGRAPHY
   TWEAK: Changing --font-base scales the entire type system.
   TWEAK: Changing --font-family changes all text app-wide.
   ============================================================ */

:root {
  --font-family:    'Inter', system-ui, -apple-system, sans-serif;
  --font-base:      16px;

  --text-xs:    12px;    /* Captions, labels, helper text */
  --text-sm:    14px;    /* Body secondary, table data */
  --text-md:    16px;    /* Body primary */
  --text-lg:    18px;    /* Sub-headings, card headers */
  --text-xl:    22px;    /* Section headings */
  --text-2xl:   28px;    /* Page headings */
  --text-3xl:   36px;    /* Hero headings */

  --weight-normal:   400;
  --weight-medium:   500;
  --weight-semibold: 600;
  --weight-bold:     700;

  --leading-tight:  1.2;    /* Headings */
  --leading-normal: 1.5;    /* Body copy */
  --leading-loose:  1.8;    /* Long-form reading */
}
```

---

## 8. Color Tokens 🎨

```css
/* ============================================================
   COLOR TOKENS
   TWEAK: Swap entire themes by changing these variables.
          Use semantic names (--color-primary) not literal names
          (--color-blue) so tokens survive theme changes.
   ============================================================ */

:root {
  --color-primary:       #0055FF;
  --color-primary-light: #EBF0FF;
  --color-primary-dark:  #003DBB;

  --color-bg:            #F9FAFB;
  --color-surface:       #FFFFFF;
  --color-border:        #E5E7EB;
  --color-text:          #111827;
  --color-text-muted:    #6B7280;

  --color-success:       #16A34A;
  --color-warning:       #D97706;
  --color-danger:        #CC2200;
  --color-info:          #0284C7;
}



color combinations to avoid:
| Background     | Text Color    | Why It Feels Bad                                                         |
| -------------- | ------------- | ------------------------------------------------------------------------ |
| Bright red     | Bright blue   | Creates strong visual vibration; letters feel like they “buzz.”          |
| Neon green     | Hot pink      | Too much saturation fighting for attention.                              |
| Yellow         | White         | Too little value contrast; text disappears.                              |
| Black          | Pure red      | Can feel aggressive and hard to read for long text.                      |
| Bright cyan    | Pure red      | Similar to your light blue/red issue; harsh and uncomfortable.           |
| Orange         | Blue          | Can work in small amounts, but full-saturation text can vibrate.         |
| Purple         | Red           | Colors are too close in value and compete instead of separating clearly. |
| Lime green     | Yellow        | Both are bright and close in value, making edges unclear.                |
| Dark blue      | Purple        | Low separation; text can blend into the background.                      |
| Bright magenta | Electric blue | High saturation plus similar intensity creates eye strain.               |
| White          | Neon yellow   | Technically bright, but nearly unreadable because both are very light.   |
| Red            | Green         | Complementary colors can clash badly, especially at full saturation.     |

```

---

## 9. Required Scaffolding — Ask Protocol 🏗️

Certain UI systems are not assumed by default — they require explicit confirmation before any build begins. AI must ask these questions at the start of every new project UI build, then save the answers to `.BuildDocs/project.config.md`.

### Scaffolding Questions (ask in this order)

**Question 1 — Theme Management:**
```
Should this project include theme management (e.g., light/dark mode toggle)?
Yes / No
```

If Yes → scaffold `:root` theme variables and a toggle mechanism. Save to `.BuildDocs/project.config.md` as:
```
SCAFFOLD_THEME: true
THEME_MODES: light, dark
```

**Question 2 — RBAC UI (only ask if a login system is present or requested):**
```
Does this project require role-based access control (RBAC) UI?
If yes, what user tiers exist? (e.g., Admin, Editor, User)
```

If Yes → scaffold distinct visual states or dashboards per tier. Save to `.BuildDocs/project.config.md` as:
```
SCAFFOLD_RBAC: true
RBAC_TIERS: Admin, Editor, User
```

**Why ask rather than assume?**
Scaffolding theme and RBAC systems that aren't needed wastes tokens and adds complexity the project doesn't require. Asking ensures the scaffold matches actual project needs and creates a permanent decision record in `.BuildDocs/project.config.md`.

---

## 10. Component Swap Protocol 🔄

When a component pattern fails or is being upgraded, follow this to replace it cleanly without disrupting other layers.

```
1. Identify the module by function name — e.g., renderCard(), openModal().
2. Note the input/output contract — parameters, return value.
3. Build the replacement with the same signature.
4. Update the Connector that calls it — change the function name only.
5. Do not change CSS variables unless the new component has a different design contract.
6. Log the swap in `.BuildDocs/error_history.md` if it was triggered by a failure.
```

```javascript
// WHY: Only the Connector reference changes on a component swap.
//      CSS variables and the View template are untouched.

// Connector (before)
renderCard(cardData, document.getElementById('card-grid'));

// Connector (after swap — same signature, new implementation)
renderCardV2(cardData, document.getElementById('card-grid'));
```

---

## 11. Design Checklist ✅

Before delivering any UI:

- [ ] Namespace confirmed — `.AQstyles` or project override from `.BuildDocs/project.config.md`
- [ ] Layout uses `grid-template-areas` for regions, `flexbox` for internal component flow
- [ ] All breakpoints reference CSS variables — no hardcoded pixel values
- [ ] Region visibility controlled by `--show-*` variables
- [ ] Column counts use `--card-columns` and breakpoint variants
- [ ] Max item counts enforced in the rendering function
- [ ] Scaffolding questions answered and saved to `.BuildDocs/project.config.md`
- [ ] Button, card, form, and modal reference their variable blocks
- [ ] Mobile layout is functional and tested
- [ ] No layout logic exists in Engine or Connector layers
