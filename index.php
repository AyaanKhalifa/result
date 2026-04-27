<?php
require_once 'includes/auth.php';

// Fetch classes for student form
$classes = [];
try {
    $stmt = $pdo->query("SELECT id, class_name FROM classes ORDER BY id");
    $classes = $stmt->fetchAll();
} catch (Exception $e) {
    $classes = [];
}

$error = '';
if ($_POST) {
    if (isset($_POST['admin_login'])) {
        if (login($_POST['username'], $_POST['password'], false)) {
            header("Location: admin/dashboard.php");
            exit();
        } else {
            $error = "Invalid username or password";
        }
    } else {
        if (login(
            $_POST['roll_no'],
            $_POST['password'],
            true,
            $_POST['class_id'] ?? null,
            $_POST['section'] ?? null
        )) {
            header("Location: student/dashboard.php");
            exit();
        } else {
            $error = "Invalid roll number, class, section, or password";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Student Result Management System</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #0f0c29;
            position: relative;
            overflow: hidden;
        }

        .video-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: -2;
        }

        .logo {
            text-align: center;
            margin-bottom: 25px;
        }

        .logo h1 {
            font-size: 2.5rem;
            color: white;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }

        .logo h1 span {
            color: #4fc3f7;
            text-shadow: 0 0 6px rgba(79, 195, 247, 0.6);
        }

        .login-container {
            width: 90%;
            max-width: 420px;
            padding: 35px 30px;
            border-radius: 20px;
            background: transparent; /* ✅ FULLY TRANSPARENT */
            box-shadow: 
                0 8px 32px rgba(0, 0, 0, 0.4),
                0 0 15px rgba(79, 195, 247, 0.2); /* Soft blue glow */
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: white;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .login-container:hover {
            transform: translateY(-2px);
            box-shadow: 
                0 12px 40px rgba(0, 0, 0, 0.5),
                0 0 20px rgba(79, 195, 247, 0.3);
        }

        .tabs {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 25px;
        }

        .tab-btn {
            background: transparent;
            border: none;
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.1rem;
            font-weight: 500;
            padding: 8px 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            border-bottom: 2px solid transparent;
        }

        .tab-btn.active {
            color: white;
            border-bottom: 2px solid #4fc3f7;
            text-shadow: 0 0 4px rgba(79, 195, 247, 0.5);
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.95);
            letter-spacing: 0.3px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(0, 0, 0, 0.3); /* Semi-transparent black for contrast */
            color: white;
            font-size: 1rem;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #4fc3f7;
            box-shadow: 0 0 8px rgba(79, 195, 247, 0.4);
        }

        .form-group input::placeholder {
            color: rgba(255, 255, 255, 0.6);
            font-style: italic;
        }

        .form-group select {
            color: white;
        }

        .form-group select option {
            color: black;
            background: white;
        }

        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #1a2a6c, #0d1b4d);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .btn:hover {
            background: linear-gradient(135deg, #0d1b4d, #0a143a);
            transform: translateY(-1px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.3);
        }

        .error {
            background: rgba(244, 67, 54, 0.15);
            color: #ff7961;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
            border-left: 4px solid #ff7961;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }

        #student-form, #admin-form {
            display: none;
        }

        #student-form.active, #admin-form.active {
            display: block;
        }

        @media (max-width: 500px) {
            .login-container {
                padding: 25px 20px;
            }
            .logo h1 {
                font-size: 2rem;
            }
            .form-group input,
            .form-group select {
                padding: 10px 12px;
            }
        }
    </style>
</head>
<body>
    <video autoplay muted loop playsinline class="video-bg">
        <source src="videos/stu2.mp4" type="video/mp4">
        Your browser does not support the video tag.
    </video>

    <div class="login-container">
        <div class="logo">
            <h1>Student <span>Result</span> System</h1>
        </div>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="tabs">
            <button class="tab-btn active" data-target="student">Student</button>
            <button class="tab-btn" data-target="admin">Admin / Teacher</button>
        </div>

        <form id="student-form" class="active" method="POST">
            <div class="form-group">
                <label for="roll_no">Roll Number</label>
                <input type="text" id="roll_no" name="roll_no" required placeholder="e.g., S1001">
            </div>
            <div class="form-group">
                <label for="class_id">Class</label>
                <select name="class_id" id="class_id" required>
                    <option value="">-- Select Class --</option>
                    <?php foreach ($classes as $cls): ?>
                        <option value="<?= htmlspecialchars($cls['id']) ?>"><?= htmlspecialchars($cls['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="section">Section</label>
                <input type="text" id="section" name="section" maxlength="10" required placeholder="e.g., A, B">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn">Login as Student</button>
        </form>

        <form id="admin-form" method="POST">
            <input type="hidden" name="admin_login" value="1">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required placeholder="Enter username">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn">Login as Admin/Teacher</button>
        </form>
    </div>

    <script>
        document.querySelectorAll('.tab-btn').forEach(button => {
            button.addEventListener('click', () => {
                document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
                document.querySelectorAll('#student-form, #admin-form').forEach(form => form.classList.remove('active'));

                button.classList.add('active');
                const target = button.getAttribute('data-target');
                if (target === 'student') {
                    document.getElementById('student-form').classList.add('active');
                } else {
                    document.getElementById('admin-form').classList.add('active');
                }
            });
        });
    </script>
</body>
</html>