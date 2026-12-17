# BUILDSTANDARD.md
*Master Build Workflow — applies to all projects unless overridden in `.BuildDocs/project.config.md`*

> **Philosophy:** AI writes complete, production-ready modules. The developer's job is to review, confirm stability, adjust variables, and control which version is live — not rewrite logic from scratch. Tokens are spent building, not debating structure.

---

## 1. The Build Model 🏗️

**AI builds. Developer orchestrates.**

| Role | Responsibility |
|:---|:---|
| **AI** | Write complete modules, enforce VEC architecture, apply all variable blocks, add TWEAK and WHY comments, follow naming conventions, stamp versions on confirmation |
| **Developer (Orchestrator)** | Review output, confirm stability, adjust TWEAK variables, control the ACTIVE_MODULES map, approve swaps |

**What the developer does NOT do:**
- Rewrite module internals from scratch
- Debug AI output line by line before running it
- Add comments after the fact
- Delete old stable versions

If a module requires more than TWEAK variable adjustments or a version pointer change, it is a **swap** — not a tweak job. See §6.

---

## 2. Environment & State Management 🌐

Every project must include a global environment configuration that controls application-wide behavior with a single toggle.

```php
<?php
// ============================================================
// ENVIRONMENT — Global application state
// TWEAK: Flip IS_PRODUCTION to true before any live deployment.
//        This single toggle controls cache strategy, error
//        verbosity, and logging behavior across the entire app.
// ============================================================
define('IS_PRODUCTION', false);
```

```javascript
// JavaScript equivalent
// TWEAK: Set IS_PRODUCTION to true before any live deployment.
const IS_PRODUCTION = false;
```

### Cache-Busting Standard

```php
<?php
// WHY: In dev mode, timestamps force the browser to always fetch the
//      latest asset — prevents stale CSS/JS confusion during iteration.
//      In production, a fixed string leverages browser caching for performance.

$asset_version = IS_PRODUCTION ? 'live' : time();

// Usage:
// <link rel="stylesheet" href="style.css?v=<?= $asset_version ?>">
// <script src="main.js?v=<?= $asset_version ?>"></script>
```

---

### Dev Mode & Production Safeguard Standard 🛠️

To prevent dev-only features (such as mock logins, visual helpers, or localized JSON building) from leaking into a live deployment, all projects must implement the **folder-existence safeguard**.

#### 1. The Safeguard Concept

1. **The Safeguard Folder (`_dev/`):** The application checks for the presence of a folder named `_dev/` at the root of the project structure.
2. **Auto-Live Promotion:** If the `_dev/` folder is deleted or absent (which must happen during deployment to the live server), the application **absolutely forces `DEV_MODE` to `false`** and locks the project into Production state.
3. **Local Code Toggle:** If the `_dev/` folder *does* exist, the code-level toggle (`DEV_MODE_ENABLED`) acts as the active switch, letting the developer turn Dev Mode on or off during local iteration.

```
Is '_dev/' folder present?
   ├── NO  ──────> DEV_MODE = false (Live / Production locked)
   └── YES ───> Is DEV_MODE_ENABLED in code true?
                   ├── NO  ───> DEV_MODE = false (Live / Production)
                   └── YES ───> DEV_MODE = true  (Dev Mode active)
```

#### 2. JSON-Based Mocking & Data Building

When `DEV_MODE` is active, components must default to reading static mock data from local `.json` files inside the `_dev/data/` directory rather than performing live API requests or executing SQL queries. This allows the orchestrator to build data models offline and guarantee extreme prototyping speed.

#### 3. Optional Role Selection Splash Screen

For projects that require authentication/role-based logic:
- If a list of mock roles is defined in the configuration, the site must inject an absolute visual overlay (splash screen) at startup when `DEV_MODE` is active.
- This overlay lists the configured mock roles, allowing the developer to click a role to instantly sign in and experience the interface from that role's perspective.
- **Rule:** If no roles are specified in the configuration, or if role mocking is set to disabled, **no splash screen must be rendered**. The application should not assume a role selector is needed for non-auth projects.

