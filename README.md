# PTMS - Project & Task Management System

## Install (XAMPP, Windows)
1. Install XAMPP (PHP 8+). In XAMPP Control Panel start **Apache** and **MySQL**.
2. Copy this folder to `C:\xampp\htdocs\project-management-system\`.
3. Open http://localhost/phpmyadmin -> **Import** -> choose `database/database.sql` -> Go
   (creates database `project_management_system`, all tables and the default admin).
4. Edit `config/database.php` only if your MySQL user/password differ (default: root / empty).
5. Make sure `extension=zip` is enabled in `C:\xampp\php\php.ini` (it is by default) - needed for Excel export.
6. Open http://localhost/project-management-system/

No Composer / libraries needed: Bootstrap 5 and Bootstrap Icons are bundled in `assets/vendor`; Excel (.xlsx) and PDF exports use built-in writers.

## Default login
Username: `admin`   Password: `Admin@123`  (change it in Settings after first login)

## Quick test of all four roles
1. Login as admin -> Users: create a Lead Developer, a Developer and a QA Engineer.
2. Admin -> Projects -> Create Project (choose the Lead Developer).
3. Lead -> Projects -> open project -> Tasks -> Add Task (assign the Developer).
4. Developer -> My Tasks -> Start Task -> Submit for QA.
5. Lead -> Tasks -> Assign QA.
6. QA -> QA Tasks -> Start Testing -> Reject (remarks required) -> Developer: Start Rework -> Resubmit -> QA: Start Testing -> Pass.
7. Lead -> Deploy (version/environment optional) -> Close. Initial Deployment Date defaults to QA approval date and can be edited on the task page.
8. Admin/Lead -> Reports: pick a report, filter, then Export Excel / PDF.

## Upgrading an existing install (notification broadcasts)
If you already imported an older `database.sql` and have data you want to keep, do NOT re-import it (that wipes data). Instead, in phpMyAdmin select the
`project_management_system` database -> **Import** -> `database/migrate_broadcasts.sql`. It is safe to run more than once.

If you already have data and are upgrading to threaded comment replies, also import `database/migrate_comment_replies.sql` the same way.

## Comment replies & notifications (new)
- On a task page, click **Reply** under any comment to reply inline; replies are nested under the comment they answer.
- The author of the comment you replied to gets a **Comment Reply** notification that opens the task and scrolls to the reply.
- Every new comment or reply also sends a **New Comment** notification to the other people on the task: developer, QA engineer, project lead, task creator and anyone who has already commented. You are never notified about your own comment, and nobody gets two notifications for the same comment.

## Admin notifications (new)
Admin -> **Notifications** lets you send an announcement (General Announcement, Urgent Notice, Maintenance, Policy Update, Reminder) to everyone,
to one or more roles, or to specific people. Recipients get it in the bell menu (with sound + toast) and can open the full message; the history table
shows how many recipients have read each one, with search and filters (type, audience, dates, "not yet read by everyone").

## UI
Grouped sidebar with a collapse button (remembered per browser), a top-bar search (tasks you are allowed to see, plus projects for Admin / Lead),
breadcrumbs, empty states, click-to-sort tables, and a styled confirmation dialog.

## Notes
- Time zone is set in `config/database.php` (`timezone`, default Asia/Karachi).
- If the app is not at `/project-management-system`, change `base_url` in `config/database.php`.
- Uploads are stored in `uploads/` (blocked from direct web access; downloads go through an authorised PHP script).
