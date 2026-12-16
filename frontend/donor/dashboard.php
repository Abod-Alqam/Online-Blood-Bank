<?php

require_once __DIR__ . '/../../config/donor.php';

$stmt = $bloodConn->prepare(
    "SELECT COUNT(*) AS total,
            MAX(donation_date) AS last_donation
     FROM donations
     WHERE donor_id = ?
     AND status = 'completed'"
);

$stmt->execute([$donorId]);

$donationStats = $stmt->fetch();

$stmt = $bloodConn->prepare(
    "SELECT COUNT(*)
     FROM appointments
     WHERE donor_id = ?
     AND status IN ('pending', 'confirmed')
     AND TIMESTAMP(
         appointment_date,
         appointment_time
     ) >= NOW()"
);

$stmt->execute([$donorId]);

$totalAppointments = $stmt->fetchColumn();

$stats = [
    'Blood Type' => $donor['blood_type'],

    'Total Donations' => $donationStats['total'],

    'Upcoming Appointments' => $totalAppointments,

    'Last Donation' =>
        $donationStats['last_donation']
        ? substr($donationStats['last_donation'], 0, 10)
        : 'No donations',

    'City' => $donor['city'],

    'Availability' => $donor['is_available']
        ? 'Available'
        : 'Unavailable'
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Donor Dashboard</title>

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>

<body>

<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">

            <h2>Donor Dashboard</h2>

            <strong><?= e($donor['full_name']) ?></strong>

        </header>

        <section class="welcome-banner">

            <h1>
                Welcome, <?= e($donor['full_name']) ?>
            </h1>

            <p>
                Donate blood and help save lives.
            </p>

        </section>

        <div class="stats-grid">

            <?php foreach ($stats as $label => $value): ?>

                <div class="stat-card">

                    <h3><?= e($label) ?></h3>

                    <h1><?= e($value) ?></h1>

                </div>

            <?php endforeach; ?>

        </div>

        <section class="panel">

            <h2>Quick Actions</h2>

            <div class="quick-actions">

                <a href="book_appointment.php"
                   class="btn">

                    Book Appointment

                </a>

                <a href="appointments.php"
                   class="btn">

                    My Appointments

                </a>

                <a href="donations.php"
                   class="btn">

                    Donation History

                </a>

                <a href="profile.php"
                   class="btn btn-gray">

                    Edit Profile

                </a>

            </div>

        </section>

    </main>

</div>

</body>
</html>
