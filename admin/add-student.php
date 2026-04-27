<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || (!isAdmin() && !isTeacher())) {
    header("Location: ../index.php");
    exit();
}

$message = '';
if ($_POST) {
    try {
        // Hash the password
        $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO students (roll_no, name, class_id, section, email, phone, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['roll_no'],
            $_POST['name'],
            $_POST['class_id'],
            $_POST['section'],
            $_POST['email'],
            $_POST['phone'],
            $hashed_password
        ]);
        $message = "Student added successfully!";
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $message = "Error: Roll number already exists!";
        } else {
            $message = "Error: " . $e->getMessage();
        }
    }
}

$classes = getAllClasses();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student - School Results System</title>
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
                <h2 class="card-title">Add New Student</h2>
            </div>

            <?php if ($message): ?>
                <div style="background: <?php echo strpos($message, 'Error') !== false ? '#ffebee' : '#e8f5e9'; ?>; 
                            color: <?php echo strpos($message, 'Error') !== false ? '#c62828' : '#2e7d32'; ?>; 
                            padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="roll_no">Roll Number *</label>
                    <input type="text" id="roll_no" name="roll_no" required>
                </div>

                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" id="name" name="name" required>
                </div>

                <div class="form-group">
                    <label for="class_id">Class *</label>
                    <select id="class_id" name="class_id" required onchange="updateSectionOptions()">
                        <option value="">Select Class</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>">
                                <?php echo htmlspecialchars($class['class_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="section">Section *</label>
                    <select id="section" name="section" required>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                        <option value="E">E</option>
                        <option value="F">F</option>
                        <option value="G">G</option>
                        <option value="H">H</option>
                        <option value="I">I</option>
                        <option value="J">J</option>
                        <option value="">Custom</option>
                    </select>
                </div>

                <div class="form-group" id="custom_section_div" style="display: none;">
                    <label for="custom_section">Custom Section *</label>
                    <input type="text" id="custom_section" name="custom_section" maxlength="10" placeholder="Enter custom section (max 10 chars)">
                </div>

                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email">
                </div>

                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone">
                </div>

                <button type="submit" class="btn">Add Student</button>
            </form>
        </div>
    </div>

    <script>
        function updateSectionOptions() {
            const sectionSelect = document.getElementById('section');
            const customSectionDiv = document.getElementById('custom_section_div');
            const customSectionInput = document.getElementById('custom_section');

            sectionSelect.addEventListener('change', function() {
                if (this.value === '') {
                    customSectionDiv.style.display = 'block';
                    customSectionInput.setAttribute('name', 'section');
                    customSectionInput.required = true;
                } else {
                    customSectionDiv.style.display = 'none';
                    customSectionInput.removeAttribute('name');
                    customSectionInput.required = false;
                }
            });

            // Initialize
            if (sectionSelect.value === '') {
                customSectionDiv.style.display = 'block';
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', updateSectionOptions);
    </script>
</body>

</html>