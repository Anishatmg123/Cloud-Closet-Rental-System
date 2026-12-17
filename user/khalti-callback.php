<?php
/**
 * Khalti Payment Gateway Callback & Server-Side Verification
 *
 * Verifies the transaction via Khalti Lookup API before confirming the booking.
 */

require_once __DIR__ . '/../includes/user_auth.php';
require_once __DIR__ . '/../config/khalti.php';

$userId = (int)$_SESSION['user_id'];
$pidx = trim($_GET['pidx'] ?? '');
$returnedOrderId = trim($_GET['purchase_order_id'] ?? '');
$statusParam = trim($_GET['status'] ?? '');

if (empty($pidx)) {
    set_flash('error', 'Missing Khalti payment reference (pidx). Your booking was not confirmed.');
    header("Location: dresses.php");
    exit();
}

// Prevent duplicate booking confirmation on page refresh
if (isset($_SESSION['completed_khalti_pidx'][$pidx])) {
    $existingRentalId = (int)$_SESSION['completed_khalti_pidx'][$pidx];
    set_flash('info', 'This payment has already been verified and your booking is confirmed.');
    header("Location: booking-details.php?id=" . $existingRentalId);
    exit();
}

if (empty($_SESSION['pending_khalti_booking'][$pidx])) {
    set_flash('error', 'Invalid or expired Khalti payment session. Please try booking again.');
    header("Location: dresses.php");
    exit();
}

$pending = $_SESSION['pending_khalti_booking'][$pidx];
$dressId = (int)$pending['dress_id'];

// Remove pending session entry immediately to prevent race-condition duplicates
unset($_SESSION['pending_khalti_booking'][$pidx]);

// Verify transaction server-side using Khalti Lookup API (never trust query params alone)
$lookup = khalti_lookup_payment($pidx);
if (!$lookup['success']) {
    set_flash('error', 'Payment verification failed: ' . $lookup['error'] . ' Your booking was not confirmed.');
    header("Location: dress-details.php?id=" . $dressId);
    exit();
}

$lookupData = $lookup['data'];
$verifiedStatus = $lookupData['status'] ?? 'Unknown';

if ($verifiedStatus !== 'Completed') {
    $msg = ($verifiedStatus === 'User canceled')
        ? 'Khalti payment was cancelled. Your booking was not confirmed.'
        : "Khalti payment was not completed (Status: {$verifiedStatus}). Your booking was not confirmed.";
    set_flash('error', $msg);
    header("Location: dress-details.php?id=" . $dressId);
    exit();
}

// Verify paid amount matches expected total amount (in paisa)
$expectedPaisa = (int)round($pending['total_amount'] * 100);
if (!isset($lookupData['total_amount']) || (int)$lookupData['total_amount'] !== $expectedPaisa) {
    set_flash('error', 'Payment amount mismatch detected. Your booking was not confirmed.');
    header("Location: dress-details.php?id=" . $dressId);
    exit();
}

// Verify purchase_order_id if returned
if (!empty($returnedOrderId) && $returnedOrderId !== $pending['purchase_order_id']) {
    set_flash('error', 'Order reference mismatch detected. Your booking was not confirmed.');
    header("Location: dress-details.php?id=" . $dressId);
    exit();
}

$txnId = $lookupData['transaction_id'] ?? $pidx;

// Check database to prevent duplicate payment processing
$dupStmt = $pdo->prepare("SELECT rental_id FROM payments WHERE transaction_id = :txn LIMIT 1");
$dupStmt->execute([':txn' => $txnId]);
$existingPayment = $dupStmt->fetch();
if ($existingPayment) {
    $_SESSION['completed_khalti_pidx'][$pidx] = (int)$existingPayment['rental_id'];
    set_flash('info', 'This Khalti payment has already been processed.');
    header("Location: booking-details.php?id=" . (int)$existingPayment['rental_id']);
    exit();
}

// Re-check dress availability before confirming booking
if (!is_dress_available($pdo, $dressId, $pending['start_date'], $pending['end_date'])) {
    set_flash('error', 'Sorry, this dress was booked by someone else while payment was being processed.');
    header("Location: dress-details.php?id=" . $dressId);
    exit();
}

try {
    $pdo->beginTransaction();

    // 1. Insert Rental Record
    $rentalStmt = $pdo->prepare("
        INSERT INTO rentals (user_id, dress_id, rental_start_date, rental_end_date, total_days, rental_amount, security_deposit, total_amount, rental_status, request_date)
        VALUES (:user_id, :dress_id, :start_date, :end_date, :days, :rental_amount, :deposit, :total_amount, 'pending', NOW())
    ");
    $rentalStmt->execute([
        ':user_id' => $userId,
        ':dress_id' => $dressId,
        ':start_date' => $pending['start_date'],
        ':end_date' => $pending['end_date'],
        ':days' => $pending['days'],
        ':rental_amount' => $pending['rental_amount'],
        ':deposit' => $pending['security_deposit'],
        ':total_amount' => $pending['total_amount']
    ]);
    $newRentalId = (int)$pdo->lastInsertId();

    // 2. Insert Verified Khalti Payment Record
    $payStmt = $pdo->prepare("
        INSERT INTO payments (rental_id, payment_method, amount, payment_status, transaction_id, payment_date)
        VALUES (:rental_id, 'khalti', :amount, 'paid', :txn, NOW())
    ");
    $payStmt->execute([
        ':rental_id' => $newRentalId,
        ':amount' => $pending['total_amount'],
        ':txn' => $txnId
    ]);

    $pdo->commit();

    $_SESSION['completed_khalti_pidx'][$pidx] = $newRentalId;

    // 3. Dispatch Notifications
    create_notification(
        $pdo,
        'user',
        $userId,
        'Booking Confirmed!',
        "Your booking request for {$pending['dress_name']} (#ORD-" . str_pad($newRentalId, 5, '0', STR_PAD_LEFT) . ") has been paid via Khalti.",
        'success',
        'user/booking-details.php?id=' . $newRentalId
    );

    if (!empty($pending['vendor_id'])) {
        create_notification(
            $pdo,
            'vendor',
            $pending['vendor_id'],
            'New Rental Request',
            "Customer {$current_user['full_name']} requested to rent {$pending['dress_name']}.",
            'info',
            'vendor/bookings.php'
        );
    }

    set_flash('success', "Khalti payment verified (Txn ID: {$txnId})! Booking confirmed — Order #ORD-" . str_pad($newRentalId, 5, '0', STR_PAD_LEFT));
    header("Location: booking-details.php?id=" . $newRentalId);
    exit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', 'Booking failed after payment verification: ' . $e->getMessage());
    header("Location: dress-details.php?id=" . $dressId);
    exit();
}
