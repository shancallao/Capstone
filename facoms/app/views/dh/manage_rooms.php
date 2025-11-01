<?php
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');
require_once __DIR__ . '/../../models/RoomModel.php';
$rm = new RoomModel();
$rooms = $rm->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Manage Rooms</title>
<style>
body { font-family: Arial, sans-serif; background: #f5f9ff; margin: 0; padding: 0; }
header { background: #003366; color: white; padding: 15px; text-align: center; }
.container { padding: 20px; max-width: 900px; margin: auto; }
button, .btn { cursor: pointer; border: none; border-radius: 6px; padding: 8px 12px; font-weight: bold; }
.btn-add { background: #007bff; color: white; margin-bottom: 15px; }
.btn-show { background: #ffc107; color: #000; }
.btn-download { background: #28a745; color: #fff; }
.card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
table { width: 100%; border-collapse: collapse; margin-top: 10px; }
th, td { border-bottom: 1px solid #ddd; padding: 10px; text-align: left; }
th { background: #004aad; color: white; }
tr:hover { background: #f1f7ff; }
#addForm { display: none; margin-top: 15px; }
img.qr-preview { width: 150px; margin-top: 10px; display: block; }
</style>
<script>
function toggleAddForm() {
  const form = document.getElementById('addForm');
  form.style.display = (form.style.display === 'none') ? 'block' : 'none';
}

function showQR(id) {
  const qrDiv = document.getElementById('qr_' + id);
  qrDiv.style.display = (qrDiv.style.display === 'none') ? 'block' : 'none';
}
</script>
</head>
<body>
<header>
  <h2>Department Head - Manage Rooms</h2>
</header>
<div class="container">
  <button class="btn-add" onclick="toggleAddForm()">+ Add Room</button>
  <div id="addForm" class="card">
    <h3>Add Room</h3>
    <form method="POST" action="/facoms/app/controllers/RoomController.php?action=add">
      <label>Building</label><br>
      <input name="building" required><br><br>
      <label>Room Number</label><br>
      <input name="room_number" required><br><br>
      <label>Capacity</label><br>
      <input type="number" name="capacity" value="0"><br><br>
      <button class="btn-add" type="submit">Save</button>
    </form>
  </div>

  <div class="card">
    <h3>Existing Rooms (<?php echo count($rooms); ?>)</h3>
    <table>
      <thead>
        <tr><th>Building</th><th>Room</th><th>Capacity</th><th>QR Code</th><th>Actions</th></tr>
      </thead>
      <tbody>
      <?php foreach($rooms as $r): ?>
        <tr>
          <td><?php echo htmlspecialchars($r['building']); ?></td>
          <td><?php echo htmlspecialchars($r['room_number']); ?></td>
          <td><?php echo intval($r['capacity']); ?></td>
          <td>
            <?php if(!empty($r['qr_image'])): ?>
              <button class="btn-show" onclick="showQR(<?php echo $r['id']; ?>)">Show QR</button>
              <div id="qr_<?php echo $r['id']; ?>" style="display:none;">
                <img class="qr-preview" src="/facoms/<?php echo htmlspecialchars($r['qr_image']); ?>" alt="QR">
                <a class="btn-download" href="/facoms/<?php echo htmlspecialchars($r['qr_image']); ?>" download>Download QR</a>
              </div>
            <?php else: ?>
              <em>No QR yet</em>
            <?php endif; ?>
          </td>
          <td>
            <a href="/facoms/app/views/dh/manage_rooms.php?edit_id=<?php echo intval($r['id']); ?>">Edit</a> |
            <a href="/facoms/app/controllers/RoomController.php?action=delete&id=<?php echo intval($r['id']); ?>" onclick="return confirm('Delete this room?')">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