#### 4. Standard Implementation Templates

##### Native PHP Backend

```php
<?php
// ============================================================
// ENVIRONMENT — Global state with folder-existence safeguard
// ============================================================

define('DEV_FOLDER_EXISTS', is_dir(__DIR__ . '/_dev'));

// TWEAK: Flip to false to iterate in simulated production mode locally.
define('DEV_MODE_ENABLED', true);

// Dev Mode is ONLY active if the directory exists AND the toggle is true.
define('DEV_MODE', DEV_FOLDER_EXISTS && DEV_MODE_ENABLED);
define('IS_PRODUCTION', !DEV_MODE);

// --- JSON Mocking Connector Example ---
function fetchUsers() {
    if (DEV_MODE) {
        // WHY: Local-first prototyping reads mock JSON state from the safeguard folder.
        $json = file_get_contents(__DIR__ . '/_dev/data/users.json');
        return json_decode($json, true);
    }
    
    // Live database query
    return dbQuery("SELECT * FROM users");
}

// --- Optional Role Selection Splash Injection ---
// TWEAK: Specify roles to enable the selector. If array is empty, splash screen is bypassed.
define('DEV_ROLES', [
    'admin'  => ['name' => 'Administrator', 'theme' => 'crimson'],
    'editor' => ['name' => 'Content Editor', 'theme' => 'amber'],
    'user'   => ['name' => 'Standard User',  'theme' => 'emerald']
]);

if (DEV_MODE && !empty(DEV_ROLES) && !isset($_SESSION['current_user_role'])) {
    // WHY: Inject a visual splash overlay at the top of the output to pick active mock user.
    include_once __DIR__ . '/_dev/views/splash_role_selector.php';
}
```

##### Vanilla JavaScript Frontend (Static/SPAs)

```javascript
// ============================================================
// ENVIRONMENT — Frontend Dev Mode & Detection
// ============================================================

// TWEAK: Set to false to iterate in simulated production mode locally.
const DEV_MODE_ENABLED = true;

/**
 * Detects Dev Mode by checking if a safeguard marker exists in _dev/
 * @returns {Promise<boolean>}
 */
async function checkDevModeActive() {
  try {
    // WHY: Since frontend JS cannot read disk directly, we request a lightweight
    //      marker file in the _dev/ folder. A 404/network error means the dev
    //      folder was deleted, locking the environment to production.
    const res = await fetch('./_dev/dev_marker.json');
    return res.ok && DEV_MODE_ENABLED;
  } catch (e) {
    return false;
  }
}

// --- Optional Role Selection Splash Overlay Generator ---
// TWEAK: Specify mockup roles. Leave empty to bypass the selector entirely.
const DEV_ROLES = {
  'admin': 'Administrator',
  'editor': 'Content Editor',
  'user': 'Standard User'
};

function renderDevRoleSplash(onSelectRole) {
  if (Object.keys(DEV_ROLES).length === 0) return;

  const splash = document.createElement('div');
  splash.id = 'dev-role-splash';
  splash.style = `
    position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
    background: rgba(15, 23, 42, 0.98); display: flex; flex-direction: column;
    justify-content: center; align-items: center; z-index: 999999;
    color: #f8fafc; font-family: 'Inter', system-ui, sans-serif;
  `;

  let buttonsHtml = '';
  for (const [key, label] of Object.entries(DEV_ROLES)) {
    buttonsHtml += `
      <button onclick="selectDevRole('${key}')" 
              style="margin: 8px 0; padding: 14px 28px; font-size: 15px; font-weight: 600;
                     cursor: pointer; background: #3b82f6; color: white; border: none; 
                     border-radius: 8px; transition: transform 0.2s, background 0.2s;">
        ${label}
      </button>`;
  }

  splash.innerHTML = `
    <div style="text-align: center; max-width: 420px; padding: 40px; background: #1e293b; 
                border-radius: 16px; border: 1px solid #334155; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);">
      <h2 style="margin: 0 0 8px 0; font-size: 22px; font-weight: 700;">Dev Mode Role Selector</h2>
      <p style="color: #94a3b8; font-size: 14px; margin: 0 0 28px 0; line-height: 1.5;">
        A _dev folder exists. Select a pre-loaded mock role to bypass traditional login flow.
      </p>
      <div style="display: flex; flex-direction: column; width: 100%;">${buttonsHtml}</div>
    </div>
  `;
  document.body.appendChild(splash);

  window.selectDevRole = (role) => {
    splash.style.opacity = '0';
    splash.style.transition = 'opacity 0.3s ease';
    setTimeout(() => {
      splash.remove();
      onSelectRole(role);
    }, 300);
  };
}
```

