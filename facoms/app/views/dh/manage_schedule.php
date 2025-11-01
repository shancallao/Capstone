<?php
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');
require_once __DIR__ . '/../../models/ScheduleModel.php';
require_once __DIR__ . '/../../models/RoomModel.php';
require_once __DIR__ . '/../../models/FacultyModel.php';

$sm = new ScheduleModel();
$rm = new RoomModel();
$fm = new FacultyModel();

$schedules = $sm->getAll();
$rooms = $rm->getAll();
$faculties = $fm->getAll();
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Manage Schedule</title>
<style>
body{font-family:Arial;padding:20px;background:#f6f8fb}
.card{background:#fff;padding:16px;border-radius:8px;box-shadow:0 1px 6px rgba(0,0,0,0.05);margin-top:12px}
input,select{padding:8px;border:1px solid #ddd;border-radius:4px;width:100%}
.btn{padding:8px 12px;background:#0b63ff;color:#fff;border:none;border-radius:4px;cursor:pointer}
</style>
<script>
function confirmAndSubmit() {
    const form = document.getElementById('scheduleForm');
    const data = {
        academic_period: form.academic_period.value,
        course_code: form.course_code.value,
        course_title: form.course_title.value,
        room: form.room_id.options[form.room_id.selectedIndex].text,
        time_start: form.time_start.value,
        time_end: form.time_end.value,
        day: form.day.value,
        faculty: form.faculty_id.options[form.faculty_id.selectedIndex].text
    };
    const msg = `Please confirm schedule:\n\nPeriod: ${data.academic_period}\nCourse: ${data.course_code} - ${data.course_title}\nRoom: ${data.room}\nDay: ${data.day}\nTime: ${data.time_start} - ${data.time_end}\nFaculty: ${data.faculty}`;
    if (!confirm(msg)) return false;
    form.submit();
}
</script>
</head>
<body>
    <div style="display:flex;justify-content:space-between;align-items:center">
        <h2>Manage Schedule</h2>
        <a href="/facoms/app/views/dh/dashboard.php">Back to Dashboard</a>
    </div>

    <div class="card">
        <h3>Create Schedule</h3>
        <?php if ($error): ?><div style="color:#c00"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form id="scheduleForm" method="POST" action="/facoms/app/controllers/ScheduleController.php?action=add">
            <label>Academic Period</label><br>
            <input name="academic_period" placeholder="2nd Semester, 2025 - 2026" required><br><br>

            <label>Course Code</label><br>
            <input name="course_code" required><br><br>

            <label>Course Title</label><br>
            <input name="course_title" required><br><br>

            <label>Room</label><br>
            <select name="room_id" required>
                <option value="">-- select room --</option>
                <?php foreach($rooms as $r): ?>
                    <option value="<?php echo intval($r['id']); ?>"><?php echo htmlspecialchars($r['building'].' '.$r['room_number']); ?></option>
                <?php endforeach; ?>
            </select><br><br>

            <label>Time Start</label><br><input type="time" name="time_start" required><br><br>
            <label>Time End</label><br><input type="time" name="time_end" required><br><br>

            <label>Day</label><br>
            <select name="day" required>
                <option>Monday</option><option>Tuesday</option><option>Wednesday</option>
                <option>Thursday</option><option>Friday</option><option>Saturday</option>
            </select><br><br>

            <label>Program</label><br><input name="program"><br><br>
            <label>Year Level</label><br><input name="year_level"><br><br>
            <label>Section</label><br><input name="section"><br><br>

            <label>Faculty</label><br>
            <select name="faculty_id" required>
                <option value="">-- select faculty --</option>
                <?php foreach($faculties as $f): ?>
                    <option value="<?php echo intval($f['id']); ?>"><?php echo htmlspecialchars($f['first_name'].' '.$f['last_name']); ?></option>
                <?php endforeach; ?>
            </select><br><br>

            <button type="button" onclick="confirmAndSubmit()" class="btn">Submit (Confirm)</button>
        </form>
    </div>

    <div class="card">
        <h3>All Schedules</h3>
        <table style="width:100%;border-collapse:collapse">
            <thead><tr><th>Period</th><th>Course</th><th>Room</th><th>Day</th><th>Time</th><th>Faculty</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach($schedules as $s): ?>
                <tr>
                    <td><?php echo htmlspecialchars($s['academic_period']); ?></td>
                    <td><?php echo htmlspecialchars($s['course_code'].' - '.$s['course_title']); ?></td>
                    <td><?php echo htmlspecialchars($s['building'].' '.$s['room_number']); ?></td>
                    <td><?php echo htmlspecialchars($s['day']); ?></td>
                    <td><?php echo htmlspecialchars($s['time_start'].' - '.$s['time_end']); ?></td>
                    <td><?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']); ?></td>
                    <td>
                        <a href="/facoms/app/controllers/ScheduleController.php?action=delete&id=<?php echo intval($s['id']); ?>" onclick="return confirm('Delete schedule?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($schedules)): ?><tr><td colspan="7">No schedules found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>