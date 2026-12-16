<?php
require_once __DIR__ .
    '/../../config/notifications.php';
require_once __DIR__ . '/../../config/hospital.php';

$banks = $usersConn->query(
    "SELECT b.bank_id, b.bank_name
     FROM blood_banks b
     JOIN users u ON b.user_id = u.user_id
     WHERE b.status = 'active'
     AND u.status = 'active'"
)->fetchAll();

$bloodTypes = $bloodConn->query(
    "SELECT * FROM blood_types"
)->fetchAll();

$bankIds = array_map(
    'intval',
    array_column($banks, 'bank_id')
);

$typeIds = array_map(
    'intval',
    array_column($bloodTypes, 'blood_type_id')
);

$components = [
    'whole_blood',
    'red_cells',
    'plasma',
    'platelets'
];

$priorities = [
    'normal',
    'urgent',
    'emergency'
];

$bankId = (int)($_GET['bank_id'] ?? 0);

$typeId = (int)($_GET['blood_type_id'] ?? 0);

$component = $_GET['component_type'] ?? 'whole_blood';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $bankId = (int)($_POST['bank_id'] ?? 0);

    $typeId = (int)($_POST['blood_type_id'] ?? 0);

    $quantity = filter_var(
        $_POST['quantity'] ?? '',
        FILTER_VALIDATE_INT
    );

    $component = $_POST['component_type'] ?? '';

    $priority = $_POST['priority'] ?? '';

    $reason = trim($_POST['reason'] ?? '');

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request.';

    } elseif (
        !in_array($bankId, $bankIds, true) ||
        !in_array($typeId, $typeIds, true) ||
        !$quantity ||
        $quantity < 1 ||
        $quantity > 1000 ||
        !in_array($component, $components, true) ||
        !in_array($priority, $priorities, true) ||
        mb_strlen($reason) > 1000
    ) {

        $error = 'Please enter valid request details.';

    } else {

        try {

            $requestConn->beginTransaction();

            $requestCode = 'REQ-' .
                strtoupper(bin2hex(random_bytes(8)));

            $stmt = $requestConn->prepare(
                "INSERT INTO blood_requests
                (
                    hospital_id,
                    bank_id,
                    requested_by,
                    request_code,
                    priority,
                    status,
                    reason
                )
                VALUES (?, ?, ?, ?, ?, 'pending', ?)"
            );

            $stmt->execute([
                $hospitalId,
                $bankId,
                $userId,
                $requestCode,
                $priority,
                $reason
            ]);

            $requestId = $requestConn->lastInsertId();

            $stmt = $requestConn->prepare(
                "INSERT INTO request_details
                (
                    request_id,
                    blood_type_id,
                    component_type,
                    quantity_requested
                )
                VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $requestId,
                $typeId,
                $component,
                $quantity
            ]);

            $requestConn->commit();
            try {

    $stmt = $usersConn->prepare(
        "SELECT user_id
         FROM blood_banks
         WHERE bank_id = ?"
    );

    $stmt->execute([$bankId]);

    $staffUserId = $stmt->fetchColumn();

    if ($staffUserId) {

        sendNotification(
            $staffUserId,
            'New Blood Request',
            'A new blood request has been submitted by '
                . $hospital['hospital_name'],
            'request_status',
            $requestId
        );
    }

} catch (Throwable $ex) {

    error_log($ex->getMessage());
}

            $_SESSION['flash'] =
                'Blood request submitted successfully.';

            header('Location: requests.php');
            exit;

        } catch (Throwable $ex) {

            if ($requestConn->inTransaction()) {
                $requestConn->rollBack();
            }

            error_log($ex->getMessage());

            $error = 'Unable to submit request.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>New Blood Request</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">
            <h2>New Blood Request</h2>
        </header>

        <section class="panel">

            <h2>Request Blood Units</h2>

            <?php if ($error !== ''): ?>

                <div class="error-message">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <form method="POST" class="data-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <div class="form-grid">

                    <div>

                        <label>Blood Bank</label>

                        <select name="bank_id" required>

                            <option value="">Select Bank</option>

                            <?php foreach ($banks as $bank): ?>

                                <option value="<?= e($bank['bank_id']) ?>"
                                    <?= $bankId == $bank['bank_id']
                                        ? 'selected' : '' ?>>

                                    <?= e($bank['bank_name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div>

                        <label>Blood Type</label>

                        <select name="blood_type_id" required>

                            <option value="">Select Type</option>

                            <?php foreach ($bloodTypes as $type): ?>

                                <option value="<?= e($type['blood_type_id']) ?>"
                                    <?= $typeId == $type['blood_type_id']
                                        ? 'selected' : '' ?>>

                                    <?= e($type['blood_group']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div>

                        <label>Component Type</label>

                        <select name="component_type" required>

                            <?php foreach ($components as $item): ?>

                                <option value="<?= e($item) ?>"
                                    <?= $component === $item
                                        ? 'selected' : '' ?>>

                                    <?= e(ucwords(
                                        str_replace('_', ' ', $item)
                                    )) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div>

                        <label>Number of Units</label>

                        <input type="number"
                               name="quantity"
                               min="1"
                               max="1000"
                               required>

                    </div>

                    <div>

                        <label>Priority</label>

                        <select name="priority" required>

                            <option value="normal">Normal</option>

                            <option value="urgent">Urgent</option>

                            <option value="emergency">Emergency</option>

                        </select>

                    </div>

                </div>

                <label>Reason for Request</label>

                <textarea name="reason"
                          rows="5"
                          maxlength="1000"
                          placeholder="Describe the request without patient identifiers"></textarea>

                <br><br>

                <button class="btn">
                    Submit Request
                </button>

                <a href="requests.php"
                   class="btn btn-gray">

                    Cancel

                </a>

            </form>

        </section>

    </main>

</div>

</body>
</html>
