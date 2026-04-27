<?php
require_once 'includes/functions.php';

$student = null;
$error = '';

if ($_POST && isset($_POST['roll_no'])) {
    $roll_no = trim($_POST['roll_no']);
    if (!empty($roll_no)) {
        $student = getStudentResultByRollNo($roll_no);
        if (!$student) {
            $error = "Student not found with roll number: " . htmlspecialchars($roll_no);
        }
    } else {
        $error = "Please enter a roll number";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Result - School Results System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="logo">School<span>Results</span>System</div>
        </div>
    </header>

    <div class="container">
        <div class="login-container">
            <h2 style="text-align: center; margin-bottom: 25px; color: #1a2a6c;">Check Your Result</h2>
            
            <?php if ($error): ?>
                <div style="background: #ffebee; color: #c62828; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="roll_no">Enter Your Roll Number</label>
                    <input type="text" id="roll_no" name="roll_no" required placeholder="e.g., S1001">
                </div>
                <button type="submit" class="btn btn-block">View Result</button>
            </form>
            
            <?php if ($student): ?>
                <div style="margin-top: 20px; text-align: center;">
                    <a href="student/result.php?roll_no=<?php echo urlencode($student['roll_no']); ?>" class="btn" style="background: #4CAF50;">
                        View Full Result
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>