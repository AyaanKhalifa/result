<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

$student = getStudentById($_SESSION['user_id']);
$results = getResultsByStudent($_SESSION['user_id']);
$overall_stats = getStudentOverallPercentage($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Results - School Results System</title>
    <style>
        /* ===== Base & Reset ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            color: #f0f4f8;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
            background: #000;
            line-height: 1.6;
        }

        /* ===== Background Video ===== */
        .video-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: -2;
            background-color: #000;
        }

        /* Improved overlay for consistent contrast */
        .content-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.65); /* Solid dark tint for readability */
            z-index: -1;
            pointer-events: none;
        }

        /* ===== Layout ===== */
        .container {
            max-width: 920px;
            margin: 0 auto;
            padding: 0 20px;
        }

        main {
            padding-top: 180px;    /* Increased from 160px for better clearance */
            /* padding-bottom: 40px; */
        }

        /* ===== Header - Fixed at Top ===== */
        header {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 100;
            padding: 20px 0;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 800;
            color: white;
            text-shadow: 0 1px 3px rgba(0,0,0,0.5);
        }

        .logo span {
            color: #81c784;
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 16px;
        }

        nav a {
            text-decoration: none;
            color: white;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 6px;
            transition: background 0.2s, color 0.2s;
            background: rgba(255,255,255,0.1);
        }

        nav a:hover,
        nav a:focus {
            background: rgba(129, 199, 132, 0.3);
            color: #e8f5e9;
            outline: 2px solid rgba(129, 199, 132, 0.5);
            outline-offset: 2px;
        }

        /* ===== Content Cards ===== */
        .card, .result-card {
            background: rgba(10, 25, 47, 0.85); /* Slightly more opaque */
            border-radius: 16px;
            padding: 28px;
            margin-bottom: 28px;
            border: 1px solid rgba(100, 200, 150, 0.15);
            backdrop-filter: blur(0);
        }

        /* ✅ FIX: Prevent first card from being covered by fixed header */
        .card:first-of-type {
            margin-top: 20px;
        }

        .card-title {
            font-size: 1.65rem;
            margin-bottom: 22px;
            color: #bbdefb;
            font-weight: 700;
        }

        .result-info p,
        .result-card p {
            margin: 10px 0;
            font-size: 1.05rem;
        }

        .result-info strong,
        .result-card strong {
            color: #e0f7fa;
        }

        .result-header {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 16px;
        }

        .result-card h3 {
            color: #b3e5fc;
            margin: 0;
            font-size: 1.3rem;
        }

        .result-card {
            border-left: 4px solid #81c784;
        }

        .overall-percentage {
            color: #a5d6a7;
            font-weight: 700;
            font-size: 1.25rem;
        }

        .no-results {
            text-align: center;
            padding: 36px 20px;
            color: #90caf9;
            font-style: italic;
            font-size: 1.15rem;
        }

        /* ===== Footer ===== */
        footer {
            text-align: center;
            padding: 20px;
            color: #90caf9;
            background: rgba(10, 20, 30, 0.6);
            margin-top: 30px;
            border-radius: 12px;
            font-size: 0.95rem;
        }

        /* ===== Responsive ===== */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 16px;
            }

            nav ul {
                justify-content: center;
            }

            main {
                padding-top: 180px;
            }

            .result-header,
            .result-card > div[style*="flex"] {
                flex-direction: column;
                gap: 12px;
            }

            .card, .result-card {
                padding: 22px;
            }
        }
    </style>
</head>
<body>
    <!-- Background Video -->
    <video autoplay muted loop playsinline class="video-bg">
        <source src="../videos/stu.mp4" type="video/mp4">
        <!-- Fallback image -->
        <img src="../assets/images/bg-fallback.jpg" alt="" style="width:100%; height:100%; object-fit:cover;">
    </video>

    <div class="content-overlay"></div>

    <header>
        <div class="container header-content">
            <div class="logo">School<span>Results</span>System</div>
            <nav>
                <ul>
                    <li><a href="result.php">My Results</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="card">
            <h1 class="card-title">Student Information</h1>
            <div class="result-info">
                <p><strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?></p>
                <p><strong>Roll Number:</strong> <?php echo htmlspecialchars($student['roll_no']); ?></p>
                <p><strong>Class:</strong> <?php echo htmlspecialchars($student['class_name']); ?></p>
                <p><strong>Section:</strong> <?php echo htmlspecialchars($student['section']); ?></p>
                
                <?php if ($overall_stats && $overall_stats['overall_percentage'] !== null): ?>
                    <p><strong>Overall Percentage:</strong> 
                        <span class="overall-percentage">
                            <?php echo number_format($overall_stats['overall_percentage'], 2); ?>%
                        </span>
                    </p>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (empty($results)): ?>
            <div class="card">
                <p class="no-results">No results available yet.</p>
            </div>
        <?php else: ?>
            <h2 style="margin: 30px 0 22px; color: #81d4fa; font-size: 1.8rem; font-weight: 700;">Your Results</h2>
            
            <?php foreach ($results as $result): ?>
                <div class="result-card">
                    <div class="result-header">
                        <div>
                            <h3><?php echo htmlspecialchars($result['subject_name']); ?></h3>
                            <p>Subject Code: <?php echo htmlspecialchars($result['subject_code']); ?></p>
                        </div>
                        <div>
                            <p><strong>Exam Date:</strong> <?php echo date('F j, Y', strtotime($result['exam_date'])); ?></p>
                        </div>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-top: 16px;">
                        <div>
                            <p><strong>Marks Obtained:</strong> <?php echo $result['marks_obtained']; ?>/<?php echo $result['total_marks']; ?></p>
                        </div>
                        <div>
                            <p><strong>Percentage:</strong> 
                                <span class="overall-percentage">
                                    <?php echo number_format($result['percentage'], 2); ?>%
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <div class="container">
        <footer>
            &copy; <?php echo date('Y'); ?> School Results System
        </footer>
    </div>
</body>
</html>