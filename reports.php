<?php
require_once 'config/auth.php';
include 'includes/header.php';

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$facility_cond = "";
$f_id_param = null;
if ($_SESSION['role'] !== 'super_admin' && isset($_SESSION['facility_id'])) {
    $facility_cond = " AND facility_id = " . (int)$_SESSION['facility_id'];
    $ps_facility_cond = " AND ps.facility_id = " . (int)$_SESSION['facility_id'];
} else {
    $ps_facility_cond = "";
}

$stmt = $conn->prepare("
    SELECT 
        COUNT(*) AS total_sessions,
        COALESCE(SUM(amount_charged),0) AS total_revenue,
        COALESCE(SUM(CASE WHEN ticket_missing = 1 THEN 1 ELSE 0 END),0) AS ticket_missing_count
    FROM parking_sessions
    WHERE status='completed' AND DATE(exit_time) BETWEEN ? AND ? $facility_cond
");
$stmt->bind_param("ss", $from, $to);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();

$detail = $conn->prepare("
    SELECT 
        ps.ticket_no, ps.plate_number, ps.vehicle_type, ps.amount_charged,
        ps.payment_method, ps.entry_time, ps.exit_time, ps.ticket_missing, u.full_name
    FROM parking_sessions ps
    JOIN users u ON ps.attendant_id = u.id
    WHERE ps.status='completed' AND DATE(ps.exit_time) BETWEEN ? AND ? $ps_facility_cond
    ORDER BY ps.exit_time DESC
");
$detail->bind_param("ss", $from, $to);
$detail->execute();
$rows = $detail->get_result();

$methodStmt = $conn->prepare("
    SELECT payment_method, COALESCE(SUM(amount),0) AS total
    FROM payments
    WHERE DATE(paid_at) BETWEEN ? AND ? $facility_cond
    GROUP BY payment_method
    ORDER BY total DESC
");
$methodStmt->bind_param("ss", $from, $to);
$methodStmt->execute();
$methods = $methodStmt->get_result();
?>

<div class="hero-box">
    <div>
        <h1>Reports & Insights</h1>
        <p>Analyze performance, revenue streams, and attendant activity.</p>
    </div>
</div>

<div class="panel" style="margin-bottom: 32px; padding: 24px;">
    <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; align-items: end;">
        <div>
            <label style="margin-top:0;">From Date</label>
            <input type="date" name="from" value="<?php echo htmlspecialchars($from); ?>">
        </div>
        <div>
            <label style="margin-top:0;">To Date</label>
            <input type="date" name="to" value="<?php echo htmlspecialchars($to); ?>">
        </div>
        <button type="submit" class="btn" style="margin-top: 0;"><i data-lucide="filter"></i> Generate Report</button>
    </form>
</div>

<div class="cards">
    <div class="card">
        <h3>Total Revenue</h3>
        <p>UGX <?php echo number_format($summary['total_revenue']); ?></p>
        <div class="mini">Collection for selected period</div>
    </div>
    <div class="card">
        <h3>Sessions</h3>
        <p><?php echo $summary['total_sessions']; ?></p>
        <div class="mini">Completed checkouts</div>
    </div>
    <div class="card">
        <h3>Ticket Exceptions</h3>
        <p><?php echo $summary['ticket_missing_count']; ?></p>
        <div class="mini">Manual verifications needed</div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 32px; margin-top: 32px;">
    <div class="panel">
        <div class="panel-head">
            <h2>Payment Channels</h2>
        </div>
        <div class="table-wrap">
            <table>
                <tr>
                    <th>Method</th>
                    <th>Total Collection</th>
                </tr>
                <?php while($method = $methods->fetch_assoc()): ?>
                <tr>
                    <td style="text-transform: capitalize; font-weight:600;"><?php echo htmlspecialchars($method['payment_method']); ?></td>
                    <td style="font-weight:700; color:var(--primary);">UGX <?php echo number_format($method['total']); ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2>Detailed Log</h2>
            <button onclick="window.print()" class="btn light" style="margin-top:0;"><i data-lucide="printer"></i> Print</button>
        </div>
        <div class="table-wrap">
            <table>
                <tr>
                    <th>Ticket</th>
                    <th>Plate</th>
                    <th>Amount</th>
                    <th>Staff</th>
                    <th>Exit Time</th>
                </tr>
                <?php while($row = $rows->fetch_assoc()): ?>
                <tr>
                    <td style="font-weight:700; color:var(--primary);"><?php echo htmlspecialchars($row['ticket_no']); ?></td>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($row['plate_number']); ?></td>
                    <td style="font-weight:600;">UGX <?php echo number_format($row['amount_charged']); ?></td>
                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td><?php echo date('d M, h:i A', strtotime($row['exit_time'])); ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>