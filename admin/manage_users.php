<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$host = 'localhost';
$dbname = 'exam_system_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$message = '';
$messageType = '';
$showModal = false;

// Handle delete user
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $user_id = (int)$_GET['id'];
    if ($user_id != $_SESSION['user_id']) {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $message = "✅ User deleted successfully!";
            $messageType = 'success';
        } catch(PDOException $e) {
            $message = '❌ Error: ' . $e->getMessage();
            $messageType = 'danger';
        }
    } else {
        $message = '❌ You cannot delete your own account.';
        $messageType = 'danger';
    }
}

// Handle edit user - FIXED
if (isset($_POST['edit_user'])) {
    $user_id = (int)$_POST['user_id'];
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $reg_no = trim($_POST['reg_no'] ?? '');
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, role = ?, reg_no = ? WHERE id = ?");
        $stmt->execute([$full_name, $email, $role, $reg_no, $user_id]);
        $message = "✅ User updated successfully!";
        $messageType = 'success';
    } catch(PDOException $e) {
        $message = '❌ Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Handle add user
if (isset($_POST['add_user'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $reg_no = trim($_POST['reg_no'] ?? '');
    
    $name_parts = explode(' ', $full_name);
    $first_name = $name_parts[0] ?? '';
    $last_name = isset($name_parts[count($name_parts)-1]) ? $name_parts[count($name_parts)-1] : '';
    $username = $first_name . '.' . $last_name;
    $password = $role == 'student' ? $reg_no : 'password123';
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role, reg_no) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$full_name, $email, $hashed, $role, $reg_no]);
        $message = "✅ User added! Username: $username, Password: $password";
        $messageType = 'success';
    } catch(PDOException $e) {
        $message = '❌ Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Get all users
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - TPSC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Times New Roman', Times, serif; }
        body { background: #f0ece6; }
        
        .sidebar {
            min-height: 100vh;
            background: #1a2a3a;
            box-shadow: 4px 0 20px rgba(0,0,0,0.08);
        }
        .sidebar .brand { padding: 25px 20px; border-bottom: 1px solid rgba(255,255,255,0.06); }
        .sidebar .brand h5 { color: #e8d5b5; font-weight: 700; font-family: 'Inter', sans-serif; }
        .sidebar .brand small { color: rgba(232,213,181,0.5); font-size: 10px; letter-spacing: 1.5px; text-transform: uppercase; font-family: 'Inter', sans-serif; }
        .sidebar .nav-link {
            color: rgba(232,213,181,0.6);
            padding: 12px 20px;
            margin: 4px 12px;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
        }
        .sidebar .nav-link:hover { background: rgba(232,213,181,0.08); color: #e8d5b5; transform: translateX(4px); }
        .sidebar .nav-link.active { background: linear-gradient(135deg, #5b7c9e, #8aa9c9); color: #fff; box-shadow: 0 4px 15px rgba(91,124,158,0.3); }
        .sidebar .nav-link i { width: 24px; text-align: center; }
        .sidebar .footer-text { color: rgba(232,213,181,0.2); font-size: 10px; letter-spacing: 1px; font-family: 'Inter', sans-serif; }
        
        .main-content { padding: 30px; }
        .page-title { font-family: 'Inter', sans-serif; font-weight: 800; color: #1a2a3a; font-size: 28px; letter-spacing: -1px; }
        .page-title span { color: #8aa9c9; }
        .page-subtitle { color: #a8b5c0; font-weight: 400; font-size: 15px; font-family: 'Inter', sans-serif; }
        
        .card-modern {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(44,62,80,0.05);
            background: #ffffff;
            border: 1px solid rgba(232,213,181,0.15);
            padding: 20px 24px;
        }
        
        .badge-role { font-size: 11px; padding: 3px 12px; border-radius: 20px; font-weight: 600; font-family: 'Inter', sans-serif; }
        .badge-admin { background: #fdedec; color: #c0392b; }
        .badge-lecturer { background: #e8f0fe; color: #5b7c9e; }
        .badge-student { background: #eafaf1; color: #2d8f5c; }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, #5b7c9e, #8aa9c9);
            border: none;
            padding: 10px 24px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }
        .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(91,124,158,0.3); color: #fff; }
        .btn-danger-custom {
            background: linear-gradient(135deg, #c0392b, #e74c3c);
            border: none;
            padding: 4px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }
        .btn-danger-custom:hover { transform: scale(1.05); color: #fff; }
        .btn-warning-custom {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            border: none;
            padding: 4px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }
        .btn-warning-custom:hover { transform: scale(1.05); color: #fff; }
        
        .table-custom { font-size: 14px; }
        .table-custom thead th { font-family: 'Inter', sans-serif; font-weight: 600; color: #4a5a6a; border-bottom: 2px solid #ede8e0; padding: 10px 12px; }
        .table-custom tbody td { padding: 10px 12px; vertical-align: middle; border-bottom: 1px solid #f0ece6; }
        .table-custom tbody tr:hover { background: #fcfaf8; }
        
        /* SMART ALERT */
        .smart-alert {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: all 0.5s ease;
        }
        .smart-alert.active { opacity: 1; pointer-events: auto; }
        .smart-alert .alert-box {
            background: #fff;
            border-radius: 24px;
            padding: 35px 40px;
            max-width: 420px;
            width: 100%;
            text-align: center;
            box-shadow: 0 30px 80px rgba(0,0,0,0.3);
            transform: scale(0.9);
            transition: all 0.4s ease;
        }
        .smart-alert.active .alert-box { transform: scale(1); }
        .smart-alert .alert-box .alert-icon { font-size: 56px; margin-bottom: 12px; }
        .smart-alert .alert-box .alert-title {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 22px;
            color: #1a2a3a;
        }
        .smart-alert .alert-box .alert-message {
            font-size: 15px;
            color: #4a5a6a;
            margin: 10px 0 20px;
        }
        .smart-alert .alert-box .btn-alert {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            padding: 12px 35px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        .smart-alert .alert-box .btn-alert:hover { transform: scale(1.05); box-shadow: 0 8px 25px rgba(102,126,234,0.35); }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-in { animation: fadeInUp 0.5s ease forwards; opacity: 0; }
        .delay-1 { animation-delay: 0.05s; }
        .delay-2 { animation-delay: 0.10s; }
    </style>
</head>
<body>
    <!-- SMART ALERT -->
    <div class="smart-alert" id="smartAlert">
        <div class="alert-box">
            <div class="alert-icon" id="alertIcon">✅</div>
            <div class="alert-title" id="alertTitle">Success!</div>
            <div class="alert-message" id="alertMessage">Action completed successfully.</div>
            <button class="btn-alert" onclick="closeSmartAlert()">OK</button>
        </div>
    </div>
    
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 p-0 sidebar">
                <div class="brand text-center">
                    <h5><i class="fas fa-graduation-cap me-2"></i>TPSC</h5>
                    <small>Admin Panel</small>
                </div>
                <div class="py-3">
                    <a href="dashboard.php" class="nav-link"><i class="fas fa-th-large me-3"></i>Dashboard</a>
                    <a href="manage_users.php" class="nav-link active"><i class="fas fa-users me-3"></i>Manage Users</a>
                    <a href="manage_exams.php" class="nav-link"><i class="fas fa-file-alt me-3"></i>Manage Exams</a>
                    <a href="technical_support.php" class="nav-link"><i class="fas fa-headset me-3"></i>Technical Support</a>
                    <a href="reports.php" class="nav-link"><i class="fas fa-chart-bar me-3"></i>Reports</a>
                    <hr class="mx-3 my-3" style="border-color: rgba(232,213,181,0.08);">
                    <a href="../auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-3"></i>Logout</a>
                </div>
                <div class="text-center footer-text py-3">ICT - TPSC Tanga</div>
            </div>
            
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4 animate-in">
                    <div>
                        <h2 class="page-title">👥 <span>Manage Users</span></h2>
                        <p class="page-subtitle">Add, edit, and manage system users</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark px-4 py-2 rounded-pill border">
                            <i class="fas fa-users me-2" style="color:#8aa9c9;"></i>
                            <?php echo count($users); ?> Users
                        </span>
                    </div>
                </div>
                
                <?php if ($message && $messageType != 'success'): ?>
                <div class="alert alert-<?php echo $messageType == 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show animate-in" role="alert">
                    <i class="fas fa-<?php echo $messageType == 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Add User Form -->
                <div class="card-modern animate-in delay-1 mb-4">
                    <h5 class="mb-3" style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">
                        <i class="fas fa-user-plus me-2" style="color:#2d8f5c;"></i>
                        Add New User
                    </h5>
                    <form method="POST" class="row g-3">
                        <div class="col-md-3">
                            <input type="text" name="full_name" class="form-control" placeholder="Full Name" required>
                        </div>
                        <div class="col-md-3">
                            <input type="email" name="email" class="form-control" placeholder="Email" required>
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="reg_no" class="form-control" placeholder="Reg No" required>
                        </div>
                        <div class="col-md-2">
                            <select name="role" class="form-select" required>
                                <option value="student">Student</option>
                                <option value="lecturer">Lecturer</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" name="add_user" class="btn btn-primary-custom w-100">
                                <i class="fas fa-plus me-2"></i> Add User
                            </button>
                        </div>
                    </form>
                    <div class="alert alert-info mt-2" style="font-size:13px;">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Student:</strong> Username = Firstname.Lastname, Password = Reg No<br>
                        <strong>Lecturer/Admin:</strong> Password = password123
                    </div>
                </div>
                
                <!-- Users Table -->
                <div class="card-modern animate-in delay-2">
                    <h5 class="mb-3" style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">
                        <i class="fas fa-list me-2" style="color:#8aa9c9;"></i>
                        All Users
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Full Name</th>
                                    <th>Email</th>
                                    <th>Reg No</th>
                                    <th>Role</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $count = 1; foreach($users as $u): ?>
                                    <tr>
                                        <td><?php echo $count++; ?></td>
                                        <td><strong><?php echo htmlspecialchars($u['full_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td><?php echo htmlspecialchars($u['reg_no'] ?? '-'); ?></td>
                                        <td>
                                            <span class="badge-role badge-<?php echo $u['role']; ?>">
                                                <?php echo ucfirst($u['role']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-warning-custom btn-sm" onclick="editUser(<?php echo $u['id']; ?>, '<?php echo addslashes($u['full_name']); ?>', '<?php echo $u['email']; ?>', '<?php echo $u['role']; ?>', '<?php echo $u['reg_no']; ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if($u['id'] != $_SESSION['user_id']): ?>
                                                <a href="?delete=1&id=<?php echo $u['id']; ?>" class="btn btn-danger-custom btn-sm" onclick="return confirmDelete()">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit User Modal - FIXED -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" style="font-family:'Inter',sans-serif;font-weight:700;">
                        <i class="fas fa-edit me-2" style="color:#f39c12;"></i> Edit User
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="edit_user_id">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Registration Number</label>
                            <input type="text" name="reg_no" id="edit_reg_no" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select name="role" id="edit_role" class="form-select">
                                <option value="student">Student</option>
                                <option value="lecturer">Lecturer</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="edit_user" class="btn btn-warning-custom">
                            <i class="fas fa-save me-2"></i> Update User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function editUser(id, name, email, role, reg_no) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_full_name').value = name;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_reg_no').value = reg_no || '';
            document.getElementById('edit_role').value = role;
            new bootstrap.Modal(document.getElementById('editModal')).show();
        }
        
        function confirmDelete() {
            if (confirm('Are you sure you want to delete this user?')) {
                showSmartAlert('✅ Deleted!', 'User has been deleted successfully.', '🗑️');
                return true;
            }
            return false;
        }
        
        // Smart Alert
        function showSmartAlert(title, message, icon = '✅') {
            document.getElementById('alertTitle').textContent = title;
            document.getElementById('alertMessage').textContent = message;
            document.getElementById('alertIcon').textContent = icon;
            document.getElementById('smartAlert').classList.add('active');
        }
        
        function closeSmartAlert() {
            document.getElementById('smartAlert').classList.remove('active');
        }
        
        // Show success message if exists
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($message && $messageType == 'success'): ?>
                showSmartAlert('✅ Success!', '<?php echo addslashes($message); ?>');
            <?php endif; ?>
        });
    </script>
</body>
</html>
