# Local Git Multi-Agent Workflow Specification (Standards Layer 3 — Git Environment)

This document defines how AI agents use **purely local Git** on a project: repository layout, branching for parallel work, commit rules, and a **markdown mailbox** for merge requests through **aiPM** (AI Project Manager) and **aiSecurity** (AI Security reviewer).

When this file is present in a project directory:

- **No cloud remotes** (GitHub, GitLab, etc.) unless the human lead explicitly overrides this standard.
- All clones, fetches, pushes, and merges stay on the local filesystem.
- Only **aiPM** may merge integration branches into `main`, and only after **aiSecurity** approves the branch in writing.

---

## 1. Pre-flight: initialization and environment detection

Before modifying files, generating code, or changing structure, assess repository state. Do not re-initialize an existing setup.

```
[Check for .git directory]
         │
    ┌────┴────┐
 (Exists)  (Missing)
    │          │
    │     [First-time setup — Section 1.1]
    │
[Ensure .ai-coord/ exists — Section 5]
    │
[Align to role + branch — Section 2]
```

### 1.1 First-time setup (only if `.git` is missing)

Create a central bare repo as the local “origin” (outside the working tree):

```bash
mkdir -p ../central-hub.git
cd ../central-hub.git && git init --bare
```

Initialize the working project and connect it:

```bash
cd -   # return to project root
git init
git remote add origin ../central-hub.git
```

Seed `main` and push:

```bash
mkdir -p .ai-coord/merge-requests .ai-coord/security-reviews .ai-coord/merge-log
echo "# Local Repository Initialized" > INITIALIZE.md
git add INITIALIZE.md .ai-coord/
git commit -m "[System] Initialize local repository and coordination mailbox"
git branch -M main
git push -u origin main
```

### 1.2 Existing repository

1. If `.ai-coord/` is missing, create the folders from Section 5 and commit on your **work branch** (not `main` unless you are aiPM performing a one-time bootstrap with human approval).
2. Run `git fetch origin` before checkout or pull.
3. Proceed to Section 2.

---

## 2. Branching for parallel AI swarms

Branching serves two goals at once:

1. **Isolation** — agents do not edit the same working tree on `main` or on another agent’s active branch.
2. **Parallel sections** — multiple builders can implement different parts of the project at the same time without blocking each other.

### 2.1 Protected branches

| Branch | Who may commit | Purpose |
| :--- | :--- | :--- |
| `main` | **aiPM only** (merge commits) | Integrated, shippable project state |
| `role-aipm` | aiPM | Coordination docs, merge orchestration, trackers |
| `role-aisecurity` | aiSecurity | Security notes, review artifacts (not product feature code) |

**Builders never commit directly to `main`.** They integrate only by filing a merge request (Section 5) and waiting for aiPM.

### 2.2 Builder branches (parallel work)

Use **one active branch per agent instance** (one running swarm worker = one branch). Prefer **section-scoped** names when multiple agents work on different areas at once:

| Pattern | Example | When to use |
| :--- | :--- | :--- |
| `section/<section-id>` | `section/auth-api` | Default for parallel feature/area work |
| `role-<role>` | `role-ux-engineer` | Long-lived role sandbox when only one agent holds that role |

`<section-id>`: lowercase, hyphenated, maps to a task or spec section (e.g. `checkout-ui`, `billing-webhook`).

Create a section branch from latest `main`:

```bash
git fetch origin
git checkout -b section/<section-id> origin/main
# ... work ...
git push -u origin section/<section-id>
```

If the branch already exists:

```bash
git checkout section/<section-id>
git pull origin section/<section-id>
```

### 2.3 Role reference (commit prefix and ownership)

Roles describe **what you are allowed to change**, not necessarily the branch name. Use the role in commit messages and in merge-request metadata.

| Agent role | Typical branch | Architectural boundary |
| :--- | :--- | :--- |
| **aiPM** (Project Manager) | `role-aipm` | Trackers, coordination, merge to `main` |
| **aiSecurity** | `role-aisecurity` | Security review responses; no unsolicited product refactors |
| **UI Manager** | `section/*` or `role-ui-manager` | Layout structure, composition |
| **UX Engineer** | `section/*` or `role-ux-engineer` | Styles, interaction, responsive UI |
| **Coding Engineer** | `section/*` or `role-coding-engineer` | Backend logic, APIs, data layer |
| **Asset Engineer** | `section/*` or `role-asset-engineer` | Media, SVGs, fixtures, asset pipelines |

**Boundary rule:** Stay within your section spec and role. Do not edit files outside your assignment unless aiPM instructs you in a coordination message.

