<?php
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');

require_once __DIR__ . '/../../models/FacultyModel.php';
$fm = new FacultyModel();

$search = trim($_GET['q'] ?? '');
$faculties = $fm->getAll($search);
$editing = null;
if (isset($_GET['edit_id'])) {
    $editing = $fm->getById(intval($_GET['edit_id']));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Faculty</title>
    <style>
        body{font-family:Arial;padding:20px;background:#f6f8fb}
        .top {display:flex;justify-content:space-between;align-items:center}
        .card{background:#fff;padding:16px;border-radius:8px;box-shadow:0 1px 6px rgba(0,0,0,0.05);margin-top:12px}
        table{width:100%;border-collapse:collapse}
        th,td{padding:8px;border-bottom:1px solid #eee;text-align:left}
        input,select{padding:8px;border:1px solid #ddd;border-radius:4px}
        .btn{padding:8px 12px;border-radius:4px;border:none;background:#0b63ff;color:#fff;cursor:pointer}
        .btn-danger{background:#d9534f}
        .small-link{font-size:13px;color:#0b63ff;text-decoration:none}
    </style>
</head>
<body>
    <div class="top">
        <h2>Manage Faculty</h2>
        <div>
            <a href="/facoms/app/views/dh/dashboard.php" class="small-link">Back to Dashboard</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="">
            <input type="text" name="q" placeholder="Search faculty by name, username or email" value="<?php echo htmlspecialchars($search); ?>" style="width:60%" />
            <button type="submit" class="btn">Search</button>
        </form>
    </div>

    <div class="card">
        <h3><?php echo $editing ? 'Edit Faculty' : 'Add Faculty'; ?></h3>
        <?php if ($editing): ?>
            <form method="POST" action="/facoms/app/controllers/DhController.php?action=edit" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?php echo intval($editing['id']); ?>" />
                <label>First name</label><br>
                <input type="text" name="first_name" value="<?php echo htmlspecialchars($editing['first_name']); ?>" required /><br><br>
                <label>Last name</label><br>
                <input type="text" name="last_name" value="<?php echo htmlspecialchars($editing['last_name']); ?>" required /><br><br>
                <label>Email</label><br>
                <input type="email" name="email" value="<?php echo htmlspecialchars($editing['email']); ?>" /><br><br>
                <label>Username</label><br>
                <input type="text" name="username" value="<?php echo htmlspecialchars($editing['username']); ?>" required /><br><br>
                <label>Photo (.jpg/.png)</label><br>
                <input type="file" name="photo" accept=".jpg,.jpeg,.png" /><br><br>
                <button type="submit" class="btn">Save Changes</button>
                <a href="/facoms/app/views/dh/manage_faculty.php" style="margin-left:8px">Cancel</a>
            </form>
        <?php else: ?>
            <form method="POST" action="/facoms/app/controllers/DhController.php?action=add" enctype="multipart/form-data">
                <label>First name</label><br>
                <input type="text" name="first_name" required /><br><br>
                <label>Last name</label><br>
                <input type="text" name="last_name" required /><br><br>
                <label>Email</label><br>
                <input type="email" name="email" /><br><br>
                <label>Username</label><br>
                <input type="text" name="username" required /><br><br>
                <label>Password</label><br>
                <input type="text" name="password" required /><br><br>
                <label>Photo (.jpg/.png)</label><br>
                <input type="file" name="photo" accept=".jpg,.jpeg,.png" /><br><br>
                <button type="submit" class="btn">Add Faculty</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Existing Faculty (<?php echo count($faculties); ?>)</h3>
        <table>
            <thead><tr><th>Photo</th><th>Name</th><th>Username</th><th>Email</th><th>Password Request</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($faculties as $f): ?>
                    <tr>
                        <td style="width:80px">
                            <?php if (!empty($f['photo'])): ?>
                                <img src="/facoms/app/public/assets/uploads/<?php echo htmlspecialchars($f['photo']); ?>" style="width:60px;height:60px;object-fit:cover;border-radius:6px" />
                            <?php else: ?>
                                <div style="width:60px;height:60px;background:#efefef;display:flex;align-items:center;justify-content:center;border-radius:6px;color:#666">No</div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($f['username']); ?></td>
                        <td><?php echo htmlspecialchars($f['email']); ?></td>
                        <td><?php echo $f['password_request'] ? 'Requested' : '-'; ?></td>
                        <td>
                            <a href="/facoms/app/views/dh/manage_faculty.php?edit_id=<?php echo intval($f['id']); ?>">Edit</a> |
                            <a href="/facoms/app/controllers/DhController.php?action=delete&id=<?php echo intval($f['id']); ?>" onclick="return confirm('Delete this faculty?')">Remove</a>
                            <?php if ($f['password_request']): ?>
                                | <a href="/facoms/app/controllers/DhController.php?action=password_request&id=<?php echo intval($f['id']); ?>&val=0" onclick="return confirm('Mark password request handled?')">Clear PW Request</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($faculties)): ?>
                    <tr><td colspan="6">No faculty found.</td></tr>
                <?php endif;?>
            </tbody>
        </table>
    </div>
</body>
</html>
