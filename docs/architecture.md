# Architecture / المعمارية

```mermaid
flowchart LR
 Browser --> Web[PHP Web :8086]
 Web --> Gateway[API Gateway :8000]
 Gateway --> User[User :8001]
 Gateway --> Blood[Blood :8002]
 Gateway --> Request[Request :8003]
 Gateway --> Notification[Notification :8004]
 User --> DB[(MariaDB: four schemas)]
 Blood --> DB
 Request --> DB
 Notification --> DB
 Web --> DB
 Worker[Notification outbox worker] --> DB
```

The gateway and service ports are internal. Only the web port is published on loopback. API keys protect non-health routes. The web session supplies the actor ID; the request service checks the active staff role and bank ownership. All four logical databases share one MariaDB instance and root credentials in this local demo.

## API contracts
- GET /health and /{users,blood,requests,notifications}/health: service status.
- GET /{users,blood,requests,notifications}/summary: service statistics.
- GET /users/list, /users/donors; PUT /users/status: existing user management.
- GET /blood/inventory: inventory summary.
- GET /blood/appointments?actor_id=N; POST /blood/appointments; PUT /blood/appointments/cancel: donor operations.
- PUT /requests/status: JSON actor_id, request_id, action (approve/reject/deliver), reason. Returns success and message; 403 for unauthorized actor, 409 for invalid transition or inventory failure.

## Consistency and failure recovery
Approval locks the request and inventory rows, reserves matching non-expired units, records inventory transactions and changes request status atomically. Any failure rolls back. Delivery checks reserved units before issuing. Rejection requires a reason. A status notification is written to the outbox before commit. The worker inserts the notification and marks the event delivered in a single transaction; stopping the worker leaves pending events for restart. This is transactional outbox plus ACID, not a distributed Saga across separate database servers. Other notifications retain the legacy best-effort implementation.

## Scope
Synthetic academic workflow only. Existing laboratory-related screens are demonstration recordkeeping, not clinical eligibility or safety determinations. Production use would require independent access controls, TLS, auditing, backups, and clinical validation.
