<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || (!isAdmin() && !isTeacher())) {
    header("Location: ../index.php");
    exit();
}

$message = '';
$print_result = null;
$print_student = null;

// Handle result saving AND total marks updates
if ($_POST && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_results') {
        try {
            $student_id = $_POST['student_id'] ?? null;
            $exam_date = $_POST['exam_date'] ?? null;
            $exam_type = $_POST['exam_type'] ?? null;

            if (!$student_id || !$exam_date || !$exam_type) {
                throw new Exception("Please fill in all required fields.");
            }

            // First, update total marks for subjects if needed
            $subjects = $_POST['subjects'] ?? [];
            $new_total_marks = $_POST['new_total_marks'] ?? [];

            foreach ($subjects as $subject_id) {
                if (isset($new_total_marks[$subject_id]) && $new_total_marks[$subject_id] != '') {
                    $total_marks = floatval($new_total_marks[$subject_id]);
                    if ($total_marks > 0) {
                        $update_stmt = $pdo->prepare("UPDATE subjects SET total_marks = ? WHERE id = ?");
                        $update_stmt->execute([$total_marks, $subject_id]);
                    }
                }
            }

            // Then save the results
            $marks = $_POST['marks'] ?? [];

            foreach ($subjects as $subject_id) {
                if (isset($marks[$subject_id]) && $marks[$subject_id] !== '') {
                    $marks_obtained = floatval($marks[$subject_id]);

                    // Get current total marks for validation
                    $subject = getSubjectById($subject_id);
                    $total_marks = $subject['total_marks'];

                    if ($marks_obtained > $total_marks) {
                        throw new Exception("Marks obtained cannot exceed total marks (" . $total_marks . ") for subject: " . $subject['subject_name']);
                    }

                    $check_stmt = $pdo->prepare("
                        SELECT id FROM results 
                        WHERE student_id = ? AND subject_id = ? AND exam_type = ? AND exam_date = ?
                    ");
                    $check_stmt->execute([$student_id, $subject_id, $exam_type, $exam_date]);

                    if ($check_stmt->rowCount() == 0) {
                        $stmt = $pdo->prepare("
                            INSERT INTO results (student_id, subject_id, marks_obtained, exam_type, exam_date) 
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$student_id, $subject_id, $marks_obtained, $exam_type, $exam_date]);
                    } else {
                        $update_stmt = $pdo->prepare("
                            UPDATE results 
                            SET marks_obtained = ? 
                            WHERE student_id = ? AND subject_id = ? AND exam_type = ? AND exam_date = ?
                        ");
                        $update_stmt->execute([$marks_obtained, $student_id, $subject_id, $exam_type, $exam_date]);
                    }
                }
            }
            $message = "Results and total marks updated successfully!";
        } catch (Exception $e) {
            $message = "Error: " . $e->getMessage();
        } catch (PDOException $e) {
            $message = "Database Error: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'print_result') {
        // Handle print request
        $print_student_id = $_POST['print_student_id'];
        $print_exam_type = $_POST['print_exam_type'];
        $print_exam_date = $_POST['print_exam_date'];
        $print_result = getStudentCompleteResult($print_student_id, $print_exam_type, $print_exam_date);
        $print_student = getStudentById($print_student_id);
    }
}

// Function to get student's complete result for printing
function getStudentCompleteResult($student_id, $exam_type, $exam_date)
{
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT r.*, s.name as student_name, s.roll_no, sub.subject_name, sub.subject_code, sub.total_marks, c.class_name,
               (r.marks_obtained / sub.total_marks) * 100 as percentage
        FROM results r
        JOIN students s ON r.student_id = s.id
        JOIN subjects sub ON r.subject_id = sub.id
        JOIN classes c ON sub.class_id = c.id
        WHERE r.student_id = ? AND r.exam_type = ? AND r.exam_date = ?
        ORDER BY sub.subject_name
    ");
    $stmt->execute([$student_id, $exam_type, $exam_date]);
    return $stmt->fetchAll();
}

// Function to get subject count for a student/exam
function getSubjectCount($student_id, $exam_type, $exam_date)
{
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_subjects,
               SUM(r.marks_obtained) as total_obtained,
               SUM(sub.total_marks) as total_possible,
               (SUM(r.marks_obtained) / SUM(sub.total_marks)) * 100 as overall_percentage
        FROM results r
        JOIN subjects sub ON r.subject_id = sub.id
        WHERE r.student_id = ? AND r.exam_type = ? AND r.exam_date = ?
    ");
    $stmt->execute([$student_id, $exam_type, $exam_date]);
    return $stmt->fetch();
}

// Function to calculate grade
function calculateGrade($percentage)
{
    if ($percentage >= 90) return 'A+ (Distinction)';
    elseif ($percentage >= 80) return 'A (First Class)';
    elseif ($percentage >= 70) return 'B (First Class)';
    elseif ($percentage >= 60) return 'C (Second Class)';
    elseif ($percentage >= 50) return 'D (Pass)';
    elseif ($percentage >= 40) return 'E (Pass)';
    else return 'F (Fail)';
}

$classes = getAllClasses();
$selected_class = null;
$selected_section = null;
$students = [];
$subjects = [];
$recent_results = [];
$search_query = '';

// Handle form submissions
if ($_POST) {
    if (isset($_POST['class_id']) && !isset($_POST['action'])) {
        $selected_class = $_POST['class_id'];
        $selected_section = $_POST['section_filter'] ?? null;
        $students = $selected_section ? getStudentsByClassAndSection($selected_class, $selected_section) : getStudentsByClass($selected_class);
        $subjects = getSubjectsByClassAndSection($selected_class, $selected_section);
        $search_query = $_POST['search'] ?? '';
        $recent_results = getRecentResultsByClass($selected_class, $search_query, 24);
    } elseif (isset($_POST['search']) || isset($_POST['clear_search'])) {
        $selected_class = $_POST['current_class'] ?? null;
        $selected_section = $_POST['current_section'] ?? null;
        if ($selected_class) {
            $students = $selected_section ? getStudentsByClassAndSection($selected_class, $selected_section) : getStudentsByClass($selected_class);
            $subjects = getSubjectsByClassAndSection($selected_class, $selected_section);
            $search_query = $_POST['search'] ?? '';
            $recent_results = getRecentResultsByClass($selected_class, $search_query, 24);
        }
    }
}
?>

<?php if ($print_result): ?>
    <!-- Print View - This is what gets converted to PDF -->
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Result - <?php echo htmlspecialchars($print_student['name']); ?></title>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: white;
                margin: 0;
                padding: 20px;
                font-size: 14px;
            }

            .result-container {
                max-width: 800px;
                margin: 0 auto;
                border: 2px solid #1a2a6c;
                padding: 30px;
                border-radius: 10px;
                background: white;
            }

            .result-header {
                text-align: center;
                margin-bottom: 25px;
                border-bottom: 3px solid #1a2a6c;
                padding-bottom: 20px;
            }

            .result-header h1 {
                color: #1a2a6c;
                margin: 0;
                font-size: 24px;
            }

            .result-header p {
                margin: 5px 0 0;
                color: #666;
                font-size: 14px;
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

            .student-info div {
                display: flex;
                flex-direction: column;
            }

            .student-info strong {
                color: #1a2a6c;
                font-size: 13px;
            }

            .result-table {
                width: 100%;
                border-collapse: collapse;
                margin: 15px 0;
            }

            .result-table th,
            .result-table td {
                border: 1px solid #ddd;
                padding: 10px;
                text-align: left;
            }

            .result-table th {
                background-color: #1a2a6c;
                color: white;
                font-weight: bold;
                font-size: 13px;
            }

            .result-table tr:nth-child(even) {
                background-color: #f8f9fa;
            }

            .result-total {
                text-align: right;
                margin-top: 15px;
                padding: 15px;
                background: #e8f5e9;
                border-radius: 6px;
                border: 2px solid #4caf50;
            }

            .result-total .total-row {
                display: flex;
                justify-content: space-between;
                margin: 8px 0;
                font-size: 15px;
                font-weight: bold;
            }

            .grade-display {
                text-align: center;
                padding: 12px;
                margin: 15px 0;
                background: #fff3cd;
                border: 2px solid #ffc107;
                border-radius: 6px;
                font-weight: bold;
                font-size: 18px;
                color: #856404;
            }

            .signature {
                text-align: right;
                margin-top: 30px;
                padding-top: 15px;
                border-top: 1px solid #ddd;
            }

            .no-print {
                text-align: center;
                margin: 20px 0;
            }

            .no-print button {
                padding: 10px 20px;
                background: #1a2a6c;
                color: white;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-size: 15px;
                margin: 0 8px;
            }

            .no-print button:hover {
                background: #0d1a4d;
            }
        </style>
        <!-- Include jsPDF and html2canvas -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    </head>

    <body>
        <div id="pdf-content">
            <div class="result-container">
                <div class="result-header">
                    <h1>SCHOOL RESULTS SYSTEM</h1>
                    <p>Academic Performance Report</p>
                </div>

                <div class="student-info">
                    <div>
                        <strong>Student Name</strong>
                        <span><?php echo htmlspecialchars($print_student['name']); ?></span>
                    </div>
                    <div>
                        <strong>Roll Number</strong>
                        <span><?php echo htmlspecialchars($print_student['roll_no']); ?></span>
                    </div>
                    <div>
                        <strong>Class</strong>
                        <span><?php echo htmlspecialchars($print_student['class_name']); ?></span>
                    </div>
                    <div>
                        <strong>Section</strong>
                        <span><?php echo htmlspecialchars($print_student['section']); ?></span>
                    </div>
                    <div>
                        <strong>Exam Type</strong>
                        <span><?php echo htmlspecialchars($print_result[0]['exam_type']); ?></span>
                    </div>
                    <div>
                        <strong>Exam Date</strong>
                        <span><?php echo date('F j, Y', strtotime($print_result[0]['exam_date'])); ?></span>
                    </div>
                </div>

                <!-- Results Table -->
                <table class="result-table">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Code</th>
                            <th>Obtained</th>
                            <th>Total</th>
                            <th>Percentage</th>
                            <th>Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $total_obtained = 0;
                        $total_possible = 0;
                        foreach ($print_result as $result):
                            $total_obtained += $result['marks_obtained'];
                            $total_possible += $result['total_marks'];
                            $subject_percentage = ($result['marks_obtained'] / $result['total_marks']) * 100;
                            $subject_grade = calculateGrade($subject_percentage);
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($result['subject_name']); ?></td>
                                <td><?php echo htmlspecialchars($result['subject_code']); ?></td>
                                <td><?php echo $result['marks_obtained']; ?></td>
                                <td><?php echo $result['total_marks']; ?></td>
                                <td><?php echo number_format($subject_percentage, 2); ?>%</td>
                                <td><?php echo $subject_grade; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if ($total_possible > 0): ?>
                    <?php
                    $overall_percentage = ($total_obtained / $total_possible) * 100;
                    $overall_grade = calculateGrade($overall_percentage);
                    ?>
                    <div class="grade-display">
                        Overall Grade: <?php echo $overall_grade; ?>
                    </div>

                    <div class="result-total">
                        <div class="total-row">
                            <span>Total Marks Obtained:</span>
                            <span><?php echo $total_obtained; ?></span>
                        </div>
                        <div class="total-row">
                            <span>Total Possible Marks:</span>
                            <span><?php echo $total_possible; ?></span>
                        </div>
                        <div class="total-row" style="color: #2e7d32; font-size: 16px;">
                            <span>Overall Percentage:</span>
                            <span><?php echo number_format($overall_percentage, 2); ?>%</span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="signature">
                    <p><strong>Principal's Signature</strong></p>
                    <p>Date: <?php echo date('F j, Y'); ?></p>
                </div>
            </div>
        </div>

        <div class="no-print">
            <button onclick="window.print()">🖨️ Print Result</button>
            <button onclick="downloadPDF()">📥 Download PDF</button>
            <button onclick="window.location.href='add-result.php'">⬅️ Back to Results</button>
        </div>

        <script>
            // Initialize jsPDF
            const {
                jsPDF
            } = window.jspdf;

            function downloadPDF() {
                const element = document.getElementById('pdf-content');

                html2canvas(element).then(canvas => {
                    const imgData = canvas.toDataURL('image/png');
                    const pdf = new jsPDF('p', 'mm', 'a4');
                    const imgWidth = 210; // A4 width in mm
                    const pageHeight = 297; // A4 height in mm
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

                    const filename = 'result_<?php echo htmlspecialchars($print_student['name']); ?>_<?php echo htmlspecialchars($print_result[0]['exam_type']); ?>_<?php echo date('Y-m-d', strtotime($print_result[0]['exam_date'])); ?>.pdf';
                    pdf.save(filename);
                });
            }
        </script>
    </body>

    </html>

<?php else: ?>
    <!-- Main Add Result Page -->
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Add Result - School Results System</title>
        <link rel="stylesheet" href="../assets/css/style.css">
        <style>
            .total-marks-selector {
                display: flex;
                align-items: center;
                gap: 8px;
                margin: 10px 0;
                padding: 12px;
                background: #f8f9fa;
                border-radius: 6px;
                flex-wrap: wrap;
            }

            .total-marks-btn {
                padding: 8px 16px;
                background: #e9ecef;
                border: 1px solid #ced4da;
                border-radius: 6px;
                cursor: pointer;
                font-size: 14px;
                font-weight: bold;
                transition: all 0.2s;
                min-width: 60px;
                text-align: center;
            }

            .total-marks-btn:hover {
                background: #dee2e6;
            }

            .total-marks-btn.active {
                background: #1a2a6c;
                color: white;
                border-color: #1a2a6c;
            }

            .custom-total-input {
                padding: 8px 12px;
                border: 1px solid #ced4da;
                border-radius: 6px;
                font-size: 14px;
                width: 100px;
                text-align: center;
            }

            .subject-card {
                border: 1px solid #e9ecef;
                border-radius: 10px;
                padding: 20px;
                margin-bottom: 20px;
                background: #fafafa;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            }

            .percentage-display {
                background: #e8f5e8;
                padding: 12px;
                border-radius: 8px;
                font-weight: bold;
                color: #2e7d32;
                font-size: 18px;
                margin-top: 15px;
                text-align: center;
                border: 2px solid #4caf50;
            }

            .recent-results-section {
                margin-top: 30px;
                border-top: 2px solid #e9ecef;
                padding-top: 20px;
            }

            .recent-results-card {
                background: #f8f9fa;
                border-left: 4px solid #28a745;
                padding: 15px;
                margin-bottom: 15px;
                border-radius: 6px;
            }

            .search-bar {
                display: flex;
                gap: 10px;
                margin: 15px 0;
            }

            .search-bar input {
                flex: 1;
                padding: 10px 15px;
                border: 1px solid #ced4da;
                border-radius: 6px;
                font-size: 16px;
            }

            .search-bar button {
                padding: 10px 20px;
                background: #1a2a6c;
                color: white;
                border: none;
                border-radius: 6px;
                cursor: pointer;
                font-size: 16px;
                font-weight: bold;
            }

            .marks-input-container {
                margin-top: 15px;
                padding: 15px;
                background: #e3f2fd;
                border-radius: 8px;
            }

            .marks-input-label {
                font-weight: bold;
                margin-bottom: 8px;
                color: #1a2a6c;
            }

            .marks-input {
                padding: 10px;
                border: 1px solid #2196f3;
                border-radius: 6px;
                font-size: 16px;
                width: 180px;
            }

            .print-download-btns {
                display: flex;
                gap: 10px;
                margin-top: 10px;
            }

            .print-btn,
            .download-btn {
                padding: 8px 15px;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                font-size: 14px;
                font-weight: bold;
            }

            .print-btn {
                background: #28a745;
                color: white;
            }

            .download-btn {
                background: #007bff;
                color: white;
            }

            /* Handwritten style format */
            .handwritten-result {
                font-family: 'Courier New', monospace;
                font-size: 16px;
                line-height: 1.6;
                background: #f8f9fa;
                padding: 20px;
                border-radius: 8px;
                border: 1px solid #e9ecef;
                margin-bottom: 20px;
            }

            .handwritten-result .header-row {
                display: flex;
                justify-content: space-between;
                align-items: start;
                margin-bottom: 15px;
            }

            .handwritten-result .student-info {
                flex: 1;
            }

            .handwritten-result .action-buttons {
                text-align: right;
                margin-left: 20px;
            }

            .handwritten-result .details-section {
                margin-top: 10px;
                padding-left: 20px;
                border-left: 3px solid #1a2a6c;
            }

            .handwritten-result .all-details-link {
                background: none;
                border: none;
                color: #1a2a6c;
                text-decoration: underline;
                cursor: pointer;
                padding: 0;
                font-size: 14px;
                font-family: 'Courier New', monospace;
            }
        </style>
        <!-- Include jsPDF and html2canvas -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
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
                    <h2 class="card-title">Add/Update Student Results</h2>
                </div>

                <?php if ($message): ?>
                    <div style="background: <?php echo strpos($message, 'Error') !== false ? '#ffebee' : '#e8f5e9'; ?>; 
                                color: <?php echo strpos($message, 'Error') !== false ? '#c62828' : '#2e7d32'; ?>; 
                                padding: 15px; border-radius: 8px; margin-bottom: 25px; border: 1px solid <?php echo strpos($message, 'Error') !== false ? '#f44336' : '#4caf50'; ?>;">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="class_form">
                    <div class="form-group">
                        <label for="class_id">Select Class *</label>
                        <select id="class_id" name="class_id" onchange="this.form.submit()" required style="padding: 12px; font-size: 16px;">
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" <?php echo ($selected_class == $class['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['class_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($selected_class): ?>
                        <div class="form-group">
                            <label for="section_filter">Filter by Section (Optional):</label>
                            <select id="section_filter" name="section_filter" onchange="this.form.submit()" style="padding: 12px; font-size: 16px;">
                                <option value="">All Sections</option>
                                <?php
                                $sections = getClassSections($selected_class);
                                foreach ($sections as $section): ?>
                                    <option value="<?php echo $section; ?>" <?php echo ($selected_section == $section) ? 'selected' : ''; ?>>
                                        Section <?php echo $section; ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php
                                $common_sections = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
                                foreach ($common_sections as $sec) {
                                    if (!in_array($sec, $sections)) {
                                        echo '<option value="' . $sec . '"' . ($selected_section == $sec ? ' selected' : '') . '>Section ' . $sec . '</option>';
                                    }
                                }
                                ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </form>

                <?php if ($selected_class): ?>
                    <?php if (empty($students)): ?>
                        <div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin: 25px 0; border: 1px solid #ffe082;">
                            No students found in this class/section. Please add students first.
                        </div>
                    <?php elseif (empty($subjects)): ?>
                        <div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin: 25px 0; border: 1px solid #ffe082;">
                            No subjects found for this class/section. Please add subjects first.
                        </div>
                    <?php else: ?>
                        <form method="POST" id="resultsForm">
                            <input type="hidden" name="action" value="save_results">
                            <input type="hidden" name="class_id" value="<?php echo $selected_class; ?>">
                            <input type="hidden" name="current_section" value="<?php echo $selected_section; ?>">

                            <div class="form-group">
                                <label for="student_id">Select Student *</label>
                                <select id="student_id" name="student_id" required style="padding: 12px; font-size: 16px;">
                                    <option value="">Select Student</option>
                                    <?php foreach ($students as $student): ?>
                                        <option value="<?php echo $student['id']; ?>">
                                            <?php echo htmlspecialchars($student['roll_no'] . ' - ' . $student['name'] . ' (Sec: ' . $student['section'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="exam_type">Exam Type *</label>
                                <select id="exam_type" name="exam_type" required style="padding: 12px; font-size: 16px;">
                                    <option value="Final Exam">Final Exam</option>
                                    <option value="Mid Term">Mid Term</option>
                                    <option value="Unit Test">Unit Test</option>
                                    <option value="Assignment">Assignment</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="exam_date">Exam Date *</label>
                                <input type="date" id="exam_date" name="exam_date" value="<?php echo date('Y-m-d'); ?>" required style="padding: 12px; font-size: 16px;">
                            </div>

                            <h3 style="margin: 30px 0 20px; color: #1a2a6c; font-size: 24px;">Set Total Marks & Enter Results</h3>

                            <?php foreach ($subjects as $subject): ?>
                                <div class="subject-card">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                                        <div>
                                            <h4 style="margin: 0; color: #1a2a6c; font-size: 20px;"><?php echo htmlspecialchars($subject['subject_name']); ?></h4>
                                            <p style="margin: 8px 0 0; color: #666; font-size: 14px;">
                                                <strong>Code:</strong> <?php echo htmlspecialchars($subject['subject_code']); ?>
                                            </p>
                                            <p style="margin: 5px 0 0; color: #666; font-size: 14px;">
                                                <strong>Current Total:</strong> <?php echo $subject['total_marks']; ?> marks
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Total Marks Selector - Predefined + Custom -->
                                    <div class="total-marks-selector">
                                        <strong style="font-weight: bold; font-size: 16px;">Total Marks:</strong>

                                        <!-- Predefined buttons -->
                                        <?php foreach ([0, 25, 30, 40, 50, 70, 80, 100] as $total): ?>
                                            <button type="button"
                                                class="total-marks-btn <?php echo ($total == $subject['total_marks']) ? 'active' : ''; ?>"
                                                onclick="setTotalMarks(<?php echo $subject['id']; ?>, <?php echo $total; ?>)">
                                                <?php echo $total; ?>
                                            </button>
                                        <?php endforeach; ?>

                                        <!-- Custom input -->
                                        <input type="number"
                                            step="0.01"
                                            class="custom-total-input"
                                            id="total_custom_<?php echo $subject['id']; ?>"
                                            value="<?php echo $subject['total_marks']; ?>"
                                            min="0"
                                            placeholder="Custom"
                                            oninput="setTotalMarks(<?php echo $subject['id']; ?>, this.value)"
                                            style="font-weight: bold;">
                                    </div>

                                    <!-- Marks Obtained Input -->
                                    <div class="marks-input-container">
                                        <div class="marks-input-label">Marks Obtained:</div>
                                        <input type="number"
                                            step="0.01"
                                            id="marks_<?php echo $subject['id']; ?>"
                                            name="marks[<?php echo $subject['id']; ?>]"
                                            min="0"
                                            max="<?php echo $subject['total_marks']; ?>"
                                            placeholder="Enter marks obtained"
                                            oninput="updatePercentage(<?php echo $subject['id']; ?>)"
                                            class="marks-input">
                                    </div>

                                    <div class="percentage-display" id="percentage_<?php echo $subject['id']; ?>">
                                        0.00%
                                    </div>

                                    <input type="hidden" name="subjects[]" value="<?php echo $subject['id']; ?>">
                                    <input type="hidden" name="new_total_marks[<?php echo $subject['id']; ?>]" id="new_total_<?php echo $subject['id']; ?>" value="<?php echo $subject['total_marks']; ?>">
                                </div>
                            <?php endforeach; ?>

                            <button type="submit" class="btn" style="margin-top: 30px; width: 100%; padding: 15px; font-size: 18px; font-weight: bold;">
                                Save Results & Total Marks
                            </button>
                        </form>
                    <?php endif; ?>

                    <!-- Recent Results Section (Handwritten Format) -->
                    <div class="recent-results-section">
                        <h3 style="color: #1a2a6c; margin-bottom: 20px; font-size: 22px;">
                            Recent Results (Last 24 Hours) - <?php echo htmlspecialchars(getClassById($selected_class)['class_name']); ?> <?php echo $selected_section ? 'Section ' . $selected_section : ''; ?>
                        </h3>

                        <form method="POST" class="search-bar">
                            <input type="hidden" name="current_class" value="<?php echo $selected_class; ?>">
                            <input type="hidden" name="current_section" value="<?php echo $selected_section; ?>">
                            <input type="text" name="search" placeholder="Search by name, roll no, subject, or date..." value="<?php echo htmlspecialchars($search_query); ?>">
                            <button type="submit">Search</button>
                            <button type="submit" name="clear_search" value="1">Clear</button>
                        </form>

                        <?php if (empty($recent_results)): ?>
                            <p style="text-align: center; padding: 30px; color: #666; font-size: 18px;">
                                No recent results found.
                            </p>
                        <?php else: ?>
                            <div class="recent-results-list">
                                <?php foreach ($recent_results as $result): ?>
                                    <?php
                                    // Get complete subject count and totals for this student/exam
                                    $summary = getSubjectCount($result['student_id'], $result['exam_type'], $result['exam_date']);
                                    $subject_count = $summary['total_subjects'] ?? 1;
                                    $total_obtained = $summary['total_obtained'] ?? $result['marks_obtained'];
                                    $total_possible = $summary['total_possible'] ?? $result['total_marks'];
                                    $overall_percentage = $summary['overall_percentage'] ?? $result['percentage'];
                                    $grade = calculateGrade($overall_percentage);
                                    ?>

                                    <div class="handwritten-result">
                                        <div class="header-row">
                                            <div class="student-info">
                                                <strong>Name:</strong> <?php echo htmlspecialchars($result['student_name']); ?><br>
                                                <strong>Class:</strong> <?php echo htmlspecialchars($result['class_name']); ?> &nbsp; <strong>Sec:</strong> <?php echo htmlspecialchars($result['section']); ?>
                                            </div>
                                            <div class="action-buttons">
                                                <form method="POST" style="display: inline; margin-right: 10px;">
                                                    <input type="hidden" name="action" value="print_result">
                                                    <input type="hidden" name="print_student_id" value="<?php echo $result['student_id']; ?>">
                                                    <input type="hidden" name="print_exam_type" value="<?php echo $result['exam_type']; ?>">
                                                    <input type="hidden" name="print_exam_date" value="<?php echo $result['exam_date']; ?>">
                                                    <button type="submit" class="print-btn" style="padding: 5px 10px; font-size: 12px;">
                                                        Print
                                                    </button>
                                                </form>
                                                <form method="POST" style="display: inline;" action="add-result.php?download=1">
                                                    <input type="hidden" name="action" value="print_result">
                                                    <input type="hidden" name="print_student_id" value="<?php echo $result['student_id']; ?>">
                                                    <input type="hidden" name="print_exam_type" value="<?php echo $result['exam_type']; ?>">
                                                    <input type="hidden" name="print_exam_date" value="<?php echo $result['exam_date']; ?>">
                                                    <button type="submit" class="download-btn" style="padding: 5px 10px; font-size: 12px;">
                                                        Download PDF
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="details-section">
                                            <strong>Exam:</strong> <?php echo htmlspecialchars($result['exam_type']); ?><br>
                                            <strong>Date:</strong> <?php echo date('M j, Y', strtotime($result['exam_date'])); ?> &nbsp; <small><?php echo date('H:i:s', strtotime($result['created_at'])); ?></small><br>
                                            <strong>Grade:</strong> <?php echo $grade; ?><br>
                                            <strong>Sub:</strong> Total <?php echo $subject_count; ?><br>
                                            <strong>Marks:</strong> <?php echo number_format($total_obtained, 2); ?>/<?php echo number_format($total_possible, 2); ?> (<?php echo number_format($overall_percentage, 1); ?>%)<br>
                                            <strong>All Details</strong> →
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="print_result">
                                                <input type="hidden" name="print_student_id" value="<?php echo $result['student_id']; ?>">
                                                <input type="hidden" name="print_exam_type" value="<?php echo $result['exam_type']; ?>">
                                                <input type="hidden" name="print_exam_date" value="<?php echo $result['exam_date']; ?>">
                                                <button type="submit" class="all-details-link">
                                                    View All Subjects
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <script>
            function setTotalMarks(subjectId, total) {
                const totalValue = parseFloat(total);
                if (isNaN(totalValue) || totalValue < 0) return;

                // Update custom input
                document.getElementById('total_custom_' + subjectId).value = totalValue;

                // Update hidden field for form submission
                document.getElementById('new_total_' + subjectId).value = totalValue;

                // Update max attribute for marks input
                document.getElementById('marks_' + subjectId).max = totalValue;

                // Update button active state
                const buttons = document.querySelectorAll('.total-marks-btn');
                buttons.forEach(btn => {
                    const btnValue = parseInt(btn.textContent);
                    if (btnValue === totalValue) {
                        btn.classList.add('active');
                    } else {
                        btn.classList.remove('active');
                    }
                });

                // Update percentage display
                updatePercentage(subjectId);
            }

            function updatePercentage(subjectId) {
                const marksInput = document.getElementById('marks_' + subjectId);
                const percentageDisplay = document.getElementById('percentage_' + subjectId);
                const currentTotal = parseFloat(document.getElementById('new_total_' + subjectId).value);
                const markValue = parseFloat(marksInput.value);

                if (!isNaN(markValue) && markValue >= 0 && markValue <= currentTotal && currentTotal > 0) {
                    const percentage = (markValue / currentTotal) * 100;
                    percentageDisplay.textContent = percentage.toFixed(2) + '%';
                } else if (currentTotal === 0 && markValue === 0) {
                    percentageDisplay.textContent = '0.00%';
                } else {
                    percentageDisplay.textContent = '0.00%';
                }
            }

            // Initialize percentage displays
            document.addEventListener('DOMContentLoaded', function() {
                const subjects = document.querySelectorAll('.subject-card');
                subjects.forEach(card => {
                    const subjectId = card.querySelector('input[name^="marks"]').id.split('_')[1];
                    updatePercentage(subjectId);
                });
            });
        </script>
    </body>

    </html>
<?php endif; ?>