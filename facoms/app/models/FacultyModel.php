<?php
require_once __DIR__ . '/../config/database.php';

class FacultyModel {
    private $conn;
    private $uploadDir;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
        $this->uploadDir = __DIR__ . '/../../app/public/assets/uploads/';
        if (!is_dir($this->uploadDir)) {
            @mkdir($this->uploadDir, 0755, true);
        }
    }

    public function getAll($search = null) {
        if ($search) {
            $sql = "SELECT * FROM users WHERE role='faculty' AND (first_name LIKE :s OR last_name LIKE :s OR username LIKE :s OR email LIKE :s) ORDER BY created_at DESC";
            $stmt = $this->conn->prepare($sql);
            $like = "%$search%";
            $stmt->execute([':s' => $like]);
        } else {
            $sql = "SELECT * FROM users WHERE role='faculty' ORDER BY created_at DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addFaculty($data, $file = null) {
        $this->conn->beginTransaction();
        try {
            $photoName = null;
            if ($file && $file['error'] === UPLOAD_ERR_OK) {
                $photoName = $this->processUpload($file);
            }

            $sql = "INSERT INTO users (first_name, last_name, email, username, password, role, photo, created_at)
                    VALUES (:first_name, :last_name, :email, :username, :password, 'faculty', :photo, NOW())";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':first_name' => $data['first_name'],
                ':last_name' => $data['last_name'],
                ':email' => $data['email'],
                ':username' => $data['username'],
                ':password' => $data['password'],
                ':photo' => $photoName
            ]);
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            // cleanup uploaded file on failure
            if (!empty($photoName) && file_exists($this->uploadDir . $photoName)) {
                @unlink($this->uploadDir . $photoName);
            }
            return false;
        }
    }

    public function updateFaculty($id, $data, $file = null) {
        try {
            $photoName = null;
            if ($file && $file['error'] === UPLOAD_ERR_OK) {
                // delete old photo
                $old = $this->getById($id);
                if ($old && !empty($old['photo'])) {
                    $oldPath = $this->uploadDir . $old['photo'];
                    if (file_exists($oldPath)) @unlink($oldPath);
                }
                $photoName = $this->processUpload($file);
            }

            if ($photoName) {
                $sql = "UPDATE users SET first_name=:first_name, last_name=:last_name, email=:email, username=:username, photo=:photo WHERE id=:id";
            } else {
                $sql = "UPDATE users SET first_name=:first_name, last_name=:last_name, email=:email, username=:username WHERE id=:id";
            }

            $stmt = $this->conn->prepare($sql);
            $params = [
                ':first_name' => $data['first_name'],
                ':last_name' => $data['last_name'],
                ':email' => $data['email'],
                ':username' => $data['username'],
                ':id' => $id
            ];
            if ($photoName) $params[':photo'] = $photoName;
            return $stmt->execute($params);
        } catch (Exception $e) {
            return false;
        }
    }

    public function deleteFaculty($id) {
        // get photo
        $user = $this->getById($id);
        if ($user && !empty($user['photo'])) {
            $path = $this->uploadDir . $user['photo'];
            if (file_exists($path)) @unlink($path);
        }
        $sql = "DELETE FROM users WHERE id=:id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    public function getById($id) {
        $sql = "SELECT * FROM users WHERE id=:id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function setPasswordRequest($id, $value = 1) {
        $sql = "UPDATE users SET password_request=:val WHERE id=:id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':val' => $value, ':id' => $id]);
    }

    private function processUpload($file) {
        $allowed = ['image/jpeg','image/png'];
        if (!in_array($file['type'], $allowed)) {
            throw new Exception("Invalid file type");
        }
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $name = uniqid('photo_') . '.' . $ext;
        $target = $this->uploadDir . $name;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new Exception("Failed to move uploaded file");
        }
        return $name;
    }
}
?>