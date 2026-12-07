# Design guide

The look of the Vintidia Center, kept for every new dashboard. Styles: `src/resources/css/vx.css` (all components) and `theme.css` (brand colours). Look at `admin/dashboard.blade.php` for every component in use.

## Rules

- Light design: white surfaces on a very light grey page (`--vx-bg`), 60 % white · 30 % ink · 10 % accent.
- No gradients, no glows or "smoke". Flat colours, thin borders, soft shadows only on the sign-in card and on hover.
- One font family (Montserrat; Alexandria for Arabic), sizes 12–14 px for body, 21–28 px for page titles.
- Every text through `__()`; Arabic must work right to left (use `inset-inline-*`, `margin-inline-*`, never `left`/`right`).
- Show only real data. Empty lists show an empty state with one clear action, never sample rows.
- Every page checks its permission; menu links, buttons and dashboard tiles hide when the user may not use them.

## Page building blocks

| Class | Use |
|---|---|
| `vx-page-head`, `vx-eyebrow`, `vx-actions` | Dashboard header: small date line, title, subtitle, buttons on the right |
| `ix-head`, `ix-crumb` | Header of normal pages, with breadcrumb |
| `vx-kpis` › `vx-kpi` (`vx-kpi-top`, `vx-kpi-foot`, `vx-delta up`) | Number tiles with icon and "+n last 30 days" |
| `vx-grid` › `vx-main` + `vx-side` | Two columns: wide content and side column |
| `card vx-card` › `vx-card-head` (`h2` + `p`, `vx-link`) | Content card with title, subtitle and "View all" |
| `vx-seg` | Segmented switch (7 / 14 / 30 days) |
| `vx-chart` (`vx-chart-plot`, `vx-tip`, `vx-chart-sum`) | Column chart with tooltip; data in `data-chart` JSON, drawn by `admin.js` |
| `vx-table`, `vx-row-title`, `vx-mono`, `vx-num-cell` | Clean table; first cell with letter tile, name and small line |
| `table table-hover` + `who`, `tile`, `w-act`, `btn-icon quiet` | Admin lists (users, roles): row title with description, icon buttons for edit/delete |
| `vx-status s-live|s-building|s-planned|s-paused` | Status dot + label |
| `vx-steps`, `vx-ring` | Setup checklist with progress ring |
| `vx-stack`, `vx-legend` | Stacked bar with legend |
| `vx-people`, `vx-avatar` | People list with letter avatar |
| `vx-feed` | Activity timeline |
| `vx-empty` (`sm`) / `empty-ix` | Empty state with icon, title, sentence, button |
| `badge ok|warn|soft` | Small status labels |
| `save-bar` + `data-edit` form | Sticky save bar; shows "Unsaved changes" |
| Delete modal `#del` | Buttons with `data-bs-toggle="modal" data-bs-target="#del" data-url data-name` |

## Shell

| Part | Class / file |
|---|---|
| Sidebar | `ix-side`, logo `ix-brand vx-brand` + `vx-brand-tag`, groups `vx-group` / `vx-group-btn` / `vx-group-list` (state in cookie `vx_nav`), user card `vx-me` |
| Top bar | search `ix-find` (Ctrl K), language menu `vx-lang` |
| Loader | `vx-loader` (top bar while a page loads) |
| Toasts | `session('ok')` / `session('bad')` |
| Sign-in | `vx-signin`, `vx-signin-card`, `vx-field` (input with icon), `vx-reveal`, `vx-signin-go`, `vx-signin-foot` |

Icons: Tabler outline SVGs in `src/resources/svg/` used as `<x-ti name="users" />`. Add an icon by saving its SVG there.
