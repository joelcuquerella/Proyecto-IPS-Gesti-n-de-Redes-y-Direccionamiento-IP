# Proyecto IPS — Network & IP Address Management

[Español](#español) · [Roadmap](ROADMAP.md) · [MIT License](LICENSE)

Proyecto IPS is a lightweight, self-hosted web application for network inventory and IP address management. Originally created during a vocational placement in Network and Systems Administration (ASIR) in April 2025, it targets educational labs and small IT environments.

## Development MVP

- Create, edit, search and delete networks, VLANs and devices.
- Normalize IPv4 and IPv6 CIDR blocks and calculate their first and last addresses.
- Validate VLAN IDs and IP membership; prevent duplicate addresses and overlapping networks.
- Persistent inventory backed by MySQL and PDO prepared statements.
- Responsive dashboard and read-only JSON endpoints.
- Docker Compose local environment, PHP unit tests and MySQL integration tests.

**Development use only.** The app has no user authentication or authorization, and it has not undergone a security audit. It is designed to bind to localhost via Docker; do not expose it to the Internet or store sensitive operational data. No production deployment or third-party adoption is claimed.

## Run locally with Docker

```bash
git clone https://github.com/joelcuquerella/Proyecto-IPS-Gesti-n-de-Redes-y-Direccionamiento-IP.git
cd Proyecto-IPS-Gesti-n-de-Redes-y-Direccionamiento-IP
docker compose up -d --build
```

Open [http://127.0.0.1:8080](http://127.0.0.1:8080). Create a VLAN (optional), a network and then a device. The initial database schema is loaded automatically for a new Docker volume. Use `docker compose down` to stop without deleting inventory. The development passwords are not for production; configure `DB_PASS` and `DB_ROOT_PASS` before first initialization if desired.

### Run tests

```bash
docker compose exec -T app php /var/www/tests/ip_test.php
docker compose exec -T app php /var/www/tests/integration.php
```

Run the integration test on a fresh disposable database: the test uses fixed synthetic inventory values and rolls back its changes. CI exercises syntax, IP validation, database operations and HTTP smoke tests.

### Read-only JSON interface

- `GET /api.php?resource=networks`
- `GET /api.php?resource=vlans`
- `GET /api.php?resource=devices`

All endpoints are intended for local development. They are unauthenticated.

### Design limits

The inventory uses one address space; overlapping networks are rejected even across VLANs. IP addresses must fall within the selected CIDR, but reserved and special-purpose addresses are not excluded automatically. Authentication, role-based permissions, import/export and production hardening remain future work.

## Español

Proyecto IPS es una aplicación web autogestionada para inventariar redes, VLAN y dispositivos. Incluye gestión persistente con MySQL, calculadora CIDR IPv4/IPv6, validación de direcciones, buscador y una interfaz JSON de solo lectura.

Para ejecutarla localmente, utiliza las instrucciones de Docker anteriores. **Es un MVP de desarrollo, no un servicio preparado para producción:** no dispone de autenticación ni auditoría de seguridad. No lo expongas a Internet.

Las mejoras pendientes se detallan en la [hoja de ruta](ROADMAP.md). Se aceptan sugerencias y contribuciones mediante GitHub Issues y pull requests. Utiliza datos de red ficticios al informar de problemas.

## Author / Autor

Joel Cuquerella Bataller · [MIT License](LICENSE)
