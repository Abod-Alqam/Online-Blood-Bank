# Verification checklist

These checks are pending for the portfolio build. Use fictional demo accounts only.

1. Start the fresh Compose project and confirm all services and database health.
2. Login as each of the four demo accounts. Verify role restrictions and logout.
3. Donor: book a future appointment, reject duplicate booking, cancel and verify status.
4. Staff: confirm a demo appointment and record synthetic donation/inventory data using existing screens.
5. Hospital: submit a request for a matching blood type/component. Staff: approve with sufficient inventory, deliver, check inventory and hospital status.
6. Submit a request exceeding available inventory. Approval must fail without partial reservation.
7. Stop notification-worker, process a request, restart worker, verify the status notification appears once.
8. Stop blood-service, attempt donor booking, verify a controlled error; restart service.
9. Verify missing/incorrect CSRF token and API key are rejected; verify a staff user cannot process another bank's request.
10. Verify administrative reports and service health dashboard.

Record actual results and screenshots before academic submission. Do not mark unexecuted tests as passed.
