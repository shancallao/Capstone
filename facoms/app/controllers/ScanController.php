<?php
require_once __DIR__ . '/../models/ScheduleModel.php';
require_once __DIR__ . '/../models/RoomModel.php';
require_once __DIR__ . '/../models/ScanModel.php';
require_once __DIR__ . '/../helpers/session_helper.php';
require_login(); // Faculty must be logged in

class ScanController {
    private $scheduleModel;
    private $roomModel;
    private $scanModel;

    public function __construct() {
        $this->scheduleModel = new ScheduleModel();
        $this->roomModel = new RoomModel();
        $this->scanModel = new ScanModel();
    }

    public function scanRoom($room_id) {
        $faculty_id = $_SESSION['user_id'];
        $today = date('Y-m-d');
        $now = date('H:i:s');
        $day = date('l');

        // 1️⃣ Fetch all schedules for that room today
        $schedules = $this->scheduleModel->getByRoomAndDay($room_id, $day);
        if (!$schedules) {
            return ['error' => 'No scheduled class in this room today.'];
        }

        // 2️⃣ Check if the faculty has a schedule within ±30 min of now
        $target = null;
        foreach ($schedules as $s) {
            $start = strtotime($s['time_start']);
            $end   = strtotime($s['time_end']);
            $now_t = strtotime($now);

            // Allow scanning 30 min before the start time
            if ($now_t >= $start - 1800 && $now_t <= $end + 60) {
                $target = $s;
                break;
            }
        }

        if (!$target) {
            return ['error' => 'You have no schedule for this room at this time.'];
        }

        // 3️⃣ Validate faculty match
        if ($target['faculty_id'] != $faculty_id) {
            return ['error' => 'This room is reserved for another faculty.'];
        }

        // 4️⃣ Check if room is already in use
        if ($this->scheduleModel->isRoomInUse($room_id, $now, $day, $target['id'])) {
            return ['error' => 'This room is currently in class.'];
        }

        // 5️⃣ Determine early/late/on-time
        $startTime = strtotime($target['time_start']);
        $lateMark  = $startTime + 1800; // 30 min after start
        $now_t     = strtotime($now);
        $details   = 'On time';
        if ($now_t < $startTime) $details = 'Early';
        elseif ($now_t > $lateMark) $details = 'Late';

        // 6️⃣ Mark schedule as started
        $this->scheduleModel->updateStatus($target['id'], 'Ongoing');

        // 7️⃣ Log attendance
        $this->scanModel->logScan($target['id'], $faculty_id, 'Start Class', $details);

        return [
            'success' => true,
            'message' => "Class started successfully! ($details)",
            'schedule' => $target
        ];
    }

    public function endClass($schedule_id) {
        $faculty_id = $_SESSION['user_id'];
        $this->scheduleModel->updateStatus($schedule_id, 'Ended');
        $this->scanModel->logScan($schedule_id, $faculty_id, 'End Class', 'Class ended.');
        return ['success' => true, 'message' => 'Class successfully ended.'];
    }
}
