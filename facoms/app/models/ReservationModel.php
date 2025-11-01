<?php
require_once __DIR__ . '/../config/database.php';

class ReservationModel {
    private $conn;
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getAll($status = null) {
        $sql = "SELECT r.*, u.first_name as faculty_first, u.last_name as faculty_last, rooms.building, rooms.room_number
                FROM reservations r
                LEFT JOIN users u ON r.faculty_id = u.id
                LEFT JOIN rooms ON r.room_id = rooms.id";
        if ($status) {
            $sql .= " WHERE r.status = :status";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':status'=>$status]);
        } else {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $sql = "SELECT * FROM reservations WHERE id=:id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id'=>$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateStatus($id, $status) {
        $sql = "UPDATE reservations SET status=:status WHERE id=:id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':status'=>$status, ':id'=>$id]);
    }

    public function addReservation($data) {
        $sql = "INSERT INTO reservations (schedule_id, room_id, faculty_id, date, time_start, time_end, reason, status, created_at)
                VALUES (:schedule_id, :room_id, :faculty_id, :date, :time_start, :time_end, :reason, :status, NOW())";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':schedule_id'=>$data['schedule_id'] ?? null,
            ':room_id'=>$data['room_id'],
            ':faculty_id'=>$data['faculty_id'],
            ':date'=>$data['date'],
            ':time_start'=>$data['time_start'],
            ':time_end'=>$data['time_end'],
            ':reason'=>$data['reason'] ?? null,
            ':status'=>$data['status'] ?? 'Waiting'
        ]);
    }
}
?>