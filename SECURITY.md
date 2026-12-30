# Security

Report suspected vulnerabilities privately to the repository owner. Do not open a public issue for a vulnerability, and do not include secrets, credentials, private application data or production configuration in reports.

The base owns the shared protection: sign-in, sessions, attempt limits, CAPTCHA, security headers, request checks, installer access and push addresses. Each app owns its roles, its access rules, its data and its hosting.

Plugins never download code at run time. A security fix is marked in the [changelog](php/CHANGELOG.md), and every app that uses the base should update to it.

For the older copy-in modules see [php/SECURITY.md](php/SECURITY.md).
