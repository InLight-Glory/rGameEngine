# Mindmaps + JSON sidecar + kanban workflow

**Audience:** aiEngineers, aiPM  
**Scope:** build3 coordination only — not product routes under `site/`

This doc is the **workflow brief** for domain planning artifacts. Full aiIdeas section rules, inventory tables, and HTML checklists live in [`docs/AI-PLANNING-STANDARDS.md`](../docs/AI-PLANNING-STANDARDS.md). The live PHP viewer lives in [`docs/mindmaps/`](../docs/mindmaps/).

---

## What each artifact does

| Artifact | Location | Role |
| --- | --- | --- |
| `aiIdeas-<domain>.md` | build3 root | Prose, acceptance criteria, data models — **what** and **why** |
| `<domain>-mindmap.html` | `docs/mindmaps/` | Visual structure and flows — **shape** of the domain |
| `<domain>-mindmap.json` | `docs/mindmaps/` | Kanban card metadata — **status** on the coordination board |

The JSON sidecar **does not** duplicate aiIdeas content. It holds one card’s metadata and links back to the aiIdeas file by basename.

---

## File pair convention

| Item | Rule |
| --- | --- |
| Directory | `docs/mindmaps/` |
| HTML | `<domain>-mindmap.html` (lowercase kebab-case) |
| JSON sidecar | `<domain>-mindmap.json` — **required** for every new mindmap |
| Domain slug | Match `section/<id>` and the aiIdeas slug where practical |
| Git | Track on `section/<id>`; include paths in MR **Paths touched** |
| Product app | **Never** under `site/public/` or routed through `site/index.php` |

Example pair: `challenges-mindmap.html` + `challenges-mindmap.json` → `aiIdeas-challenges.md` at build3 root.

---

## JSON sidecar (required fields)

`mindmapsBoard.php` scans `docs/mindmaps/*.json` (skips names starting with `_` and `_schema.json`).

```json
{
  "id": "challenges",
  "title": "Scripture Challenges",
  "domain": "challenges",
  "status": "proposed",
  "owner": "aiEngineer-challenges",
  "aiIdeasFile": "aiIdeas-challenges.md",
  "mindmapHtml": "challenges-mindmap.html",
  "summary": "One line description for the kanban card",
  "updated": "2026-05-31"
}
```

| Field | Required | Notes |
| --- | --- | --- |
| `id` | yes | Unique slug; usually matches `domain` |
| `title` | yes | Card title on the board |
| `domain` | yes | Section / aiIdeas domain slug |
| `status` | yes | See status enum below |
| `owner` | yes | Coordinating role (e.g. `aiEngineer-challenges`) |
| `aiIdeasFile` | yes | Basename at build3 root only |
| `mindmapHtml` | yes | Basename in `docs/mindmaps/` |
| `summary` | yes | One line for the card |
| `updated` | yes | `YYYY-MM-DD` last metadata touch |

Invalid or missing `status` defaults to `proposed`.

### Status → kanban column

| `status` value | Column |
| --- | --- |
| `proposed` | Proposed |
| `accepted` | Accepted |
| `in_progress` | In Progress |
| `review` | Review |
| `done` | Done |

Update `status` and `updated` in git as work progresses — the board reads files from disk; there is no separate database.

---

## Kanban PHP viewer (coordination only)

Implementation: [`docs/mindmaps/`](../docs/mindmaps/)

| File | Purpose |
| --- | --- |
| `mindmapsBoard.php` | Scans `*.json`, renders five kanban columns, links to mindmap HTML and aiIdeas |
| `index.php` | Directory launcher for `.html`, `.htm`, `.php` in this folder (newest first) |
| `_theme.inc.php` | Shared light/dark theme for the two PHP pages |

### Run locally

From **build3 root**:

```bash
php -S localhost:8092 -t docs/mindmaps
```

Then open:

- `http://localhost:8092/` — directory index (`index.php`)
- `http://localhost:8092/mindmapsBoard.php` — kanban board

Mindmap `.html` files also open directly from the repo (offline-first; no build step).

### Theme toggle

`index.php` and `mindmapsBoard.php` include a fixed-corner light/dark control via `_theme.inc.php`. Preference is stored in `localStorage` key `sly-mindmaps-theme`. Individual mindmap `.html` files are unchanged.

### aiIdeas links

Board links to aiIdeas use `../../<aiIdeasFile>` relative to `docs/mindmaps/`. PHP’s built-in server may block parent-path requests — open aiIdeas from the repo or your editor if the link fails.

---

## Workflow for a new aiEngineer

1. **Create** `aiIdeas-<domain>.md` at build3 root (sections per [`docs/AI-PLANNING-STANDARDS.md`](../docs/AI-PLANNING-STANDARDS.md)).
2. **Create** `docs/mindmaps/<domain>-mindmap.html` and `<domain>-mindmap.json` in the **same MR** when adding or restructuring a domain.
3. **Set** JSON `status` (usually `proposed` at first draft).
4. **Run** the local server and open `mindmapsBoard.php` — confirm the card appears in the right column.
5. **Link** the mindmap from aiIdeas (**Visual Mindmap** section); list all paths in MR **Paths touched**.
6. **Advance** JSON `status` as the domain moves through review and build (`accepted` → `in_progress` → `review` → `done`).

Work on `section/<id>`, not `main`. aiPM accepts the **aiIdeas** doc; mindmap review rides the same MR unless the HTML loads untrusted external scripts (then aiSecurity applies).

---

## aiPM checklist

- [ ] New domain has aiIdeas + HTML + JSON sidecar (or explicit waiver in MR)
- [ ] JSON `aiIdeasFile` basename matches an existing file at build3 root
- [ ] Inventory row added in `docs/AI-PLANNING-STANDARDS.md` when a new mindmap lands
- [ ] `iceberg-lite.md` phase/domain notes updated when aiIdeas is **Accepted**

---

## Related docs

| Doc | Use when |
| --- | --- |
| [`docs/AI-PLANNING-STANDARDS.md`](../docs/AI-PLANNING-STANDARDS.md) | aiIdeas naming, required sections, mindmap HTML checklist, registered inventory |
| [`INITIALIZE.md`](../INITIALIZE.md) | Repo scoping (`build3/` = project root), roles, MR flow |
| [`iceberg-lite.md`](../iceberg-lite.md) | Phase status truth table for sandboxed agents |
| [`.BuildDocs/Local-Git-Standards.md`](Local-Git-Standards.md) | Branching, MR → SR → merge |
| [`.BuildDocs/STANDARDS.md`](STANDARDS.md) §3.9 | Generic lifecycle gate (idea → iceberg → implement); build3 domain specs use aiIdeas instead of `.BuildDocs/dev_ideas.md` |

---

*Maintained by aiPM. Live implementation: `docs/mindmaps/`.*
