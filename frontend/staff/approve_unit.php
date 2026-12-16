<?php

require_once __DIR__ . '/../../config/staff.php';

$unitId = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT
);

$stmt = $bloodConn->prepare(
    "SELECT *
     FROM blood_units
     WHERE unit_id = ?
     AND bank_id = ?"
);

$stmt->execute([$unitId, $bankId]);

$unit = $stmt->fetch();

if (!$unit) {
    http_response_code(404);
    exit('Blood unit not found.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid request.');
    }

    try {

        $bloodConn->beginTransaction();

        $stmt = $bloodConn->prepare(
            "SELECT *
             FROM blood_units
             WHERE unit_id = ?
             AND bank_id = ?
             AND status = 'quarantine'
             FOR UPDATE"
        );

        $stmt->execute([$unitId, $bankId]);

        $lockedUnit = $stmt->fetch();

        if (!$lockedUnit) {
            throw new RuntimeException(
                'Unit is no longer in quarantine.'
            );
        }

        if ($action === 'approve') {

            if (empty($_POST['demo_confirmed'])) {
                throw new RuntimeException(
                    'Confirm educational demo approval.'
                );
            }

            if (
                $lockedUnit['expiry_date'] < date('Y-m-d')
            ) {
                throw new RuntimeException(
                    'Blood unit has expired.'
                );
            }

            $stmt = $bloodConn->prepare(
                "SELECT COUNT(DISTINCT test_name)
                 FROM blood_tests
                 WHERE unit_id = ?
                 AND test_name IN (
                     'Demo Test A',
                     'Demo Test B'
                 )
                 AND test_result = 'passed'"
            );

            $stmt->execute([$unitId]);

            if ((int)$stmt->fetchColumn() !== 2) {

                throw new RuntimeException(
                    'Both demo tests must be passed.'
                );
            }

            $stmt = $bloodConn->prepare(
                "SELECT COUNT(*)
                 FROM blood_tests
                 WHERE unit_id = ?
                 AND test_result <> 'passed'"
            );

            $stmt->execute([$unitId]);

            if ((int)$stmt->fetchColumn() > 0) {

                throw new RuntimeException(
                    'Unresolved test results exist.'
                );
            }

            $status = 'available';
            $transaction = 'released';
            $notes = 'Educational demo approval';

        } elseif ($action === 'discard') {

            $status = 'discarded';
            $transaction = 'discarded';
            $notes = 'Unit discarded in demo system';

        } else {

            throw new RuntimeException(
                'Invalid action.'
            );
        }

        $stmt = $bloodConn->prepare(
            "UPDATE blood_units
             SET status = ?
             WHERE unit_id = ?
             AND bank_id = ?"
        );

        $stmt->execute([
            $status,
            $unitId,
            $bankId
        ]);

        $stmt = $bloodConn->prepare(
            "INSERT INTO inventory_transactions
             (
                unit_id,
                bank_id,
                transaction_type,
                performed_by,
                notes
             )
             VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $unitId,
            $bankId,
            $transaction,
            $staffId,
            $notes
        ]);

        $bloodConn->commit();

        header('Location: blood_inventory.php');
        exit;

    } catch (Throwable $ex) {

        if ($bloodConn->inTransaction()) {
            $bloodConn->rollBack();
        }

        error_log($ex->getMessage());

        $error = $ex instanceof PDOException
            ? 'Database operation failed.'
            : $ex->getMessage();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>Unit Approval</title>
    <link rel="stylesheet"
          href="../../assets/css/admin.css">
</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">
            <h2>Blood Unit Approval</h2>
        </header>

        <section class="panel">

            <h2><?= e($unit['unit_code']) ?></h2>

            <p>Status: <?= e($unit['status']) ?></p>

            <p>Expiry: <?= e($unit['expiry_date']) ?></p>

            <?php if ($error !== ''): ?>

                <div class="error-message">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <p style="margin:20px 0">
                Educational simulation only.
                Not for clinical use.
            </p>

            <?php if ($unit['status'] === 'quarantine'): ?>

                <form method="POST">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e(csrfToken()) ?>">

                    <label>

                        <input type="checkbox"
                               name="demo_confirmed"
                               value="1">

                        Confirm simulated approval.

                    </label>

                    <br><br>

                    <button class="btn btn-green"
                            name="action"
                            value="approve">
                        Approve Demo Unit
                    </button>

                    <button class="btn"
                            name="action"
                            value="discard">
                        Discard Unit
                    </button>

                </form>

            <?php endif; ?>

            <br>

            <a href="blood_tests.php"
               class="btn btn-gray">
                Back
            </a>

        </section>

    </main>

</div>

</body>
</html>
