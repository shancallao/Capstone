<?php
require_once __DIR__ . '/../config/database.php';

class ScheduleModel {
    private $conn;
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getAll() {
        $sql = "SELECT s.*, r.building, r.room_number, u.first_name, u.last_name FROM schedules s
                LEFT JOIN rooms r ON s.room_id=r.id
                LEFT JOIN users u ON s.faculty_id=u.id
                ORDER BY FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), time_start";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $sql = "SELECT * FROM schedules WHERE id=:id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id'=>$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Check conflicts: overlap in same room OR faculty on same day
    private function hasConflict($room_id, $faculty_id, $day, $start, $end) {
        $sql = "SELECT COUNT(*) as c FROM schedules WHERE day=:day AND
                ((room_id=:room_id) OR (faculty_id=:faculty_id))
                AND (time_start < :end AND time_end > :start)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':day'=>$day, ':room_id'=>$room_id, ':faculty_id'=>$faculty_id,
            ':start'=>$start, ':end'=>$end
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return intval($row['c'] ?? 0) > 0;
    }

    public function addSchedule($data) {
        // data keys: academic_period, course_code, course_title, room_id, time_start, time_end, day, program, year_level, section, faculty_id
        if ($this->hasConflict($data['room_id'], $data['faculty_id'], $data['day'], $data['time_start'], $data['time_end'])) {
            return ['ok'=>false,'message'=>'Schedule conflict detected for room or faculty.'];
        }
        $sql = "INSERT INTO schedules (academic_period, course_code, course_title, room_id, time_start, time_end, day, program, year_level, section, faculty_id, status, created_at)
                VALUES (:academic_period, :course_code, :course_title, :room_id, :time_start, :time_end, :day, :program, :year_level, :section, :faculty_id, 'Upcoming', NOW())";
        $stmt = $this->conn->prepare($sql);
        $ok = $stmt->execute([
            ':academic_period'=>$data['academic_period'],
            ':course_code'=>$data['course_code'],
            ':course_title'=>$data['course_title'],
            ':room_id'=>$data['room_id'],
            ':time_start'=>$data['time_start'],
            ':time_end'=>$data['time_end'],
            ':day'=>$data['day'],
            ':program'=>$data['program'],
            ':year_level'=>$data['year_level'],
            ':section'=>$data['section'],
            ':faculty_id'=>$data['faculty_id']
        ]);
        return ['ok'=>$ok];
    }

    /**
     * Override today's start time for a schedule.
     * Ensures bound parameters match SQL placeholders.
     */
    public function overrideStartTime($schedule_id, $faculty_id, $new_start) {
        $today = date('Y-m-d');

        // check if override exists for today
        $check = $this->conn->prepare("SELECT id FROM schedule_overrides WHERE schedule_id=:sid AND date=:d");
        $check->execute([':sid'=>$schedule_id, ':d'=>$today]);

        if ($check->fetch()) {
            // UPDATE branch — bind only the placeholders used here
            $sql = "UPDATE schedule_overrides SET new_start = :ns, created_at = NOW() WHERE schedule_id = :sid AND date = :d";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([':ns' => $new_start, ':sid' => $schedule_id, ':d' => $today]);
        } else {
            // INSERT branch — bind all placeholders
            $sql = "INSERT INTO schedule_overrides (schedule_id, faculty_id, new_start, date, created_at)
                    VALUES (:sid, :fid, :ns, :d, NOW())";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([':sid' => $schedule_id, ':fid' => $faculty_id, ':ns' => $new_start, ':d' => $today]);
        }
    }

    public function getAdjustedStart($schedule_id) {
        $today = date('Y-m-d');
        $sql = "SELECT new_start FROM schedule_overrides WHERE schedule_id=:sid AND date=:d LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':sid'=>$schedule_id, ':d'=>$today]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['new_start'] : null;
    }

    // Set temporary status override for today (Can't Meet → Cancelled)
    public function setStatusOverride($schedule_id, $faculty_id, $status) {
        $today = date('Y-m-d');
        // Check if override exists
        $check = $this->conn->prepare("SELECT id FROM schedule_overrides WHERE schedule_id=:sid AND date=:d");
        $check->execute([':sid'=>$schedule_id, ':d'=>$today]);
        if ($check->fetch()) {
            $sql = "UPDATE schedule_overrides SET status_override = :st, created_at = NOW() WHERE schedule_id = :sid AND date = :d";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([':st' => $status, ':sid' => $schedule_id, ':d' => $today]);
        } else {
            $sql = "INSERT INTO schedule_overrides (schedule_id, faculty_id, date, status_override, created_at)
                    VALUES (:sid, :fid, :d, :st, NOW())";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([':sid'=>$schedule_id, ':fid'=>$faculty_id, ':d'=>$today, ':st'=>$status]);
        }
    }

