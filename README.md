# Proyecto IPS — Network & IP Address Management

[Live demo](https://joelcuquerella.github.io/Proyecto-IPS-Gesti-n-de-Redes-y-Direccionamiento-IP/) · [Español](#español) · [Roadmap](ROADMAP.md) · [MIT License](LICENSE)

Proyecto IPS is a lightweight, self-hosted web application for network inventory and IP address management. Originally created during a vocational placement in Network and Systems Administration (ASIR) in April 2025, it targets educational labs and small IT environments.

## Development MVP

- Create, edit, search and delete networks, VLANs and devices.
- Normalize IPv4 and IPv6 CIDR blocks and calculate their first and last addresses.
- Validate VLAN IDs and IP membership; prevent duplicate addresses and overlapping networks.
- Persistent inventory backed by MySQL and PDO prepared statements.
- Redesigned responsive interface with dark/light themes, keyboard focus styling, and unified dashboard, map and inventory layouts.
- Responsive dashboard with live inventory statistics, subnet occupancy ranking, protocol distribution, VLAN device distribution, and protocol-conflict counts.
- Visual subnet occupancy map, interactive logical network topology and read-only JSON endpoints.
- Administrator and read-only viewer accounts, with password hashing and session expiry.
- CSV import and export (with input validation and spreadsheet formula mitigation).
- Docker Compose local environment, PHP, MySQL and HTTP integration tests.

**Development use only.** The app includes basic authentication and roles, but has not undergone an independent security audit. It binds to localhost via Docker; do not expose it to the Internet or store sensitive operational data. No production deployment or third-party adoption is claimed.

## Run locally with Docker

```bash
git clone https://github.com/joelcuquerella/Proyecto-IPS-Gesti-n-de-Redes-y-Direccionamiento-IP.git
cd Proyecto-IPS-Gesti-n-de-Redes-y-Direccionamiento-IP
docker compose up -d --build
```

Initialize or upgrade the database and create an administrator (choose a unique password of at least 12 bytes):
 
```bash
docker compose exec app php /var/www/bin/setup.php
docker compose exec app php /var/www/bin/user.php create admin admin
# Optional read-only account
docker compose exec app php /var/www/bin/user.php create viewer viewer
```

Open [http://127.0.0.1:8080](http://127.0.0.1:8080) and sign in. There are no default application accounts. Create a VLAN (optional), a network and then a device. The initial database schema is loaded automatically for a new Docker volume. Use `docker compose down` to stop without deleting inventory. The development passwords are not for production; configure `DB_PASS` and `DB_ROOT_PASS` before first initialization if desired.

### Run tests

```bash
docker compose exec -T app php /var/www/tests/ip_test.php
docker compose exec -T app php /var/www/tests/integration.php
```

Run the integration test on a fresh disposable database: the test uses fixed synthetic inventory values and rolls back its changes. CI exercises syntax, IP validation, database operations and HTTP smoke tests.

### Inventory dashboard

The default dashboard calculates its KPIs, protocol distribution, per-VLAN device counts, empty network counts, protocol conflicts and top eight subnet occupancy percentages from the authenticated inventory. CIDR totals are exact, including IPv6; occupancy is registered addresses divided by all addresses in each subnet, not a scan of connected devices. Each subnet links directly to the visual map.

### Subnet occupancy map

Open **Mapa de subredes** or select a CIDR from the inventory. The map shows registered assignments, unregistered addresses, IPv4 network/broadcast reservations and conflicts where a registered device uses one of those reservations. It supports IPv4 and IPv6, uses 64-address windows, and accepts a jump to any address in the selected subnet. Totals remain exact even for a full IPv6 address space. Administrators can select available cells to prefill a device record; viewers can inspect the map without editing.

The map reflects inventory records only, not whether an address is actually unused on the network. IPv4 /31 and /32 blocks do not reserve network/broadcast cells; IPv6 special-use and manual reservations are not yet modeled.

### Logical network topology

Open **Topología** to visualize the recorded VLAN → subnet → device relationships, including networks without a VLAN and VLANs without networks. Filter by VLAN, IP family, name, CIDR or IP, select a node to inspect its relationships, and open the subnet occupancy map directly from a subnet or device. Large inventories are split into pages of ten subnet branches (or empty VLANs), with devices disclosed eight at a time. Both administrators and viewers can explore the same read-only topology.

This is a logical inventory diagram, not a physical network map, traffic monitor, device discovery tool or connectivity test. No network scans are performed. The public demo uses fictional inventory only.

### Read-only JSON interface

- `GET /api.php?resource=networks`
- `GET /api.php?resource=vlans`
- `GET /api.php?resource=devices`

All endpoints are intended for local development. They require an authenticated session. Viewers can read and export; only administrators can create, edit, delete or import.

### Design limits

The inventory uses one address space; overlapping networks are rejected even across VLANs. IP addresses must fall within the selected CIDR, but reserved and special-purpose addresses are not excluded automatically. Production hardening, multi-tenant access control and independent security review remain future work. See [SECURITY.md](SECURITY.md).

## Español

Proyecto IPS es una aplicación web autogestionada para inventariar redes, VLAN y dispositivos. Incluye gestión persistente con MySQL, calculadora CIDR IPv4/IPv6, validación de direcciones, buscador y una interfaz JSON de solo lectura.

Para ejecutarla localmente, utiliza las instrucciones de Docker anteriores. **Es un MVP de desarrollo, no un servicio preparado para producción:** incluye autenticación y roles básicos, pero no una auditoría de seguridad independiente. No lo expongas a Internet.

### CSV

Use UTF-8 comma-separated CSV files, import VLANs first, networks second, and devices last. Exact headers:

| Resource | Headers |
| --- | --- |
| VLAN | `name,tag` |
| Networks | `name,cidr,vlan_tag` |
| Devices | `name,ip,network_cidr,notes` |

Import creates records only and is atomic (a failure rolls back the entire import); it accepts up to 1 MB / 1,000 records. Export prefixes potentially dangerous spreadsheet formulas with an apostrophe to keep them literal. Re-import preserves that literal apostrophe. Exports include all records, not just search results.

### Static demonstration

The [docs directory](docs/) contains an interactive, static sample with fictional data, separate from the real inventory. It is [live on GitHub Pages](https://joelcuquerella.github.io/Proyecto-IPS-Gesti-n-de-Redes-y-Direccionamiento-IP/). The demo's navigation and search were verified after deployment. No backend, account or real data is included.

Las mejoras pendientes se detallan en la [hoja de ruta](ROADMAP.md). Se aceptan sugerencias y contribuciones mediante GitHub Issues y pull requests. Utiliza datos de red ficticios al informar de problemas.

## Author / Autor

Joel Cuquerella Bataller · [MIT License](LICENSE)
