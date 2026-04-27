<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || (!isAdmin() && !isTeacher())) {
    header("Location: ../index.php");
    exit();
}

$message = '';
$error = '';

// Handle Delete Student
if (isset($_GET['delete'])) {
    try {
        $student_id = intval($_GET['delete']);
        // Check if student exists
        $student = getStudentById($student_id);
        if ($student) {
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
            $stmt->execute([$student_id]);
            $message = "Student deleted successfully!";
        } else {
            $error = "Student not found!";
        }
    } catch(PDOException $e) {
        $error = "Error deleting student: " . $e->getMessage();
    }
}

// Handle Update Student
if ($_POST && isset($_POST['update_student'])) {
    try {
        $student_id = intval($_POST['student_id']);
        $roll_no = trim($_POST['roll_no']);
        $name = trim($_POST['name']);
        $class_id = intval($_POST['class_id']);
        $section = trim($_POST['section']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $password = trim($_POST['password']);
        
        if (empty($roll_no) || empty($name) || empty($class_id) || empty($section)) {
            throw new Exception("Please fill in all required fields.");
        }
        
        // Check if roll number is unique (excluding current student)
        $stmt = $pdo->prepare("SELECT id FROM students WHERE roll_no = ? AND id != ?");
        $stmt->execute([$roll_no, $student_id]);
        if ($stmt->rowCount() > 0) {
            throw new Exception("Roll number already exists!");
        }
        
        // Build update query
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $update_stmt = $pdo->prepare("
                UPDATE students 
                SET roll_no = ?, name = ?, class_id = ?, section = ?, email = ?, phone = ?, password = ?
                WHERE id = ?
            ");
            $update_stmt->execute([$roll_no, $name, $class_id, $section, $email, $phone, $hashed_password, $student_id]);
        } else {
            $update_stmt = $pdo->prepare("
                UPDATE students 
                SET roll_no = ?, name = ?, class_id = ?, section = ?, email = ?, phone = ?
                WHERE id = ?
            ");
            $update_stmt->execute([$roll_no, $name, $class_id, $section, $email, $phone, $student_id]);
        }
        
        $message = "Student updated successfully!";
    } catch(Exception $e) {
        $error = "Error: " . $e->getMessage();
    } catch(PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
}

// Handle Search and Class Filtering
$classes = getAllClasses();
$selected_class = null;
$selected_section = null;
$students = [];
$search_query = '';

if ($_POST && isset($_POST['search_students'])) {
    $selected_class = $_POST['class_filter'] ?? null;
    $selected_section = $_POST['section_filter'] ?? null;
    $search_query = trim($_POST['search'] ?? '');
    
    // Build query based on filters
    $sql = "SELECT s.*, c.class_name FROM students s JOIN classes c ON s.class_id = c.id WHERE 1=1";
    $params = [];
    
    if ($selected_class) {
        $sql .= " AND s.class_id = ?";
        $params[] = $selected_class;
    }
    
    if ($selected_section) {
        $sql .= " AND s.section = ?";
        $params[] = $selected_section;
    }
    
    if (!empty($search_query)) {
        $sql .= " AND (s.name LIKE ? OR s.roll_no LIKE ? OR c.class_name LIKE ? OR s.section LIKE ?)";
        $search_param = '%' . $search_query . '%';
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $sql .= " ORDER BY c.class_name, s.section, s.roll_no";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll();
} elseif (isset($_GET['class_id'])) {
    // View students by class from URL
    $selected_class = intval($_GET['class_id']);
    $students = getStudentsByClass($selected_class);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - School Results System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .student-card {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background: #fafafa;
        }
        .student-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e9ecef;
        }
        .student-actions {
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
        .search-filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .search-bar {
            display: flex;
            gap: 10px;
            margin: 15px 0;
        }
        .search-bar input {
            flex: 1;
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
        }
        .search-bar button {
            padding: 8px 15px;
            background: #1a2a6c;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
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
        .password-note {
            font-size: 11px;
            color: #666;
            margin-top: 5px;
            font-style: italic;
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
                <h2 class="card-title">Manage Students</h2>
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
            
            <!-- Search and Filter Section -->
            <form method="POST" class="search-filters">
                <input type="hidden" name="search_students" value="1">
                
                <div class="form-group">
                    <label for="class_filter">Filter by Class:</label>
                    <select id="class_filter" name="class_filter" onchange="this.form.submit()">
                        <option value="">All Classes</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>" <?php echo ($selected_class == $class['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class['class_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="section_filter">Filter by Section:</label>
                    <select id="section_filter" name="section_filter" onchange="this.form.submit()">
                        <option value="">All Sections</option>
                        <?php if ($selected_class): ?>
                            <?php 
                            $sections = getClassSections($selected_class);
                            foreach ($sections as $section): ?>
                                <option value="<?php echo $section; ?>" <?php echo ($selected_section == $section) ? 'selected' : ''; ?>>
                                    <?php echo $section; ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
            </form>
            
            <form method="POST" class="search-bar">
                <input type="hidden" name="search_students" value="1">
                <input type="hidden" name="class_filter" value="<?php echo $selected_class; ?>">
                <input type="hidden" name="section_filter" value="<?php echo $selected_section; ?>">
                <input type="text" name="search" placeholder="Search by name, roll no, class, or section..." value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit">Search</button>
                <button type="submit" name="clear_search" value="1">Clear</button>
            </form>
            
            <?php if (empty($students)): ?>
                <div style="text-align: center; padding: 30px; color: #666;">
                    <?php if ($selected_class || $selected_section || $search_query): ?>
                        <p>No students found matching your criteria.</p>
                        <p><a href="manage-students.php" class="btn" style="display: inline-block; margin-top: 10px;">View All Students</a></p>
                    <?php else: ?>
                        <p>No students available. <a href="add-student.php">Add your first student</a>.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div style="margin-top: 20px;">
                    <h3 style="color: #1a2a6c; margin-bottom: 15px;">
                        <?php 
                        if ($selected_class) {
                            $class_info = getClassById($selected_class);
                            echo "Students in " . htmlspecialchars($class_info['class_name']);
                            if ($selected_section) {
                                echo " - Section " . htmlspecialchars($selected_section);
                            }
                        } else {
                            echo "All Students";
                        }
                        ?>
                        (<?php echo count($students); ?> students found)
                    </h3>
                    
                    <?php foreach ($students as $student): ?>
                        <div class="student-card">
                            <div class="student-header">
                                <div>
                                    <h4 style="margin: 0; color: #1a2a6c;"><?php echo htmlspecialchars($student['name']); ?></h4>
                                    <p style="margin: 5px 0 0; color: #666; font-size: 14px;">
                                        <strong>Roll No:</strong> <?php echo htmlspecialchars($student['roll_no']); ?> | 
                                        <strong>Class:</strong> <?php echo htmlspecialchars($student['class_name']); ?> | 
                                        <strong>Section:</strong> <?php echo htmlspecialchars($student['section']); ?>
                                    </p>
                                </div>
                                <div class="student-actions">
                                    <button type="button" class="edit-btn" onclick="toggleEditForm(<?php echo $student['id']; ?>)">Edit</button>
                                    <a href="?delete=<?php echo $student['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this student? All their results will be permanently deleted!')">Delete</a>
                                </div>
                            </div>
                            
                            <div style="display: flex; gap: 20px; font-size: 13px;">
                                <?php if (!empty($student['email'])): ?>
                                    <div><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($student['phone'])): ?>
                                    <div><strong>Phone:</strong> <?php echo htmlspecialchars($student['phone']); ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Edit Form (Hidden by default) -->
                            <div id="edit_form_<?php echo $student['id']; ?>" class="edit-form" style="display: none;">
                                <form method="POST">
                                    <input type="hidden" name="update_student" value="1">
                                    <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                    
                                    <div class="form-grid">
                                        <div class="form-group">
                                            <label for="roll_no_<?php echo $student['id']; ?>">Roll Number *</label>
                                            <input type="text" id="roll_no_<?php echo $student['id']; ?>" name="roll_no" value="<?php echo htmlspecialchars($student['roll_no']); ?>" required>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="name_<?php echo $student['id']; ?>">Full Name *</label>
                                            <input type="text" id="name_<?php echo $student['id']; ?>" name="name" value="<?php echo htmlspecialchars($student['name']); ?>" required>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="class_id_<?php echo $student['id']; ?>">Class *</label>
                                            <select id="class_id_<?php echo $student['id']; ?>" name="class_id" required>
                                                <?php foreach ($classes as $class): ?>
                                                    <option value="<?php echo $class['id']; ?>" <?php echo ($student['class_id'] == $class['id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($class['class_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="section_<?php echo $student['id']; ?>">Section *</label>
                                            <select id="section_<?php echo $student['id']; ?>" name="section" required>
                                                <option value="A" <?php echo ($student['section'] == 'A') ? 'selected' : ''; ?>>A</option>
                                                <option value="B" <?php echo ($student['section'] == 'B') ? 'selected' : ''; ?>>B</option>
                                                <option value="C" <?php echo ($student['section'] == 'C') ? 'selected' : ''; ?>>C</option>
                                                <option value="D" <?php echo ($student['section'] == 'D') ? 'selected' : ''; ?>>D</option>
                                                <option value="E" <?php echo ($student['section'] == 'E') ? 'selected' : ''; ?>>E</option>
                                                <option value="F" <?php echo ($student['section'] == 'F') ? 'selected' : ''; ?>>F</option>
                                                <option value="G" <?php echo ($student['section'] == 'G') ? 'selected' : ''; ?>>G</option>
                                                <option value="H" <?php echo ($student['section'] == 'H') ? 'selected' : ''; ?>>H</option>
                                                <option value="I" <?php echo ($student['section'] == 'I') ? 'selected' : ''; ?>>I</option>
                                                <option value="J" <?php echo ($student['section'] == 'J') ? 'selected' : ''; ?>>J</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="email_<?php echo $student['id']; ?>">Email</label>
                                            <input type="email" id="email_<?php echo $student['id']; ?>" name="email" value="<?php echo htmlspecialchars($student['email']); ?>">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="phone_<?php echo $student['id']; ?>">Phone</label>
                                            <input type="text" id="phone_<?php echo $student['id']; ?>" name="phone" value="<?php echo htmlspecialchars($student['phone']); ?>">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="password_<?php echo $student['id']; ?>">Password (Optional)</label>
                                            <input type="password" id="password_<?php echo $student['id']; ?>" name="password" placeholder="Leave blank to keep current password">
                                            <div class="password-note">
                                                Enter new password only if you want to change it
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="submit-btns">
                                        <button type="button" class="btn" style="background: #6c757d;" onclick="toggleEditForm(<?php echo $student['id']; ?>)">Cancel</button>
                                        <button type="submit" class="btn btn-small" style="background: #28a745;">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleEditForm(studentId) {
            const form = document.getElementById('edit_form_' + studentId);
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