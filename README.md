# Red404

Red404 is a Spanish-language programming forum built with Laravel, Blade, and Vite.

## V1 implementation checklist

- [x] Database foundation and classification seeds
- [x] Account authentication, settings, roles, and public identity
- [x] Shared layout and persisted themes
- [x] Profile activity, publication listings, and search
- [x] Rich-text publishing and image storage for questions and contributions
- [x] Unified discussion comments and marked answers
- [x] Likes, bookmarks, and private notifications
- [x] Reports and review workflow
- [x] Administration and moderation
- [x] Integrated verification

## Data model

Unless otherwise specified, primary keys and foreign keys are unsigned big integers on
MySQL, columns are required, and entity tables have nullable conventional timestamps.
Unique keys are enforced in the database. Usernames and tag keys use normalized forms.

| Table | Columns, keys and deletion rules |
| --- | --- |
| `users` | Extends Laravel's table with unique `username` (40), indexed `role` (20, defaults to `user`), optional text `bio`, optional `github_url`, `website_url`, and `avatar_path` (255), indexed `disabled_at` (nullable timestamp), `suspended_until` (nullable timestamp), and nullable JSON `denied_permissions`. A null or empty permission list means the role defaults apply. Existing users receive reserved usernames. An active administrator is verified, enabled, and not suspended. |
| `categories` | Unique `slug` (100), `name` (100), `is_active` (boolean, default true). Deletion is restricted while posts reference the category. |
| `tags` | Unique normalized `key` (80), `name` (80), `is_active` (boolean, default true). |
| `posts` | Nullable `author_id` (null on account deletion), `category_id`, immutable `type` (20), `title` (150), `document` (JSON), `body_text` (long text), optional `edited_at`, `hidden_at`, `closed_at`, and `deleted_at` timestamps. Indexed on `(hidden_at, deleted_at, created_at)` and `(author_id, created_at)`. |
| `post_tag` | Unique pair `(post_id, tag_id)`, no timestamps. Hard-deleting either parent removes attachments; the application deactivates tags to retain existing classifications. |
| `answers` | `post_id` (cascade), nullable `author_id` (null on account deletion), JSON `document`, long text `body_text`, optional `edited_at`, `hidden_at`, and `deleted_at` timestamps. Unique `(post_id, id)` supports composite references. Indexed on `(author_id, created_at)`. |
| `accepted_solutions` | `post_id` primary key (cascade), `answer_id` with a cascading composite reference to `answers(post_id, id)`, no timestamps. Visibility and ancestry are checked before serving a solution; accepting, editing thread state, deleting, and hiding replies serialize on the post row. |
| `comments` | `post_id` (cascade), optional `answer_id` with a cascading composite reference to `answers(post_id, id)` for legacy data, optional `parent_id` self-reference (cascade) to the thread root for replies, optional `reply_to_id` self-reference (null on delete) recording the exact comment or reply each reply answers, nullable `author_id` (null on account deletion), `body` (1,000), `is_answer` boolean (default false) for comments marked as answers, and optional `edited_at`, `hidden_at`, `deleted_at` timestamps. Indexed on `(post_id, answer_id, created_at)`, `(post_id, is_answer)`, `(parent_id, created_at)` and `reply_to_id`. Replies to replies are nested under the targeted reply. Post creators and administrators can mark multiple visible comments as answers; post lists count only these marked answers alongside likes. |
| `post_likes`, `answer_likes`, `bookmarks` | Composite primary key of `(user_id, post_id)` or `(user_id, answer_id)`, cascading on either parent, no timestamps. |
| `media_uploads` | Unique UUID `id` primary key, optional owner `user_id` (null on deletion), unique generated `path` (255), optional `post_id` / `answer_id` (cascade), timestamps. Both content references are null for temporary media; at most one is populated when attached. Access depends on ownership for temporary media and on content visibility for attached media. |
| `reports` | Nullable `reporter_id` and `reviewer_id` (null on account deletion), `target_type` (20), `target_id`, `reason` (30), optional `detail` and `resolution` (text), `status` (20, default `pending`), nullable boolean `pending_slot` defaulting to true, optional `reviewed_at` timestamp. Unique `(reporter_id, target_type, target_id, pending_slot)` limits each user to a single pending report while allowing historic reports. Indexed on `(status, created_at)`. |
| `moderation_actions` | Nullable `actor_id` (null on account deletion), `target_type` (20), `target_id`, `action` (30), `reason` (text), `created_at` (timestamp), indexed on `(target_type, target_id, created_at)`. |
| `notifications` | Laravel database notifications: UUID `id`, polymorphic recipient (`notifiable_type`, `notifiable_id` composite index), `type`, serialized `data`, nullable `read_at`, timestamps. Explicitly removed with the account. |