    // Get today’s overridden status
    public function getTodayStatus($schedule_id) {
        $today = date('Y-m-d');
        $sql = "SELECT status_override FROM schedule_overrides WHERE schedule_id=:sid AND date=:d LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':sid'=>$schedule_id, ':d'=>$today]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['status_override'] : null;
    }

    // Get schedules for this faculty between two dates (inclusive)
    // Note: schedules are stored with day names; we compare by date -> day name
    public function getSchedulesBetweenDatesForFaculty($faculty_id, $start_date, $end_date) {
        $all = $this->getAll();
        $results = [];

        $start = new DateTime($start_date);
        $end = new DateTime($end_date);
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($start, $interval, $end->add($interval));

        foreach ($period as $dt) {
            $dayName = $dt->format('l');
            foreach ($all as $s) {
                if (isset($s['faculty_id']) && intval($s['faculty_id']) === intval($faculty_id) && isset($s['day']) && $s['day'] === $dayName) {
                    // attach the date to the schedule so caller knows which actual date is affected
                    $s_copy = $s;
                    $s_copy['affected_date'] = $dt->format('Y-m-d');
                    $results[] = $s_copy;
                }
            }
        }
        return $results;
    }

    // Create or update a schedule_overrides entry for a specific schedule_id and date
    public function setStatusOverrideForDate($schedule_id, $faculty_id, $date, $status, $new_start = null) {
        // check if override exists for that schedule and date
        $check = $this->conn->prepare("SELECT id FROM schedule_overrides WHERE schedule_id=:sid AND date=:d");
        $check->execute([':sid' => $schedule_id, ':d' => $date]);
        if ($check->fetch()) {
            $sql = "UPDATE schedule_overrides SET status_override=:st, new_start=:ns, created_at = NOW() WHERE schedule_id=:sid AND date=:d";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([
                ':st' => $status,
                ':ns' => $new_start,
                ':sid' => $schedule_id,
                ':d' => $date
            ]);
        } else {
            $sql = "INSERT INTO schedule_overrides (schedule_id, faculty_id, new_start, date, status_override, created_at)
                    VALUES (:sid, :fid, :ns, :d, :st, NOW())";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([
                ':sid' => $schedule_id,
                ':fid' => $faculty_id,
                ':ns' => $new_start,
                ':d' => $date,
                ':st' => $status
            ]);
        }
    }

    // Get status override for a schedule on a specific date
    public function getStatusOverrideForDate($schedule_id, $date) {
        $sql = "SELECT status_override, new_start FROM schedule_overrides WHERE schedule_id=:sid AND date=:d LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':sid' => $schedule_id, ':d' => $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['status_override'] : null;
    }

    // ✅ Get schedules for a specific faculty and date
    public function getScheduleByFacultyAndDate($faculty_id, $date) {
        // Convert the date to a day name (Monday, Tuesday, etc.)
        $dayName = date('l', strtotime($date));

        $sql = "SELECT s.*, r.building, r.room_number 
                FROM schedules s
                LEFT JOIN rooms r ON s.room_id = r.id
                WHERE s.faculty_id = :fid AND s.day = :dayName
                ORDER BY s.time_start";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':fid' => $faculty_id, ':dayName' => $dayName]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ✅ Update schedule status (for Cancelled, Upcoming, etc.)
    public function updateScheduleStatus($schedule_id, $new_status) {
        $sql = "UPDATE schedules SET status = :st WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':st' => $new_status, ':id' => $schedule_id]);
    }

    public function deleteSchedule($id) {
        $sql = "DELETE FROM schedules WHERE id=:id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id'=>$id]);
    }



    public function getByRoomAndDay($room_id, $day) {
    $sql = "SELECT * FROM schedules WHERE room_id = :room_id AND day = :day";
    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':room_id', $room_id);
    $stmt->bindParam(':day', $day);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

public function isRoomInUse($room_id, $now, $day, $exclude_id) {
    $sql = "SELECT COUNT(*) FROM schedules 
            WHERE room_id = :room_id 
              AND day = :day 
              AND :now BETWEEN time_start AND time_end 
              AND id != :exclude_id 
              AND status = 'Ongoing'";
    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':room_id', $room_id);
    $stmt->bindParam(':day', $day);
    $stmt->bindParam(':now', $now);
    $stmt->bindParam(':exclude_id', $exclude_id);
    $stmt->execute();
    return $stmt->fetchColumn() > 0;
}

public function updateStatus($id, $status) {
    $sql = "UPDATE schedules SET status = :status WHERE id = :id";
    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
}


}
?>
