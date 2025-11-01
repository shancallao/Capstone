<?php
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');
require_once __DIR__ . '/../../models/ReservationModel.php';

$rm = new ReservationModel();
$reservations = $rm->getAll('Waiting'); // pending
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Room Reservations</title>
<style>
body{font-family:Arial;padding:20px;background:#f6f8fb}
.card{background:#fff;padding:16px;border-radius:8px;box-shadow:0 1px 6px rgba(0,0,0,0.05);margin-top:12px}
.table{width:100%;border-collapse:collapse}
th,td{padding:8px;border-bottom:1px solid #eee;text-align:left}
.btn{padding:6px 10px;border-radius:4px;border:none;cursor:pointer}
.btn-approve{background:#28a745;color:#fff}
.btn-decline{background:#dc3545;color:#fff}
</style>
</head>
<body>
    <div style="display:flex;justify-content:space-between;align-items:center">
        <h2>Room Reservation Requests</h2>
        <a href="/facoms/app/views/dh/dashboard.php">Back to Dashboard</a>
    </div>

    <div class="card">
        <h3>Pending Requests (<?php echo count($reservations); ?>)</h3>
        <table class="table">
            <thead><tr><th>Faculty</th><th>Room</th><th>Date</th><th>Time</th><th>Reason</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach($reservations as $r): ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['faculty_first'].' '.$r['faculty_last']); ?></td>
                    <td><?php echo htmlspecialchars($r['building'].' '.$r['room_number']); ?></td>
                    <td><?php echo htmlspecialchars($r['date']); ?></td>
                    <td><?php echo htmlspecialchars($r['time_start'].' - '.$r['time_end']); ?></td>
                    <td><?php echo htmlspecialchars($r['reason']); ?></td>
                    <td>
                        <a class="btn btn-approve" href="/facoms/app/controllers/ReservationController.php?action=approve&id=<?php echo intval($r['id']); ?>" onclick="return confirm('Approve reservation?')">Approve</a>
                        <a class="btn btn-decline" href="/facoms/app/controllers/ReservationController.php?action=decline&id=<?php echo intval($r['id']); ?>" onclick="return confirm('Decline reservation?')">Decline</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($reservations)): ?><tr><td colspan="6">No pending requests.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>