Report and audit targets use a fixed set of application-level type aliases and
retain their historical identifiers. Public content survives account deletion
with a null author. Soft-deleted or hidden content has no public route; all
public queries also enforce the visibility of the target's parents. Rolling back
forum migrations removes forum data and the added account fields.

## Local setup

Install dependencies with Composer and npm, copy `.env.example` to `.env`,
generate an application key with `php artisan key:generate --no-interaction`,
and configure the `DB_*` values for a dedicated MySQL database. Run
`php artisan migrate --seed --no-interaction` and `npm run build`.
Use `php artisan serve --no-interaction` for local access and configure a
mail transport for verification and recovery; the local log mailer writes
links to the Laravel log.

```sh
composer install
npm ci
php artisan key:generate --no-interaction
php artisan migrate --seed --no-interaction
npm run build
php artisan serve --no-interaction
```

Register and verify the first administrator through the normal account flow.
Then run `php artisan forum:promote-admin <username> --no-interaction` with
trusted console access. The seeders do not create accounts or passwords.

The moderation panel is available at `/admin` and requires a recent password
confirmation. Moderators can review reports, manage thread visibility and
participation, correct classification, and suspend regular users. Administrators
can additionally assign the three built-in roles, remove or restore individual
participation permissions, disable and restore accounts, and maintain the
catalog. Permission exceptions apply to forum participation and never grant
moderation or administration powers. The system guarantees that a change cannot remove the last
verified, enabled, unsuspended administrator once one exists. Reports targeting
content written by a staff member are routed to other reviewers.

When publishing or editing, authors can type a category and add comma-separated
tags. The forum reuses an exact category or an unambiguous close spelling and
reuses tags by normalized key. New entries are created only if the publication
is saved; retired entries remain unavailable for new assignments.

Set PHP's `upload_max_filesize` to at least `5M` and `post_max_size` to at
least `8M`, and allow the same request size at the reverse proxy. Editor
images are streamed from the local private disk, so `storage:link` is not
needed. Run the Laravel scheduler to prune unused uploads after 24 hours.
On multiple web nodes, configure a shared storage volume for private media.

Use database-backed sessions for the session list and explicit revocation.
Set `APP_URL` to the HTTPS origin and `SESSION_SECURE_COOKIE=true` for
production, disable `APP_DEBUG`, and configure delivery for the transactional
account emails. Participation events are private in-app notifications.

## Verification

The regular Pest run creates an in-memory SQLite database. The final and CI
runs also exercise MySQL. `RefreshDatabase` drops tables, so the suite requires
`RED404_TEST_MYSQL=1` and checks that the connected database is named
`red404_disposable` or `red404_ci` before a MySQL refresh. Create a separate,
empty schema for it and verify the connection. Do not point these commands at
a shared application database.

```sh
php artisan test --compact --no-interaction
composer lint:check
composer types:check -- --memory-limit=512M
npm run build
```

For MySQL, export `DB_CONNECTION=mysql`, the disposable `DB_DATABASE`,
its `DB_HOST`, `DB_PORT`, `DB_USERNAME` and `DB_PASSWORD`, and set
`RED404_TEST_MYSQL=1`. Check `SELECT DATABASE(), @@port, @@datadir` in the MySQL
client, run `php artisan migrate --seed --no-interaction`, and repeat the Pest
command with that environment. Keep browser test data in a separate schema
because the feature suite refreshes its own.

Browser verification uses Playwright with a real Chromium browser and a local
test mailer. Exercise the three rich-text publication paths with paragraph,
indented PHP, another paragraph, image, and heading; verify preview, public
presentation, code copying, save, reload, edit, and reopen. Use a file picker,
clipboard paste, and drop respectively. Use two accounts to exercise reply,
comment, solution changes, reporting, private notices, and moderation, then
check layout at 390, 768, and 1440 px in both themes.
