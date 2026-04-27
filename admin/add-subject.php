<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || (!isAdmin() && !isTeacher())) {
    header("Location: ../index.php");
    exit();
}

$message = '';

// Only process POST data if the form was actually submitted for adding a subject
if ($_POST && isset($_POST['add_subject'])) {
    try {
        $subject_code = trim($_POST['subject_code'] ?? '');
        $subject_name = trim($_POST['subject_name'] ?? '');
        $class_id = intval($_POST['class_id'] ?? 0);
        $section = !empty($_POST['section']) ? trim($_POST['section']) : null;

        if (empty($subject_code) || empty($subject_name) || empty($class_id)) {
            throw new Exception("Please fill in all required fields.");
        }

        // Insert the subject with default total_marks = 100
        $stmt = $pdo->prepare("
            INSERT INTO subjects (subject_code, subject_name, class_id, section, total_marks) 
            VALUES (?, ?, ?, ?, 100.00)
        ");
        $stmt->execute([$subject_code, $subject_name, $class_id, $section]);

        if ($section) {
            $message = "Subject '$subject_name' added successfully for Class " . getClassById($class_id)['class_name'] . " Section $section!";
        } else {
            $message = "Subject '$subject_name' added successfully for all sections of Class " . getClassById($class_id)['class_name'] . "!";
        }
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $message = "Error: Subject code already exists for this class/section combination!";
        } else {
            $message = "Error: " . $e->getMessage();
        }
    } catch (Exception $e) {
        $message = "Error: " . $e->getMessage();
    }
}

// Get all classes for the dropdown
$classes = getAllClasses();
$selected_class = null;
$sections = [];

// Handle class selection (when user selects a class from dropdown)
if ($_POST && isset($_POST['class_id']) && !isset($_POST['add_subject'])) {
    $selected_class = intval($_POST['class_id']);
    $sections = getClassSections($selected_class);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Subject - School Results System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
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
                <h2 class="card-title">Add New Subject</h2>
            </div>

            <?php if ($message): ?>
                <div style="background: <?php echo strpos($message, 'Error') !== false ? '#ffebee' : '#e8f5e9'; ?>; 
                            color: <?php echo strpos($message, 'Error') !== false ? '#c62828' : '#2e7d32'; ?>; 
                            padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Class Selection Form -->
            <form method="POST" id="class_form">
                <div class="form-group">
                    <label for="class_id">Select Class *</label>
                    <select id="class_id" name="class_id" onchange="loadSections()" required>
                        <option value="">Select Class</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>" <?php echo ($selected_class == $class['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class['class_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <?php if ($selected_class): ?>
                <?php
                $class_info = getClassById($selected_class);
                ?>

                <form method="POST">
                    <input type="hidden" name="add_subject" value="1">
                    <input type="hidden" name="class_id" value="<?php echo $selected_class; ?>">

                    <div class="form-group">
                        <label for="subject_code">Subject Code *</label>
                        <input type="text" id="subject_code" name="subject_code" required placeholder="e.g., MATH10, SCI9">
                    </div>

                    <div class="form-group">
                        <label for="subject_name">Subject Name *</label>
                        <input type="text" id="subject_name" name="subject_name" required placeholder="e.g., Mathematics, Science">
                    </div>

                    <div class="form-group">
                        <label for="section">Assign to Section</label>
                        <select id="section" name="section">
                            <option value="">All Sections of <?php echo htmlspecialchars($class_info['class_name']); ?></option>
                            <?php foreach ($sections as $section): ?>
                                <option value="<?php echo $section; ?>">
                                    Section <?php echo $section; ?>
                                </option>
                            <?php endforeach; ?>
                            <?php
                            $common_sections = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
                            foreach ($common_sections as $sec) {
                                if (!in_array($sec, $sections)) {
                                    echo '<option value="' . $sec . '">Section ' . $sec . '</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>

                    <button type="submit" class="btn">Add Subject</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function loadSections() {
            const classId = document.getElementById('class_id').value;
            if (classId) {
                document.getElementById('class_form').submit();
            }
        }
    </script>
</body>

</html>