<?php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('faculty');

require_once __DIR__ . '/../../models/ScheduleModel.php';
require_once __DIR__ . '/../../models/RoomModel.php';

$sm = new ScheduleModel();
$rm = new RoomModel();

$faculty_id = current_user_id();

// Filters
$filterDate = $_GET['date'] ?? date('Y-m-d');
$filterRoom = $_GET['room_id'] ?? 'all';
$showAvailable = isset($_GET['available']) ? true : false;

// Get all rooms
$allRooms = $rm->getAll();

// load all schedules for the selected date
$allSchedules = $sm->getAll();
$displaySchedules = [];

foreach ($allSchedules as $s) {
    $dayName = date('l', strtotime($filterDate));
    if ($s['day'] !== $dayName) continue;

    if ($filterRoom !== 'all' && intval($filterRoom) !== intval($s['room_id'])) continue;

    // check today override status
    $todayStatus = $sm->getTodayStatus($s['id']) ?? $s['status'];

    // If checkbox "show only available" is checked, filter out non-cancelled and own classes
    if ($showAvailable) {
        if (!($todayStatus === 'Cancelled' && $s['faculty_id'] != $faculty_id)) continue;
    }

    $displaySchedules[] = [
        'id' => $s['id'],
        'course_code' => $s['course_code'],
        'course_title' => $s['course_title'],
        'room' => ($s['building'] ?? '') . ' ' . ($s['room_number'] ?? ''),
        'status' => $todayStatus,
        'time_start' => $s['time_start'],
        'time_end' => $s['time_end'],
        'faculty_id' => $s['faculty_id'],
        'room_id' => $s['room_id']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<title>Find Room</title>
<meta name="viewport" content="width=device-width,initial-scale=1" />
<style>
body{font-family:Arial,Helvetica,sans-serif;background:#f6f8fb;margin:0;padding:20px}
.container{max-width:1100px;margin:0 auto}
.card{background:#fff;padding:16px;border-radius:8px;box-shadow:0 1px 6px rgba(0,0,0,0.06);margin-bottom:16px}
.table{width:100%;border-collapse:collapse}
.table th, .table td{border:1px solid #eee;padding:8px;text-align:left}
.btn{display:inline-block;padding:6px 10px;border-radius:4px;border:none;cursor:pointer;text-decoration:none;color:#fff}
.btn-occupy{background:#28a745}
.btn-secondary{background:#6c757d}
.small{color:#666}
.form-inline{margin-bottom:16px}
.form-inline select, .form-inline input[type=date]{padding:6px;margin-right:8px}
</style>
<script>
function confirmAction(url, msg) {
    if (confirm(msg)) { window.location = url; }
}
</script>
</head>
<body>
<div class="container">
    <h2>Find Room — <?php echo date('M d, Y', strtotime($filterDate)); ?></h2>

    <!-- Filter Form -->
    <form class="form-inline" method="GET" action="">
        <input type="date" name="date" value="<?php echo htmlspecialchars($filterDate); ?>" />
        <select name="room_id">
            <option value="all">All Rooms</option>
            <?php foreach ($allRooms as $r): ?>
                <option value="<?php echo $r['id']; ?>" <?php if($filterRoom==$r['id']) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($r['building'] . ' ' . $r['room_number']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>
            <input type="checkbox" name="available" <?php if($showAvailable) echo 'checked'; ?> /> Show Only Available to Reserve
        </label>
        <button type="submit" class="btn btn-secondary">Filter</button>
    </form>

    <div class="card">
        <?php if (empty($displaySchedules)): ?>
            <div class="small">No rooms for this selection.</div>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Room</th>
                        <th>Course</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($displaySchedules as $s): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($s['room']); ?></td>
                        <td><?php echo htmlspecialchars($s['course_code'] . ' — ' . $s['course_title']); ?></td>
                        <td><?php echo date('g:i A', strtotime($s['time_start'])) . ' - ' . date('g:i A', strtotime($s['time_end'])); ?></td>
                        <td><?php echo htmlspecialchars($s['status']); ?></td>
                        <td>
                            <?php
                            if ($s['status'] === 'Cancelled' && $s['faculty_id'] == $faculty_id) {
                                echo '<a href="/facoms/app/controllers/FacultyController.php?action=allow_students&schedule_id=' . $s['id'] . '" class="btn btn-occupy" onclick="confirmAction(this.href,\'Allow students to use your cancelled room?\'); return false;">Allow Students</a>';
                            } elseif ($s['status'] === 'Cancelled' && $s['faculty_id'] != $faculty_id) {
                                echo '<a href="/facoms/app/controllers/FacultyController.php?action=reserve_room&schedule_id=' . $s['id'] . '" class="btn btn-occupy" onclick="confirmAction(this.href,\'Reserve this cancelled room?\'); return false;">Reserve Room</a>';
                            } elseif ($s['status'] === 'Upcoming') {
                                echo '<span class="small">Occupied</span>';
                            } else {
                                echo '<span class="small">No action</span>';
                            }
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div style="text-align:right">
        <a href="/facoms/app/views/faculty/dashboard.php" class="btn btn-secondary">Back</a>
    </div>
</div>
</body>
</html>
