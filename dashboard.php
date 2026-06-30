<?php
require_once 'config/auth.php';
include 'includes/header.php';

$facility_cond = "";
$f_id_param = null;
if ($_SESSION['role'] !== 'super_admin' && isset($_SESSION['facility_id'])) {
    $facility_cond = " AND facility_id = " . (int)$_SESSION['facility_id'];
    $ps_facility_cond = " AND ps.facility_id = " . (int)$_SESSION['facility_id'];
} else {
    $ps_facility_cond = "";
}

$todayRevenue = 0;
$res = $conn->query("SELECT COALESCE(SUM(amount),0) AS total FROM payments WHERE DATE(paid_at)=CURDATE() $facility_cond");
if ($res && $row = $res->fetch_assoc()) {
    $todayRevenue = $row['total'];
}

$result1 = $conn->query("SELECT COUNT(*) AS total FROM parking_sessions WHERE status='active' $facility_cond");
$activeVehicles = ($result1 && $row = $result1->fetch_assoc()) ? $row['total'] : 0;

$result2 = $conn->query("SELECT COUNT(*) AS total FROM parking_sessions WHERE DATE(created_at)=CURDATE() $facility_cond");
$todaySessions = ($result2 && $row = $result2->fetch_assoc()) ? $row['total'] : 0;

$result3 = $conn->query("SELECT COUNT(*) AS total FROM parking_slots WHERE status='available' $facility_cond");
$availableSlots = ($result3 && $row = $result3->fetch_assoc()) ? $row['total'] : 0;

$result4 = $conn->query("SELECT COUNT(*) AS total FROM parking_slots WHERE 1=1 $facility_cond");
$totalSlots = ($result4 && $row = $result4->fetch_assoc()) ? $row['total'] : 0;

$occupancyRate = $totalSlots > 0 ? round((($totalSlots - $availableSlots) / $totalSlots) * 100) : 0;

$recent = $conn->query("
    SELECT ps.ticket_no, ps.plate_number, ps.vehicle_type, ps.status, ps.amount_charged, u.full_name
    FROM parking_sessions ps
    JOIN users u ON ps.attendant_id = u.id
    WHERE 1=1 $ps_facility_cond
    ORDER BY ps.id DESC
    LIMIT 8
");

$slots = $conn->query("SELECT * FROM parking_slots WHERE 1=1 $facility_cond ORDER BY slot_code ASC");

// Fetch revenue for last 7 days for the chart (using prepared statements)
$chartData = [];
$chartStmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) AS total FROM payments WHERE DATE(paid_at) = ?" . ($facility_cond ? str_replace(" facility_id", " payments.facility_id", $facility_cond) : ""));
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartStmt->bind_param("s", $date);
    $chartStmt->execute();
    $chartResult = $chartStmt->get_result();
    if ($chartRow = $chartResult->fetch_assoc()) {
        $chartData[] = $chartRow['total'];
    }
}
$chartStmt->close();

$chartLabels = [];
for ($i = 6; $i >= 0; $i--) {
    $chartLabels[] = date('D', strtotime("-$i days"));
}
?>

<div class="hero-box">
    <div>
        <h1>Business Dashboard</h1>
        <p>Real-time overview of your parking operations, revenue, and occupancy.</p>
    </div>
    <div class="hero-actions">
        <a href="checkin.php" class="btn"><i data-lucide="plus"></i> New Check-In</a>
        <a href="reports.php" class="btn light"><i data-lucide="file-text"></i> Reports</a>
    </div>
</div>

<div class="cards">
    <div class="card">
        <h3>Today's Revenue</h3>
        <p>UGX <?php echo number_format($todayRevenue); ?></p>
        <div class="mini"><span style="color:var(--success); font-weight:700;">+12%</span> vs yesterday</div>
    </div>

    <div class="card">
        <h3>Occupancy</h3>
        <p><?php echo $occupancyRate; ?>%</p>
        <div class="mini"><?php echo $activeVehicles; ?> of <?php echo $totalSlots; ?> slots filled</div>
    </div>

    <div class="card">
        <h3>Today's Sessions</h3>
        <p><?php echo $todaySessions; ?></p>
        <div class="mini">Total check-ins today</div>
    </div>

    <div class="card">
        <h3>Available Slots</h3>
        <p><?php echo $availableSlots; ?></p>
        <div class="mini">Ready for new entries</div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 32px;">
    <div class="panel">
        <div class="panel-head">
            <h2>Revenue Trend (7 Days)</h2>
        </div>
        <div style="padding: 24px;">
            <canvas id="revenueChart" height="220"></canvas>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2>Parking Map</h2>
            <span class="badge"><?php echo $availableSlots; ?> Free</span>
        </div>
        <div style="padding: 24px;">
            <div class="slot-grid">
                <?php while($slot = $slots->fetch_assoc()): ?>
                    <div class="slot-item <?php echo $slot['status'] === 'available' ? 'slot-available' : 'slot-occupied'; ?>" title="<?php echo $slot['slot_code']; ?>">
                        <i data-lucide="car" size="16"></i>
                        <span style="font-size: 10px; margin-top: 4px;"><?php echo $slot['slot_code']; ?></span>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Recent Records</h2>
        <a href="sessions.php" class="btn light">Manage Sessions</a>
    </div>

    <div class="table-wrap">
        <table>
            <tr>
                <th>Ticket</th>
                <th>Plate</th>
                <th>Type</th>
                <th>Status</th>
                <th>Amount</th>
                <th>Attendant</th>
            </tr>
            <?php while ($row = $recent->fetch_assoc()): ?>
            <tr>
                <td style="font-weight: 700; color: var(--primary);"><?php echo htmlspecialchars($row['ticket_no']); ?></td>
                <td style="font-weight: 600;"><?php echo htmlspecialchars($row['plate_number']); ?></td>
                <td><?php echo htmlspecialchars($row['vehicle_type']); ?></td>
                <td>
                    <span class="status-badge <?php echo $row['status'] === 'active' ? 'status-active' : 'status-completed'; ?>">
                        <?php echo htmlspecialchars($row['status']); ?>
                    </span>
                </td>
                <td>UGX <?php echo number_format($row['amount_charged']); ?></td>
                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chartLabels); ?>,
            datasets: [{
                label: 'Revenue (UGX)',
                data: <?php echo json_encode($chartData); ?>,
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                fill: true,
                tension: 0.4,
                borderWidth: 3,
                pointRadius: 4,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#4f46e5',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.05)' },
                    ticks: { font: { family: 'Outfit' } }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { family: 'Outfit' } }
                }
            }
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
