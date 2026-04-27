<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

if (!isLoggedIn() || !isAdmin()) {
    header("Location: ../index.php");
    exit();
}

$message = '';
if ($_POST) {
    try {
        $stmt = $pdo->prepare("INSERT INTO classes (class_name, description) VALUES (?, ?)");
        $stmt->execute([$_POST['class_name'], $_POST['description']]);
        $message = "Class added successfully!";
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $message = "Error: Class name already exists!";
        } else {
            $message = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Class - Student Result System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
    <header>
        <div class="container">
            <div class="logo">Student<span>Result</span>System</div>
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
                <h2 class="card-title">Add New Class</h2>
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
                    <label for="class_name">Class Name *</label>
                    <input type="text" id="class_name" name="class_name" required placeholder="e.g., Class 9, Grade 10">
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3" placeholder="Optional description"></textarea>
                </div>

                <button type="submit" class="btn">Add Class</button>
            </form>
        </div>
    </div>
</body>

</html>