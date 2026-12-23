# Red404

Red404 is a Spanish-language programming forum built with Laravel, Blade, and Vite.

## V1 implementation checklist

- [x] Database foundation and classification seeds
- [x] Account authentication, settings, roles, and public identity
- [x] Shared layout and persisted themes
- [x] Profile activity, publication listings, and search
- [x] Rich-text publishing and image storage for questions and contributions
- [x] Answers, comments, and accepted solutions
- [x] Likes, bookmarks, and private notifications
- [x] Reports and review workflow
- [x] Administration and moderation
- [ ] Integrated verification

## Data model

Unless otherwise specified, primary keys and foreign keys are unsigned big integers on
MySQL, columns are required, and entity tables have nullable conventional timestamps.
Unique keys are enforced in the database. Usernames and tag keys use normalized forms.

| Table | Columns, keys and deletion rules |
| --- | --- |
| `users` | Extends Laravel's table with unique `username` (40), indexed `role` (20, defaults to `user`), optional text `bio`, optional `github_url`, `website_url`, and `avatar_path` (255), indexed `disabled_at` (nullable timestamp), and `suspended_until` (nullable timestamp). Existing users receive reserved usernames. An active administrator is verified, enabled, and not suspended. |
| `categories` | Unique `slug` (100), `name` (100), `is_active` (boolean, default true). Deletion is restricted while posts reference the category. |
| `tags` | Unique normalized `key` (80), `name` (80), `is_active` (boolean, default true). |
| `posts` | Nullable `author_id` (null on account deletion), `category_id`, immutable `type` (20), `title` (150), `document` (JSON), `body_text` (long text), optional `edited_at`, `hidden_at`, `closed_at`, and `deleted_at` timestamps. Indexed on `(hidden_at, deleted_at, created_at)` and `(author_id, created_at)`. |
| `post_tag` | Unique pair `(post_id, tag_id)`, no timestamps. Hard-deleting either parent removes attachments; the application deactivates tags to retain existing classifications. |
| `answers` | `post_id` (cascade), nullable `author_id` (null on account deletion), JSON `document`, long text `body_text`, optional `edited_at`, `hidden_at`, and `deleted_at` timestamps. Unique `(post_id, id)` supports composite references. Indexed on `(author_id, created_at)`. |
| `accepted_solutions` | `post_id` primary key (cascade), `answer_id` with a cascading composite reference to `answers(post_id, id)`, no timestamps. Visibility and ancestry are checked before serving a solution; accepting, editing thread state, deleting, and hiding replies serialize on the post row. |
| `comments` | `post_id` (cascade), optional `answer_id` with a cascading composite reference to `answers(post_id, id)`, nullable `author_id` (null on account deletion), `body` (1,000), and optional `edited_at`, `hidden_at`, `deleted_at` timestamps. Indexed on `(post_id, answer_id, created_at)`. |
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

Register and verify the first administrator through the normal account flow.
Then run `php artisan forum:promote-admin <username> --no-interaction` with
trusted console access. The seeders do not create accounts or passwords.

The moderation panel is available at `/admin` and requires a recent password
confirmation. Moderators can review reports, manage thread visibility and
participation, correct classification, and suspend regular users. Administrators
can additionally assign the three built-in roles, disable and restore accounts,
and maintain the catalog. The oldest or last active administrator is not a
special account; the system guarantees that a change cannot remove the last
verified, enabled, unsuspended administrator once one exists. Reports targeting
content written by a staff member are routed to other reviewers.

Set PHP's `upload_max_filesize` to at least `5M` and `post_max_size` to at
least `8M`, and allow the same request size at the reverse proxy. Editor
images are streamed from the local private disk, so `storage:link` is not
needed. Run the Laravel scheduler to prune unused uploads after 24 hours.
On multiple web nodes, configure a shared storage volume for private media.