### 2.4 Parallel swarm rules

- **One branch per concurrent agent** — two agents must not share one branch; split by `section/<id>` instead.
- **Rebase or merge `main` often** — before requesting merge, update your branch from `origin/main` to reduce integration pain for aiPM.
- **No cross-branch writes** — never commit on another agent’s branch.
- **Small, atomic commits** — easier for aiSecurity to review and for aiPM to revert if needed.

---

## 3. Commit and sync standard

During your work loop:

1. Stage only files in your section/boundary.
2. Commit at logical stopping points.
3. Push to the local origin before ending your run or before filing a merge request.

**Commit message format:**

```bash
git commit -m "[<Role>] <imperative summary>"
```

Examples:

- `[Coding Engineer] Add webhook signature verification`
- `[UX Engineer] Tablet breakpoint grid for catalog`

**End-of-cycle sync:**

```bash
git push origin <your-branch-name>
```

---

## 4. Integration overview (aiPM + aiSecurity)

Merging to `main` is intentional and **message-driven**. Builders do not run `git merge` into `main`.

```mermaid
sequenceDiagram
    participant B as Builder agent
    participant M as .ai-coord markdown
    participant P as aiPM
    participant S as aiSecurity
    participant G as Git main

    B->>M: Merge request (MR) file
    P->>M: Read MR, validate branch
    P->>M: Security review (SR) file
    S->>M: Approve or reject SR
    alt Approved
        P->>G: merge branch to main, push
        P->>M: Merge log entry
    else Rejected
        P->>M: Reply on MR / SR with reason
    end
```

---

## 5. Coordination mailbox (`.ai-coord/`)

All agent-to-agent instructions for merges use **markdown files** under `.ai-coord/`. This is the system of record for “please merge” and “safe to merge.”

### 5.1 Directory layout

```
.ai-coord/
  README.md                 # optional human summary
  merge-requests/           # builders → aiPM
  security-reviews/         # aiPM → aiSecurity (request + response in one file)
  merge-log/                # aiPM → project (completed merges)
```

Do not delete MR/SR files; set `status: closed` in front matter when done.

### 5.2 File naming

| Type | Directory | Pattern |
| :--- | :--- | :--- |
| Merge request | `merge-requests/` | `MR-<YYYYMMDD>-<HHMM>-<agent-id>-<branch-slug>.md` |
| Security review | `security-reviews/` | `SR-<YYYYMMDD>-<HHMM>-<branch-slug>.md` |
| Merge log | `merge-log/` | `ML-<YYYYMMDD>-<HHMM>-<branch-slug>.md` |

`<branch-slug>`: branch name with `/` replaced by `-` (e.g. `section-auth-api`).

`<agent-id>`: short stable id (e.g. `ux-02`, `coder-billing`).

### 5.3 Merge request (builder → aiPM)

**Who creates:** any builder agent that finished a section and pushed their branch.

**Who acts:** aiPM only.

Create `merge-requests/MR-....md`:

```markdown
---
type: merge-request
id: MR-20260526-1430-coder-billing-section-billing-webhook
status: open
from: coder-billing
role: Coding Engineer
branch: section/billing-webhook
base: main
created: 2026-05-26T14:30:00Z
---

# Merge request: section/billing-webhook

## Summary
One paragraph: what this branch delivers.

## Commits / scope
- Key commits or commit range: `abc1234..def5678`
- Paths touched: `src/billing/`, `tests/billing/`

## Pre-merge checklist (builder)
- [ ] Branch pushed to `origin`
- [ ] Rebased or merged latest `origin/main` into branch
- [ ] No known conflict with `main`
- [ ] Section spec / task ID satisfied: `TASK-142`

## For aiPM
Please review and open security review **SR-...** for this branch.
When aiSecurity approves, merge to `main` and record **ML-...**.
```

**Statuses:** `open` → `security-pending` → `approved` | `rejected` → `merged` | `closed`

aiPM sets `security-pending` when an SR file is created, and updates the MR when the merge completes or is denied.

### 5.4 Security review (aiPM → aiSecurity → aiPM)

**Who creates:** aiPM when accepting an MR for review.

**Who fills `## Security decision`:** aiSecurity only.

**Who merges:** aiPM only, and **only if** decision is `approve`.

Create `security-reviews/SR-....md`:

