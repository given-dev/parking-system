<?php
require_once 'config/auth.php';
include 'includes/header.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM parking_sessions WHERE id=? AND status='active' AND facility_id=?");
$stmt->bind_param("ii", $id, $_SESSION['facility_id']);
$stmt->execute();
$result = $stmt->get_result();
$session = $result->fetch_assoc();

if (!$session) {
    die("Parking session not found.");
}

$entry = strtotime($session['entry_time']);
$now = time();
$minutes = max(1, ceil(($now - $entry) / 60));

            $rateStmt = $conn->prepare("SELECT hourly_rate FROM parking_rates WHERE vehicle_type=? AND facility_id=?");
            $vehicle_type_param = $session['vehicle_type'];
            $rateStmt->bind_param("si", $vehicle_type_param, $_SESSION['facility_id']);
$rateStmt->execute();
$rateRow = $rateStmt->get_result()->fetch_assoc();
$rate = $rateRow ? (float)$rateRow['hourly_rate'] : 2000;

$amount = ceil($minutes / 60) * $rate;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = trim($_POST['payment_method']);
    $transaction_ref = trim($_POST['transaction_ref']);
    $ticket_missing = isset($_POST['ticket_missing']) ? 1 : 0;
    $approval_note = trim($_POST['approval_note']);
    $approved_by = $ticket_missing ? $_SESSION['user_id'] : null;
    $exit_time = date("Y-m-d H:i:s");

    $update = $conn->prepare("
        UPDATE parking_sessions
        SET exit_time=?, duration_minutes=?, amount_charged=?, payment_status='paid',
            payment_method=?, transaction_ref=?, ticket_missing=?, approved_by=?, approval_note=?, status='completed'
        WHERE id=?
    ");

    // approved_by will be passed as null if 0
    $approved_by_param = $approved_by ?: null;

    $update->bind_param(
        "sidssiisi",
        $exit_time,
        $minutes,
        $amount,
        $payment_method,
        $transaction_ref,
        $ticket_missing,
        $approved_by_param,
        $approval_note,
        $id
    );
    $update->execute();

    $pay = $conn->prepare("
        INSERT INTO payments (parking_session_id, amount, payment_method, transaction_ref, received_by, paid_at, facility_id)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $received_by = $_SESSION['user_id'];
    $f_id = $_SESSION['facility_id'];
    $pay->bind_param("idssisi", $id, $amount, $payment_method, $transaction_ref, $received_by, $exit_time, $f_id);
    $pay->execute();

        if (!empty($session['slot_id'])) {
            $slot_id_param = $session['slot_id'];
            $slotUpdate = $conn->prepare("UPDATE parking_slots SET status='available' WHERE id=? AND facility_id=?");
            $slotUpdate->bind_param("ii", $slot_id_param, $f_id);
            $slotUpdate->execute();
        }

    logAction($conn, $_SESSION['user_id'], "Checked out vehicle {$session['plate_number']} with ticket {$session['ticket_no']}");

    header("Location: receipt.php?id=" . $id);
    exit();
}
?>

<div class="hero-box">
    <div>
        <h1>Vehicle Checkout</h1>
        <p>Calculate duration and process payment for vehicle exit.</p>
    </div>
    <div class="hero-actions">
        <a href="sessions.php" class="btn light">Back to Sessions</a>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 32px; max-width: 1000px; margin: 0 auto;">
    <div class="panel" style="padding: 32px;">
        <h2 style="margin-bottom: 24px; color: var(--primary);">Session Summary</h2>
        <div style="display: flex; flex-direction: column; gap: 16px;">
            <div style="display:flex; justify-content: space-between; border-bottom: 1px solid var(--border); padding-bottom: 8px;">
                <span style="color:var(--text-muted);">Ticket Number</span>
                <span style="font-weight: 700;"><?php echo htmlspecialchars($session['ticket_no']); ?></span>
            </div>
            <div style="display:flex; justify-content: space-between; border-bottom: 1px solid var(--border); padding-bottom: 8px;">
                <span style="color:var(--text-muted);">Plate Number</span>
                <span style="font-weight: 700;"><?php echo htmlspecialchars($session['plate_number']); ?></span>
            </div>
            <div style="display:flex; justify-content: space-between; border-bottom: 1px solid var(--border); padding-bottom: 8px;">
                <span style="color:var(--text-muted);">Vehicle Type</span>
                <span style="font-weight: 700;"><?php echo htmlspecialchars($session['vehicle_type']); ?></span>
            </div>
            <div style="display:flex; justify-content: space-between; border-bottom: 1px solid var(--border); padding-bottom: 8px;">
                <span style="color:var(--text-muted);">Entry Time</span>
                <span style="font-weight: 600;"><?php echo date('h:i A, d M Y', strtotime($session['entry_time'])); ?></span>
            </div>
            <div style="display:flex; justify-content: space-between; border-bottom: 1px solid var(--border); padding-bottom: 8px;">
                <span style="color:var(--text-muted);">Duration</span>
                <span style="font-weight: 700;"><?php echo $minutes; ?> Minutes</span>
            </div>
            <div style="display:flex; justify-content: space-between; padding-top: 16px;">
                <span style="font-size: 1.2rem; font-weight: 800;">Total Due</span>
                <span style="font-size: 1.4rem; font-weight: 800; color: var(--primary);">UGX <?php echo number_format($amount); ?></span>
            </div>
        </div>
    </div>

    <form method="POST" class="form-box">
        <h2 style="margin-bottom: 24px;">Process Payment</h2>
        
        <label>Payment Method</label>
        <select name="payment_method" required>
            <option value="cash">Cash Payment</option>
            <option value="mtn_momo">MTN Mobile Money</option>
            <option value="airtel_money">Airtel Money</option>
            <option value="card">Visa / Mastercard</option>
        </select>

        <label>Transaction Reference (Optional)</label>
        <input type="text" name="transaction_ref" placeholder="Enter Ref ID">

        <label style="display:flex; gap:12px; align-items:center; margin-top:24px; cursor: pointer;">
            <input type="checkbox" name="ticket_missing" value="1" style="width:20px; height:20px; margin-top:0;">
            <span style="font-weight: 600; color: var(--danger);">Ticket is Missing (Manual Verification)</span>
        </label>

        <label>Verification Note</label>
        <textarea name="approval_note" placeholder="Note why ticket is missing or any special info..."></textarea>

        <button type="submit" style="margin-top: 24px; background: var(--success);"><i data-lucide="check-circle"></i> Complete Payment & Exit</button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
