# Password reset setup

Paths and commands in this guide are relative to the project root unless stated otherwise.

The password reset flow uses PHPMailer and SMTP environment variables. PHPMailer is declared in `composer.json` and installed through Composer. For local development, configure the local `.env` file with the variables below; no `.env.example` file is supplied. The application loads `.env` automatically and `.gitignore` prevents it from being committed.

## SMTP configuration

Configure these variables in the PHP/web-server environment; do not commit real credentials:

```text
SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=your-smtp-username
SMTP_PASSWORD=your-smtp-password
SMTP_ENCRYPTION=tls
SMTP_FROM_ADDRESS=no-reply@example.com
SMTP_FROM_NAME=Soleform
```

Use `ssl` with the provider's implicit TLS port when required. Any other value uses STARTTLS.

## Database migration

Run `database/migrations/001_password_resets.sql` once against the Soleform database. It creates the reset table and adds `users.session_version`, which invalidates older authenticated sessions after a successful password reset.

The migration has already been applied to the local `soleformdb` database in this workspace.
