# Google Sign-In setup

Paths and commands in this guide are relative to the project root unless stated otherwise.

1. In Google Cloud Console, create an **OAuth 2.0 Client ID** with application type **Web application**.
2. Add each deployed origin under **Authorized JavaScript origins**, for example `https://soleform.example.com`. For local development, add the exact origin used by the app, such as `http://localhost:8000`.
3. Configure the local `.env` file or server environment with the variables below. No `.env.example` file is supplied in this project:

   ```dotenv
   GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=your-client-secret
   ```

   Popup sign-in always uses the actual login page origin (scheme, hostname, and port) for the token exchange. The legacy `GOOGLE_REDIRECT_URI` variable is not used by the popup flow. Add every origin you use to Google's Authorized JavaScript origins; `localhost` and `127.0.0.1`, and different ports, are separate origins.
4. Apply `database/migrations/002_google_auth.sql` once to the application database.
5. Serve production traffic over HTTPS. Google permits plain HTTP only for localhost development.

The implementation uses the Google Identity Services popup code flow. The browser sends only the short-lived authorization code to VELTRA. The backend exchanges it using the client secret, validates the signed ID token and verified email, links by Google subject or email, and then creates the VELTRA session.

## Troubleshooting

- If the account popup reports an unauthorized origin, add the exact address origin to the same Web application client in Google Cloud Console. Keep the client ID and secret from that same client.
- The PHP server needs outbound HTTPS access to `oauth2.googleapis.com` and `www.googleapis.com`. A blocked connection produces a temporary-unavailability response, with the HTTP/cURL error code in the server log. Do not disable TLS verification.
- Set `GOOGLE_CA_BUNDLE` to a readable, maintained CA bundle if PHP has no configured trust store. This installation also detects Git for Windows' CA bundle.
- A configuration-update response indicates Google rejected the client configuration. Check the server log's Google error code. Authorization codes are single-use: open the popup again after correcting configuration.
- Popup cancellation and blocked popups return the button to its ready state. Browser or network interruptions allow retry without leaving the loading overlay active.

Run the focused regression checks with `node --test tests/google-auth.test.cjs`.

Official references:

- https://developers.google.com/identity/oauth2/web/guides/use-code-model
- https://developers.google.com/identity/openid-connect/openid-connect