---

## 3. Module Structure Standard 📐

Every module AI produces must follow this structure, in this order. No exceptions.

```javascript
// ============================================================
// MODULE: [ModuleName]
// LAYER:  [Engine | Connector | View]
// PURPOSE: One sentence — what this module does and why it exists.
//
// INPUTS:
//   param1 {Type} — what it is, where it comes from
//   param2 {Type} — what it is, where it comes from
//
// OUTPUTS:
//   {Type} — what is returned and what the caller does with it
//
// SWAP: If this module fails, replace with [SuggestedAlternative].
//       Keep the function signature identical.
// ============================================================

// --- CONFIGURATION (TWEAK ZONE) ---
// All developer-adjustable values live here.
// Read the TWEAK comments — do not enter the implementation to change behavior.

const REQUEST_TIMEOUT_MS = 5000;
// TWEAK: Milliseconds before a pending request aborts. Below 3000 risks
//        false timeouts on slow connections. Above 10000 degrades perceived performance.

const MAX_RETRY_ATTEMPTS = 3;
// TWEAK: How many times the connector retries a failed engine call before
//        escalating to the View's error state. Increase for flaky networks.

const FALLBACK_DATA_PATH = './data/fallback.json';
// TWEAK: Path to the local JSON fallback if the primary DB connection fails.
//        Change this if the project's data folder is named differently.


// --- IMPLEMENTATION ---
// WHY comments appear inline below for non-obvious architectural decisions.
// Do not edit this section unless performing a module swap.

function moduleName(param1, param2) {
  // WHY: Validation happens here, not in the Connector, because this Engine
  //      owns the data contract. The Connector only routes — it does not decide.
  if (!param1) {
    console.error('[Engine:moduleName] Missing required param1');
    return null;
  }
  // implementation...
}
```

### Comment Format Rules

| Tag | Used For | Example |
|:---|:---|:---|
| `// TWEAK:` | Any variable a developer may need to adjust | Timeouts, limits, paths, flags |
| `// WHY:` | Architectural or non-obvious implementation decisions | Why a layer owns something, why a pattern was chosen |

**TWEAK = a lever.** The developer pulls it without reading anything else.
**WHY = reasoning.** AI and future devs understand intent without asking.

Never use one where the other belongs. A TWEAK comment on an architectural decision buries the reasoning. A WHY comment on a config variable hides the fact that it's adjustable.

---

## 4. Version Stamping & The ACTIVE_MODULES Map 🗂️

Modules are versioned by **stability, not iteration.** A new version is only created when a confirmed-stable version exists to fall back to.

### Stability States

| Suffix | Meaning |
|:---|:---|
| `_v1_wip` | First build. Under active development. Not yet confirmed. |
| `_v1_stable` | Confirmed working by the orchestrator. Never touched again. |
| `_v2_wip` | New version under active development. `_v1_stable` is the fallback. |
| `_v2_stable` | Confirmed working. Both versions remain in the file. |

### The ACTIVE_MODULES Map

