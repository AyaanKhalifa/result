<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$student = null;
$roll_no = '';
$is_public = isset($_GET['roll_no']);

if ($is_public) {
    $roll_no = $_GET['roll_no'];
    $student = getStudentResultByRollNo($roll_no);
} elseif (isLoggedIn() && $_SESSION['role'] === 'student') {
    $student = getStudentById($_SESSION['user_id']);
    $roll_no = $student['roll_no'] ?? '';
} else {
    header("Location: ../index.php");
    exit();
}

if (!$student) {
    die("Student not found.");
}

// Fetch all results
$all_results = getResultsByStudent($student['id']);
$overall_stats = getStudentOverallPercentage($student['id']);

// Apply filters
$filtered_results = $all_results;
if (isset($_GET['exam_type']) && $_GET['exam_type'] !== '') {
    $filtered_results = array_filter($filtered_results, fn($r) => $r['exam_type'] === $_GET['exam_type']);
}
if (isset($_GET['from_date']) && $_GET['from_date'] !== '') {
    $from = strtotime($_GET['from_date']);
    $filtered_results = array_filter($filtered_results, fn($r) => strtotime($r['exam_date']) >= $from);
}
if (isset($_GET['to_date']) && $_GET['to_date'] !== '') {
    $to = strtotime($_GET['to_date']) + 86399;
    $filtered_results = array_filter($filtered_results, fn($r) => strtotime($r['exam_date']) <= $to);
}
$filtered_results = array_values($filtered_results);

// Group by exam_type + exam_date
$grouped_results = [];
foreach ($filtered_results as $r) {
    $key = $r['exam_type'] . '|' . $r['exam_date'];
    $grouped_results[$key][] = $r;
}

