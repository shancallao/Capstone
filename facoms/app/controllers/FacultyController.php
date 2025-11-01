<?php
session_start();
require_once __DIR__ . '/../helpers/session_helper.php';
require_role('faculty');

require_once __DIR__ . '/../models/ScheduleModel.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/LeaveModel.php';
require_once __DIR__ . '/../models/NotificationModel.php';

$sm = new ScheduleModel();
$um = new UserModel();
$lm = new LeaveModel();
$nm = new NotificationModel();

$action = $_GET['action'] ?? '';

switch ($action) {
    // existing adjust_start action (keep your implementation)
    case 'adjust_start':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $faculty_id = current_user_id();
            $schedule_id = $_POST['schedule_id'] ?? null;
            $new_start = $_POST['new_start'] ?? null;

            if (!$schedule_id || !$new_start) die("Missing schedule or new start time.");
            $sched = $sm->getById($schedule_id);
            if (!$sched) die("Schedule not found.");
            if ($sched['faculty_id'] != $faculty_id) die("Unauthorized action.");
            $todayName = date('l');
            if (strcasecmp($sched['day'], $todayName) !== 0) die("You can only adjust schedules for today ($todayName).");
            $ok = $sm->overrideStartTime($schedule_id, $faculty_id, $new_start);
            if ($ok) {
                header("Location: /facoms/app/views/faculty/view_schedule.php?msg=Start+time+adjusted+for+today");
                exit;
            } else die("Failed to update start time.");
        }
        break;

    // Submit leave -> compute affected schedules and show confirmation
    case 'submit_leave':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $faculty_id = current_user_id();
            $leave_type = $_POST['leave_type'] ?? '';
            $reason = $_POST['reason'] ?? '';
            $start_date = $_POST['start_date'] ?? '';
            $end_date = $_POST['end_date'] ?? '';

            if (!$leave_type || !$start_date || !$end_date) {
                die("Please fill all required fields.");
            }
            // get affected schedules for faculty between dates
            $affected = $sm->getSchedulesBetweenDatesForFaculty($faculty_id, $start_date, $end_date);

            // Show a confirmation page with the list of affected classes
            // We'll render a simple HTML confirmation and a form to confirm
            echo "<!doctype html><html><head><meta charset='utf-8'><title>Confirm Leave</title></head><body>";
            echo "<h2>Confirm Leave Request</h2>";
            echo "<p>Leave Type: " . htmlspecialchars($leave_type) . "</p>";
            echo "<p>Reason: " . nl2br(htmlspecialchars($reason)) . "</p>";
            echo "<p>From: $start_date To: $end_date</p>";

            if (empty($affected)) {
                echo "<p>No schedules will be affected by this leave.</p>";
            } else {
                echo "<h3>Affected Classes</h3><ul>";
                foreach ($affected as $a) {
                    echo "<li>" . htmlspecialchars($a['course_code'] . ' — ' . $a['course_title']) . " | " .
                         htmlspecialchars(($a['building'] ?? '') . ' ' . ($a['room_number'] ?? '')) .
                         " | Date: " . htmlspecialchars($a['affected_date']) . " | Time: " . htmlspecialchars($a['time_start'] . ' - ' . $a['time_end']) .
                         "</li>";
                }
                echo "</ul>";
            }

            // pass data to confirmation handler through hidden fields (serialize affected schedule ids + dates)
            $payload = [
                'faculty_id' => $faculty_id,
                'leave_type' => $leave_type,
                'reason' => $reason,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'affected' => $affected
            ];
            $json = htmlspecialchars(json_encode($payload), ENT_QUOTES, 'UTF-8');

            echo "<form method='POST' action='/facoms/app/controllers/FacultyController.php?action=confirm_leave'>";
            echo "<input type='hidden' name='payload' value='$json' />";
            echo "<button type='submit'>Confirm Leave and Cancel Affected Classes</button> ";
            echo "<a href='/facoms/app/views/faculty/adjust_schedule.php'>Cancel</a>";
            echo "</form>";
            echo "</body></html>";
            exit;
        }
        break;

    // Confirm leave: persist leave and set overrides per affected date, then notify DHs
    case 'confirm_leave':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $raw = $_POST['payload'] ?? '';
            if (!$raw) die("Invalid request.");
            $data = json_decode($raw, true);
            if (!$data) die("Invalid payload.");

            $faculty_id = $data['faculty_id'];
            $leave_type = $data['leave_type'];
            $reason = $data['reason'];
            $start_date = $data['start_date'];
            $end_date = $data['end_date'];
            $affected = $data['affected'] ?? [];

            // create leave record
            $okLeave = $lm->createLeave($faculty_id, $leave_type, $reason, $start_date, $end_date);
            if (!$okLeave) {
                die("Failed to save leave request.");
            }

            // for each affected schedule record, create a schedule_overrides entry for that affected_date
            foreach ($affected as $a) {
                $sched_id = $a['id'];
                $date = $a['affected_date'];
                // set override for that date to Cancelled (no new_start here)
                $sm->setStatusOverrideForDate($sched_id, $faculty_id, $date, 'Cancelled', null);
            }

            // Notify all Department Heads
            $dheads = $um->getDepartmentHeads();
            $title = "Leave Request / Schedule Cancellations";
            $msg = "Faculty " . $um->getById($faculty_id)['first_name'] . " " . $um->getById($faculty_id)['last_name']
                   . " submitted a leave from $start_date to $end_date. Affected classes were cancelled for those dates.";
            foreach ($dheads as $dh) {
                $nm->createNotification($dh['id'], $title, $msg, '/facoms/app/views/dh/room_reservations.php');
            }

            header("Location: /facoms/app/views/faculty/view_schedule.php?msg=Leave+applied+and+affected+classes+cancelled");
            exit;
        }
        break;

    // cant_meet and allow_students actions remain (you already have earlier)
    case 'cant_meet':
        $faculty_id = current_user_id();
        $schedule_id = $_GET['schedule_id'] ?? null;
        if (!$schedule_id) die("Missing schedule id.");
        $sched = $sm->getById($schedule_id);
        if (!$sched) die("Schedule not found.");
        if ($sched['faculty_id'] != $faculty_id) die("Unauthorized action.");
        // cancel only for today
        $date = date('Y-m-d');
        $ok = $sm->setStatusOverrideForDate($schedule_id, $faculty_id, $date, 'Cancelled', null);
        if ($ok) {
            header("Location: /facoms/app/views/faculty/view_schedule.php?msg=Class+cancelled+for+today");
            exit;
        } else die("Failed to cancel class.");
        break;

    case 'allow_students':
        $faculty_id = current_user_id();
        $schedule_id = $_GET['schedule_id'] ?? null;
        if (!$schedule_id) die("Missing schedule id.");
        $sched = $sm->getById($schedule_id);
        if (!$sched) die("Schedule not found.");
        if ($sched['faculty_id'] != $faculty_id) die("Unauthorized action.");
        $date = date('Y-m-d');
        // allow students -> mark occupied for today (Occupied means students use the room; no scanning)
        $ok = $sm->setStatusOverrideForDate($schedule_id, $faculty_id, $date, 'Occupied', null);
        if ($ok) {
            header("Location: /facoms/app/views/faculty/view_schedule.php?msg=Students+allowed+for+today");
            exit;
        } else die("Failed to allow students.");
        break;

    // reserve_room: when other faculty reserve a cancelled class (claim it)
    case 'reserve_room':
        $faculty_id = current_user_id();
        $schedule_id = $_GET['schedule_id'] ?? null;
        if (!$schedule_id) die("Missing schedule id.");

        // Reserve means: create a new schedule entry or create an override that marks it reserved by this faculty.
        // We'll create a temporary override marking status='Reserved' and set faculty_id to reserving faculty in another table is complex.
        // Simpler approach: create a new schedule record (copy) for that date range as a reserved schedule for this faculty for that date.
        // But since schedules are day-based, we create an override for that schedule for the specific date to 'Reserved_by_{faculty_id}'.

        $sched = $sm->getById($schedule_id);
        if (!$sched) die("Schedule not found.");

        // ensure schedule was Cancelled for that date
        $date = date('Y-m-d');
        $curStatus = $sm->getStatusOverrideForDate($schedule_id, $date) ?? $sched['status'];
        if ($curStatus !== 'Cancelled') {
            die("This schedule is not available for reservation.");
        }

        // set override to indicate reserved by this faculty - we'll use 'Reserved' and optionally create a reservation record in reservations table (if exists)
        $ok = $sm->setStatusOverrideForDate($schedule_id, $faculty_id, $date, 'Reserved', null);
        if ($ok) {
            // Optional: create a reservation record if you have ReservationModel (not implemented here).
            header("Location: /facoms/app/views/faculty/find_room.php?msg=Room+reserved");
            exit;
        } else {
            die("Failed to reserve the room.");
        }
        break;

    default:
        echo "Invalid action.";
        break;
}
?>
