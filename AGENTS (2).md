# Red404 V1 — Implementation instructions

Build a working Spanish-language programming forum for learners and developers to ask questions and share research, tutorials and technical knowledge. Implement the full scope below. Start with a short plan and proceed through integration and testing. Use Spanish for UI, validation, accessibility labels, emails, notifications and progress reports. Use English for code, schema, technical documentation and commits.

## 1. Repository and delivery

Inspect git status, branches, local instructions, installed versions, lockfiles, existing code, public/ assets and test configuration first. Preserve unrelated work and secrets. Respect the existing Laravel version and frontend stack. Prefer Blade, Tailwind and lightweight JavaScript where the project has no existing convention. Use MySQL, Eloquent, migrations, policies, middleware, Form Requests, reusable components and factories. Keep controllers small. Use compatible maintained dependencies. Reuse Spatie Permission if present or appropriate.

- Integrate locally into develop. If it is the only branch, start there. If absent, create it from the verified stable base. Reserve master for owner-approved final releases. Leave master unchanged. Do not create release tags, push remotely, rewrite history or discard work without authorization.
- Create each feature/* branch from the latest integrated develop. Make focused incremental Conventional Commits, run relevant tests and builds, fix regressions, merge into develop, then verify the merge before branching again. Group related changes when useful. No routine approval needed for these local actions.
- Suggested order — foundation and schema, roles and accounts, design system and authentication screens, profiles, categories and tags, publications and Tiptap, answers and comments, accepted solutions, interactions, search, notifications, moderation and administration, final quality review.
- Maintain a checklist. Report changes, migrations, dependencies, commands and results, branch, commits, merge status and next step in Spanish after each phase. Continue unless genuinely blocked. Never claim an unexecuted check passed.

## 2. Visual system

Use the supplied GitHub profile, repository listing and file table screenshots as references for visual hierarchy, density, alignment and subtle boundaries. Keep Red404 branding and forum navigation. Never copy the personal details, GitHub controls or sample repository content into the product.

Inspect public/ for supplied logos, images, icons and other brand resources. Use red404.svg on light surfaces and red404-dark.svg on dark surfaces when present. Preserve proportions. Keep uploaded user media separate. Use the following native font stacks throughout the application, including forms, editor, preview and public content.

```css
:root {
  --font-ui: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Noto Sans", Arial, sans-serif;
  --font-code: ui-monospace, "Cascadia Mono", "SFMono-Regular", Consolas, "Liberation Mono", Menlo, monospace;
}
```

- Use the UI stack for headings, body, buttons, navigation and tables. Reserve the code stack for inline code, code blocks and technical identifiers. Use real heading levels with one page h1. Suggested starting scale in rem equivalents — 24–28 px page titles, 18–22 px section headings, 16 px reading text with 1.6 line height, 14 px controls and tables, 13–14 px metadata. Use semibold titles and regular body copy.
- Aim for a restrained institutional appearance. Start with white surfaces, near-black text, muted metadata, pale gray headers, blue links and crisp 1 px dividers. Use a centered wide container, aligned columns, consistent gutters, compact controls, modest 4–6 px radii and minimal shadows. Keep reading columns around 70–80 characters. Avoid gradients, decorative effects, oversized controls and stacked cards.
- Centralize theme tokens. Suggested light colors are #ffffff, #f6f8fa, #d1d9e0, #1f2328 and #0969da for surface, secondary surface, divider, text and link. Dark equivalents are #0d1117, #151b23, #3d444d, #f0f6fc and #79c0ff. Verify contrast, focus and all interactive states in both themes. Default to light. Offer Claro, Oscuro and Sistema, persist selection and apply before first paint.
- Use compact navigation with clear active states, understated icons, labeled search and accessible keyboard focus. Place the centered 404 logo prominently in roughly the upper third of the desktop homepage. Scale down on mobile and keep the header compact on internal pages.
- Render publication listings as continuous rows separated by thin rules. Put search, filters and primary action above the list. Each row shows linked title, type, category, tags, author, date, relevant counts and resolution where applicable. Keep metadata secondary.
- Use semantic tables for structured data, especially administration. Use a single thin outer border, lightly tinted header, left-aligned textual headers, aligned numeric columns, consistent cell padding, subtle horizontal separators and restrained row hover. Avoid heavy grids, strong striping and individual row cards. Keep actions reachable. Allow local horizontal scrolling when necessary. Use accessible column headers, empty states and pagination.
- Public profile on desktop follows the reference split layout. Use a narrow identity column with circular avatar and biography alongside a wider area with contributions and compact tabs. Stack on mobile. Keep public profiles informational.
- Use subtle rules beneath major content headings where useful. Preserve paragraph spacing, readable lists, responsive images and locally scrollable code blocks. No page-wide horizontal overflow. Support keyboard navigation, visible focus, clear errors and loading, empty and disabled states.

## 3. Accounts, permissions and identity

Guests may read public content and profiles, search, browse and share. Require authentication, verified email and an active account for public interactions. Preserve the intended destination through login when appropriate.

Implement registration with case-insensitively unique fixed username, editable display name, unique private email, password and confirmation. Include sign-in, remember me, logout, verification and resend, password recovery and reset, password change, sensitive-action confirmation, email re-verification after changes, session management and account deletion. Include visible labels, password reveal, related links, Spanish feedback and rate limits. Pending users can access account and verification screens. Suspensions block interaction until expiry or authorized lifting. Disabled accounts cannot access sessions. Preserve public contributions unless separately moderated. On deletion remove private data, bookmarks and notifications and anonymize retained eligible contributions.

Assign User by default. Enforce permissions server-side. Protect the last active administrator against demotion, suspension, deletion and disabling.

- User — manage own eligible content and settings, answer, comment, accept solutions to own questions, like, bookmark and report.
- Moderator — user powers plus report review, hide and restore content, close and reopen threads, correct classification and temporarily suspend regular users. Cannot sanction peers or administrators.
- Administrator — moderation plus user, role, permission, category, tag and account management including disabling and restoration.
- Reuse one author component in listings, posts, answers, comments and profiles. Both avatar and name link to /users/{username} except anonymous identities. Administrator names are red, moderators green and regular users dark gray in light mode or light gray/white in dark mode. Include accessible Spanish role identification for staff. Verify both themes.
- Show display name, username, role, avatar or fallback, optional biography, GitHub and website, joined date, visible publications, answers, accepted solutions and counts. Keep editing in private settings. Never expose email. No messaging, follows, profile comments or wall.

## 4. Content and participation

- Questions support formal answers, comments and one accepted solution. Contributions cover research, tutorials and experiences and support comments only. Both types support likes, bookmarks, sharing and reports. No separate discussion type in V1.
- Require one author, immutable type, title of 15–150 characters, 30–50,000 meaningful body characters, exactly one active category and 1–5 distinct available tags. Count actual text and code, excluding markup. Reject formatting-only submissions. Keep timestamps and a meaningful edit indicator.
- Administrators manage a flat category catalog. Deactivated categories retain existing posts and reject new assignments. Reassign posts before category removal. Tags are reusable across categories and unique regardless of case. Prevent duplicate attachments. Seed Spanish categories for web, mobile, desktop, databases, algorithms and data structures, operating systems, infrastructure and DevOps, security, development tools and general programming. Include representative technology tags.
- Show breadcrumb, title, tags, author, dates, body, interaction controls, report menu and relevant replies. Keep URLs stable across title edits. Support direct answer links, copy confirmation and sharing without analytics.
- Authors may edit open visible content. Allow direct deletion of own posts only without third-party contributions. Otherwise route removal through moderation. Prefer recoverable deletion. Keep visibility (published, hidden, deleted), participation (open, closed) and question resolution independent. Closed threads remain readable and block new replies, comments and ordinary content edits. Hidden/deleted content must be inaccessible publicly, including direct links, profiles, bookmarks, search, counts and notifications.
- Each answer belongs to one question and one author. Allow self-answers and multiple distinct answers. Support own answer editing, likes, comments and reports. Only the question author can accept, replace or withdraw one visible answer from that same open question, including their own. Prioritize the accepted answer. Derive resolution from valid acceptance. A resolved question may stay open. Invalidate acceptance when its answer is hidden or removed. Handle concurrent changes atomically.
- Flat comments on either post type or answers allow up to 1,000 characters, safe links and inline code. Allow owner editing and deletion while open and reporting. No images, nested replies or acceptance.
- One reversible public like per user per post or answer. Disallow self-likes. One reversible private bookmark per user per post, with a dedicated saved list and no author notification. Enforce uniqueness in the database.
- Paginate visible results. Default to Recientes. Offer Más valoradas, Sin resolver, Sin respuestas, Resueltas and Aportes. Search titles, body text, categories and tags. Allow category and tag browsing. Preserve filters through pagination.

## 5. Tiptap integration

Install and integrate compatible Tiptap packages into the existing frontend build for creating and editing questions, contributions and answers. Deliver a working WYSIWYG editor with a compact Spanish toolbar, accessible buttons, active formatting states and keyboard support. Users need no Markdown or HTML knowledge.

- Include paragraphs, headings below h1, bold, italic, lists, links, quotes, inline code, language-selectable fenced code blocks, highlighting, image insertion, undo, redo and preview.
- Support file picker, clipboard paste and drag-and-drop at the intended document position. Show upload progress and errors. Prevent incomplete uploads from producing broken posts. Allow up to 10 JPEG, PNG or WebP images per body at 5 MB each. Validate content, size, type and ownership server-side. Use safe generated names, Laravel storage, alt text and cleanup of unreferenced temporary uploads.
- Use Tiptap JSON as the canonical document format. Validate allowed nodes, attributes, nesting, links and owned media references server-side. Render through a trusted allowlisted renderer. Treat code as literal text. Derive searchable text for validation and search. Reopen the stored JSON for editing. Preserve valid input on validation failure.
- Use a separate read-only Red404 presentation for preview and published content with matching typography, spacing and block order. Never expose editing controls on public views. Preserve indentation and language labels, add copy feedback and horizontal scrolling, and support syntax colors in both themes.

## 6. Notifications and administration

Use private database notifications with unread count, individual and bulk read actions. Notify authors of new answers, comments on their posts or answers, accepted answers, content removal and sanctions. Suppress self-notifications. Respect current visibility. Keep authentication emails. Exclude social emails and real-time sockets.

Allow reporting posts, answers and comments for spam, harassment, inappropriate or off-topic content, duplicates, dangerous content or other reasons. Record reporter, target, reason, optional detail, dates, status, reviewer and resolution. Permit one pending report per reporter and target. Keep reporter identity private from the reported user. Reports require human review and may be pending, resolved or dismissed. Never auto-hide on report count.

Provide authorized, searchable, paginated management screens for users, roles, classifications, posts, reports, suspensions and moderation history. Restrict moderators to permitted tools. Confirm sensitive operations. Log actor, target, action, reason and time. Support suspension expiry and early lifting.

## 7. Data and quality

Document entities, relationships, keys, types, nullability, defaults, indexes, constraints and deletion behavior before migrations. Avoid duplicate sources of truth. Use foreign keys, uniqueness, transactions and eager loading where appropriate. Validate ownership, authorization and user input on the server. Apply framework protections for sessions, CSRF, password hashing, output escaping, mass assignment and abuse prevention. Never hardcode production credentials.

Keep V1 focused. Exclude reputation, badges, downvotes, groups, drafts, full edit history, social login, AI features, recommendations, payments, public APIs and mobile apps.

## 8. Required final verification on integrated develop

Execute the checks below after the last merge even when individual branches passed. Discover the actual project commands and use the matching package manager. Verify the isolated disposable MySQL test connection before any reset. Never reset an existing development or production database.

1. Test clean migrations and seeds, run the complete Laravel suite, formatter check, configured frontend checks and production asset build. Typical commands include php artisan test, vendor/bin/pint --test and npm run build. Verify migrations and relationships on MySQL.
2. Exercise guest, unverified, verified, suspended, disabled, moderator and administrator permissions. Test account flows with a test mailer, ownership, role boundaries, public profile links, private data and last administrator protection.
3. Run real browser tests using the existing browser harness or Playwright where feasible. Create a question with a paragraph, indented PHP code, another paragraph, an image and a closing heading. Preview, publish, reload, edit the middle paragraph, save and reopen. Assert block order, text, indentation, image reference, language, copying and absence of editor controls in public view. Repeat for contributions and answers. Verify picker, paste, drag-and-drop, upload limits, failed validation and safe rendering.
4. Use a second account to answer and comment. Accept, replace and withdraw solutions. Hide an accepted answer and verify resolution clears. Verify self-answering, invalid cross-question acceptance, closure, duplicate interactions, reports, notifications, moderation logs and search visibility.
5. Review screenshots at 390, 768 and 1440 px widths in both themes. Inspect home, login, profile, list, publication, editor and administration table. Compare with the requested hierarchy, spacing, subtle separators and profile layout. Verify correct logo, role colors, keyboard focus, theme persistence, legibility, long titles, empty states, long code and table overflow. Check browser console and failed requests.
6. Fix discovered defects in focused commits, integrate corrections into develop and rerun affected checks and the final suite. Do not leave mock actions or broken links. Record exact commands, pass/fail/skip counts, browser coverage, unresolved blockers and final develop commit in Spanish. If a check cannot run, explain why and identify what remains unverified. Leave master untouched.
