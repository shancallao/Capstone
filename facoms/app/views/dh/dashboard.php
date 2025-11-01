<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'department_head') {
    header("Location: /facoms/");
    exit;
}

require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');

require_once __DIR__ . '/../../models/UserModel.php';
require_once __DIR__ . '/../../models/FacultyModel.php';

$userModel = new UserModel();
$facultyModel = new FacultyModel();

// basic analytics
$total_faculty = $userModel->countFaculty();

// quick rooms count (if rooms table present)
try {
    $db = (new Database())->getConnection();
    $r = $db->query("SELECT COUNT(*) as total FROM rooms")->fetch(PDO::FETCH_ASSOC);
    $total_rooms = (int)($r['total'] ?? 0);
} catch (Exception $e) {
    $total_rooms = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DH Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; padding:20px; background:#f7f9fc; }
        .header { display:flex; justify-content:space-between; align-items:center; }
        .card { background:#fff; padding:16px; border-radius:8px; box-shadow:0 1px 6px rgba(0,0,0,0.06); margin-top:16px; }
        nav a { margin-right:12px; color:#0b63ff; text-decoration:none; }
        .stats { display:flex; gap:12px; margin-top:12px; }
        .stat { padding:12px; border-radius:6px; background:#eef6ff; flex:1; text-align:center; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h2>Department Head Dashboard</h2>
            <div>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></div>
        </div>
        <div>
            <a href="/facoms/app/views/dh/manage_faculty.php">Manage Faculty</a>
            <a href="/facoms/app/views/dh/manage_rooms.php">Manage Rooms</a>
            <a href="/facoms/app/views/dh/manage_schedule.php">Manage Schedule</a>
            <a href="/facoms/app/views/dh/room_reservations.php">Room Reservations</a>
            <a href="/facoms/logout.php" onclick="return confirm('Logout?')">Logout</a>
        </div>
    </div>

    <div class="card">
        <h3>Profile</h3>
        <?php
        $me = $userModel->getById(current_user_id());
        ?>
        <div style="display:flex;gap:12px;align-items:center">
            <div style="width:80px;height:80px;border-radius:8px;background:#ddd;overflow:hidden;">
                <?php if (!empty($me['photo'])): ?>
                    <img src="/facoms/app/public/assets/uploads/<?php echo htmlspecialchars($me['photo']); ?>" style="width:100%;height:100%;object-fit:cover" />
                <?php else: ?>
                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#666">No Photo</div>
                <?php endif; ?>
            </div>
            <div>
                <strong><?php echo htmlspecialchars($me['first_name'] . ' ' . $me['last_name']); ?></strong><br>
                <small><?php echo htmlspecialchars($me['email']); ?></small><br>
                <small style="background:#ffefc2;padding:4px 8px;border-radius:6px;">Department Head</small>
            </div>
        </div>
    </div>

    <div class="card">
        <h3>Analytics</h3>
        <div class="stats">
            <div class="stat">
                <div style="font-size:20px;font-weight:600"><?php echo $total_faculty; ?></div>
                <div style="font-size:12px;color:#666">Total Faculty</div>
            </div>
            <div class="stat">
                <div style="font-size:20px;font-weight:600"><?php echo $total_rooms; ?></div>
                <div style="font-size:12px;color:#666">Total Rooms</div>
            </div>
            <!-- placeholder stats -->
            <div class="stat">
                <div style="font-size:20px;font-weight:600">0</div>
                <div style="font-size:12px;color:#666">Classes in Progress</div>
            </div>
            <div class="stat">
                <div style="font-size:20px;font-weight:600">0</div>
                <div style="font-size:12px;color:#666">Rooms Available</div>
            </div>
        </div>
    </div>
</body>
</html>
