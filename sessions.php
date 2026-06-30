<?php
require_once 'config/auth.php';
include 'includes/header.php';

$search = trim($_GET['search'] ?? '');
$facility_cond = "";
if ($_SESSION['role'] !== 'super_admin' && isset($_SESSION['facility_id'])) {
    $facility_cond = " AND ps.facility_id = " . (int)$_SESSION['facility_id'];
}

$sql = "
    SELECT ps.*, s.slot_code, u.full_name as attendant
    FROM parking_sessions ps
    LEFT JOIN parking_slots s ON ps.slot_id = s.id
    JOIN users u ON ps.attendant_id = u.id
    WHERE ps.status='active' $facility_cond
";

if ($search !== '') {
    $sql .= " AND (ps.plate_number LIKE ? OR ps.ticket_no LIKE ? OR ps.driver_phone LIKE ?)";
    $stmt = $conn->prepare($sql . " ORDER BY ps.entry_time DESC");
    $term = "%$search%";
    $stmt->bind_param("sss", $term, $term, $term);
    $stmt->execute();
    $sessions = $stmt->get_result();
} else {
    $sessions = $conn->query($sql . " ORDER BY ps.entry_time DESC");
}
?>

<div class="hero-box">
    <div>
        <h1>Active Parking Sessions</h1>
        <p>Monitor and manage all vehicles currently in the parking lot.</p>
    </div>
    <div class="hero-actions">
        <form method="GET" style="display: flex; gap: 8px; margin: 0;">
            <input type="text" name="search" placeholder="Search Plate, Ticket, Phone..." value="<?php echo htmlspecialchars($search); ?>" style="margin-top: 0; width: 280px; padding: 10px 16px;">
            <button type="submit" class="btn light" style="margin-top: 0; padding: 10px 20px;"><i data-lucide="search"></i></button>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Live Records</h2>
        <span class="badge"><?php echo $sessions->num_rows; ?> Vehicles Parked</span>
    </div>

    <div class="table-wrap">
        <table>
            <tr>
                <th>Ticket No</th>
                <th>Plate Number</th>
                <th>Category</th>
                <th>Slot</th>
                <th>Attendant</th>
                <th>Entry Details</th>
                <th>Actions</th>
            </tr>
            <?php while($row = $sessions->fetch_assoc()): ?>
            <tr>
                <td style="font-weight: 700; color: var(--primary);"><?php echo htmlspecialchars($row['ticket_no']); ?></td>
                <td style="font-weight: 600;"><?php echo htmlspecialchars($row['plate_number']); ?></td>
                <td><?php echo htmlspecialchars($row['vehicle_type']); ?></td>
                <td><span class="badge" style="background:rgba(79,70,229,0.1); color:var(--primary);"><?php echo htmlspecialchars($row['slot_code']); ?></span></td>
                <td><?php echo htmlspecialchars($row['attendant']); ?></td>
                <td>
                    <div style="font-weight:600; font-size:0.9rem;"><i data-lucide="clock" size="14"></i> <?php echo date('h:i A', strtotime($row['entry_time'])); ?></div>
                    <div style="font-size:0.75rem; color:var(--text-muted);"><?php echo date('d M, Y', strtotime($row['entry_time'])); ?></div>
                </td>
                <td>
                    <a href="checkout.php?id=<?php echo $row['id']; ?>" class="btn" style="padding: 8px 16px; font-size: 0.85rem; background: var(--accent);">
                        <i data-lucide="log-out"></i> Checkout
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($sessions->num_rows === 0): ?>
                <tr><td colspan="7" style="text-align:center; padding: 60px; color: var(--text-muted);">No active sessions found.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>