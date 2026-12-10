# Moodle: A QA Understanding of the Product

> **Version analysed:** Moodle **5.3.2** (tag `v5.3.2`, branch `MOODLE_503_STABLE`, `$release = '5.3.2 (Build: 20261207)'`, `MATURITY_STABLE`).
> **Source:** a local read-only clone in `moodle-source/` (see the [README](../README.md#local-reference-source)).
> **Method:** all counts and paths below come from that source, not from memory or marketing material. Paths are relative to `moodle-source/`. Moodle's own Behat and PHPUnit tests were **not** used as a reference.

**Layout note (important for everything that follows):** since Moodle 5.1 the web-served code lives under **`public/`**. Only `config.php`, `admin/cli/`, `lib/components.json`, `lib/plugins.json` and a small `lib/setup.php` shim sit at the repository root. `public/config.php` just loads `../config.php`, and the root `index.php` throws `rootdirpublic` when it is served. The web server's document root must therefore be `public/`, and CLI scripts are run from the root `admin/cli/`.

---

## 1. What Moodle is

Moodle is an **open-source Learning Management System (LMS)**, licensed under the **GNU GPL v3 or later** (`COPYING.txt`). It is written in PHP and runs on a relational database: PostgreSQL ≥ 17, MariaDB ≥ 11.4, MySQL ≥ 8.4, or the other drivers in `public/lib/dml/`. It requires PHP ≥ 8.3 (`public/admin/environment.xml`, `<MOODLE version="5.3">`).

Main capabilities:

| Capability | What it gives users |
|---|---|
| Course management | Categories, courses, sections, course formats (topics, weeks, single activity, social) |
| Activities and resources | 23 activity modules: assignments, quizzes, forums, lessons, workshops, SCORM, H5P, LTI and others |
| Assessment | Question bank (18 question types, 11 question behaviours), quiz, assignment with rubrics and marking guides |
| Grading | Gradebook with categories, 8 aggregation methods, scales, outcomes, grade penalties, imports and exports |
| Tracking | Activity completion, course completion, logs, reports |
| Access control | Contexts, roles, capabilities, enrolment methods, groups, availability restrictions |
| Communication | Forums, messaging, notifications, calendar |
| Integration | Web services (REST and SOAP), LTI, OAuth2, LDAP, repositories, payment gateways, AI providers |
| Privacy and compliance | A privacy API (GDPR data export and deletion), policies, logs |

## 2. The business problem it solves

| Problem | How Moodle addresses it |
|---|---|
| Delivering courses to many learners at a distance or in blended mode | Online courses with structured sections, resources and activities |
| Assessing learners fairly and consistently | Quizzes with automatic marking, assignments with rubrics, blind marking and marking workflow |
| Keeping one authoritative record of grades | A central gradebook that every graded activity writes to, with configurable aggregation |
| Controlling who can see and do what | Context-based roles and capabilities, enrolment, groups, availability conditions |
| Proving learning progress (accreditation, compliance) | Activity and course completion, reports, logs, certificates and badges |
| Integrating with student information systems, identity providers and tools | Enrolment and auth plugins (LDAP, database, OAuth2, LTI), web services, bulk user upload |
| Privacy regulation (GDPR) | A privacy API implemented by 471 `classes/privacy/provider.php` files, with data export and deletion requests |

**Target market:** universities and higher education, K-12 schools, corporate and government training, and training providers. Organisations either host it themselves or use a Moodle partner or MoodleCloud.

## 3. Product goals: what "working correctly" means

For a tester, Moodle "works" when:

1. **Grades are correct.** Every grade shown matches the marks earned, the activity's grading rules and the gradebook aggregation. Totals, weights, scales and penalties compute exactly.
2. **Access control is correct.** A user can see and do **exactly** what their role, capabilities, enrolment and group membership allow, no more and no less, at every context level.
3. **Submissions are reliable.** A learner's submitted work or quiz attempt is never lost, never attributed to the wrong user, and is recorded with the correct time and state.
4. **Dates and rules are enforced.** Open, close, due and cut-off dates, time limits, attempt limits and availability restrictions behave as configured.
5. **Progress tracking is truthful.** Completion states reflect what the learner actually did, and roll up to course completion correctly.
6. **Data stays private.** Personal data is visible only to authorised users, separate groups stay separate, and privacy export and delete requests are complete.
7. **Notifications are delivered.** The right people are notified at the right time, for example forum posts and grading notifications.
8. **The system is consistent.** Background tasks (cron) eventually bring derived data (completion, grades, notifications) into line with user actions.

## 4. Components at a glance

Moodle is a **core plus plugins** system. `lib/components.json` defines **45 plugin types** and **80 core subsystems**. The tables below count the plugins shipped in 5.3.2, meaning directories containing a `version.php`.

### Plugin types (selected; 327 plugins across all 45 types)

| Plugin type | Path | Count | Examples / notes |
|---|---|---:|---|
| Activity modules (`mod`) | `public/mod/` | **23** | assign, quiz, forum, lesson, workshop, scorm, h5pactivity, lti, book, page, label, subsection, qbank … |
| Blocks (`block`) | `public/blocks/` | **40** | |
| Admin tools (`tool`) | `public/admin/tool/` | **40** | including log, mfa, task, uploaduser, dataprivacy |
| Reports (`report`) | `public/report/` | **21** | log, participation, completion, progress, outline … |
| Repositories (`repository`) | `public/repository/` | **21** | upload, filesystem, s3, onedrive, nextcloud … |
| Question bank plugins (`qbank`) | `public/question/bank/` | **19** | |
| Question types (`qtype`) | `public/question/type/` | **18** | multichoice, truefalse, shortanswer, numerical, essay, match, calculated, ddwtos, ordering … |
| Enrolment methods (`enrol`) | `public/enrol/` | **13** | manual, self, guest, cohort, meta, category, database, ldap, lti, fee, paypal, flatfile, imsenterprise |
| Filters (`filter`) | `public/filter/` | **13** | |
| Question behaviours (`qbehaviour`) | `public/question/behaviour/` | **11** | deferredfeedback, interactive, immediatefeedback, adaptive, manualgraded, CBM variants … |
| Authentication (`auth`) | `public/auth/` | **10** | manual, email, ldap, oauth2, lti, db, shibboleth, webservice, nologin, none |
| Grade reports (`gradereport`) | `public/grade/report/` | **7** | grader, user, overview, singleview, history, outcomes, summary |
| AI providers (`aiprovider`) | `public/ai/provider/` | **7** | openai, anthropic, azureai, awsbedrock, gemini, deepseek, ollama |
| Question import formats (`qformat`) | `public/question/format/` | **7** | |
| Availability conditions (`availability`) | `public/availability/condition/` | **6** | completion, date, grade, group, grouping, profile |
| Custom fields, profile fields, data formats | various | 6 each | |
| Cache stores (`cachestore`) | `public/cache/stores/` | **5** | apcu, file, redis, session, static |
| Course formats (`format`) | `public/course/format/` | **4** | topics, weeks, singleactivity, social |
| Grade export / import | `public/grade/export`, `/import` | 4 / 3 | |
| Grading forms (`gradingform`) | `public/grade/grading/form/` | **2** | rubric, guide |
| Grade penalties (`gradepenalty`) | `public/grade/penalty/` | **1** | duedate |
| Editors (`editor`) | `public/lib/editor/` | **2** | tiny (TinyMCE, the default), textarea |
| Web service protocols (`webservice`) | `public/webservice/` | **2** | rest, soap |
| Themes (`theme`) | `public/theme/` | **1** | boost |

There are also **84 subplugins**, not counting a test fixture, declared in `db/subplugins.json`. Examples: assign submission plugins (onlinetext, file, comments), assign feedback plugins (comments, file, editpdf, offline), 9 quiz access rules (time limit, password, open/close date, number of attempts …), 4 quiz reports, 13 MFA factors, 11 TinyMCE plugins and 12 database field types.

### Core subsystems and cross-cutting APIs (counts from the source)

| Item | Count | Where defined |
|---|---:|---|
| Core subsystems | 80 | `lib/components.json` |
| Capabilities | 773 (270 core `moodle/*`) | 172 `db/access.php` files |
| Scheduled tasks | 125 (55 core) | 46 `db/tasks.php` files |
| Ad-hoc task classes | 69 | `classes/task/*` extending `adhoc_task` |
| Web service (external) functions | ≈760 (≈400 core) | 66 `db/services.php` files |
| Event classes | 524 (238 core) | `classes/event/*.php` |
| Event observer definitions | 29 files | `db/events.php` |
| Hook callback definitions | 23 files | `db/hooks.php` |
| Database tables | 499 (267 core) | 83 `db/install.xml` files |
| Privacy providers | 471 | `classes/privacy/provider.php` |
| Mustache templates | 1,291 | `templates/**/*.mustache` |
| AMD JavaScript modules | 819 | `amd/src/**/*.js` |

## 5. Platform concepts every tester must know

### Contexts
Every object that permissions apply to lives in a **context**, and contexts form a tree (`public/lib/accesslib.php`):

| Constant | Level | Example |
|---|---:|---|
| `CONTEXT_SYSTEM` | 10 | The whole site |
| `CONTEXT_USER` | 30 | A user's profile and private files |
| `CONTEXT_COURSECAT` | 40 | A course category (nested categories nest contexts) |
| `CONTEXT_COURSE` | 50 | A course |
| `CONTEXT_MODULE` | 70 | An activity or resource instance |
| `CONTEXT_BLOCK` | 80 | A block instance |

Permissions are **inherited down the tree**. A role assigned at category level applies to every course in that category.

### Roles, capabilities and overrides
- A **capability** is a named permission such as `mod/assign:submit` or `moodle/course:update`. There are 773 of them.
- A **role** is a named set of capability permissions. The 8 archetypes are `manager`, `coursecreator`, `editingteacher`, `teacher` (non-editing), `student`, `guest`, `user` (authenticated user) and `frontpage` (`get_role_archetypes()`).
- Permission values: `CAP_INHERIT` (0), `CAP_ALLOW` (1), `CAP_PREVENT` (−1), `CAP_PROHIBIT` (−1000). **Prohibit wins everywhere and cannot be overridden lower down.** Prevent can be re-allowed by an override in a lower context.
- **Overrides** change a role's permissions in a specific context, for example "students may not post in this forum".
- Capabilities carry **risk flags** (`RISK_XSS`, `RISK_CONFIG`, `RISK_PERSONAL`, `RISK_SPAM`, `RISK_DATALOSS`, `RISK_MANAGETRUST`). These are a useful guide to where access-control testing matters most.
- The checks are `has_capability()` and `require_capability()` in `public/lib/accesslib.php`.

### Courses, sections and activities
A course has **sections**, and sections hold **course modules** (`course_modules`), each of which points to an activity instance. The course **format** (topics or weeks) controls the layout. Sections can also contain **subsections** (`mod_subsection`, switched on by default by the upgrade step `2024121900.01`, between the 4.5 and 5.0 releases). Activities and sections can be **hidden**, **stealth** (available but not shown), or **restricted** by availability conditions.

### Enrolment versus role assignment
These are **two different things**:
- **Enrolment** (`user_enrolments`, through an enrolment instance in `enrol`) makes a user a **participant** of the course. It has a status (`ENROL_USER_ACTIVE` 0 / `ENROL_USER_SUSPENDED` 1) and a time window (`timestart` / `timeend`). The enrolment instance itself can also be enabled or disabled.
- **Role assignment** (`role_assignments`) gives the user **capabilities** in a context.
- A user can be enrolled with no role (a participant with no permissions), or hold a role without being enrolled (for example a category-level manager). Many test oracles depend on telling these apart.

### Groups and groupings
- **Groups** belong to a course, and **groupings** are named sets of groups.
- **Group mode** (`public/lib/grouplib.php`): `NOGROUPS` (0), `SEPARATEGROUPS` (1: you only see your own group's work), `VISIBLEGROUPS` (2: you work in your own group but can see the others). It can be set per course or per activity, and the course setting can force it.
- `moodle/site:accessallgroups` lets teachers see across separate groups.

### Activity completion and course completion
- **Activity completion** (`public/lib/completionlib.php`): tracking is `COMPLETION_TRACKING_NONE`, `_MANUAL` or `_AUTOMATIC`. States are `COMPLETION_INCOMPLETE` (0), `COMPLETE` (1), `COMPLETE_PASS` (2), `COMPLETE_FAIL` (3) and `COMPLETE_FAIL_HIDDEN` (4). Automatic rules include viewing, receiving a grade, a passing grade, and activity-specific rules (submit, a number of posts, and so on).
- **Course completion** combines criteria (activities, dates, grades, self or manager marking) with `COMPLETION_AGGREGATION_ALL` or `_ANY`. Course completion is partly **computed by scheduled tasks** (`\core\task\completion_regular_task`), so it is **not always immediate**.

### The gradebook
- Every graded activity creates a **grade item**. Grade items live in a tree of **grade categories**, with a course total at the root.
- **Aggregation methods** (`public/lib/grade/constants.php`): Mean (0), Median (2), Lowest (4), Highest (6), Mode (8), Weighted mean (10), Simple weighted mean (11), Mean with extra credit (12), **Natural** (13, the default and the most complex: sum with weights and extra credit).
- **Scales** are named grade levels (for example "Not competent / Competent"). **Outcomes** are additional graded statements linked to scales.
- There are also hidden grades, locked grades, overrides, excluded empty grades, drop-lowest / keep-highest, grade-to-pass, and **grade penalties** (`gradepenalty_duedate`, for late submission).
- `public/lib/gradelib.php` (`grade_update()`) is the API every module uses to push grades. The gradebook may **regrade lazily** ("needsupdate" flags).

### Plugin architecture
Every plugin is a directory with `version.php` (version and dependencies), `lang/en/<plugin>.php` (strings), and optionally `db/` (schema, capabilities, tasks, services, events), `classes/` (autoloaded PSR-4 style), `templates/`, `amd/` and `lib.php` callbacks. On upgrade Moodle compares `version.php` values with the database, then runs `db/upgrade.php`.

### Scheduled and ad-hoc tasks (cron)
- **Scheduled tasks** (125) run on a cron-like schedule defined in `db/tasks.php`. Examples: send forum notifications, compute course completion, clean up logs.
- **Ad-hoc tasks** (69 classes) are queued for "as soon as possible" one-off work. Examples: send one user's forum notification, run an asynchronous backup, grade a stuck quiz attempt.
- Both are run by `admin/cli/cron.php` (or the newer `public/admin/classes/command/cron.php`). The site setting `cron_enabled` controls whether cron runs at all.
- Individually: `admin/cli/scheduled_task.php --execute='\core\task\...'` and `admin/cli/adhoc_task.php --execute [--classname=...]`. **When `cron_enabled` is off, both scripts refuse to run unless you pass `--force`** (`admin/cli/scheduled_task.php` line 171, `admin/cli/adhoc_task.php` line 111).

### Events
Significant actions fire **events** (524 classes, all extending `\core\event\base`). Events are written to the log stores (`logstore_standard`) and delivered to **observers** registered in `db/events.php`. Many side effects, such as completion updates and notifications, are observer-driven.

### Hooks
Alongside events there is a newer **hook** system (`public/lib/classes/hook/`, callbacks in `db/hooks.php`). Plugins use it to extend core behaviour, for example adding content to pages or reacting before an action.

### Caching (MUC)
The **Moodle Universal Cache** (`public/cache/`) caches configuration, capabilities, course module info (`modinfo`), strings and more. There are 5 store plugins. **A stale cache is a common cause of "I changed the setting but nothing happened".** `admin/cli/purge_caches.php` clears all caches.

## 6. Core business flows (primary E2E candidates)

### Flow A: Course → enrolment → Assignment → grading → gradebook → completion (**first flow to automate**)
1. Admin or manager creates a course (category, format, completion tracking enabled).
2. Teacher adds an **Assignment** with dates (`allowsubmissionsfromdate`, `duedate`, `cutoffdate`, `gradingduedate`), submission types (online text / file), a grade type and maximum, and completion rules.
3. Student is **enrolled** (manual enrolment) with the student role.
4. Student submits work (draft, then submit if `submissiondrafts` is on, plus the submission statement if required).
5. Teacher grades it with feedback (simple grade, rubric or guide). Optional extras: marking workflow and blind marking.
6. The grade is pushed to the **gradebook** through `grade_update()`, and the course total is recalculated.
7. Activity completion updates (submitted / received grade / passing grade), then course completion through the scheduled task.

**Submission status lifecycle** (`assign_submission.status`, `public/mod/assign/locallib.php`):

```text
new ──(student saves)──▶ draft ──(student submits)──▶ submitted
  └───────────────(submit directly, drafts off)──────────┘
submitted ──(teacher/rule reopens: manual | automatic | untilpass)──▶ reopened ──▶ (new attempt) draft/submitted
```

**Grading status:** `notgraded` → `graded`.

**Marking workflow** (when enabled): `notmarked` → `inmarking` → `readyforreview` → `inreview` → `readyforrelease` → `released`. Grades are only visible to students in the gradebook once the state is `released`.

### Flow B: Quiz build → attempt → auto/manual grade → review
1. Teacher creates questions in the question bank (multichoice, truefalse, shortanswer, numerical, essay …).
2. Teacher builds a quiz: adds questions and marks, sets the timing (`timeopen`, `timeclose`, time limit), the number of attempts, the **grading method**, the **question behaviour** and the review options.
3. Student attempts the quiz and submits.
4. Auto-gradable questions are marked immediately. **Essay** questions need **manual grading** by the teacher.
5. The quiz grade is computed from question marks, the maximum grade and the grading method, then pushed to the gradebook.
6. The student reviews the attempt according to the review options (during, immediately after, later while open, after close).

**Quiz attempt states** (`quiz_attempt`, `public/mod/quiz/classes/quiz_attempt.php`):

```text
notstarted (pre-created) ─▶ inprogress ─(submit)─▶ submitted ─(grading)─▶ finished
                              │
                              └─(time limit / close passes)─▶ overdue ─(grace period submit)─▶ submitted ─▶ finished
                                                              └─(no submit in grace)─▶ abandoned
```

- `submitted` is new in Moodle 5.0 (MDL-68806). Submitting (`process_submit()`) and grading (`process_grade_submission()`) are now separate steps. In 5.3.2 grading still runs straight after submit, so `submitted` is usually brief. The ad-hoc task `\mod_quiz\task\grade_submission` exists to grade attempts **stuck** in `submitted`, and the code says it will be used for asynchronous grading in the future.
- Overdue handling: `autosubmit`, `graceperiod` or `autoabandon` (`quiz_get_overdue_handling_options()`). Overdue attempts are processed by the scheduled task `\mod_quiz\task\update_overdue_attempts`.
- **Grading methods:** `QUIZ_GRADEHIGHEST` (1), `QUIZ_GRADEAVERAGE` (2), `QUIZ_ATTEMPTFIRST` (3), `QUIZ_ATTEMPTLAST` (4).
- Question-level states are tracked separately by the question engine (`question/engine/`), for example "needs grading" for an essay.

### Flow C: Forum posting and subscriptions
- **Forum types:** `news` (Announcements), `social`, `general`, `eachuser`, `single`, `qanda` (students must post before they see others' posts), `blog`.
- **Subscription modes:** `FORUM_CHOOSESUBSCRIBE` (optional), `FORUM_FORCESUBSCRIBE`, `FORUM_INITIALSUBSCRIBE` (auto), `FORUM_DISALLOWSUBSCRIBE`.
- **Post lifecycle:** create → editable for `$CFG->maxeditingtime` (default 30 minutes) → after that it is mailed. The scheduled `\mod_forum\task\cron_task` queues ad-hoc `send_user_notifications` / `send_user_digests` tasks. "Send immediately" (`mailnow`) skips the edit delay.
- Group mode applies: in separate groups, students only see their own group's discussions.
- A forum can be graded (whole-forum grading and/or ratings) and has completion rules (number of posts, discussions or replies).

### Supporting flows
| Flow | Why it matters |
|---|---|
| **Backup / restore / course copy** (`public/backup/`) | Courses are copied and rolled over every term. Data must survive the round trip, user data must be handled correctly, and large backups run as ad-hoc tasks. |
| **Groups and groupings** | Drive the visibility of separate-groups work, group submissions (assign `teamsubmission`) and availability. |
| **Bulk user upload** (`tool_uploaduser`) | The usual way sites get their users. CSV validation, duplicates and enrolment at upload time. |
| **Self-enrolment and guest access** | Enrolment keys, enrolment periods, maximum enrolled users. |
| **User accounts and authentication** | Account creation, password policy, MFA (`tool_mfa`, 13 factors), login and logout. |

## 7. Business invariants (test oracles)

These are rules that must **always** hold. They can be checked in any test, whatever the steps.

| # | Invariant | How a test can check it |
|---|---|---|
| I-1 | The course total equals the result of the configured aggregation method applied to the included, non-hidden (as configured) items, with weights, drop-lowest and extra credit applied. | Compute the expected total independently from the test's own data and compare it with the user report and the grader report |
| I-2 | A quiz grade = (sum of question marks earned / total marks) × quiz maximum grade, then the grading method applied across attempts. | Expected arithmetic against the review page and the gradebook |
| I-3 | A capability check is enforced on **every** path: UI, web service and direct URL. Hiding a button is not access control. | Try the forbidden action through the UI **and** the direct URL / web service, and expect an error |
| I-4 | Prohibit at a higher context cannot be undone by an allow at a lower context. | Override test at category versus course versus module level |
| I-5 | Enrolment status and `timestart`/`timeend` control course access: suspended or out-of-window users cannot enter the course. | Enrol with a future start or past end date, or suspend, then try to access |
| I-6 | Activity dates are enforced: no assign submission before `allowsubmissionsfromdate` or after `cutoffdate`, and no quiz attempt outside `timeopen`/`timeclose`. | Set the dates relative to "now" and check that the action is blocked or allowed |
| I-7 | Late submissions are flagged as late, and the due-date grade penalty (if enabled) is applied exactly as configured. | Submit after `duedate` but before `cutoffdate` |
| I-8 | In `SEPARATEGROUPS`, a student never sees another group's posts or submissions. | Two students in different groups, cross-check visibility |
| I-9 | Hidden activities and sections are invisible to students. Restricted ones are shown greyed out with the condition, or hidden entirely, as configured. | Student view versus teacher view |
| I-10 | Activity completion state matches the rule. Course completion = the aggregation (ALL/ANY) of its criteria, **after** the completion task has run. | Act, run the completion task explicitly, then assert |
| I-11 | Grades under marking workflow are hidden from students until `released`. | Grade, check the student view, release, check again |
| I-12 | Every user action that changes data fires its event and is logged. | Logs report or `logstore_standard_log` |
| I-13 | Submissions and attempts belong to exactly one user (or group, for team submissions) and are never lost on save or submit. | Submit, reload, review as teacher |

## 8. High-risk areas

| Area | Why it is risky |
|---|---|
| Gradebook aggregation (especially Natural, weights, extra credit, hidden items) | Complex maths with many options. Errors directly affect learners' records, and are often silent and hard to notice by eye. |
| Roles, capabilities and overrides | 773 capabilities × 6 context levels × overrides. A mistake means a data leak or blocked work. |
| Quiz timing and overdue handling | Time limits, close dates, grace periods and background processing. Lost attempts are high-impact. |
| Assignment dates, extensions and penalties | Due, cut-off and extension dates plus grade penalties interact. Disputes are common. |
| Group isolation | Privacy failures between groups are a data protection issue. |
| Enrolment windows and suspension | Access after the end date, or no access at the start date. |
| Completion (activity → course) | Mixed synchronous and cron-driven logic, and many rule combinations. Used for compliance reporting. |
| Background tasks and notifications | Asynchronous, time-based, and they depend on cron. Easy to get wrong and hard to observe. |
| Backup and restore | Very wide data surface. Loss or corruption on restore. |
| Dynamic UI (AMD, modals, drag and drop, TinyMCE) | Not a product risk as such, but the main source of **flaky tests**. |
| Upgrades between versions | Schema and data migrations (`db/upgrade.php`). The `submitted` quiz state, for example, was introduced in a 5.0 upgrade. |

## 9. Implications for the automation suite

1. **Layer the tests.**
   - **Data setup through Web Services** (REST, ≈760 functions), for example `core_course_create_courses`, `core_user_create_users`, `enrol_manual_enrol_users` and `core_group_create_groups`. This is fast and deterministic.
   - **UI for the journey under test**: what the user actually does and sees.
   - Keep each test focused on one journey. Do not build every precondition through the UI.
2. **Deterministic data.** Start every run from the **baseline snapshot** of the test environment (Phase 4). Use unique, readable names per test, for example `QA-A01 Assignment due tomorrow`. Use dates **relative to "now"**. Fix the site timezone in the baseline.
3. **Assert three things:** the **UI state** (what the user sees), the **data** (via web service or report), and the **downstream effects** (gradebook, completion, logs).
4. **Model state machines explicitly.** Assignment submission, grading and marking workflow states, and quiz attempt states, are the backbone of test design (state transition testing).
5. **Async work: trigger it, don't sleep.** The test site runs with cron **off**. Tests must run the task they depend on:
   - `admin/cli/scheduled_task.php --execute='\core\task\completion_regular_task' --force`
   - `admin/cli/adhoc_task.php --execute --force` (optionally `--classname=...`)
   - `--force` is **required** because `cron_enabled` is 0. After that, poll the expected state with a timeout. Never use fixed sleeps.
6. **Stable selectors for Moodle's dynamic UI.**
   - Prefer accessible roles and names (`getByRole`, `getByLabel`). Moodle's templates are largely accessible.
   - **Modals** (`core/modal`) render asynchronously. Wait for the dialog role.
   - **TinyMCE** (`editor_tiny`) edits inside an iframe. Type into the iframe body, or set content through the editor API.
   - **AMD** modules load after the page. Wait for the target element, not for "load".
   - Avoid generated IDs (`id_...` with random suffixes, `yui_...`).
7. **Caches.** After changing settings outside the UI, purge caches (`admin/cli/purge_caches.php`) or expect stale behaviour.
8. **Time-dependent rules** (due dates, `maxeditingtime`, quiz timers) need dates set relative to "now", or settings such as `mailnow`. Do not wait in real time.

## 10. Open questions for the team

1. **First flow scope:** should Flow A use a simple grade only, or include a rubric from the start?
2. **Grade penalties** (`gradepenalty_duedate`) are new. Are they in scope for the first test plan?
3. **Language and timezone:** should the baseline use English (`en`) with a fixed timezone, and if so which one? This affects every date assertion.
4. **Web service user:** a dedicated user with a minimal-capability role, or the admin? The least-privilege option is more realistic but needs a role definition in the baseline.
5. **Quiz `submitted` state:** should we watch for asynchronous grading becoming the default in a future version (affects test design)?
6. **Accessibility:** should basic accessibility checks (for example with axe) be part of the UI suite, or stay out of scope?
7. **Browsers:** Chromium only at first, or Firefox and WebKit as well?
8. **AI features** (`aiprovider_*`, `aiplacement_*`): out of scope, since they need external keys?

## 11. Architecture

### Runtime layers

```text
Browser / API client
      │  HTTP
      ▼
Web server (Apache/Nginx)  ── document root = public/
      │
      ▼
PHP ≥ 8.3 ── config.php (root, outside public/) ── lib/setup.php
      │                      │
      ▼                      ▼
Database (PostgreSQL ≥17 /   moodledata/ (outside the web root):
MariaDB ≥11.4 / MySQL ≥8.4)  uploaded files (content-hashed filedir), caches,
                             sessions, temp, lang packs, task locks
      ▲
      │
Cron: admin/cli/cron.php (every minute) runs scheduled + ad-hoc tasks
```

- **`config.php`** (copied from `config-dist.php`) sets `$CFG->wwwroot`, `$CFG->dataroot`, the DB connection and `$CFG->dirroot`.
- **`moodledata`** holds everything that is not in the database. A consistent site state = **database + moodledata together**. This is why the test reset in Phase 4 restores both.

### How the code is organised
- **Core subsystems** (80): for example `public/lib/`, `public/course/`, `public/grade/`, `public/user/`, `public/group/`, `public/completion/`, `public/backup/`, `public/question/`, `public/cache/`, `public/webservice/`.
- **Plugin types** (45): each in its own directory (see section 4).
- **Standard files per component:**

| File | Purpose |
|---|---|
| `version.php` | Component version, required Moodle version, dependencies |
| `db/install.xml` | Schema in **XMLDB** format (DB-independent). 499 tables in total |
| `db/upgrade.php` | Step-by-step schema and data migrations |
| `db/access.php` | Capabilities, with default permissions per archetype |
| `db/tasks.php` | Scheduled tasks and their default schedules |
| `db/services.php` | Web service functions (and preset services) |
| `db/events.php` | Event observers |
| `db/hooks.php` | Hook callbacks |
| `db/caches.php` | MUC cache definitions |
| `db/subplugins.json` | Subplugin types the plugin defines |
| `lang/en/*.php` | Language strings |
| `classes/` | Autoloaded classes (`\mod_assign\...`), including `event/`, `task/`, `external/`, `privacy/`, `output/` |
| `templates/*.mustache` | Output templates |
| `amd/src/*.js` | JavaScript modules (built to `amd/build/`) |

### Request lifecycle

```text
public/mod/assign/view.php
  └─ require('../../config.php')        → public/config.php → root config.php
       └─ require lib/setup.php          → root shim → public/lib/setup.php
            └─ $CFG, $DB, $SESSION, $USER, $PAGE, $OUTPUT initialised; caches; plugin registry
  └─ require_login($course, true, $cm)  (public/lib/moodlelib.php:2259)
       checks: logged in (or guest), site policy, course visible, enrolled / can view, activity available
  └─ $context = context_module::instance($cm->id)
  └─ require_capability('mod/assign:view', $context)   (public/lib/accesslib.php:872)
  └─ business logic: $DB calls, events triggered
  └─ $OUTPUT->header() … renderer / Mustache template … $OUTPUT->footer()
```

There is also a newer **router** (`public/r.php`, `public/lib/classes/router/`) with middleware for routed pages and REST-style APIs.

### Data API (`$DB`)
- `$DB` is a `moodle_database` (`public/lib/dml/moodle_database.php`) with drivers for PostgreSQL, MySQL, MariaDB, Aurora MySQL and SQL Server (`public/lib/dml/*_moodle_database.php`).
- Common calls: `get_record()`, `get_records()`, `insert_record()`, `update_record()`, `delete_records()`, `get_records_sql()`, with `{tablename}` prefix substitution and delegated transactions.
- Tables use the `$CFG->prefix` (default `mdl_`). For tests, use **web services and reports** to read data, not direct SQL. Direct DB reads are a last-resort oracle.

### Events and observers
`\core\event\<name>::create([...])->trigger()` → written to log stores → dispatched to observers in `db/events.php`. For example, `\core\event\course_module_completion_updated` and grade events drive completion and notifications.

### Output layer
- **Renderers** (`public/lib/outputrenderers.php`, `public/lib/classes/output/core_renderer.php`, and per-plugin `classes/output/renderer.php`) turn data into HTML.
- **Mustache templates** (1,291) are rendered on the server, and also on the client through `core/templates`.
- **Theme:** `theme_boost` (Bootstrap based) is the only core theme.
- **AMD JavaScript** (819 modules): RequireJS/ES modules loaded per page. Modals, forms (`core_form/dynamicform`), drag and drop and the TinyMCE editor all depend on it.

### Web services
- Protocols: `webservice_rest` and `webservice_soap`. Functions are declared in `db/services.php` and implemented as external classes (`classes/external/`).
- Access requires: web services enabled, the REST protocol enabled, a user with `webservice/rest:use` plus each function's capabilities, and a **token** (issued in admin, or via `public/login/token.php` for a service that allows it).
- Calls: `POST /webservice/rest/server.php?wstoken=…&wsfunction=…&moodlewsrestformat=json`.
- AJAX calls from the browser use the same external functions through `public/lib/ajax/service.php`.

### What this means for the test architecture
| Moodle fact | Test framework consequence |
|---|---|
| `public/` is the web root; CLI is outside it | Docker serves `public/`. The CLI runs in the container from the repo root. |
| State = DB + moodledata | Reset restores **both** from a snapshot. |
| Cron drives completion, notifications and overdue processing | Cron is off in test. A test helper runs named tasks with `--force`. |
| ≈760 web service functions | An API client layer for data setup and checks, typed per function. |
| Contexts and capabilities everywhere | A user and role fixture model (admin, teacher, non-editing teacher, student, guest), with role checks as first-class tests. |
| Renderers + templates + AMD | Page objects wrap pages and components (modal, form, editor, action menu), and wait for components rather than page load. |
| MUC caching | A purge-caches helper after configuration changes made outside the UI. |
