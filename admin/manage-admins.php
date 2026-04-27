<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

if (!isLoggedIn() || !isAdmin()) {
    header("Location: ../index.php");
    exit();
}

$message = '';
$error = '';

// Handle Delete Admin
if (isset($_GET['delete'])) {
    try {
        $admin_id = intval($_GET['delete']);
        // Prevent self-deletion
        if ($admin_id == $_SESSION['user_id']) {
            $error = "You cannot delete your own account!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
            $stmt->execute([$admin_id]);
            $message = "Admin account deleted successfully!";
        }
    } catch(PDOException $e) {
        $error = "Error deleting admin: " . $e->getMessage();
    }
}

// Handle Update Admin
if ($_POST && isset($_POST['update_admin'])) {
    try {
        $admin_id = intval($_POST['admin_id']);
        $username = trim($_POST['username']);
        $name = trim($_POST['name']);
        $role = $_POST['role'];
        $password = trim($_POST['password']);
        
        if (empty($username) || empty($name)) {
            throw new Exception("Please fill in all required fields.");
        }
        
        // Check if username is unique (excluding current admin)
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ? AND id != ?");
        $stmt->execute([$username, $admin_id]);
        if ($stmt->rowCount() > 0) {
            throw new Exception("Username already exists!");
        }
        
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $update_stmt = $pdo->prepare("
                UPDATE admins 
                SET username = ?, name = ?, role = ?, password = ?
                WHERE id = ?
            ");
            $update_stmt->execute([$username, $name, $role, $hashed_password, $admin_id]);
        } else {
            $update_stmt = $pdo->prepare("
                UPDATE admins 
                SET username = ?, name = ?, role = ?
                WHERE id = ?
            ");
            $update_stmt->execute([$username, $name, $role, $admin_id]);
        }
        
        $message = "Admin account updated successfully!";
    } catch(Exception $e) {
        $error = "Error: " . $e->getMessage();
    } catch(PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
}

// Handle Create Admin
if ($_POST && isset($_POST['create_admin'])) {
    try {
        $username = trim($_POST['new_username']);
        $name = trim($_POST['new_name']);
        $role = $_POST['new_role'];
        $password = trim($_POST['new_password']);
        
        if (empty($username) || empty($name) || empty($password)) {
            throw new Exception("Please fill in all required fields.");
        }
        
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->rowCount() > 0) {
            throw new Exception("Username already exists!");
        }
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $create_stmt = $pdo->prepare("
            INSERT INTO admins (username, password, name, role) 
            VALUES (?, ?, ?, ?)
        ");
        $create_stmt->execute([$username, $hashed_password, $name, $role]);
        
        $message = "New admin account created successfully!";
    } catch(Exception $e) {
        $error = "Error: " . $e->getMessage();
    } catch(PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
}

// Get all admins
$stmt = $pdo->prepare("SELECT * FROM admins ORDER BY role, name");
$stmt->execute();
$admins = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins - School Results System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-card {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background: #fafafa;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e9ecef;
        }
        .admin-actions {
            display: flex;
            gap: 8px;
        }
        .edit-btn, .delete-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }
        .edit-btn {
            background: #17a2b8;
            color: white;
        }
        .delete-btn {
            background: #dc3545;
            color: white;
        }
        .edit-form {
            background: #e8f4f8;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        .form-group {
            margin-bottom: 10px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #444;
            font-size: 12px;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 13px;
        }
        .submit-btns {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        .btn-small {
            padding: 8px 15px;
            font-size: 13px;
        }
        .create-admin-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            border: 1px solid #e9ecef;
        }
        .current-user {
            background: #e8f5e8;
            border-left: 4px solid #28a745;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="logo">School<span>Results</span>System</div>
            <nav>
                <ul>
                    <li><a href="dashboard.php" aria-current="page">Dashboard</a></li>
                    <li><a href="add-class.php">Add Class</a></li>
                    <li><a href="add-student.php">Add Student</a></li>
                    <li><a href="manage-students.php">Manage Students</a></li>
                    <li><a href="add-subject.php">Add Subject</a></li>
                    <li><a href="manage-subjects.php">Manage Subjects</a></li>
                    <li><a href="add-result.php">Add Result</a></li>
                    <li><a href="class-results.php">Class Results</a></li>
                    <li><a href="manage-admins.php">Manage Admins</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Manage Admin Accounts</h2>
            </div>
            
            <?php if ($message): ?>
                <div style="background: #e8f5e9; color: #2e7d32; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div style="background: #ffebee; color: #c62828; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <!-- Create New Admin Form -->
            <div class="create-admin-form">
                <h3 style="margin: 0 0 15px 0; color: #1a2a6c;">Create New Admin Account</h3>
                <form method="POST">
                    <input type="hidden" name="create_admin" value="1">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="new_username">Username *</label>
                            <input type="text" id="new_username" name="new_username" required placeholder="Enter unique username">
                        </div>
                        
                        <div class="form-group">
                            <label for="new_name">Full Name *</label>
                            <input type="text" id="new_name" name="new_name" required placeholder="Enter full name">
                        </div>
                        
                        <div class="form-group">
                            <label for="new_role">Role *</label>
                            <select id="new_role" name="new_role" required>
                                <option value="admin">Super Admin</option>
                                <option value="teacher">Teacher</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">Password *</label>
                            <input type="password" id="new_password" name="new_password" required placeholder="Enter password">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn" style="width: 100%;">Create Admin Account</button>
                </form>
            </div>
            
            <!-- Admin List -->
            <h3 style="color: #1a2a6c; margin: 20px 0 15px;">Existing Admin Accounts (<?php echo count($admins); ?>)</h3>
            
            <?php if (empty($admins)): ?>
                <p style="text-align: center; padding: 20px; color: #666;">
                    No admin accounts found.
                </p>
            <?php else: ?>
                <?php foreach ($admins as $admin): ?>
                    <div class="admin-card <?php echo ($admin['id'] == $_SESSION['user_id']) ? 'current-user' : ''; ?>">
                        <div class="admin-header">
                            <div>
                                <h4 style="margin: 0; color: #1a2a6c;"><?php echo htmlspecialchars($admin['name']); ?></h4>
                                <p style="margin: 5px 0 0; color: #666; font-size: 14px;">
                                    <strong>Username:</strong> <?php echo htmlspecialchars($admin['username']); ?> | 
                                    <strong>Role:</strong> <?php echo ($admin['role'] === 'admin') ? 'Super Admin' : 'Teacher'; ?>
                                    <?php if ($admin['id'] == $_SESSION['user_id']): ?>
                                        <span style="background: #28a745; color: white; padding: 2px 6px; border-radius: 4px; font-size: 11px; margin-left: 10px;">
                                            Current User
                                        </span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="admin-actions">
                                <button type="button" class="edit-btn" onclick="toggleEditForm(<?php echo $admin['id']; ?>)">Edit</button>
                                <?php if ($admin['id'] != $_SESSION['user_id']): ?>
                                    <a href="?delete=<?php echo $admin['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this admin account? This action cannot be undone!')">Delete</a>
                                <?php else: ?>
                                    <button class="delete-btn" disabled title="Cannot delete your own account">Delete</button>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Edit Form (Hidden by default) -->
                        <div id="edit_form_<?php echo $admin['id']; ?>" class="edit-form" style="display: none;">
                            <form method="POST">
                                <input type="hidden" name="update_admin" value="1">
                                <input type="hidden" name="admin_id" value="<?php echo $admin['id']; ?>">
                                
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label for="username_<?php echo $admin['id']; ?>">Username *</label>
                                        <input type="text" id="username_<?php echo $admin['id']; ?>" name="username" value="<?php echo htmlspecialchars($admin['username']); ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="name_<?php echo $admin['id']; ?>">Full Name *</label>
                                        <input type="text" id="name_<?php echo $admin['id']; ?>" name="name" value="<?php echo htmlspecialchars($admin['name']); ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="role_<?php echo $admin['id']; ?>">Role *</label>
                                        <select id="role_<?php echo $admin['id']; ?>" name="role" required>
                                            <option value="admin" <?php echo ($admin['role'] === 'admin') ? 'selected' : ''; ?>>Super Admin</option>
                                            <option value="teacher" <?php echo ($admin['role'] === 'teacher') ? 'selected' : ''; ?>>Teacher</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="password_<?php echo $admin['id']; ?>">Password (Optional)</label>
                                        <input type="password" id="password_<?php echo $admin['id']; ?>" name="password" placeholder="Leave blank to keep current password">
                                        <p style="font-size: 11px; color: #666; margin-top: 5px;">
                                            Enter new password only if you want to change it
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="submit-btns">
                                    <button type="button" class="btn" style="background: #6c757d;" onclick="toggleEditForm(<?php echo $admin['id']; ?>)">Cancel</button>
                                    <button type="submit" class="btn btn-small" style="background: #28a745;">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleEditForm(adminId) {
            const form = document.getElementById('edit_form_' + adminId);
            if (form.style.display === 'block') {
                form.style.display = 'none';
            } else {
                form.style.display = 'block';
            }
        }
        
        // Auto-hide edit forms when clicking outside
        document.addEventListener('click', function(event) {
            const editForms = document.querySelectorAll('.edit-form');
            editForms.forEach(form => {
                if (form.style.display === 'block' && !form.contains(event.target) && !event.target.classList.contains('edit-btn')) {
                    form.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>