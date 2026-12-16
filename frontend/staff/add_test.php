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

    $testName = trim($_POST['test_name'] ?? '');
    $result = $_POST['test_result'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request.';

    } elseif (
        $testName === '' ||
        mb_strlen($testName) > 100
    ) {

        $error = 'Invalid test name.';

    } elseif (!in_array(
        $result,
        ['pending', 'passed', 'failed', 'inconclusive'],
        true
    )) {

        $error = 'Invalid test result.';

    } else {

        try {

            $bloodConn->beginTransaction();

            $stmt = $bloodConn->prepare(
                "SELECT unit_id
                 FROM blood_units
                 WHERE unit_id = ?
                 AND bank_id = ?
                 AND status = 'quarantine'
                 AND expiry_date >= CURRENT_DATE
                 FOR UPDATE"
            );

            $stmt->execute([$unitId, $bankId]);

            if (!$stmt->fetch()) {

                throw new RuntimeException(
                    'Unit is not eligible for this operation.'
                );
            }

            $stmt = $bloodConn->prepare(
                "INSERT INTO blood_tests
                (
                    unit_id,
                    test_name,
                    test_result,
                    test_date,
                    tested_by,
                    notes
                )
                VALUES (?, ?, ?, NOW(), ?, ?)"
            );

            $stmt->execute([
                $unitId,
                $testName,
                $result,
                $staffId,
                $notes
            ]);

            $bloodConn->commit();

            header('Location: add_test.php?id=' . $unitId);
            exit;

        } catch (Throwable $ex) {

            if ($bloodConn->inTransaction()) {
                $bloodConn->rollBack();
            }

            error_log($ex->getMessage());

            $error = 'Unable to save test result.';
        }
    }
}

$stmt = $bloodConn->prepare(
    "SELECT *
     FROM blood_tests
     WHERE unit_id = ?
     ORDER BY test_id DESC"
);

$stmt->execute([$unitId]);

$tests = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Blood Test Results</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">

            <h2>Blood Test Results</h2>

            <a href="blood_tests.php"
               class="btn btn-gray">

                Back

            </a>

        </header>

        <section class="panel">

            <h2>
                Unit: <?= e($unit['unit_code']) ?>
            </h2>

            <p>
                Status: <?= e($unit['status']) ?>
            </p>

            <?php if ($error !== ''): ?>

                <div class="error-message">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <?php if ($unit['status'] === 'quarantine'): ?>

                <form method="POST" class="data-form">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e(csrfToken()) ?>">

                    <div class="form-grid">

                        <div>

                            <label>Test Name</label>

                            <input type="text"
                                   name="test_name"
                                   maxlength="100"
                                   required>

                        </div>

                        <div>

                            <label>Test Result</label>

                            <select name="test_result"
                                    required>

                                <option value="pending">
                                    Pending
                                </option>

                                <option value="passed">
                                    Passed
                                </option>

                                <option value="failed">
                                    Failed
                                </option>

                                <option value="inconclusive">
                                    Inconclusive
                                </option>

                            </select>

                        </div>

                    </div>

                    <label>Notes</label>

                    <textarea name="notes"
                              rows="4"></textarea>

                    <br><br>

                    <button class="btn">
                        Save Test Result
                    </button>

                </form>

            <?php endif; ?>

        </section>

        <section class="panel">

            <h2>Test History</h2>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Test Name</th>
                            <th>Result</th>
                            <th>Date</th>
                            <th>Notes</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($tests as $test): ?>

                        <tr>

                            <td>
                                <?= e($test['test_name']) ?>
                            </td>

                            <td>

                                <span class="status <?= e($test['test_result']) ?>">

                                    <?= e($test['test_result']) ?>

                                </span>

                            </td>

                            <td>
                                <?= e($test['test_date']) ?>
                            </td>

                            <td>
                                <?= e($test['notes']) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($tests)): ?>

                        <tr>
                            <td colspan="4">
                                No tests recorded.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>
        <?php if ($unit['status'] === 'quarantine'): ?>

    <section class="panel">

        <h2>Unit Approval</h2>

        <a class="btn btn-green"
           href="approve_unit.php?id=<?= e($unitId) ?>">

            Review Demo Approval

        </a>

    </section>

<?php endif; ?>

    </main>

</div>

</body>
</html>