This block lives at the **very top of the entry file** (`index.php`, `main.js`, etc.). It is the **only place** the developer changes to swap between versions. Rollback = one string change.

```javascript
// ============================================================
// ACTIVE MODULES — Execution Map
// TWEAK: Change any value here to swap which version is live.
//        Rollback = revert a string to the last _stable name.
//        Nothing else changes for a rollback.
// ============================================================
const ACTIVE_MODULES = {
  dataProcessor:  'processData_v2_wip',      // _v1_stable available as fallback
  userAuth:       'authUser_v1_stable',       // confirmed stable
  cartEngine:     'processCart_v1_stable',    // confirmed stable
};
```

```php
<?php
// PHP equivalent — top of index.php or main logic file
// TWEAK: Change any value here to swap which version is live.
$active_modules = [
  'data_processor' => 'processData_v2_wip',   // _v1_stable available as fallback
  'user_auth'      => 'authUser_v1_stable',
  'cart_engine'    => 'processCart_v1_stable',
];
```

### Stamping Protocol

```
1. AI builds the module as [name]_v1_wip.
   ACTIVE_MODULES is updated to point to _v1_wip.

2. Developer reviews using §8 gate, then runs it in the application.

3. Developer confirms it works → tells AI: "Stamp v1."

4. AI renames the function to [name]_v1_stable in place.
   ACTIVE_MODULES updated to _v1_stable.
   Module is now the confirmed fallback.

5. When a new feature requires changes to this module:
   AI writes [name]_v2_wip BELOW the stable version in the same file.
   ACTIVE_MODULES updated to point to _v2_wip.
   _v1_stable remains in the file, completely untouched.

6. Developer confirms v2 works → "Stamp v2."
   AI stamps [name]_v2_stable. ACTIVE_MODULES updated.
   _v1_stable remains in file as a deeper fallback.
```

### Version Retention Rule

Old stable versions are **never deleted during active development.** They live in the file as functional fallbacks — the only cost is file length, and that is always worth the safety.

**Version history lives in the file until `create markdowns` runs.** At that point, the current state of all execution files is captured in `.BuildDocs/archive/` per `STANDARDS.md §13`. After archiving, the developer may optionally prune older stable versions — but only if the current version has been confirmed stable for a meaningful period.

---

## 5. Naming Conventions 🏷️

### Functions (by layer)

| Layer | Pattern | Example |
|:---|:---|:---|
| Engine | `verbNoun` | `fetchUserStats`, `validatePayment`, `transformCartData` |
| Connector | `handleNounEvent` | `handleLoginSubmit`, `handleCartUpdate` |
| View | `renderNoun` | `renderDashboard`, `renderCardGrid` |

Versioned functions append the stamp suffix: `fetchUserStats_v1_stable`, `fetchUserStats_v2_wip`

### Config Variables

```
SCREAMING_SNAKE_CASE — all caps, underscores
Always paired with a // TWEAK: comment
```

### Files

```
[layer].[noun].js    →   engine.userStats.js
[layer].[noun].php   →   engine.userStats.php
```

### JSDoc (all `.js` files)

All functions must include JSDoc for type context — no TypeScript build step required.

```javascript
/**
 * Fetches a user profile from the database by ID.
 * Falls back to local JSON if the DB connection fails.
 *
 * @param {string} userId - The unique user identifier from the session.
 * @param {object} [options] - Optional overrides.
 * @param {number} [options.timeout] - Override the default request timeout.
 * @returns {Promise<object|null>} The user profile object, or null on failure.
 */
async function fetchUserProfile_v1_stable(userId, options = {}) {
  // implementation...
}
```

---

## 6. Module Swap Protocol 🔄

A swap is triggered when a module fails and cannot be resolved by adjusting TWEAK variables or rolling back via ACTIVE_MODULES.

### Swap trigger conditions
- Module fails after TWEAK adjustments have been attempted
- Rollback to the previous `_stable` version does not resolve the issue
- Module violates VEC layer boundaries
- Module cannot be tested in isolation (per `STANDARDS.md §11`)

