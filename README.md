# In-Class Exam Platform

Local PHP/PDO/MySQL prototype based on the request/handler/database flow of the supplied Library Management System CRUD demo.

## Current workflow

- Visitors see a welcome landing page at `/`; sign-in is at `/login.php`.
- A light/dark appearance toggle is available on the landing page and signed-in pages; the choice is saved in the browser.
- Admin creates examiner/student accounts, classrooms, and student enrollments.
- Examiner creates a draft single-choice objective exam, adds questions manually or imports them from CSV, assigns a class, sets its availability window in local computer time, then publishes it.
- Student starts one attempt, selects answers (saved as they change), can reload to recover saved answers, and submits once.
- The server scores answers from its private answer key. Examiner reviews submissions and releases results; students only see their own released results.
- Users can view their profile and change passwords from **Account**. New student/examiner accounts and administrator resets use temporary passwords that users must replace at next sign-in. Password changes and resets revoke other active sessions.
- Admins can review exam publishing and result-release events in **Audit history**. Examiners see events for their own exams.

## Local setup

1. Copy the project folder under `C:\xampp\htdocs\in-class-exam-platform`.
2. Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. For a new installation, open `http://localhost/phpmyadmin/`, choose **Import**, and import `database/schema.sql` from the copied project folder. The script creates and selects the `exam_platform` database. For an existing installation, do not import the schema again; select `exam_platform` in phpMyAdmin and import `database/migrations/002_password_and_audit.sql` once.
4. Copy `backend/config.php` to `backend/config.local.php` and set local database credentials if they differ from the XAMPP defaults (`root` with a blank password). `config.local.php` is ignored by Git.
5. From the project folder, create the initial administrator from PowerShell (adjust the XAMPP path if yours is different):

   ```powershell
   Set-Location C:\xampp\htdocs\in-class-exam-platform
   & C:\xampp\php\php.exe tools\create-admin.php "Platform Admin" admin@example.test
   ```

   The command prints a one-time random password. Store it securely.
6. Open `http://localhost/in-class-exam-platform/` and sign in as the administrator.

For a short online class demonstration, see [docs/DEPLOYMENT-FREE-DEMO.md](docs/DEPLOYMENT-FREE-DEMO.md). Use the hosting-specific schema and keep demo data fictional.

Exam dates are entered and displayed in the browser's local timezone, then stored in UTC. The attempt timer uses a server-provided remaining duration and a monotonic browser timer; the server remains authoritative for submission deadlines.

## Initial product rules implemented

- Single-choice questions with four options and exactly one correct answer.
- One attempt per student per exam.
- Effective deadline is the earlier of start time plus duration and exam close time.
- A request at the exact deadline is treated as timely; requests after it are late.
- If the student has not submitted by the deadline, the next server request finalizes the last saved answers as `EXPIRED` and grades them. The release workflow also finalizes due attempts.
- Exam settings and questions are frozen after publication.
- Results can be released only after the exam closes and no attempt is still active.
- Login and account creation forms have a **Show password** toggle.
- Password changes require the current password. Administrator resets force a change at next sign-in and invalidate existing sessions.
- Newly created student and examiner accounts must change their temporary password at first sign-in.
- Exam publication and result release record the acting user, exam, action, and timestamp in the audit history. Events created before this migration are not backfilled.

## CSV question import

Use the blank file at `docs/question-import-template.csv`. Keep the header row exactly as shown and add one question per row:

```csv
question,option_a,option_b,option_c,option_d,correct_option,points
Which protocol is used to load a secure web page?,HTTP,HTTPS,FTP,SMTP,B,1
```

Correct option must be `A`, `B`, `C`, or `D`. The importer checks the file and shows a preview before saving. Imports are limited to 100 questions and 512 KB per CSV.

These are prototype defaults. Confirm them with the instructor/team and revise server rules if the course policy differs.

## Bulk student and examiner accounts

Admins can use **Users → Import accounts from CSV** with `docs/user-import-template.csv`. Include `name,email,role` columns and use `STUDENT` or `EXAMINER`:

```csv
name,email,role
Jane Doe,jane@example.edu,STUDENT
Alex Morgan,alex@example.edu,EXAMINER
```

Uploads are limited to 100 accounts and 512 KB. The importer validates and previews the roster before creating accounts, generates a random temporary password per person, and requires a password change at first sign-in. Download the generated credentials CSV immediately and distribute each person's sign-in details privately; passwords cannot be retrieved from the platform later. Imported student accounts still need to be enrolled in classes from **Classes**.

## Testing feedback / requested changes

- [x] Show/hide password while typing.
- [x] Import multiple questions from CSV with a review preview.
- [x] Use the browser's local timezone for exam scheduling and time display.

## Important limitations

This is an initial local prototype. It does not yet provide manual score adjustment, multiple-select questions, reports, or production deployment hardening. CSRF tokens, password hashes, session protections, prepared statements, user/class management, enrollment controls, and server-side role checks are included. Review it before using real student data.
