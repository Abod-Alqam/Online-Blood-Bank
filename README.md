# Online Blood Bank

An academic PHP application for coordinating fictional donor appointments, hospital requests, inventory and notifications. The four dashboards serve administrators, donors, staff and hospitals. This portfolio version uses synthetic records only. It is not intended for real patient data or clinical decisions.

## Backend design

- A PHP gateway routes requests to user, blood, request and notification services.
- Four logical schemas share one MariaDB instance. Some older pages still query it directly.
- Request updates use transactions and row locks. A worker reads pending status events from a transactional outbox and writes notifications.
- Docker Compose runs eight containers. Only the local web port is published.

## Run locally on Windows

Start Docker Desktop in Linux container mode. Open PowerShell inside the extracted project folder and run:

```powershell
.\start.ps1
```

The script creates local credentials in .env on first use, starts the separate bloodportfolio Compose project and checks the login page and five health endpoints. Keep .env private and retain it for the existing database volume. Use a clean source copy for public uploads.

Open [the local login page](http://127.0.0.1:8086/online_blood_bank/frontend/login.php). The following accounts share the local-only demo password `PortfolioDemo!42`.

| Role | Email |
|---|---|
| Administrator | admin@example.com |
| Donor | donor@example.com |
| Staff | staff@example.com |
| Hospital | hospital@example.com |

To stop this copy while keeping the data, run `docker compose -p bloodportfolio stop`. To rerun checks from the project root, use `.\tests\smoke.ps1`.

See [architecture](docs/architecture.md) and [manual checks](docs/verification.md). Passing health checks alone does not verify complete workflows. Keep this demo on localhost. It uses a shared database account and public demo logins.