### Swap procedure

```
1. LOG the failure in `.BuildDocs/error_history.md`:
   - Module name and version (e.g., fetchUserProfile_v2_wip)
   - Which TWEAK variables were adjusted
   - What the rollback attempt produced
   - The exact error or boundary violation

2. DEFINE the replacement:
   - Same function name + next version suffix (e.g., _v3_wip)
   - Same input/output signature if possible
   - What specifically must be different

3. PROMPT AI using §7 format.
   Include: "This replaces [name]_v2_wip which failed because [reason]."

4. New version is written below the failed version in the same file.
   ACTIVE_MODULES updated to point to the new _wip.
   The failed _wip remains — it is part of the error history record.

5. UPDATE `.BuildDocs/iceberg.md` L3 if the swap changed the module's behavior.
```

---

## 7. AI Build Instructions 🤖

Use this prompt format when instructing AI to build a module. Precise prompts eliminate correction loops.

```
Build a [Engine | Connector | View] module named [functionName_v1_wip].

Layer:            [Engine | Connector | View]
Purpose:          [One sentence]
Inputs:           [param name, type, where it comes from]
Output:           [what it returns]
Failure behavior: [what happens on failure — null, fallback, error state]
TWEAK variables:  [list the values the dev will need to adjust]
Stack:            [PHP | Vanilla JS]

Follow BUILDSTANDARD.md module structure.
Follow STANDARDS.md VEC architecture.
Do not add logic outside the declared layer.
Use // TWEAK: for configurable vars. Use // WHY: for architectural decisions.
```

---

## 8. Developer Review Gate ✅

Apply this gate to every AI-generated module. If it passes, accept. If it fails, return the specific failing item as the correction prompt — do not rewrite manually.

```
MODULE REVIEW GATE
==================

□ Header block present — name, layer, purpose, inputs, outputs, swap note
□ TWEAK variables are at the top of the file, not buried in functions
□ Every TWEAK variable has a TWEAK: comment explaining its effect
□ WHY: comments present on non-obvious architectural decisions
□ Function name follows layer convention + _v1_wip suffix
□ Module does exactly one thing — flag for split if it does more
□ Module does not reference anything from a higher layer
□ Failure behavior is defined — no silent failures
□ Fallback path is set if this module fetches or writes data
□ Logging follows STANDARDS.md §9 — failure-only, no flow logging
□ Module can be tested in isolation
□ JSDoc present on all exported functions

If all pass → Accept. Test in the application, then stamp when confirmed.
If any fail → Return the specific failing item as the correction prompt.
```

---

## 9. Token Efficiency Rules 💰

| High Waste | Low Waste |
|:---|:---|
| "Build a dashboard" — no layer, no inputs | Full §7 prompt on first request |
| "Fix this" without specifying what to preserve | Swap prompts that include the failure reason |
| "Make it better" — AI rewrites working code | Correction prompts citing the specific gate failure |
| Patching module internals instead of swapping | "Change `REQUEST_TIMEOUT_MS` to 8000" |

**Rule:** If a correction takes more than one exchange to resolve, the original prompt was underspecified. Improve the next prompt — do not keep patching the current one.

---

## 10. Technology Stack 🧱

```
Backend:    Native PHP
Frontend:   Server-rendered HTML + HTMX where appropriate
            Vanilla JavaScript + Vanilla CSS
Typing:     JSDoc in all .js files (no TypeScript build step)
Hosting:    Shared hosting compatible — no build steps, no bundlers
```

### Baked-In HTMX Package

HTMX is an approved core package. Use it when server-rendered HTML fragments can replace custom fetch/state/render JavaScript: form submissions, CRUD actions, search/filter results, pagination, inline editing, lazy loading, polling, and partial-page navigation.

When HTMX is selected:

