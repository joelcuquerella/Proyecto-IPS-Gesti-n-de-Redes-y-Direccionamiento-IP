# Roadmap / Hoja de ruta

Development milestones; completed implementation tasks are distinguished from planned work. Tests must pass before treating the MVP as verified.

## Functional foundation
- [x] Define MySQL schema for networks, VLANs and devices.
- [x] Implement CRUD using PDO prepared statements and inventory search.
- [x] Add IPv4/IPv6 CIDR calculation and membership/overlap validation.
- [x] Prevent duplicate IPs and VLAN tags through database constraints.
- [x] Provide a responsive local dashboard and read-only JSON endpoints.
- [x] Add Docker Compose development environment and automated test definitions.
- [ ] Collect usability feedback and expand synthetic sample data.

## Security and reliability
- [ ] Add authentication and role-based authorization before any shared deployment.
- [ ] Review concurrent edits, audit logs, reserved addresses and multiple address spaces.
- [ ] Expand end-to-end testing, review access control and document backup/restore.

## Usability and adoption
- [ ] Implement validated CSV import/export.
- [ ] Consider write-capable versioned API after authentication.
- [ ] Provide English interface, screen captures and practical tutorials.
- [ ] Gather feedback from students and IT technicians and prioritize real needs.

No adoption or production readiness is claimed.
