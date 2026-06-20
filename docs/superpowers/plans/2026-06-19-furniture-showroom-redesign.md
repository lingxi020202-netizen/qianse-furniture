# Furniture Showroom Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rework the front page into a premium local furniture showroom site with clear product, customization, service, and store sections.

**Architecture:** Keep the current PHP + Bootstrap architecture. Update `data.php` for clean Chinese content and richer structured arrays, update `index.php` for the new page composition, and update `assets/css/style.css` for the visual system while preserving cart and registration behavior.

**Tech Stack:** PHP templates, Bootstrap 5 CDN, plain CSS, existing `assets/js/cart.js`.

## Global Constraints

- Preserve existing `visible_products()`, cart localStorage flow, registration modal, and database fallback behavior.
- Do not add a Node build step or new runtime dependency.
- Use normal Chinese copy and avoid mojibake.
- Add furniture-relevant homepage sections: custom process, space solutions, materials, services, store, and customer installations.
- Keep responsive behavior for mobile and desktop.

---

### Task 1: Add Content Regression Test

**Files:**
- Create: `tests/homepage_content_test.ps1`

**Interfaces:**
- Consumes: `index.php`, `data.php`, `assets/css/style.css`
- Produces: A PowerShell test that exits non-zero when required homepage content is absent.

- [x] **Step 1: Write the failing test**

Create a PowerShell script that reads the template and data files, asserts required Chinese labels and section IDs, and fails if common mojibake markers remain.

- [x] **Step 2: Run test to verify it fails**

Run: `powershell -NoProfile -ExecutionPolicy Bypass -File tests/homepage_content_test.ps1`
Expected: FAIL because the current page still has mojibake and does not include all new sections.

### Task 2: Replace Homepage Content Model

**Files:**
- Modify: `data.php`

**Interfaces:**
- Consumes: Existing `index.php`, `cart.php`, and helper functions from `db.php`
- Produces: `$site`, `$carousel`, `$categories`, `$products`, `$customSteps`, `$spaceSolutions`, `$materials`, `$servicePromises`, `$installations`, and `$storeHighlights`

- [ ] **Step 1: Update data arrays**

Replace mojibake content with clean Chinese content and add the new arrays used by the redesigned homepage.

- [ ] **Step 2: Run the content test**

Run: `powershell -NoProfile -ExecutionPolicy Bypass -File tests/homepage_content_test.ps1`
Expected: still FAIL until `index.php` and CSS are updated.

### Task 3: Rebuild Homepage Template

**Files:**
- Modify: `index.php`

**Interfaces:**
- Consumes: Arrays from `data.php`, helpers from `db.php`, and `assets/js/cart.js` data attributes.
- Produces: A redesigned homepage with sections `products`, `custom-process`, `space-solutions`, `materials`, `services`, `installations`, and `store`.

- [ ] **Step 1: Replace page markup**

Keep the PHP registration and product query logic, then replace the visible markup with the new showroom structure.

- [ ] **Step 2: Run the content test**

Run: `powershell -NoProfile -ExecutionPolicy Bypass -File tests/homepage_content_test.ps1`
Expected: FAIL only if styling selectors or remaining mojibake are still missing.

### Task 4: Apply Visual System

**Files:**
- Modify: `assets/css/style.css`
- Modify: `assets/js/cart.js`

**Interfaces:**
- Consumes: New HTML class names from `index.php`
- Produces: Responsive premium showroom styling and clean Chinese cart button feedback.

- [ ] **Step 1: Replace front-end styles**

Use a warm neutral, walnut, deep green, and brass palette with 8px card radius, clear hover states, stable layout dimensions, and responsive section spacing.

- [ ] **Step 2: Fix cart button Chinese labels**

Replace mojibake strings in `assets/js/cart.js` with clean Chinese text.

- [ ] **Step 3: Run final verification**

Run:
`powershell -NoProfile -ExecutionPolicy Bypass -File tests/homepage_content_test.ps1`
`git diff --check`

Expected: both commands exit 0.