1. **Use the vendored build:** copy `htmx/dist/htmx.min.js` into the project's own vendor assets. Read `htmx/package.json` for the bundled version; never silently substitute a CDN or a different version.
2. **Copy only runtime files:** do not copy the full `htmx/` source repository into projects. Include its `LICENSE` beside the vendored asset or in the project's third-party notices.
3. **Serve it locally:** production, `runthis/`, and `portable/` outputs must use the project's local HTMX asset so the UI does not depend on a CDN.
4. **Keep progressive behavior:** links and forms should retain valid URLs, methods, and server behavior. Use HTMX to enhance working HTTP interactions rather than hide required behavior inside client-only code.
5. **Document the choice:** record where HTMX is used and which local asset/version is active in `.BuildDocs/project.config.md`.

Follow the HTMX usage and boundary rules in `STANDARDS.md §2`.

**No other unapproved dependencies.** HTMX is the baked-in exception. Do not introduce other external libraries, frameworks, or transpilers without explicit orchestrator approval. Log requests in `.BuildDocs/dev_ideas.md` first.

---

## 11. Build Lifecycle Gate 🚦

```
1. ICEBERG FIRST
   L1–L3 defined before any code is written. Per STANDARDS.md §3.9.

2. CONTRACT DEFINED
   Module header block written before implementation begins.
   Inputs, outputs, failure behavior agreed before generation.

3. AI BUILDS
   Full module generated using §7 prompt format.
   Delivered as [name]_v1_wip. ACTIVE_MODULES updated.

4. DEVELOPER REVIEWS
   §8 gate applied. Accepted or returned with specific correction.

5. DEVELOPER TESTS
   Module run in the application. Behavior confirmed.

6. ORCHESTRATOR STAMPS
   "Stamp v1" → AI renames to [name]_v1_stable.
   ACTIVE_MODULES updated. Module is now a confirmed fallback.

7. CONNECTOR WIRED
   Module connected to its caller. No direct View→Engine calls.

8. ICEBERG UPDATED
   `.BuildDocs/iceberg.md` updated to reflect the new module at the correct layer.
   `.BuildDocs/dev_checker.md` reviewed for downstream doc updates.
```

---

## 12. Create Run 🏃
*Say **"create run"** to create a `runthis/` folder containing the current project plus a clear, working way to start, run, or execute it. This command applies to every codebase and environment.*

When a developer or AI agent receives the instruction **"create run"**, the required result is not merely a copy of project files. The result must be a `runthis/` folder at the project root that the developer can enter and use to launch the current project through an obvious start command or launcher appropriate to that project.

### Universal Run Contract ▶️

The agent must inspect the actual codebase and determine how it runs. Do not assume a language, framework, package manager, web server, desktop runtime, container system, operating system, or build process.

The completed `runthis/` must:

1. **Contain the runnable project** — compiled output when compilation is required, or runnable source when it is not.
2. **Provide an obvious start path** — for example `run.bat`, `run.ps1`, `run.sh`, a native executable, a container launcher, or another environment-appropriate entry point.
3. **Start every required local component** — frontend, backend, local server, worker, database, emulator, or other process needed for normal use.
4. **Use paths relative to `runthis/`** so the launcher does not depend on the source project's absolute location.
5. **Explain the start action** in a short `START-HERE.md` when the correct action is not self-evident. State the launcher or command, prerequisites supplied by the host environment, expected URL/window, and stop procedure.
6. **Fail honestly** if the project cannot be started. Do not call a folder ready-to-run when its launcher, runtime, build, config, or required local service is missing or broken.

**Required outcome:** The developer can identify how to start the project by opening `runthis/`—without reverse-engineering the codebase.

### Build-First Logic 🏗️

Before the folder is created, the builder must determine whether the project requires a build step. A "build" is any step that transforms source into runnable output: compilation, bundling, transpilation, asset minification, or an explicit build command declared in `.BuildDocs/project.config.md`.

