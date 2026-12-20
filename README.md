# Proyecto IPS — Network & IP Address Management

[Español](#español) · [Roadmap](ROADMAP.md) · [MIT License](LICENSE)

Proyecto IPS is an early-stage, self-hosted web application for network inventory and IP address management. It originated in a vocational placement in Network and Systems Administration (ASIR) in April 2025.

Its goal is to provide a lightweight, approachable alternative for learning how network infrastructure can be documented and managed, especially in educational labs and small IT environments.

## Project status

**Prototype — not production-ready.** The current repository provides the application structure, navigation, placeholder pages for network, VLAN and device management, and a configurable PHP PDO connection helper for MySQL.

Database schema, persistent inventory operations, validation, authentication and automated tests are not yet implemented. See the [roadmap](ROADMAP.md) for planned work. No production deployment or third-party adoption is claimed.

## Technology

- PHP with PDO / MySQL
- HTML and CSS
- Apache was the original development environment

## Preview locally

Prerequisite: PHP installed on your development machine.

```bash
git clone https://github.com/joelcuquerella/Proyecto-IPS-Gesti-n-de-Redes-y-Direccionamiento-IP.git
cd Proyecto-IPS-Gesti-n-de-Redes-y-Direccionamiento-IP
php -S 127.0.0.1:8000 -t public
```

Open [http://127.0.0.1:8000/indexip.php](http://127.0.0.1:8000/indexip.php) to explore the prototype. The PHP development server is intended for local use only.

The database helper reads `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS` from the process environment. See [config/.env.example](config/.env.example) for the variable names. An example file is not automatically loaded by PHP; configure the environment explicitly when database functionality is developed. Do not commit credentials.

## Repository layout

| Directory | Responsibility |
| --- | --- |
| `public/` | Entry point, navigation, interface pages and styles |
| `src/` | Shared header/footer and PDO connection helper |
| `config/` | Database configuration and example environment variables |

## Contributing

Feedback, bug reports and suggestions are welcome through GitHub Issues. For proposed changes, open a pull request describing the problem, the solution and how it can be verified. Use synthetic network data rather than real infrastructure details or credentials.

## Español

Proyecto IPS es un prototipo de aplicación web autogestionada para inventariar redes y gestionar direccionamiento IP, VLAN y dispositivos. Nació durante las prácticas del ciclo de Administración de Sistemas Informáticos en Red (ASIR), en abril de 2025.

Su objetivo es facilitar el aprendizaje y la documentación de infraestructuras de red en laboratorios educativos y pequeños entornos informáticos.

**Estado actual:** estructura inicial de aplicación, navegación, páginas de ejemplo y conexión PDO configurable para MySQL. Todavía no dispone de esquema de base de datos, operaciones persistentes, validaciones, autenticación ni pruebas automatizadas. No está preparado para producción.

Para probar la interfaz localmente, sigue las instrucciones de la sección *Preview locally*. Las mejoras previstas se detallan en la [hoja de ruta](ROADMAP.md). Se aceptan sugerencias y contribuciones mediante GitHub Issues y pull requests.

## Author / Autor

Joel Cuquerella Bataller

Released under the [MIT License](LICENSE).
