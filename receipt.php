<?php
require_once 'config/auth.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT ps.*, u.full_name
    FROM parking_sessions ps
    JOIN users u ON ps.attendant_id = u.id
    WHERE ps.id=? AND ps.status='completed'
");
$stmt->bind_param("i", $id);
$stmt->execute();
$receipt = $stmt->get_result()->fetch_assoc();

if (!$receipt) {
    die("Receipt not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - <?php echo $receipt['ticket_no']; ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .receipt-card {
            max-width: 500px;
            margin: 50px auto;
            background: white;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
            position: relative;
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed var(--border);
            padding-bottom: 24px;
            margin-bottom: 24px;
        }
        .receipt-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 0.95rem;
        }
        .receipt-label { color: var(--text-muted); }
        .receipt-value { font-weight: 600; }
        .total-row {
            margin-top: 24px;
            padding-top: 24px;
            border-top: 2px solid var(--text);
        }
        @media print {
            .no-print { display: none; }
            body { background: white; padding: 0; margin: 0; }
            .receipt-card { box-shadow: none; border: none; margin: 0; width: 100%; max-width: 100%; }
        }
    </style>
</head>
<body style="background: #f1f5f9;">
    <div class="receipt-card">
        <div class="receipt-header">
            <div style="width: 50px; height: 50px; background: var(--primary); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; margin: 0 auto 16px;">
                <i data-lucide="parking-circle" size="32"></i>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800;">Parking Receipt</h1>
            <p style="color: var(--text-muted); font-size: 0.85rem;">Thank you for using our services</p>
        </div>

        <div class="receipt-body">
            <div class="receipt-row">
                <span class="receipt-label">Ticket Number</span>
                <span class="receipt-value"><?php echo htmlspecialchars($receipt['ticket_no']); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Plate Number</span>
                <span class="receipt-value"><?php echo htmlspecialchars($receipt['plate_number']); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Vehicle Type</span>
                <span class="receipt-value"><?php echo htmlspecialchars($receipt['vehicle_type']); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Duration</span>
                <span class="receipt-value"><?php echo htmlspecialchars($receipt['duration_minutes']); ?> Min</span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Entry Time</span>
                <span class="receipt-value"><?php echo date('h:i A, d M', strtotime($receipt['entry_time'])); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Exit Time</span>
                <span class="receipt-value"><?php echo date('h:i A, d M', strtotime($receipt['exit_time'])); ?></span>
            </div>

            <div class="receipt-row total-row">
                <span style="font-size: 1.1rem; font-weight: 800;">Amount Paid</span>
                <span style="font-size: 1.2rem; font-weight: 800; color: var(--primary);">UGX <?php echo number_format($receipt['amount_charged']); ?></span>
            </div>

            <div style="margin-top: 24px; padding: 16px; background: #f8fafc; border-radius: 12px; font-size: 0.85rem;">
                <div class="receipt-row" style="margin-bottom: 4px;">
                    <span class="receipt-label">Payment Method</span>
                    <span class="receipt-value" style="text-transform: capitalize;"><?php echo htmlspecialchars($receipt['payment_method']); ?></span>
                </div>
                <div class="receipt-row" style="margin-bottom: 0;">
                    <span class="receipt-label">Handled By</span>
                    <span class="receipt-value"><?php echo htmlspecialchars($receipt['full_name']); ?></span>
                </div>
            </div>
        </div>

        <div class="no-print" style="margin-top: 32px; display: flex; flex-direction: column; gap: 12px;">
            <button onclick="window.print()" style="background: var(--text);"><i data-lucide="printer"></i> Print Receipt</button>
            <a href="dashboard.php" class="btn light" style="display:flex; width:100%;"><i data-lucide="arrow-left"></i> Return to Dashboard</a>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>