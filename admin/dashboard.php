<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || (!isAdmin() && !isTeacher())) {
    header("Location: ../index.php", true, 302);
    exit();
}

// Efficient stats fetching
$stats = [
    'classes'   => $pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn() ?: 0,
    'students'  => $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn() ?: 0,
    'subjects'  => $pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn() ?: 0,
    'results'   => $pdo->query("SELECT COUNT(*) FROM results")->fetchColumn() ?: 0,
];

$username = htmlspecialchars($_SESSION['username'] ?? 'User');
$is_admin = isAdmin();
$role_label = $is_admin ? 'Super Admin' : 'Teacher';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard • School Results System</title>
    <link rel="stylesheet" href="../assets/css/style.css" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" />
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --primary-dark: #3a0ca3;
            --accent: #f72585;
            --success: #4cc9f0;
            --bg: #0d0d1a;
            --card-bg: rgba(255, 255, 255, 0.08);
            --card-border: rgba(255, 255, 255, 0.12);
            --text: #f8f9fa;
            --text-light: #a9b7d0;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            --glow: 0 0 20px rgba(67, 97, 238, 0.4);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            color: var(--text);
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        body::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, transparent 20%, var(--bg) 100%);
            z-index: -1;
        }

        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        /* Header */
        header {
            padding: 1.5rem 0;
            backdrop-filter: blur(12px);
            background: rgba(13, 13, 26, 0.7);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid var(--card-border);
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(90deg, var(--primary), var(--success));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        nav ul {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            list-style: none;
        }

        nav a {
            color: var(--text-light);
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        nav a:hover,
        nav a[aria-current="page"] {
            color: white;
            background: var(--card-bg);
            transform: translateY(-2px);
        }

        /* Main Content */
        main {
            padding: 2rem 0 4rem;
        }

        /* Welcome Banner - Glass Card */
        .welcome-banner {
            background: var(--card-bg);
            backdrop-filter: blur(16px);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2.5rem;
            box-shadow: var(--shadow), var(--glow);
            position: relative;
            overflow: hidden;
        }

        .welcome-banner::before {
            content: "";
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, var(--primary) 0%, transparent 70%);
            opacity: 0.15;
            border-radius: 50%;
        }

        .welcome-banner h1 {
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
            background: linear-gradient(90deg, #fff, var(--success));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .welcome-banner p {
            margin: 0.4rem 0;
            color: var(--text-light);
            font-size: 1.05rem;
        }

        /* Section Headers */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 2.5rem 0 1.5rem;
        }

        .section-title {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(90deg, var(--text), var(--primary-light));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Stats Grid - 3D Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.8rem;
            margin-bottom: 3rem;
            perspective: 1000px;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 2rem 1.5rem;
            text-align: center;
            box-shadow: var(--shadow);
            backdrop-filter: blur(12px);
            transform-style: preserve-3d;
            transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--success));
        }

        .stat-card:hover {
            transform: translateY(-10px) rotateX(5deg);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4), var(--glow);
        }

        .stat-value {
            font-size: 2.8rem;
            font-weight: 800;
            background: linear-gradient(90deg, var(--primary-light), var(--success));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0.75rem 0;
            line-height: 1;
        }

        .stat-label {
            font-size: 1.1rem;
            color: var(--text-light);
            font-weight: 600;
        }

        /* Actions Grid */
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 1.8rem;
        }

        .action-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            box-shadow: var(--shadow);
            backdrop-filter: blur(12px);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .action-card::before {
            content: "";
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--success), var(--accent));
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.4s ease;
        }

        .action-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 18px 35px rgba(0, 0, 0, 0.45), 0 0 25px rgba(67, 97, 238, 0.3);
            border-color: rgba(255, 255, 255, 0.25);
        }

        .action-card:hover::before {
            transform: scaleX(1);
        }

        .action-icon {
            font-size: 3rem;
            margin-bottom: 1.2rem;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .action-title {
            font-size: 1.3rem;
            font-weight: 700;
            margin: 0.6rem 0;
            color: white;
        }

        .action-desc {
            font-size: 0.95rem;
            color: var(--text-light);
            margin-bottom: 1.2rem;
            line-height: 1.5;
        }

        .btn {
            display: inline-block;
            padding: 0.7rem 1.6rem;
            background: linear-gradient(90deg, var(--primary), var(--primary-dark));
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.4);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(67, 97, 238, 0.6);
            background: linear-gradient(90deg, var(--primary-light), var(--primary));
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stats-grid,
            .actions-grid {
                grid-template-columns: 1fr;
            }

            .welcome-banner h1 {
                font-size: 1.8rem;
            }

            nav ul {
                flex-direction: column;
                align-items: flex-start;
            }

            .logo {
                text-align: center;
                margin-bottom: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .stat-value {
                font-size: 2.2rem;
            }
            .action-icon {
                font-size: 2.4rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="logo">School<span>Results</span>System</div>
            <nav aria-label="Main navigation">
                <ul>
                    <li><a href="dashboard.php" aria-current="page">Dashboard</a></li>
                    <li><a href="add-class.php">Add Class</a></li>
                    <li><a href="add-student.php">Add Student</a></li>
                    <li><a href="manage-students.php">Manage Students</a></li>
                    <li><a href="add-subject.php">Add Subject</a></li>
                    <li><a href="manage-subjects.php">Manage Subjects</a></li> <!-- Added -->
                    <li><a href="add-result.php">Add Result</a></li>
                    <li><a href="class-results.php">Class Results</a></li>
                    <?php if ($is_admin): ?>
                        <li><a href="manage-admins.php">Manage Admins</a></li>
                    <?php endif; ?>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <!-- Welcome Section -->
        <section class="welcome-banner" role="banner">
            <h1>Welcome back, <?= $username ?>!</h1>
            <p><strong>Role:</strong> <?= $role_label ?></p>
            <p>Manage your school’s academic records with elegance and precision.</p>
        </section>

        <!-- Quick Stats -->
        <section>
            <div class="section-header">
                <h2 class="section-title">System Overview</h2>
            </div>
            <div class="stats-grid" role="region" aria-label="System statistics">
                <div class="stat-card">
                    <div class="stat-value"><?= number_format($stats['classes']) ?></div>
                    <div class="stat-label">Classes</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= number_format($stats['students']) ?></div>
                    <div class="stat-label">Students</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= number_format($stats['subjects']) ?></div>
                    <div class="stat-label">Subjects</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= number_format($stats['results']) ?></div>
                    <div class="stat-label">Results</div>
                </div>
            </div>
        </section>

        <!-- Quick Actions -->
        <section>
            <div class="section-header">
                <h2 class="section-title">Quick Actions</h2>
            </div>
            <div class="actions-grid" role="region" aria-label="Quick navigation actions">
                <?php
                $actions = [
                    ['📚', 'Add Class', 'Create a new class', 'add-class.php'],
                    ['🎓', 'Add Student', 'Enroll a new student', 'add-student.php'],
                    ['👥', 'Manage Students', 'Edit or delete student records', 'manage-students.php'],
                    ['📖', 'Add Subject', 'Create a new subject', 'add-subject.php'],
                    ['🗂️', 'Manage Subjects', 'Edit or delete subjects', 'manage-subjects.php'], // Added
                    ['📊', 'Add Result', 'Enter exam results', 'add-result.php'],
                    ['🔍', 'Class Results', 'View results by class', 'class-results.php'],
                ];

                if ($is_admin) {
                    $actions[] = ['⚙️', 'Manage Admins', 'Admin account management', 'manage-admins.php'];
                }

                foreach ($actions as [$icon, $title, $desc, $url]) {
                    echo <<<HTML
                    <div class="action-card">
                        <div class="action-icon">{$icon}</div>
                        <h3 class="action-title">{$title}</h3>
                        <p class="action-desc">{$desc}</p>
                        <a href="{$url}" class="btn">Go to {$title}</a>
                    </div>
                    HTML;
                }
                ?>
            </div>
        </section>
    </main>
</body>
</html>