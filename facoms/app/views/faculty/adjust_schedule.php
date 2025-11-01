<?php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('faculty');

require_once __DIR__ . '/../../models/UserModel.php';
$um = new UserModel();
$faculty = $um->getById(current_user_id());
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Adjust Schedule (Leave Request)</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;background:#f6f8fb;padding:20px}
        .card{background:#fff;padding:16px;border-radius:8px;max-width:800px;margin:0 auto;box-shadow:0 1px 6px rgba(0,0,0,0.06)}
        label{display:block;margin-top:8px}
        input, select, textarea {width:100%;padding:8px;margin-top:4px;border-radius:4px;border:1px solid #ccc}
        .actions{margin-top:12px}
        .btn{padding:8px 12px;border-radius:4px;border:none;color:#fff;background:#007BFF;cursor:pointer}
        .btn-secondary{background:#6c757d}
    </style>
</head>
<body>
<div class="card">
    <h2>Adjust Schedule — Leave Request</h2>
    <p>Faculty: <?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?></p>

    <form method="POST" action="/facoms/app/controllers/FacultyController.php?action=submit_leave">
        <label>Type of Leave</label>
        <select name="leave_type" required>
            <option value="">-- Select leave type --</option>
            <option value="Vacation">Vacation</option>
            <option value="Sick Leave">Sick Leave</option>
            <option value="Maternity">Maternity</option>
            <option value="Professional Development">Professional Development</option>
            <option value="Other">Other</option>
        </select>

        <label>Reason</label>
        <textarea name="reason" rows="4" required></textarea>

        <label>Start Date</label>
        <input type="date" name="start_date" required>

        <label>End Date</label>
        <input type="date" name="end_date" required>

        <div class="actions">
            <button type="submit" class="btn">Submit</button>
            <a href="/facoms/app/views/faculty/dashboard.php" class="btn btn-secondary" style="text-decoration:none;padding:8px 12px;display:inline-block">Back</a>
        </div>
    </form>
</div>
</body>
</html>