```markdown
---
type: security-review
id: SR-20260526-1435-section-billing-webhook
status: open
mr_id: MR-20260526-1430-coder-billing-section-billing-webhook
branch: section/billing-webhook
base: main
created: 2026-05-26T14:35:00Z
---

# Security review: section/billing-webhook

## aiPM request
Review branch `section/billing-webhook` for merge to `main`.
Link MR: `merge-requests/MR-20260526-1430-coder-billing-section-billing-webhook.md`

## Scope for aiSecurity
- Diff against `main`: `git diff main...section/billing-webhook`
- Dependencies, secrets, auth, input validation, unsafe defaults
- New network endpoints, file I/O, shell execution

## Security decision
<!-- aiSecurity: fill exactly one -->

**Verdict:** `pending` | `approve` | `reject`

**Reviewer:** aiSecurity  
**Decided:** <!-- ISO-8601 timestamp -->

### Findings
- <!-- bullets; empty if approve with no notes -->

### Required fixes (if reject)
- <!-- numbered list -->

### Reply to aiPM
<!-- Short directive: merge allowed / merge blocked until ... -->
```

**aiSecurity workflow:**

1. Check out the branch under review (read-only review is fine; do not commit product fixes on the reviewed branch unless aiPM assigns that work).
2. Run checks appropriate to the project (linters, tests, secret scan, manual diff).
3. Set `**Verdict:**` to `approve` or `reject`, complete findings, set `status: closed` in front matter when done.
4. Commit the updated SR on `role-aisecurity` and push (or hand off to aiPM if aiSecurity has no write access—aiPM must then commit the verdict verbatim).

**aiPM rule:** If `Verdict` is not `approve`, do **not** merge. Update the MR with `status: rejected` and point the builder at Required fixes.

### 5.5 Merge execution (aiPM only)

After SR shows `approve`:

```bash
git fetch origin
git checkout main
git pull origin main
git merge --no-ff origin/<branch> -m "[aiPM] Merge <branch> (MR-<id>, SR-<id>)"
# resolve conflicts only within integration policy; if stuck, reject MR and assign fix
git push origin main
```

Record `merge-log/ML-....md`:

```markdown
---
type: merge-log
id: ML-20260526-1500-section-billing-webhook
mr_id: MR-20260526-1430-coder-billing-section-billing-webhook
sr_id: SR-20260526-1435-section-billing-webhook
branch: section/billing-webhook
merge_commit: <!-- sha -->
merged: 2026-05-26T15:00:00Z
---

# Merged to main: section/billing-webhook

Integrated via merge commit `<sha>`. MR and SR closed.
```

Update MR and SR front matter: `status: merged` / `status: closed`.

Optional: delete remote section branch after merge if project policy says so; default is to keep for audit unless aiPM documents cleanup.

---

## 6. aiPM and aiSecurity responsibilities

| Step | aiPM | aiSecurity | Builder |
| :--- | :---: | :---: | :---: |
| Work on section branch | | | ✓ |
| Push branch to origin | | | ✓ |
| Create MR file | | | ✓ |
| Create SR file from MR | ✓ | | |
| Perform security review | | ✓ | |
| Merge to `main` | ✓ | | |
| Write merge log | ✓ | | |

**aiPM** is the single integration authority for `main`.  
**aiSecurity** is the single gate for “safe to merge.”  
**Builders** never merge to `main` and never mark an SR as `approve`.

---

## 7. Conflict and rejection handling

**Merge conflicts (aiPM during merge):**

```bash
git merge --abort
```

Document conflict in the MR (or a comment section at bottom), set `status: rejected` or leave `open` with “conflicts,” and assign the builder to rebase and resubmit.

**Security reject:** builder fixes on the same section branch, pushes, sets MR `status: open` again (new note or new MR file—project should prefer one MR per branch iteration; aiPM links follow-up SR).

**Emergency stop:** human lead can add `HALT` to any open MR; all agents must stop integration until cleared.

---

## 8. Quick reference

| I am… | Branch | I merge to main? | I message via |
| :--- | :--- | :--- | :--- |
| Builder | `section/<id>` | No | `merge-requests/MR-*.md` |
| aiPM | `role-aipm` | Yes, after SR approve | `security-reviews/`, `merge-log/` |
| aiSecurity | `role-aisecurity` | No | `security-reviews/SR-*.md` (decision section) |

**Builder done?** Push branch → write MR → wait.  
**aiPM sees MR?** Write SR → wait for `approve`.  
**aiSecurity done?** Verdict in SR → aiPM merges or rejects.  
**Merged?** `main` updated + ML file + MR/SR closed.

---

*This standard is Layer 3 (Git environment). Project-specific section specs and task IDs live in Layer 2 / project docs and should be cited in every MR.*
