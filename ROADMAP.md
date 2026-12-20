# Roadmap / Hoja de ruta

Proyecto IPS is a prototype. This is a proposed development plan, not a record of delivered features or a commitment to release dates.

## 1. Functional foundation / Base funcional
- [ ] Define a MySQL schema for networks, VLANs and devices, with relationships and constraints.
- [ ] Implement create, read, update and delete operations using PDO prepared statements.
- [ ] Add search and inventory views with clear empty and error states.
- [ ] Supply synthetic sample data and database setup instructions.

## 2. IP address management / Direccionamiento IP
- [ ] Validate IPv4/IPv6 addresses, CIDR prefixes and VLAN identifiers.
- [ ] Detect conflicting or overlapping assignments and duplicate addresses.
- [ ] Associate devices and addresses with networks and VLANs.
- [ ] Explore CSV import and export with validation.

## 3. Quality and security / Calidad y seguridad
- [ ] Add unit and integration tests for validation and database operations.
- [ ] Configure continuous integration for linting and tests.
- [ ] Review output escaping, CSRF protection, credential handling and access control.
- [ ] Document safe deployment, configuration and backups.

## 4. Accessibility and adoption / Accesibilidad y adopción
- [ ] Provide a reproducible Docker-based local development setup.
- [ ] Improve responsive layouts, usability and accessible forms.
- [ ] Expand English and Spanish documentation and practical examples.
- [ ] Collect feedback from students and IT technicians; prioritize findings in GitHub Issues.

Progress will be reflected here only as work is completed and verified. Contributors are welcome to discuss scope and propose improvements.
