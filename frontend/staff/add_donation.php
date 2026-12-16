<?php
require_once __DIR__ .
    '/../../config/notifications.php';

require_once __DIR__ . '/../../config/staff.php';

$error = '';

$donors = $usersConn->query(
    "SELECT d.donor_id, d.blood_type, u.full_name
     FROM donors d
     JOIN users u ON d.user_id = u.user_id
     WHERE u.status = 'active'
     ORDER BY u.full_name"
)->fetchAll();

$bloodTypes = $bloodConn->query(
    "SELECT * FROM blood_types
     ORDER BY blood_type_id"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $donorId = filter_var(
        $_POST['donor_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $typeId = filter_var(
        $_POST['blood_type_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $quantity = filter_var(
        $_POST['quantity_ml'] ?? '',
        FILTER_VALIDATE_FLOAT
    );

    $expiry = $_POST['expiry_date'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    $expiryDate = DateTime::createFromFormat(
        '!Y-m-d', $expiry
    );

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request.';

    } elseif (
        !$donorId ||
        !$typeId ||
        !$quantity ||
        $quantity <= 0 ||
        $quantity > 999999.99
    ) {

        $error = 'Please enter valid donation details.';

    } elseif (
        !$expiryDate ||
        $expiryDate->format('Y-m-d') !== $expiry ||
        $expiryDate < new DateTime('today')
    ) {

        $error = 'Invalid expiry date.';

    } elseif (empty($_POST['confirmed'])) {

        $error = 'Confirm that collection was completed.';

    } else {

        try {

            $stmt = $usersConn->prepare(
                "SELECT d.donor_id
                 FROM donors d
                 JOIN users u
                 ON d.user_id = u.user_id
                 WHERE d.donor_id = ?
                 AND u.status = 'active'"
            );

            $stmt->execute([$donorId]);

            if (!$stmt->fetch()) {
                throw new RuntimeException('Invalid donor.');
            }

            $stmt = $bloodConn->prepare(
                "SELECT blood_type_id FROM blood_types
                 WHERE blood_type_id = ?"
            );

            $stmt->execute([$typeId]);

            if (!$stmt->fetch()) {
                throw new RuntimeException('Invalid blood type.');
            }

            $bloodConn->beginTransaction();

            $stmt = $bloodConn->prepare(
                "INSERT INTO donations
                (
                    donor_id,
                    bank_id,
                    blood_type_id,
                    donation_date,
                    quantity_ml,
                    staff_id,
                    status,
                    notes
                )
                VALUES (
                    ?, ?, ?, NOW(), ?, ?,
                    'completed', ?
                )"
            );

            $stmt->execute([
                $donorId,
                $bankId,
                $typeId,
                $quantity,
                $staffId,
                $notes
            ]);

            $donationId = $bloodConn->lastInsertId();

            $unitCode = 'UNIT-' .
                strtoupper(bin2hex(random_bytes(8)));

            $stmt = $bloodConn->prepare(
                "INSERT INTO blood_units
                (
                    donation_id,
                    bank_id,
                    blood_type_id,
                    unit_code,
                    component_type,
                    volume_ml,
                    collection_date,
                    expiry_date,
                    status
                )
                VALUES (
                    ?, ?, ?, ?,
                    'whole_blood',
                    ?, CURRENT_DATE, ?,
                    'quarantine'
                )"
            );

            $stmt->execute([
                $donationId,
                $bankId,
                $typeId,
                $unitCode,
                $quantity,
                $expiry
            ]);

            $unitId = $bloodConn->lastInsertId();

            $stmt = $bloodConn->prepare(
                "INSERT INTO inventory_transactions
                (
                    unit_id,
                    bank_id,
                    transaction_type,
                    performed_by,
                    notes
                )
                VALUES (?, ?, 'added', ?, ?)"
            );

            $stmt->execute([
                $unitId,
                $bankId,
                $staffId,
                'New donation registered'
            ]);

            $bloodConn->commit();
            try {

    $stmt = $usersConn->prepare(
        "SELECT user_id
         FROM donors
         WHERE donor_id = ?"
    );

    $stmt->execute([$donorId]);

    $donorUserId = $stmt->fetchColumn();

    if ($donorUserId) {

        sendNotification(
            $donorUserId,
            'Donation Registered',
            'Your donation has been registered successfully.',
            'donation',
            $donationId
        );
    }

} catch (Throwable $ex) {

    error_log($ex->getMessage());
}

            header('Location: donations.php?saved=1');
            exit;

        } catch (Throwable $ex) {

            if ($bloodConn->inTransaction()) {
                $bloodConn->rollBack();
            }

            error_log($ex->getMessage());

            $error = 'Unable to register donation.';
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

    <title>Register Donation</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">
            <h2>Register Donation</h2>
        </header>

        <section class="panel">

            <h2>New Blood Donation</h2>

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

                        <label>Select Donor</label>

                        <select name="donor_id" required>

                            <option value="">
                                Select Donor
                            </option>

                            <?php foreach ($donors as $donor): ?>

                                <option value="<?= e($donor['donor_id']) ?>">

                                    <?= e($donor['full_name']) ?>
                                    -
                                    <?= e($donor['blood_type']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div>

                        <label>Verified Blood Type</label>

                        <select name="blood_type_id" required>

                            <option value="">
                                Select Blood Type
                            </option>

                            <?php foreach ($bloodTypes as $type): ?>

                                <option value="<?= e($type['blood_type_id']) ?>">
                                    <?= e($type['blood_group']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div>

                        <label>Quantity (ml)</label>

                        <input type="number"
                               name="quantity_ml"
                               min="0.01"
                               max="999999.99"
                               step="0.01"
                               required>

                    </div>

                    <div>

                        <label>Expiry Date</label>

                        <input type="date"
                               name="expiry_date"
                               min="<?= date('Y-m-d') ?>"
                               required>

                    </div>

                </div>

                <label>Notes</label>

                <textarea name="notes"
                          rows="4"></textarea>

                <br><br>

                <label style="display:flex;gap:10px">

                    <input type="checkbox"
                           name="confirmed"
                           value="1"
                           style="width:auto"
                           required>

                    Collection completed by authorized staff.

                </label>

                <br>

                <button class="btn">
                    Save Donation
                </button>

                <a href="donations.php"
                   class="btn btn-gray">
                    Cancel
                </a>

            </form>

        </section>

    </main>

</div>

</body>

</html>
