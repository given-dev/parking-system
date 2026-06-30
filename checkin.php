<?php
require_once 'config/auth.php';
include 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plate = strtoupper(trim($_POST['plate_number']));
    $vehicle_type = $_POST['vehicle_type'];
    $driver_name = trim($_POST['driver_name']);
    $driver_phone = trim($_POST['driver_phone']);
    $slot_id = (int)$_POST['slot_id'];
    $attendant_id = $_SESSION['user_id'];
    $ticket_no = "PK-" . date("YmdHis") . rand(10,99);
    $entry_time = date("Y-m-d H:i:s");

    $check = $conn->prepare("SELECT id FROM parking_sessions WHERE plate_number = ? AND status='active' AND facility_id=?");
    $check->bind_param("si", $plate, $_SESSION['facility_id']);
    $check->execute();
    $active = $check->get_result();

    if ($active->num_rows > 0) {
        $error = "This vehicle already has an active parking session.";
    } else {
        $stmt = $conn->prepare("INSERT INTO parking_sessions 
            (ticket_no, plate_number, vehicle_type, driver_name, driver_phone, slot_id, attendant_id, entry_time, facility_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssiisi", $ticket_no, $plate, $vehicle_type, $driver_name, $driver_phone, $slot_id, $attendant_id, $entry_time, $_SESSION['facility_id']);

        if ($stmt->execute()) {
            $updateSlot = $conn->prepare("UPDATE parking_slots SET status='occupied' WHERE id=? AND facility_id=?");
            $updateSlot->bind_param("ii", $slot_id, $_SESSION['facility_id']);
            $updateSlot->execute();

            logAction($conn, $_SESSION['user_id'], "Checked in vehicle $plate with ticket $ticket_no");
            $success = "Vehicle checked in successfully. Ticket No: $ticket_no";
        } else {
            $error = "Failed to check in vehicle.";
        }
    }
}

$f_id = $_SESSION['facility_id'];
$slots = $conn->query("SELECT * FROM parking_slots WHERE status='available' AND facility_id=$f_id ORDER BY slot_code ASC");
$rates = $conn->query("SELECT * FROM parking_rates WHERE facility_id=$f_id ORDER BY vehicle_type ASC");
?>

<div class="hero-box">
    <div>
        <h1>Vehicle Check-In</h1>
        <p>Record a new entry and assign a parking slot.</p>
    </div>
    <div class="hero-actions">
        <a href="dashboard.php" class="btn light">Back to Dashboard</a>
    </div>
</div>

<?php if (isset($success)): ?>
    <div class="alert success" style="margin-bottom: 24px;"><i data-lucide="check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert error" style="margin-bottom: 24px;"><i data-lucide="alert-circle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<div style="max-width: 800px; margin: 0 auto;">
    <form method="POST" class="form-box">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
            <div>
                <label>Plate Number</label>
                <input type="text" name="plate_number" placeholder="e.g. UAX 123A" required>
            </div>
            <div>
                <label>Vehicle Category</label>
                <select name="vehicle_type" required>
                    <option value="">Select Category</option>
                    <?php while($r = $rates->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($r['vehicle_type']); ?>">
                            <?php echo htmlspecialchars($r['vehicle_type']); ?> (UGX <?php echo number_format($r['hourly_rate']); ?>/hr)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
            <div>
                <label>Driver Name (Optional)</label>
                <input type="text" name="driver_name" placeholder="Name">
            </div>
            <div>
                <label>Driver Phone (Optional)</label>
                <input type="text" name="driver_phone" placeholder="Contact">
            </div>
        </div>

        <label>Assign Parking Slot</label>
        <select name="slot_id" required>
            <option value="">Select Parking Slot</option>
            <?php while($slot = $slots->fetch_assoc()): ?>
                <option value="<?php echo $slot['id']; ?>">
                    <?php echo htmlspecialchars($slot['slot_code']); ?>
                </option>
            <?php endwhile; ?>
        </select>

        <button type="submit" style="margin-top: 32px;"><i data-lucide="check-square"></i> Confirm & Generate Ticket</button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
