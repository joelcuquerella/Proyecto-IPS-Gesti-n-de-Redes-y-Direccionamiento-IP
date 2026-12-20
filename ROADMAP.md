# Roadmap / Hoja de ruta

Development milestones; completed implementation tasks are distinguished from planned work. Tests must pass before treating the MVP as verified.

## Functional foundation
- [x] Define MySQL schema for networks, VLANs and devices.
- [x] Implement CRUD using PDO prepared statements and inventory search.
- [x] Add IPv4/IPv6 CIDR calculation and membership/overlap validation.
- [x] Prevent duplicate IPs and VLAN tags through database constraints.
- [x] Provide a responsive local dashboard and read-only JSON endpoints.
- [x] Add real inventory-derived subnet occupancy, protocol distribution, VLAN distribution, conflict and empty-network statistics.
- [x] Redesign application and static demo with a consistent professional design system, dark/light modes and responsive layouts.
- [x] Map IPv4/IPv6 subnet occupancy with protocol reservations, conflict visibility and bounded pagination.
- [ ] Add user-defined IP reservations and optional discovery integrations.
- [x] Add Docker Compose development environment and automated test definitions.
- [ ] Collect usability feedback and expand synthetic sample data.

## Security and reliability
- [x] Add administrator and viewer roles, authentication, session expiry and CSRF checks.
- [x] Add basic account lockout and password reset/disable CLI.
- [x] Add CSV validation, transactional import and formula-safe export.
- [ ] Independent security audit and deployment review before shared or external deployment.
- [ ] Review concurrent edits, audit logs, reserved addresses and multiple address spaces.
- [ ] Expand end-to-end testing, review access control and document backup/restore.

## Usability and adoption
- [x] Implement validated CSV import/export.
- [x] Provide interactive static sample using fictional data.
- [x] Publish static sample on GitHub Pages and verify navigation and search.
- [ ] Consider write-capable versioned API after authentication.
- [ ] Provide English interface, screen captures and practical tutorials.
- [ ] Gather feedback from students and IT technicians and prioritize real needs.

No adoption or production readiness is claimed.