```
Does the project need to be built first?
(build command in project.config.md, or a compile/bundle/transpile step exists)
   ├── NO  ──────> Skip straight to "Assemble runthis/". Source is already
   │               runnable — per §10 the default stack (native PHP +
   │               vanilla JS/CSS) has no build step.
   └── YES ───> Is the existing build output current?
                   ├── NO / unsure ──> Run the build FIRST. Confirm it
                   │                    succeeds, THEN assemble runthis/.
                   └── YES ──────────> Assemble runthis/ from the existing
                                        build output.
```

**Rule:** Never create `runthis/` from a stale or failed build. If a build is required and it fails, stop and report the failure — do not produce a half-built run folder.

### Assemble `runthis/` 📦

Once the build state is confirmed:

1. **Create** `runthis/` at the project root if it does not exist.
2. **Refresh** it if it already exists — clear the contents first so it always reflects the current build. `runthis/` is a disposable output folder; it is never hand-edited.
3. **Copy in** everything required to run the current live version:
    *   The runnable entry point(s) and the module versions currently pointed to by `ACTIVE_MODULES` (per §4).
    *   Compiled/bundled output if the project has a build step; the source files directly if it does not.
    *   Runtime assets (CSS, JS, images) and any config the entry point needs to boot.
    *   The launcher and `START-HERE.md` required by the Universal Run Contract.
4. **Wire the launcher** to run the real entry point and required local components. For browser projects that need HTTP, start a suitable local server instead of telling the developer to open a file directly. For multi-process projects, provide one top-level start action.
5. **Test from inside `runthis/`** using the provided start action. Confirm the expected page, window, process, or service starts and that copied files do not reference missing source-project paths.
6. **Exclude** development-only material: the `_dev/` safeguard folder (per §2), `.BuildDocs/`, tests, source maps, and anything not needed to actually run the app.

**Why a separate folder?** `runthis/` is a clean, launchable snapshot for the current environment. It includes the project's start path without dragging along dev-mode scaffolding, mock data, or documentation. Because `_dev/` is excluded, the folder-existence safeguard (§2) automatically locks the copy into production state.

**Boundary:** `create run` guarantees a tested start path for the current environment. Use `create portable` (§13) when another computer must run the project offline with its runtimes and dependencies bundled.

---

## 13. Create Portable 💼
*Say **"create portable"** to build a transferable, offline-ready copy of the project in a `portable/` folder, including the runtimes and dependencies needed on another computer.*

When a developer or AI agent receives the instruction **"create portable"**, the goal is to produce a self-contained `portable/` folder at the project root that can be copied to the target computer and started without internet access or a separate dependency-install step.

### Target & Dependency Audit 🔍

Before downloading or assembling anything:

1. **Determine the target** operating system, CPU architecture, and any required portability limits. Ask the developer when these cannot be inferred safely. Never assume that a runtime for the current computer will work on the target computer.
2. **Read** `.BuildDocs/project.config.md`, dependency manifests, lockfiles, build scripts, entry points, and `ACTIVE_MODULES`.
3. **Inventory** every runtime dependency needed after transfer: language runtimes, production packages, native libraries, local services, databases, models, fonts, certificates, browser engines, and runtime assets.
4. **Separate** build-time tools from runtime requirements. Build-time tools stay out unless the target computer must rebuild the project.
5. **Check** licenses and redistribution terms before bundling third-party runtimes, binaries, models, or assets. If redistribution is not permitted, stop and report the blocked dependency instead of creating an incomplete portable package.

### Build & Assemble `portable/` 📦