// Helper: calculate grade
function calculateGrade($percentage) {
    if ($percentage >= 90) return 'A+ (Distinction)';
    if ($percentage >= 80) return 'A (First Class)';
    if ($percentage >= 70) return 'B (First Class)';
    if ($percentage >= 60) return 'C (Second Class)';
    if ($percentage >= 50) return 'D (Pass)';
    if ($percentage >= 40) return 'E (Pass)';
    return 'F (Fail)';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Result - <?php echo htmlspecialchars($student['name']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background: #f5f7fa;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .no-print {
            margin-bottom: 20px;
            text-align: right;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            margin: 0 5px;
            background: #1a2a6c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            border: none;
            cursor: pointer;
        }
        .btn:hover { background: #0d1a4d; }
        .btn-print { background: #28a745; }
        .btn-pdf { background: #d32f2f; }
        .filter-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        .filter-box label {
            margin-right: 10px;
            font-weight: bold;
        }
        .filter-box select, .filter-box input {
            padding: 8px;
            margin: 5px 10px 5px 0;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        .result-card {
            background: white;
            margin: 25px 0;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            page-break-inside: avoid;
        }
        .result-header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #1a2a6c;
            padding-bottom: 15px;
        }
        .result-header h1 {
            color: #1a2a6c;
            margin: 0;
        }
        .student-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 6px;
        }
        .student-info div strong { color: #1a2a6c; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 12px; text-align: left; border: 1px solid #ddd; }
        th { background: #1a2a6c; color: white; }
        tr:nth-child(even) { background: #f8f9fa; }
        .overall-percentage {
            text-align: center;
            font-size: 1.3em;
            font-weight: bold;
            color: #2e7d32;
            margin: 20px 0;
            padding: 15px;
            background: #e8f5e9;
            border-radius: 8px;
            border: 2px solid #4caf50;
        }
        .grade-display {
            text-align: center;
            padding: 12px;
            margin: 15px 0;
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 6px;
            font-weight: bold;
            color: #856404;
        }
        .signature {
            text-align: right;
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
        }
        @media print {
            body { background: white; }
            .no-print, .filter-box { display: none !important; }
            .result-card {
                box-shadow: none;
                border: 2px solid #1a2a6c;
            }
            .result-card { page-break-inside: avoid; }
            .result-card + .result-card { page-break-before: always; }
        }
    </style>
    <!-- jsPDF + html2canvas for PDF download -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
</head>
<body>
    <div class="container">
        <?php if (!$is_public): ?>
        <div class="no-print">
            <a href="dashboard.php" class="btn">Back to Dashboard</a>
            <button onclick="window.print()" class="btn btn-print">🖨️ Print</button>
            <button onclick="downloadPDF()" class="btn btn-pdf">📥 Download PDF</button>
        </div>

        <!-- Filter Form -->
        <div class="filter-box no-print">
            <form method="GET">
                <input type="hidden" name="roll_no" value="<?php echo htmlspecialchars($roll_no); ?>">
                <label>Exam Type:</label>
                <select name="exam_type">
                    <option value="">All Exams</option>
                    <?php
                    $examTypes = array_unique(array_column($all_results, 'exam_type'));
                    foreach ($examTypes as $type): ?>
                        <option value="<?php echo htmlspecialchars($type); ?>" 
                            <?php echo (isset($_GET['exam_type']) && $_GET['exam_type'] === $type) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($type); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label>From:</label>
                <input type="date" name="from_date" value="<?php echo htmlspecialchars($_GET['from_date'] ?? ''); ?>">
                <label>To:</label>
                <input type="date" name="to_date" value="<?php echo htmlspecialchars($_GET['to_date'] ?? ''); ?>">
                <button type="submit" class="btn">Apply</button>
                <a href="?roll_no=<?php echo urlencode($roll_no); ?>" class="btn" style="background:#6c757d;">Reset</a>
            </form>
        </div>
        <?php endif; ?>

        <!-- Overall Stats (across all exams) -->
        <?php if ($overall_stats && $overall_stats['total_subjects'] > 0): ?>
            <div class="overall-percentage">
                Overall Performance: <?php echo number_format($overall_stats['overall_percentage'], 2); ?>%
                (<?php echo $overall_stats['total_obtained']; ?>/<?php echo $overall_stats['total_possible']; ?>)
            </div>
        <?php endif; ?>

        <!-- Grouped Results -->
        <?php if (empty($filtered_results)): ?>
            <div style="text-align:center; padding:40px; color:#666; font-size:1.2em;">
                No results available.
            </div>
        <?php else: ?>
            <div id="pdf-content">
                <?php foreach ($grouped_results as $exam_key => $exam_results):
                    $first = $exam_results[0];
                    $exam_type = $first['exam_type'];
                    $exam_date = $first['exam_date'];
                    $total_obtained = 0;
                    $total_possible = 0;
                    foreach ($exam_results as $r) {
                        $total_obtained += $r['marks_obtained'];
                        $total_possible += $r['total_marks'];
                    }
                    $overall_percentage = $total_possible > 0 ? ($total_obtained / $total_possible) * 100 : 0;
                    $overall_grade = calculateGrade($overall_percentage);
                ?>
                    <div class="result-card">
                        <div class="result-header">
                            <h1>SCHOOL RESULTS SYSTEM</h1>
                            <p>Academic Performance Report</p>
                        </div>
                        <div class="student-info">
                            <div><strong>Name</strong> <?php echo htmlspecialchars($student['name']); ?></div>
                            <div><strong>Roll No</strong> <?php echo htmlspecialchars($student['roll_no']); ?></div>
                            <div><strong>Class</strong> <?php echo htmlspecialchars($student['class_name']); ?></div>
                            <div><strong>Section</strong> <?php echo htmlspecialchars($student['section'] ?? 'N/A'); ?></div>
                            <div><strong>Exam Type</strong> <?php echo htmlspecialchars($exam_type); ?></div>
                            <div><strong>Exam Date</strong> <?php echo date('F j, Y', strtotime($exam_date)); ?></div>
                        </div>

                        <table>
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Code</th>
                                    <th>Obtained</th>
                                    <th>Total</th>
                                    <th>%</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($exam_results as $r):
                                    $pct = ($r['total_marks'] > 0) ? ($r['marks_obtained'] / $r['total_marks']) * 100 : 0;
                                    $grade = calculateGrade($pct);
                                ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($r['subject_name']); ?></td>
                                        <td><?php echo htmlspecialchars($r['subject_code']); ?></td>
                                        <td><?php echo $r['marks_obtained']; ?></td>
                                        <td><?php echo $r['total_marks']; ?></td>
                                        <td><?php echo number_format($pct, 2); ?>%</td>
                                        <td><?php echo $grade; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <div class="grade-display">
                            Overall Grade: <?php echo $overall_grade; ?>
                        </div>
                        <div class="overall-percentage" style="margin:15px 0;">
                            Total: <?php echo $total_obtained; ?>/<?php echo $total_possible; ?> 
                            (<?php echo number_format($overall_percentage, 2); ?>%)
                        </div>

                        <div class="signature">
                            <p><strong>Principal's Signature</strong></p>
                            <p>Date: <?php echo date('F j, Y'); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        const { jsPDF } = window.jspdf;

        function downloadPDF() {
            const content = document.getElementById('pdf-content');
            html2canvas(content).then(canvas => {
                const imgData = canvas.toDataURL('image/png');
                const pdf = new jsPDF('p', 'mm', 'a4');
                const imgWidth = 210;
                const pageHeight = 297;
                const imgHeight = canvas.height * imgWidth / canvas.width;
                let heightLeft = imgHeight;
                let position = 0;

                pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                heightLeft -= pageHeight;

                while (heightLeft >= 0) {
                    position = heightLeft - imgHeight;
                    pdf.addPage();
                    pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                    heightLeft -= pageHeight;
                }

                const filename = 'Result_<?php echo preg_replace('/[^A-Za-z0-9]/', '_', $student['name']); ?>.pdf';
                pdf.save(filename);
            });
        }
    </script>
</body>
</html>