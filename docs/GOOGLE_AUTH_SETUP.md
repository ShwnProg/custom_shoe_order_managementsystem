# Google Sign-In setup

Paths and commands in this guide are relative to the project root unless stated otherwise.

1. In Google Cloud Console, create an **OAuth 2.0 Client ID** with application type **Web application**.
2. Add each deployed origin under **Authorized JavaScript origins**, for example `https://soleform.example.com`. For local development, add the exact origin used by the app, such as `http://localhost:8000`.
3. Configure the local `.env` file or server environment with the variables below. No `.env.example` file is supplied in this project:

   ```dotenv
   GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=your-client-secret
   GOOGLE_REDIRECT_URI=https://soleform.example.com
   ```

   `GOOGLE_REDIRECT_URI` must be the exact origin that serves the login page (scheme, hostname, and optional port, with no path). It may be left empty only when the server should use the browser's current origin.
4. Apply `database/migrations/002_google_auth.sql` once to the application database.
5. Serve production traffic over HTTPS. Google permits plain HTTP only for localhost development.

The implementation uses the Google Identity Services popup code flow. The browser sends only the short-lived authorization code to Soleform. The backend exchanges it using the client secret, validates the signed ID token and verified email, links by Google subject or email, and then creates the Soleform session.

Official references:

- https://developers.google.com/identity/oauth2/web/guides/use-code-model
- https://developers.google.com/identity/openid-connect/openid-connect
