<?php
require_once __DIR__ . '/../config/database.php';

class ScanModel {
    private $db;
    public function __construct() {
        $this->db = new Database();
    }

    public function logScan($schedule_id, $faculty_id, $action, $details) {
        $sql = "INSERT INTO attendance_logs (schedule_id, faculty_id, action, timestamp, details)
                VALUES (:schedule_id, :faculty_id, :action, NOW(), :details)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':schedule_id', $schedule_id);
        $stmt->bindParam(':faculty_id', $faculty_id);
        $stmt->bindParam(':action', $action);
        $stmt->bindParam(':details', $details);
        $stmt->execute();
    }
}
