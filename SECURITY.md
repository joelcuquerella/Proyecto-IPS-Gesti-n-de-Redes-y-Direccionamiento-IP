# Security / Seguridad

## Deployment scope
This application is under active development. Docker publishes only on 127.0.0.1 by default; MySQL is not published. Do not expose the real application to the public Internet. The static demo uses fictional values only and has no access to the backend.

## Controls implemented
- No default web accounts; administrators provision accounts from the local CLI.
- PHP password hashing, generic login errors, temporary account lockout after five failures, session ID rotation, inactivity and absolute session expiry.
- Server-side administrator/viewer access rules and CSRF verification on mutations.
- Parameterized PDO queries and HTML output escaping.
- Security headers, same-site HTTP-only session cookies; Secure cookies on direct HTTPS.
- Restricted CSV length/row counts, transactional processing and spreadsheet formula mitigation.
- MySQL constraints and input validation.

## Outstanding review
This is a basic engineering review, not a penetration test or certification. A production deployment needs independently verified TLS/proxy configuration, centralized rate limits, secure secret management, dependency monitoring, audit logging, backups, tenant rules and concurrency review. Account lockout can be abused to temporarily deny login. Existing database credentials must be rotated appropriately before non-local use.

Report suspected vulnerabilities privately through GitHub's private vulnerability reporting if enabled; do not disclose secrets or operational IP inventories in public issues. If private reporting is unavailable, contact the maintainer through an established private channel.