1. **Build first** using the same current-build rule as `create run` (§12). If the required build fails, stop; do not produce or refresh `portable/`.
2. **Acquire dependencies** for the target platform and verify their checksums or trusted source where available. Do not rely on caches unless their contents are verified and copied into the package.
3. **Create or refresh** `portable/` only after the build and dependency audit succeed. Treat it as disposable generated output; never hand-edit it.
4. **Copy in** the current runnable build, runtime assets, production dependencies, approved runtimes, and any local data required for first launch.
5. **Add launchers** suitable for the target platform that use paths relative to `portable/`. The user should not need to edit environment variables or install software globally.
6. **Add `PORTABLE-MANIFEST.md`** listing the target OS/architecture, included runtime versions, dependency versions, build source/revision when available, launch command, required ports, and any unavoidable host prerequisites.
7. **Exclude** source-only tooling, tests, caches, logs, source maps, `.git/`, `.BuildDocs/`, `_dev/`, `runthis/`, `AQclone/`, old `portable/` contents, machine-specific absolute paths, and anything not required at runtime.
8. **Never include secrets.** Replace credentials, API keys, tokens, private certificates, and production connection strings with safe templates. If the project cannot function offline without a secret or remote service, report that limitation explicitly.

### Offline Verification ✅

Test the package from inside `portable/` with network access unavailable or blocked where the environment permits. Confirm the launcher starts the project, required local services initialize, bundled assets load, and core workflows do not attempt remote downloads.

**Rule:** "Portable" means runnable on the declared target without internet and without installing missing project dependencies. A package tested only on the source computer must be reported as **locally verified**, not target-computer verified.

---

## 14. Create Clone 🧬
*Say **"create clone"** to create an independently editable, renamed, refactored version of the current project in an `AQclone/` folder.*

When a developer or AI agent receives the instruction **"create clone"**, it must gather the clone requirements before writing files, then create the complete cloned project inside `AQclone/` without modifying the source project.

### Required Clone Intake ❓

Ask for all four items in one concise prompt:

1. **New name** — the product/project name for the clone.
2. **Scope** — what is included, excluded, or allowed to change. Accept "full project" when no reduction is wanted.
3. **Features** — features to add, remove, or preserve. Accept "same features" when behavior should remain unchanged.
4. **Improvements** — refactors, UX changes, performance work, accessibility work, security hardening, dependency upgrades, or other desired improvements. Accept "none" when only a clean renamed clone is wanted.

Do not infer missing answers from the current project. Do not create `AQclone/` until all four answers are clear enough to define the clone.

### Clone & Refactor `AQclone/` 🛠️

1. **Inspect first:** map the current architecture, entry points, `ACTIVE_MODULES`, data stores, external integrations, tests, build commands, and documentation affected by the requested scope.
2. **Protect the source:** treat every file outside `AQclone/` as read-only for this command. Never refactor the original project in place.
3. **Create safely:** if `AQclone/` already exists, do not overwrite or delete it without explicit developer approval. Offer to continue it, replace it, or use a different destination.
4. **Copy intentionally:** include the source, assets, tests, dependency manifests, lockfiles, config templates, and project documentation needed to develop and run the clone. Exclude `.git/`, secrets, caches, logs, generated output, `runthis/`, `portable/`, and `AQclone/` itself.
5. **Rename completely:** update user-facing branding plus relevant package names, namespaces, app identifiers, database names, environment-variable prefixes, titles, and documentation. Preserve third-party names and protocol/API field names that must remain compatible.
6. **Refactor within scope:** implement the requested features and improvements while preserving unspecified behavior. Follow the VEC architecture, module rules, naming rules, security baseline, and documentation standards in this repository.
7. **Isolate integrations:** prevent the clone from accidentally writing to the original project's production database, storage, analytics, queues, or deployment targets. Use clone-specific local defaults and safe config templates.
8. **Rebuild documentation:** update clone-local setup, architecture, configuration, and feature docs so they describe the clone rather than the source project.
9. **Build and test inside `AQclone/`:** run the clone's relevant validation, test, and build commands. Fix failures caused by the clone work before handoff.

### Clone Handoff ✅

Report the new name, implemented scope, features, improvements, validation performed, and any remaining limitations. Clearly distinguish static/build verification from live integration or device verification.

**Rule:** `AQclone/` is an independent project, not a disposable build artifact. It must remain editable and maintainable, and the original project must remain unchanged.
