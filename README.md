# NEMSU Research Manuscript Review

This is a PHP and MySQL web application for managing research manuscripts,
review feedback, panel schedules, research teams, and account access.

## Requirements

- Laragon
- Apache
- PHP 8.1 or later
- MySQL 8.0
- Ollama, if the local AI assistant is used

## Installation

1. Start Apache and MySQL in Laragon.
2. Import `database/schema.sql` using phpMyAdmin or the MySQL command line.
3. Set the database variables in the Laragon PHP environment if the local
   database does not use the defaults:
   - `NEMSU_DB_HOST`
   - `NEMSU_DB_PORT`
   - `NEMSU_DB_NAME`
   - `NEMSU_DB_USER`
   - `NEMSU_DB_PASSWORD`
4. Optionally set `NEMSU_UPLOAD_DIR` to a writable directory outside `public/`.
   When it is not set, PHP's system temporary directory is used.
5. Open `http://localhost/manuscript-review/index.php`.

## Email configuration

Password reset emails require an SMTP account. The app supports SMTP variables
for the sender address and authentication:

- `NEMSU_SMTP_HOST`
- `NEMSU_SMTP_PORT`
- `NEMSU_SMTP_USERNAME`
- `NEMSU_SMTP_PASSWORD`
- `NEMSU_SMTP_FROM_ADDRESS`
- `NEMSU_SMTP_FROM_NAME`
- `NEMSU_SMTP_ENCRYPTION`

Restart Apache after changing these environment variables. Do not add the SMTP
password to source code.

## Demo accounts

The database includes sample accounts for local testing:

| Role | Email | Password |
| --- | --- | --- |
| Administrator | `admin@gmail.com` | `admin123` |
| Researcher | `Cyrus@gmail.com` | `Cyrus123` |
| Adviser | `Mark@gmail.com` | `mark123` |
| Coordinator | `John@gmail.com` | `john123` |
| Panelist | `Miya@gmail.com` | `Miya123` |
| Panelist | `JohnMik@gmail.com` | `johnmik123` |
| Panelist | `lusey@gmail.com` | `lusey123` |

Change these passwords before using the system outside local development.

## Main features

- Account registration and administrator approval
- Login, logout, suspended accounts, and password reset
- Soft deletion and restoration of non-administrator accounts
- Researcher and administrator dashboards
- Research team membership and role assignment
- Manuscript upload, submission, and status tracking
- Adviser instructions and researcher responses
- Coordinator validation and panel scheduling
- Panelist assignment and access control
- PDF and DOCX in-app review
- Anchored comments and general comments
- File sharing with editors and commenters
- Private profile pictures
- Login records and administrator notifications
- Local Ollama research assistant

## Manuscript review flow

1. A researcher creates a draft and uploads a PDF, DOC, or DOCX file.
2. The researcher selects a research team before submission.
3. The adviser reviews the submitted manuscript and posts instructions.
4. The researcher responds to each instruction and marks it addressed.
5. The adviser or researcher sends the manuscript to the coordinator.
6. The coordinator approves or returns the manuscript.
7. Approved manuscripts can receive a panel schedule and assigned panelists.
8. Resubmission resets the previous panel schedule and panelist assignments.

Files are stored outside the public web directory and are delivered only after
access checks. PDF and DOCX text is processed locally. The application does not
send manuscript contents to an external document-processing service.

## Password reset

1. Select **Forgot password** on the login dialog.
2. Enter the registered email address.
3. Open the reset link sent by email.
4. Enter and confirm a new password.
5. The application returns to the login screen after a successful reset.

Reset links expire after 30 minutes and can only be used once.

## Local AI assistant

The optional assistant uses Ollama running on the same computer. Start Ollama
and install a model before enabling its use:

```powershell
ollama pull qwen3.5:0.8b
```

The assistant connects to `http://127.0.0.1:11434/api/chat`. Another model can
be selected with `OLLAMA_MODEL`.

Workspace questions use a bounded set of team roles, manuscript statuses,
instructions, feedback, schedules, and notifications. Manuscript files and full
manuscript text are not included in the assistant context.

## Project structure

```text
app/
  Controllers/
    ApiController.php
    HomeController.php
  Models/
    Database.php
    ManuscriptModel.php
    NotificationModel.php
    PageModel.php
    UserModel.php
  Support/
    HttpResponse.php
    SmtpMailer.php
  Views/
    landing.php

config/
  database.php

database/
  schema.sql

public/
  api.php
  index.php
  assets/

routes/
  api.php
  web.php

index.php
api.php
README.md
```

The application follows a simple MVC-style organization:

- Routes direct requests to controllers.
- Controllers handle requests and workflow actions.
- Models perform database operations.
- Views contain page markup.
- Public files contain web entry points and browser assets.
