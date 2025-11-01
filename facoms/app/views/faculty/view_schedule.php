<?php
// app/views/faculty/view_schedule.php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('faculty');

require_once __DIR__ . '/../../models/ScheduleModel.php';
require_once __DIR__ . '/../../models/UserModel.php';
require_once __DIR__ . '/../../models/LeaveModel.php';

$sm = new ScheduleModel();
$um = new UserModel();
$lm = new LeaveModel();

$faculty_id = current_user_id(); // uses your helper
if (!$faculty_id) {
    header("Location: /facoms/app/views/auth/login.php");
    exit;
}

$user = $um->getById($faculty_id);

// date filter (defaults to today)
$date_filter = $_GET['date'] ?? date('Y-m-d');

// fetch schedules for this faculty and date (day-name based)
$schedules = $sm->getScheduleByFacultyAndDate($faculty_id, $date_filter);

// if faculty is on leave covering this date -> create overrides (you already handle persist elsewhere)
// we'll only read overrides/status here and display accordingly

// current date/time for status computation
$now = new DateTime("now");

// helper to format time in 12-hour AM/PM
function fmt12($timeStr) {
    if (empty($timeStr)) return '';
    return date('g:i A', strtotime($timeStr));
}

// Small helper: determine display status using override (date-specific) or schedule.status
function displayStatusFor($sm, $sched, $date_filter, $now) {
    // Check override for this schedule & date (if model has getStatusOverrideForDate)
    $override = null;
    if (method_exists($sm, 'getStatusOverrideForDate')) {
        $override = $sm->getStatusOverrideForDate($sched['id'], $date_filter);
    }

    $baseStatus = $override ?? ($sched['status'] ?? 'Upcoming');

    // Normalise lowercase for comparisons
    $s = strtolower($baseStatus);

    // Determine times with the provided date
    $start_dt = new DateTime($date_filter . ' ' . ($sched['time_start'] ?? '00:00:00'));
    $end_dt   = new DateTime($date_filter . ' ' . ($sched['time_end']   ?? '00:00:00'));
    $start_plus_30 = (clone $start_dt)->modify('+30 minutes');

    // If the schedule day/time already finished (end < now) and still 'upcoming' -> Class Done
    if ($now > $end_dt && ($s === 'upcoming' || $s === 'occupied')) {
        return 'Class Done';
    }

    // If the date is in the past and not done, mark missed
    $today = (new DateTime())->format('Y-m-d');
    if ($date_filter < $today && ($s === 'upcoming' || $s === 'occupied')) {
        return 'Class Missed';
    }

    // If today and now is after start + 30min and status still upcoming => Late (could be absent soon)
    if ($date_filter === $today && $now > $start_plus_30 && $now < $end_dt && $s === 'upcoming') {
        return 'Late';
    }

    // Map statuses to display labels
    switch ($s) {
        case 'cancelled':
            return 'Class Cancelled';
        case 'class done':
        case 'ended':
            return 'Class Done';
        case 'missed':
            return 'Class Missed';
        case 'late':
            return 'Late';
        default:
            return 'Upcoming Class';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?> — Schedule</title>

<!-- Embedded CSS: white, blue, yellow theme -->
<style>
    :root{
        --bg:#f4f7fb;
        --card:#ffffff;
        --primary:#0b63ff;
        --accent:#ffd24d;
        --muted:#6c757d;
        --danger:#dc3545;
        --success:#28a745;
        font-size:16px;
    }
    *{box-sizing:border-box}
    body{font-family:Arial,Helvetica,sans-serif;background:var(--bg);margin:0;padding:24px;color:#222}
    .container{max-width:1100px;margin:0 auto}
    .header{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
    .profile{display:flex;align-items:center;gap:12px}
    .profile img{width:64px;height:64px;border-radius:50%;object-fit:cover;border:3px solid var(--accent)}
    h1{font-size:20px;margin:0}
    .sub{color:var(--muted);font-size:13px;margin-top:4px}
    .card{background:var(--card);padding:16px;border-radius:8px;box-shadow:0 6px 18px rgba(11,99,255,0.04);margin-bottom:16px}
    .filter{display:flex;gap:8px;align-items:center;margin-bottom:12px}
    input[type="date"]{padding:8px;border-radius:6px;border:1px solid #ddd}
    button, .btn-link{background:var(--primary);color:#fff;padding:8px 12px;border-radius:6px;border:none;cursor:pointer;text-decoration:none}
    table{width:100%;border-collapse:collapse;background:var(--card);border-radius:6px;overflow:hidden}
    th, td{padding:12px 10px;text-align:left;border-bottom:1px solid #f0f3ff}
    thead th{background:linear-gradient(90deg,var(--primary),#3b82f6);color:#fff;font-weight:600}
    td.actions{width:260px;text-align:right}
    .status-pill{display:inline-block;padding:6px 10px;border-radius:999px;font-size:13px;color:#fff}
    .s-upcoming{background:var(--primary)}
    .s-done{background:var(--success)}
    .s-cancel{background:var(--danger)}
    .s-missed{background:#6c757d}
    .s-late{background:#ff8c00}
    .action-btn{display:inline-block;margin-left:8px;padding:6px 10px;border-radius:6px;background:#fff;border:1px solid #ddd;color:#333;text-decoration:none;cursor:pointer}
    .small-note{font-size:13px;color:var(--muted);margin-top:6px}
    .back{display:inline-block;margin-top:12px;color:var(--primary);text-decoration:none}
    @media (max-width:800px){
        td.actions{display:block;text-align:left}
        .filter{flex-direction:column;align-items:flex-start}
    }
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <div class="profile">
            <?php if (!empty($user['photo'])): ?>
                <img src="/facoms/public/assets/uploads/<?= htmlspecialchars($user['photo']) ?>" alt="photo">
            <?php else: ?>
                <img src="/facoms/public/assets/uploads/default.png" alt="photo">
            <?php endif; ?>
            <div>
                <h1><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h1>
                <div class="sub">Faculty — View Schedule</div>
            </div>
        </div>

        <div>
            <a href="/facoms/app/views/faculty/dashboard.php" class="btn-link" style="background:transparent;color:var(--primary);border:1px solid var(--primary);padding:8px 10px;border-radius:6px">Back to Dashboard</a>
        </div>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap">
            <div class="filter">
                <form method="GET" style="display:flex;gap:8px;align-items:center">
                    <label for="date" style="font-weight:600;margin-right:4px">Filter date:</label>
                    <input type="date" id="date" name="date" value="<?= htmlspecialchars($date_filter) ?>">
                    <button type="submit">Apply</button>
                </form>
            </div>

            <div class="small-note">Times shown in 12-hour format (AM/PM)</div>
        </div>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th style="width:120px">Code</th>
                    <th>Subject</th>
                    <th style="width:180px">Room</th>
                    <th style="width:150px">Time</th>
                    <th style="width:150px">Status</th>
                    <th style="width:260px">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($schedules)): ?>
                    <tr><td colspan="6" style="text-align:center;padding:20px;color:var(--muted)">No schedules found for this date.</td></tr>
                <?php else: ?>
                    <?php foreach ($schedules as $sched): ?>
                        <?php
                            // use course_code and course_title as Code & Subject
                            $code = $sched['course_code'] ?? ($sched['code'] ?? 'N/A');
                            $subject = $sched['course_title'] ?? ($sched['subject'] ?? 'N/A');

                            // determine effective start time (allow today's override if exists)
                            $displayStart = $sched['time_start'] ?? '';
                            // if viewing today, check for adjusted start (method exists)
                            if ($date_filter === date('Y-m-d') && method_exists($sm, 'getAdjustedStart')) {
                                $adj = $sm->getAdjustedStart($sched['id']);
                                if ($adj) $displayStart = $adj;
                            } else {
                                // if there's a date-specific override with new_start, try to use it (if method exists to read new_start)
                                if (method_exists($sm, 'getStatusOverrideForDate')) {
                                    // we only have status override accessor; to keep things safe we won't attempt to read new_start for past/future dates,
                                    // unless you want a new getter function in ScheduleModel - we can add that later if needed.
                                }
                            }

                            $time_label = fmt12($displayStart) . ' - ' . fmt12($sched['time_end'] ?? '');

                            // compute display status
                            $disp = displayStatusFor($sm, $sched, $date_filter, $now);

                            // map to pill classes
                            $pillClass = 's-upcoming';
                            switch (strtolower($disp)) {
                                case 'class cancelled': $pillClass='s-cancel'; break;
                                case 'class done': $pillClass='s-done'; break;
                                case 'class missed': $pillClass='s-missed'; break;
                                case 'late': $pillClass='s-late'; break;
                                default: $pillClass='s-upcoming'; break;
                            }
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($code) ?></td>
                            <td><?= htmlspecialchars($subject) ?></td>
                            <td><?= htmlspecialchars(($sched['building'] ?? '') . ' ' . ($sched['room_number'] ?? '')) ?></td>
                            <td><?= htmlspecialchars($time_label) ?></td>
                            <td><span class="status-pill <?= $pillClass ?>"><?= htmlspecialchars($disp) ?></span></td>
                            <td class="actions">
                                <?php if ($disp === 'Upcoming Class'): ?>
                                    <!-- Adjust Start (only for today's schedules where allowed) -->
                                    <form method="POST" action="/facoms/app/controllers/FacultyController.php?action=adjust_start" style="display:inline-block;vertical-align:middle">
                                        <input type="hidden" name="schedule_id" value="<?= intval($sched['id']) ?>">
                                        <input type="time" name="new_start" required style="padding:6px;border-radius:6px;border:1px solid #ddd">
                                        <button type="submit" class="action-btn" title="Adjust start time">Adjust</button>
                                    </form>

                                    <!-- Can't Meet -->
                                    <a class="action-btn" href="/facoms/app/controllers/FacultyController.php?action=cant_meet&schedule_id=<?= intval($sched['id']) ?>"
                                       onclick="return confirm('Are you sure you can\\'t meet this class? This will cancel the class for this date.')">Can't Meet</a>
                                <?php elseif ($disp === 'Class Cancelled'): ?>
                                    <!-- Allow Students -->
                                    <a class="action-btn" href="/facoms/app/controllers/FacultyController.php?action=allow_students&schedule_id=<?= intval($sched['id']) ?>"
                                       onclick="return confirm('Allow students to use this room for the session? This will mark the slot as occupied for this date (no scanning required).')">Allow Students</a>
                                <?php else: ?>
                                    <span class="small-note">No actions</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <a class="back" href="/facoms/app/views/faculty/dashboard.php">← Back to Dashboard</a>
</div>
</body>
</html>
