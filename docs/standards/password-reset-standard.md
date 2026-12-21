# Password Reset Standard

Last Updated: 2026-12-21

## Request and Privacy
- Forgot-password requests must validate an email address and send through Laravel's `users` password broker.
- Trim and normalize the submitted email before lookup.
- Return the same success response for registered and unregistered addresses to prevent account enumeration.
- Keep both route throttling and the password broker token throttle enabled.
- If the mail transport fails, report the exception to application logs and show a generic retry message; never expose SMTP details or credentials in the page.

## Token and Password Rules
- Use Laravel's database token repository. Reset tokens expire after 60 minutes, are throttled for 60 seconds, and can only be used once.
- Reset requests must use the named `password.reset` route and include the account email with the token.
- A reset must validate token, email, password policy, and confirmation; hash the new password, rotate `remember_token`, dispatch `PasswordReset`, and invalidate the token.
- Invalid or expired tokens must not change the account password.

## Mail Delivery Configuration
- `MAIL_MAILER=smtp` must point to a reachable SMTP service in the deployed environment. The `mailpit:1025` values in `.env.example` are for a local Docker Mailpit service only; they do not deliver to external inboxes.
- `APP_URL` must be the public HTTPS base URL so reset links point to the deployed application.
- For Gmail / Google Workspace SMTP, use `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_ENCRYPTION=tls`, and the full sending account address for `MAIL_USERNAME`. Configure an authorized SMTP credential in `MAIL_PASSWORD` and set `MAIL_FROM_ADDRESS` to that account or an authorized sender.
- If using Gmail SMTP with an app password, Google requires 2-Step Verification. Google recommends Sign in with Google when supported; Workspace admins may prefer OAuth or an approved SMTP relay.
- Store SMTP credentials only in environment secrets, never source control. After deployment configuration changes, clear/rebuild Laravel config cache and restart long-running workers.

## Verification
- Feature tests must cover known and unknown email privacy, reset-link route generation, successful one-time reset, invalid/expired token rejection, and transport failure handling.
- Automated tests fake notifications and do not prove delivery to a real inbox. Verify real delivery only after valid SMTP credentials and the public `APP_URL` are configured.

