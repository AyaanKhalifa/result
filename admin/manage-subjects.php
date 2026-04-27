<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || (!isAdmin() && !isTeacher())) {
    header("Location: ../index.php");
    exit();
}

$message = '';
$error = '';

// Handle Delete Subject
if (isset($_GET['delete'])) {
    try {
        $subject_id = intval($_GET['delete']);
        $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
        $stmt->execute([$subject_id]);
        $message = "Subject deleted successfully!";
    } catch(PDOException $e) {
        $error = "Error deleting subject: " . $e->getMessage();
    }
}

// Handle Update Subject
if ($_POST && isset($_POST['update_subject'])) {
    try {
        $subject_id = intval($_POST['subject_id']);
        $subject_code = trim($_POST['subject_code']);
        $subject_name = trim($_POST['subject_name']);
        $class_id = intval($_POST['class_id']);
        $section = !empty($_POST['section']) ? trim($_POST['section']) : null;
        
        if (empty($subject_code) || empty($subject_name) || empty($class_id)) {
            throw new Exception("Please fill in all required fields.");
        }
        
        // Check if subject code is unique (excluding current subject)
        $stmt = $pdo->prepare("SELECT id FROM subjects WHERE subject_code = ? AND class_id = ? AND section <=> ? AND id != ?");
        $stmt->execute([$subject_code, $class_id, $section, $subject_id]);
        if ($stmt->rowCount() > 0) {
            throw new Exception("Subject code already exists for this class/section combination!");
        }
        
        $update_stmt = $pdo->prepare("
            UPDATE subjects 
            SET subject_code = ?, subject_name = ?, class_id = ?, section = ?
            WHERE id = ?
        ");
        $update_stmt->execute([$subject_code, $subject_name, $class_id, $section, $subject_id]);
        $message = "Subject updated successfully!";
    } catch(Exception $e) {
        $error = "Error: " . $e->getMessage();
    } catch(PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
}

$classes = getAllClasses();
$selected_class = null;
$subjects = [];
$search_query = '';

// Handle Search and Class Filtering
if ($_POST && isset($_POST['search_subjects'])) {
    $selected_class = $_POST['class_filter'] ?? null;
    $search_query = trim($_POST['search'] ?? '');
    
    // Build query based on filters
    $sql = "
        SELECT s.*, c.class_name,
               CASE 
                   WHEN s.section IS NULL THEN 'All Sections'
                   ELSE CONCAT('Section ', s.section)
               END as section_display
        FROM subjects s
        JOIN classes c ON s.class_id = c.id 
        WHERE 1=1
    ";
    $params = [];
    
    if ($selected_class) {
        $sql .= " AND s.class_id = ?";
        $params[] = $selected_class;
    }
    
    if (!empty($search_query)) {
        $sql .= " AND (s.subject_name LIKE ? OR s.subject_code LIKE ? OR c.class_name LIKE ?)";
        $search_param = '%' . $search_query . '%';
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $sql .= " ORDER BY c.class_name, s.section IS NULL DESC, s.section, s.subject_name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $subjects = $stmt->fetchAll();
} elseif (isset($_GET['class_id'])) {
    $selected_class = intval($_GET['class_id']);
    $subjects = getAllSubjectsByClass($selected_class);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subjects - School Results System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .subject-card {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background: #fafafa;
        }
        .subject-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e9ecef;
        }
        .subject-actions {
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
                <h2 class="card-title">Manage Subjects</h2>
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
                <input type="hidden" name="search_subjects" value="1">
                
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
            </form>
            
            <form method="POST" class="search-bar">
                <input type="hidden" name="search_subjects" value="1">
                <input type="hidden" name="class_filter" value="<?php echo $selected_class; ?>">
                <input type="text" name="search" placeholder="Search by subject name, code, or class..." value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit">Search</button>
                <button type="submit" name="clear_search" value="1">Clear</button>
            </form>
            
            <?php if (empty($subjects)): ?>
                <div style="text-align: center; padding: 30px; color: #666;">
                    <?php if ($selected_class || $search_query): ?>
                        <p>No subjects found matching your criteria.</p>
                        <p><a href="manage-subjects.php" class="btn" style="display: inline-block; margin-top: 10px;">View All Subjects</a></p>
                    <?php else: ?>
                        <p>No subjects available. <a href="add-subject.php">Add your first subject</a>.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div style="margin-top: 20px;">
                    <h3 style="color: #1a2a6c; margin-bottom: 15px;">
                        <?php 
                        if ($selected_class) {
                            $class_info = getClassById($selected_class);
                            echo "Subjects in " . htmlspecialchars($class_info['class_name']);
                        } else {
                            echo "All Subjects";
                        }
                        ?>
                        (<?php echo count($subjects); ?> subjects found)
                    </h3>
                    
                    <?php foreach ($subjects as $subject): ?>
                        <div class="subject-card">
                            <div class="subject-header">
                                <div>
                                    <h4 style="margin: 0; color: #1a2a6c;"><?php echo htmlspecialchars($subject['subject_name']); ?></h4>
                                    <p style="margin: 5px 0 0; color: #666; font-size: 14px;">
                                        <strong>Code:</strong> <?php echo htmlspecialchars($subject['subject_code']); ?> | 
                                        <strong>Class:</strong> <?php echo htmlspecialchars($subject['class_name']); ?> | 
                                        <strong>Section:</strong> <?php echo htmlspecialchars($subject['section_display']); ?>
                                    </p>
                                </div>
                                <div class="subject-actions">
                                    <button type="button" class="edit-btn" onclick="toggleEditForm(<?php echo $subject['id']; ?>)">Edit</button>
                                    <a href="?delete=<?php echo $subject['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this subject?')">Delete</a>
                                </div>
                            </div>
                            
                            <!-- Edit Form (Hidden by default) -->
                            <div id="edit_form_<?php echo $subject['id']; ?>" class="edit-form" style="display: none;">
                                <form method="POST">
                                    <input type="hidden" name="update_subject" value="1">
                                    <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">
                                    
                                    <div class="form-grid">
                                        <div class="form-group">
                                            <label for="subject_code_<?php echo $subject['id']; ?>">Subject Code *</label>
                                            <input type="text" id="subject_code_<?php echo $subject['id']; ?>" name="subject_code" value="<?php echo htmlspecialchars($subject['subject_code']); ?>" required>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="subject_name_<?php echo $subject['id']; ?>">Subject Name *</label>
                                            <input type="text" id="subject_name_<?php echo $subject['id']; ?>" name="subject_name" value="<?php echo htmlspecialchars($subject['subject_name']); ?>" required>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="class_id_<?php echo $subject['id']; ?>">Class *</label>
                                            <select id="class_id_<?php echo $subject['id']; ?>" name="class_id" required>
                                                <?php foreach ($classes as $class): ?>
                                                    <option value="<?php echo $class['id']; ?>" <?php echo ($subject['class_id'] == $class['id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($class['class_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="section_<?php echo $subject['id']; ?>">Section</label>
                                            <select id="section_<?php echo $subject['id']; ?>" name="section">
                                                <option value="">All Sections</option>
                                                <?php 
                                                $sections = getClassSections($subject['class_id']);
                                                foreach ($sections as $section): ?>
                                                    <option value="<?php echo $section; ?>" <?php echo ($subject['section'] == $section) ? 'selected' : ''; ?>>
                                                        Section <?php echo $section; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                                <?php 
                                                $common_sections = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
                                                foreach ($common_sections as $sec) {
                                                    if (!in_array($sec, $sections)) {
                                                        echo '<option value="' . $sec . '"' . ($subject['section'] == $sec ? ' selected' : '') . '>Section ' . $sec . '</option>';
                                                    }
                                                }
                                                ?>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="submit-btns">
                                        <button type="button" class="btn" style="background: #6c757d;" onclick="toggleEditForm(<?php echo $subject['id']; ?>)">Cancel</button>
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
        function toggleEditForm(subjectId) {
            const form = document.getElementById('edit_form_' + subjectId);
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