# Integration

Select and copy source components into the private consumer root at development/build time. Preserve the installer/ and modules/ relative layout and existing PhpSeed namespaces. Install and lock only the Composer requirements in modules.json. Bundle vendor/ in the consumer ZIP. Never download code during web setup.

## Optional module selection

Include installer/fields.php with trusted bundled IDs in $available inside the host's existing CSRF-protected form. Serve its CSS/JS from public/. Use PhpSeed\Installer\Modules::environment() to validate options and persist the returned values via the host's atomic config writer. Disabled modules must not register routes, jobs or assets. Host owns session handling, rate limiting, DB, installer lock, authorization and one-time bootstrap. Authentication helpers remain in PHP Seed.

## SMTP

Configuration validates locally. Mailer::create() returns a PHPMailer instance; Laravel may map the same settings to native mail. Sending and delivery testing are application-owned.

## PWA

When enabled, serve Manifest::json() with actual local 192px and 512px PNG icons. Include the manifest link, load pwa.js as an ES module, call registerPwa() and serve sw.js from the origin root. No fetch caching. When disabled omit routes and assets, unregister only the application's own existing worker where relevant. No offline guarantee.

## Web Push

Requires PWA. Generate VAPID keys once with Transport::keys(), persist privately, preserve on updates; expose only public key. Set a valid VAPID subject. When enabled, import push-worker.js in the service worker. The browser helper requests permission only on user action. Host stores subscription via an authenticated CSRF-protected endpoint tied to current account, validates subscription and removes on logout/deactivation where appropriate. Transport::send() requires trusted VAPID configuration, stored subscription and trusted exact service hostnames; never accept the allowlist from clients. Restrict outbound network access. Host owns notification triggers, subscription storage, expiry cleanup and scheduling. Disabled push: no routes, no worker jobs.

References: [PHPMailer](https://github.com/PHPMailer/PHPMailer), [Web Push](https://github.com/web-push-libs/web-push-php), [Web app manifest](https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Manifest).

## Scope

The source pack is not a deployable application. Existing consumers do not change simply by publishing this pack.

## Existing PHP consumers

MojDoktor and RasporedVoznji currently call the shared `PhpSeed\Installer\Modules::environment()` API from their deployment code. Both also retain a local SMTP validation class and a copy of its tests. Keep the shared module as the validation source; before removing the local classes, confirm all references and application-specific requirements in a dedicated consumer PR. In particular, whether a project requires SMTP for a feature is an application policy, not a mandatory module behavior. Do not change existing releases. The current source-only extraction preserves original module code and paths.
