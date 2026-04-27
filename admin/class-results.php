<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || (!isAdmin() && !isTeacher())) {
    header("Location: ../index.php");
    exit();
}

$classes = getAllClasses();
$class_results = [];
$selected_class = null;
$detailed_results = [];
$search_query = '';
$selected_section = null;
$start_date = null;
$end_date = null;
$selected_student = null;
$selected_test = null;
$test_exam_type = null;
$test_exam_date = null;

// Handle form submissions
if ($_POST) {
    if (isset($_POST['class_id'])) {
        $selected_class = $_POST['class_id'];
        $selected_section = $_POST['section_filter'] ?? null;
        $search_query = $_POST['search'] ?? '';
        $start_date = $_POST['start_date'] ?? null;
        $end_date = $_POST['end_date'] ?? null;
        $selected_student = $_POST['student_filter'] ?? null;
        $selected_test = $_POST['test_filter'] ?? null;

        if ($selected_test) {
            [$test_exam_type, $test_exam_date] = explode('|', $selected_test);
        }

        // Build query based on filters
        $sql = "
            SELECT 
                s.id as student_id,
                s.roll_no,
                s.name,
                s.section,
                c.class_name,
                COUNT(r.id) as total_subjects,
                COALESCE(SUM(r.marks_obtained), 0) as total_obtained,
                COALESCE(SUM(sub.total_marks), 0) as total_possible,
                CASE 
                    WHEN COALESCE(SUM(sub.total_marks), 0) > 0 
                    THEN (COALESCE(SUM(r.marks_obtained), 0) / COALESCE(SUM(sub.total_marks), 1)) * 100 
                    ELSE 0 
                END as overall_percentage
            FROM students s
            JOIN classes c ON s.class_id = c.id
            LEFT JOIN results r ON s.id = r.student_id
            LEFT JOIN subjects sub ON r.subject_id = sub.id
            WHERE s.class_id = ?
        ";
        $params = [$selected_class];
        
        // Date filtering
        if ($start_date || $end_date) {
            $sql .= " AND r.exam_date IS NOT NULL";
            if ($start_date) {
                $sql .= " AND r.exam_date >= ?";
                $params[] = $start_date;
            }
            if ($end_date) {
                $sql .= " AND r.exam_date <= ?";
                $params[] = $end_date;
            }
        }
        
        // Section filtering
        if ($selected_section) {
            $sql .= " AND s.section = ?";
            $params[] = $selected_section;
        }
        
        // Student filtering
        if ($selected_student) {
            $sql .= " AND s.id = ?";
            $params[] = $selected_student;
        }
        
        // Search filtering
        if (!empty($search_query)) {
            $sql .= " AND (s.name LIKE ? OR s.roll_no LIKE ?)";
            $search_param = '%' . $search_query . '%';
            $params[] = $search_param;
            $params[] = $search_param;
        }
        
        $sql .= " GROUP BY s.id, s.roll_no, s.name, s.section, c.class_name ORDER BY s.section, s.roll_no";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $class_results = $stmt->fetchAll();
        
        // Get detailed results for all students in class
        if (!empty($class_results)) {
            foreach ($class_results as $result) {
                $detailed_results[$result['student_id']] = getResultsByStudentFiltered(
                    $result['student_id'], 
                    $start_date, 
                    $end_date,
                    $test_exam_type,
                    $test_exam_date
                );
            }
        }
    }
}

// Function to get filtered results by student and date range + specific test
function getResultsByStudentFiltered($student_id, $start_date = null, $end_date = null, $exam_type = null, $exam_date = null) {
    global $pdo;
    $sql = "
        SELECT r.*, s.subject_name, s.subject_code, s.total_marks,
               (r.marks_obtained / s.total_marks) * 100 as percentage
        FROM results r 
        JOIN subjects s ON r.subject_id = s.id 
        WHERE r.student_id = ?
    ";
    $params = [$student_id];
    
    if ($start_date || $end_date) {
        if ($start_date) {
            $sql .= " AND r.exam_date >= ?";
            $params[] = $start_date;
        }
        if ($end_date) {
            $sql .= " AND r.exam_date <= ?";
            $params[] = $end_date;
        }
    }

    // Specific test filter
    if ($exam_type !== null && $exam_date !== null) {
        $sql .= " AND r.exam_type = ? AND r.exam_date = ?";
        $params[] = $exam_type;
        $params[] = $exam_date;
    }
    
    $sql .= " ORDER BY r.exam_date DESC, r.exam_type";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Get students for student filter dropdown
$students_for_filter = [];
if ($selected_class) {
    $students_for_filter = $selected_section ? 
        getStudentsByClassAndSection($selected_class, $selected_section) : 
        getStudentsByClass($selected_class);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Results - School Results System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .student-result-detail {
            display: none;
            margin-top: 15px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 5px;
            border-left: 3px solid #1a2a6c;
        }
        .toggle-btn, .student-action-btn {
            background: #1a2a6c;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
            margin: 2px;
        }
        .toggle-btn:hover, .student-action-btn:hover {
            background: #0d1a4d;
        }
        .search-filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .date-filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .search-bar {
            display: flex;
            gap: 10px;
            margin: 15px 0;
        }
        .search-bar input, .search-bar select {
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
        .result-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .result-table th, .result-table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        .result-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #1a2a6c;
        }
        .result-table tbody tr:hover {
            background-color: #f5f7fa;
        }
        .grade-cell {
            font-weight: bold;
        }
        .grade-a-plus { color: #2e7d32; }
        .grade-a { color: #388e3c; }
        .grade-b { color: #689f38; }
        .grade-c { color: #f57c00; }
        .grade-d { color: #e65100; }
        .grade-e { color: #d32f2f; }
        .grade-f { color: #c62828; }
        .section-header {
            background: #e3f2fd;
            padding: 10px 15px;
            margin: 20px 0 10px;
            border-radius: 5px;
            font-weight: bold;
            color: #1a2a6c;
        }
        .print-download-btns {
            display: flex;
            gap: 15px;
            margin: 20px 0;
            justify-content: flex-end;
        }
        .print-btn, .download-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 15px;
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
        .filter-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border: 1px solid #e9ecef;
        }
        .filter-title {
            margin: 0 0 15px 0;
            color: #1a2a6c;
            font-size: 18px;
        }
        .student-actions {
            display: flex;
            gap: 5px;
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
                <h2 class="card-title">Class-wise Results</h2>
            </div>
            
            <!-- Filter Section -->
            <div class="filter-section">
                <h3 class="filter-title">Filter Results</h3>
                
                <form method="POST" class="search-filters">
                    <div class="form-group">
                        <label for="class_id">Select Class *</label>
                        <select id="class_id" name="class_id" required onchange="this.form.submit()">
                            <option value="">Choose a class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" <?php echo ($selected_class == $class['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['class_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($selected_class): ?>
                        <div class="form-group">
                            <label for="section_filter">Section</label>
                            <select id="section_filter" name="section_filter" onchange="this.form.submit()">
                                <option value="">All Sections</option>
                                <?php 
                                $sections = getClassSections($selected_class);
                                foreach ($sections as $section): ?>
                                    <option value="<?php echo $section; ?>" <?php echo ($selected_section == $section) ? 'selected' : ''; ?>>
                                        Section <?php echo $section; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="student_filter">Student</label>
                            <select id="student_filter" name="student_filter" onchange="this.form.submit()">
                                <option value="">All Students</option>
                                <?php foreach ($students_for_filter as $student): ?>
                                    <option value="<?php echo $student['id']; ?>" <?php echo ($selected_student == $student['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($student['roll_no'] . ' - ' . $student['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if ($selected_student && !empty($detailed_results[$selected_student])): ?>
                            <div class="form-group">
                                <label for="test_filter">Select Test</label>
                                <select id="test_filter" name="test_filter" onchange="this.form.submit()">
                                    <option value="">All Tests</option>
                                    <?php
                                    $unique_tests = [];
                                    foreach ($detailed_results[$selected_student] as $res) {
                                        $key = $res['exam_type'] . '|' . $res['exam_date'];
                                        if (!isset($unique_tests[$key])) {
                                            $unique_tests[$key] = [
                                                'exam_type' => $res['exam_type'],
                                                'exam_date' => $res['exam_date']
                                            ];
                                        }
                                    }
                                    foreach ($unique_tests as $key => $test): 
                                        [$exam_type, $exam_date] = explode('|', $key);
                                        $display = htmlspecialchars($exam_type) . ' - ' . date('M j, Y', strtotime($exam_date));
                                        ?>
                                        <option value="<?php echo $key; ?>" <?php echo ($selected_test == $key) ? 'selected' : ''; ?>>
                                            <?php echo $display; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <input type="hidden" name="start_date" value="<?php echo htmlspecialchars($start_date ?? ''); ?>">
                    <input type="hidden" name="end_date" value="<?php echo htmlspecialchars($end_date ?? ''); ?>">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                </form>
                
                <!-- Date Filters -->
                <form method="POST" class="date-filters">
                    <input type="hidden" name="class_id" value="<?php echo htmlspecialchars($selected_class ?? ''); ?>">
                    <input type="hidden" name="section_filter" value="<?php echo htmlspecialchars($selected_section ?? ''); ?>">
                    <input type="hidden" name="student_filter" value="<?php echo htmlspecialchars($selected_student ?? ''); ?>">
                    <input type="hidden" name="test_filter" value="<?php echo htmlspecialchars($selected_test ?? ''); ?>">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                    
                    <div class="form-group">
                        <label for="start_date">Start Date</label>
                        <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>" onchange="this.form.submit()">
                    </div>
                    
                    <div class="form-group">
                        <label for="end_date">End Date</label>
                        <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>" onchange="this.form.submit()">
                    </div>
                </form>
                
                <!-- Search and Actions -->
                <div style="display: flex; gap: 15px; align-items: end;">
                    <form method="POST" style="flex: 1;">
                        <input type="hidden" name="class_id" value="<?php echo htmlspecialchars($selected_class ?? ''); ?>">
                        <input type="hidden" name="section_filter" value="<?php echo htmlspecialchars($selected_section ?? ''); ?>">
                        <input type="hidden" name="student_filter" value="<?php echo htmlspecialchars($selected_student ?? ''); ?>">
                        <input type="hidden" name="test_filter" value="<?php echo htmlspecialchars($selected_test ?? ''); ?>">
                        <input type="hidden" name="start_date" value="<?php echo htmlspecialchars($start_date ?? ''); ?>">
                        <input type="hidden" name="end_date" value="<?php echo htmlspecialchars($end_date ?? ''); ?>">
                        
                        <div class="search-bar">
                            <input type="text" name="search" placeholder="Search by name or roll number..." value="<?php echo htmlspecialchars($search_query); ?>">
                            <button type="submit">Search</button>
                            <button type="submit" name="clear_search" value="1">Clear</button>
                        </div>
                    </form>
                    
                    <?php if (!empty($class_results)): ?>
                        <div class="print-download-btns">
                            <button class="print-btn" onclick="printResults()">🖨️ Print All</button>
                            <button class="download-btn" onclick="downloadCSV()">📥 Download All (CSV)</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($selected_class): ?>
                <?php 
                $class_info = getClassById($selected_class);
                $title = "Results for " . htmlspecialchars($class_info['class_name']);
                if ($selected_section) {
                    $title .= " - Section " . htmlspecialchars($selected_section);
                }
                if ($selected_student) {
                    $student_info = getStudentById($selected_student);
                    $title .= " - " . htmlspecialchars($student_info['name']);
                }
                if ($test_exam_type && $test_exam_date) {
                    $title .= " (" . htmlspecialchars($test_exam_type) . " - " . date('M j, Y', strtotime($test_exam_date)) . ")";
                } elseif ($start_date || $end_date) {
                    $date_range = "Date: ";
                    if ($start_date) $date_range .= date('M j, Y', strtotime($start_date));
                    if ($start_date && $end_date) $date_range .= " to ";
                    if ($end_date) $date_range .= date('M j, Y', strtotime($end_date));
                    $title .= " (" . $date_range . ")";
                }
                if ($search_query) {
                    $title .= " (Search: " . htmlspecialchars($search_query) . ")";
                }
                ?>
                
                <h3 style="margin: 20px 0 15px; color: #1a2a6c;"><?php echo $title; ?></h3>
                
                <?php if (empty($class_results)): ?>
                    <p style="text-align: center; padding: 20px; color: #666;">
                        <?php if ($search_query): ?>
                            No students found matching your search criteria.
                        <?php else: ?>
                            No results available for the selected filters.
                        <?php endif; ?>
                    </p>
                <?php else: ?>
                    <!-- Results Table -->
                    <div id="results-table-container" style="overflow-x: auto;">
                        <table class="result-table" id="results-table">
                            <thead>
                                <tr>
                                    <th>Roll No</th>
                                    <th>Student Name</th>
                                    <th>Section</th>
                                    <th>Subjects Appeared</th>
                                    <th>Total Marks</th>
                                    <th>Obtained Marks</th>
                                    <th>Overall Percentage</th>
                                    <th>Grade</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $current_section = '';
                                foreach ($class_results as $result): 
                                    if ($result['section'] != $current_section && !$selected_section): 
                                        $current_section = $result['section'];
                                        ?>
                                        <tr>
                                            <td colspan="9" class="section-header">
                                                Section <?php echo htmlspecialchars($current_section); ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                    
                                    <tr>
                                        <td><?php echo htmlspecialchars($result['roll_no']); ?></td>
                                        <td><?php echo htmlspecialchars($result['name']); ?></td>
                                        <td><?php echo htmlspecialchars($result['section']); ?></td>
                                        <td><?php echo $result['total_subjects']; ?></td>
                                        <td><?php echo number_format($result['total_possible'], 2); ?></td>
                                        <td><?php echo number_format($result['total_obtained'], 2); ?></td>
                                        <td><?php echo number_format($result['overall_percentage'], 2); ?>%</td>
                                        <td class="grade-cell <?php echo getGradeClass($result['overall_percentage']); ?>">
                                            <?php echo calculateGrade($result['overall_percentage']); ?>
                                        </td>
                                        <td class="student-actions">
                                            <button class="toggle-btn" onclick="toggleDetails(<?php echo $result['student_id']; ?>)">
                                                Details
                                            </button>
                                            <button class="student-action-btn" onclick="printStudent(<?php echo $result['student_id']; ?>)">
                                                🖨️
                                            </button>
                                            <button class="student-action-btn" onclick="downloadStudentCSV(<?php echo $result['student_id']; ?>)">
                                                📥
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="9">
                                            <div id="details_<?php echo $result['student_id']; ?>" class="student-result-detail">
                                                <h4>Subject-wise Results for <?php echo htmlspecialchars($result['name']); ?></h4>
                                                <?php if (!empty($detailed_results[$result['student_id']])): ?>
                                                    <table class="result-table" style="margin-top: 10px;">
                                                        <thead>
                                                            <tr>
                                                                <th>Subject</th>
                                                                <th>Code</th>
                                                                <th>Exam Type</th>
                                                                <th>Date</th>
                                                                <th>Marks</th>
                                                                <th>%</th>
                                                                <th>Grade</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($detailed_results[$result['student_id']] as $detail): ?>
                                                                <tr>
                                                                    <td><?php echo htmlspecialchars($detail['subject_name']); ?></td>
                                                                    <td><?php echo htmlspecialchars($detail['subject_code']); ?></td>
                                                                    <td><?php echo htmlspecialchars($detail['exam_type']); ?></td>
                                                                    <td><?php echo date('M j, Y', strtotime($detail['exam_date'])); ?></td>
                                                                    <td><?php echo $detail['marks_obtained']; ?>/<?php echo $detail['total_marks']; ?></td>
                                                                    <td><?php echo number_format($detail['percentage'], 2); ?>%</td>
                                                                    <td class="<?php echo getGradeClass($detail['percentage']); ?>">
                                                                        <?php echo calculateGrade($detail['percentage']); ?>
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>

                                                    <?php if ($selected_test && count($detailed_results[$result['student_id']]) >= 1): ?>
                                                        <div style="margin-top: 15px; display: flex; gap: 10px;">
                                                            <button class="print-btn" onclick="printStudentTest(<?php echo $result['student_id']; ?>)">
                                                                🖨️ Print This Test
                                                            </button>
                                                            <button class="download-btn" onclick="downloadTestCSV(<?php echo $result['student_id']; ?>)">
                                                                📥 Download This Test (CSV)
                                                            </button>
                                                        </div>
                                                    <?php endif; ?>

                                                <?php else: ?>
                                                    <p>No result details available for the selected filters.</p>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p style="text-align: center; padding: 30px; color: #666;">
                    Please select a class to view results.
                </p>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function toggleDetails(studentId) {
            const details = document.getElementById('details_' + studentId);
            if (details.style.display === 'block') {
                details.style.display = 'none';
            } else {
                details.style.display = 'block';
            }
        }
        
        // Print entire class results
        function printResults() {
            const printContent = document.getElementById('results-table-container').innerHTML;
            const classTitle = document.querySelector('h3').textContent;
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Class Results - Print</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .print-header { text-align: center; margin-bottom: 30px; }
                        .print-header h1 { color: #1a2a6c; margin: 0; }
                        .result-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                        .result-table th, .result-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
                        .result-table th { background-color: #f8f9fa; font-weight: bold; }
                        .grade-cell { font-weight: bold; }
                        .grade-a-plus { color: #2e7d32; }
                        .grade-a { color: #388e3c; }
                        .grade-b { color: #689f38; }
                        .grade-c { color: #f57c00; }
                        .grade-d { color: #e65100; }
                        .grade-e { color: #d32f2f; }
                        .grade-f { color: #c62828; }
                        @media print {
                            body { margin: 0; }
                        }
                    </style>
                </head>
                <body>
                    <div class="print-header">
                        <h1>SCHOOL RESULTS SYSTEM</h1>
                        <h2>${classTitle}</h2>
                        <p>Date: ${new Date().toLocaleDateString()}</p>
                    </div>
                    ${printContent}
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            printWindow.print();
            printWindow.close();
        }
        
        // Download entire class as CSV
        function downloadCSV() {
            const table = document.getElementById('results-table');
            let csv = 'Roll No,Student Name,Section,Subjects Appeared,Total Marks,Obtained Marks,Overall Percentage,Grade\n';
            
            const rows = table.querySelectorAll('tbody tr:not([style*="display: none"])');
            rows.forEach(row => {
                if (row.cells.length === 9 && row.querySelector('.toggle-btn')) {
                    const rowData = [];
                    rowData.push(`"${row.cells[0].textContent}"`);
                    rowData.push(`"${row.cells[1].textContent}"`);
                    rowData.push(`"${row.cells[2].textContent}"`);
                    rowData.push(row.cells[3].textContent);
                    rowData.push(row.cells[4].textContent);
                    rowData.push(row.cells[5].textContent);
                    rowData.push(row.cells[6].textContent);
                    rowData.push(`"${row.cells[7].textContent}"`);
                    csv += rowData.join(',') + '\n';
                }
            });
            
            const classTitle = document.querySelector('h3').textContent.replace(/[^a-zA-Z0-9\s]/g, '');
            const filename = `class_results_${classTitle.replace(/\s+/g, '_')}_${new Date().toISOString().slice(0, 10)}.csv`;
            
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.setAttribute('hidden', '');
            a.setAttribute('href', url);
            a.setAttribute('download', filename);
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }

        // Print a single student's results
        function printStudent(studentId) {
            const detailDiv = document.getElementById('details_' + studentId);
            const table = detailDiv.querySelector('table');
            const studentName = detailDiv.querySelector('h4').textContent;
            const classTitle = document.querySelector('h3').textContent;

            if (!table) return;

            const printContent = table.outerHTML;

            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Student Result - Print</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .header { text-align: center; margin-bottom: 20px; }
                        .header h1 { color: #1a2a6c; margin: 0; }
                        .result-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                        .result-table th, .result-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        .result-table th { background-color: #f8f9fa; }
                        @media print {
                            body { margin: 0; }
                        }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h1>SCHOOL RESULTS SYSTEM</h1>
                        <h2>${studentName}</h2>
                        <p>${classTitle}</p>
                    </div>
                    ${printContent}
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            printWindow.print();
            printWindow.close();
        }

        // Download a single student's results as CSV
        function downloadStudentCSV(studentId) {
            const detailDiv = document.getElementById('details_' + studentId);
            const table = detailDiv.querySelector('table');
            if (!table) return;

            let csv = 'Subject,Code,Exam Type,Date,Marks Obtained,Total Marks,Percentage,Grade\n';

            const rows = table.querySelectorAll('tbody tr');
            rows.forEach(row => {
                const cells = row.cells;
                if (cells.length >= 7) {
                    const marks = cells[4].textContent.split('/');
                    const obtained = marks[0] || '';
                    const total = marks[1] || '';
                    const rowData = [
                        `"${cells[0].textContent}"`,
                        `"${cells[1].textContent}"`,
                        `"${cells[2].textContent}"`,
                        `"${cells[3].textContent}"`,
                        obtained,
                        total,
                        cells[5].textContent.replace('%', ''),
                        `"${cells[6].textContent}"`
                    ];
                    csv += rowData.join(',') + '\n';
                }
            });

            const studentHeader = detailDiv.querySelector('h4').textContent;
            const studentName = studentHeader.replace('Subject-wise Results for ', '').trim();
            const cleanName = studentName.replace(/[^a-zA-Z0-9\s]/g, '').replace(/\s+/g, '_');
            const filename = `student_result_${cleanName}_${new Date().toISOString().slice(0, 10)}.csv`;

            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }

        // Print specific test (existing)
        function printStudentTest(studentId) {
            printStudent(studentId); // Reuse same logic — already filtered
        }

        // Download specific test (existing)
        function downloadTestCSV(studentId) {
            downloadStudentCSV(studentId); // Same as student CSV when filtered
        }
    </script>
</body>
</html>

<?php
// Helper functions for grade calculation and styling
function calculateGrade($percentage) {
    if ($percentage >= 90) return 'A+ (Distinction)';
    elseif ($percentage >= 80) return 'A (First Class)';
    elseif ($percentage >= 70) return 'B (First Class)';
    elseif ($percentage >= 60) return 'C (Second Class)';
    elseif ($percentage >= 50) return 'D (Pass)';
    elseif ($percentage >= 40) return 'E (Pass)';
    else return 'F (Fail)';
}

function getGradeClass($percentage) {
    if ($percentage >= 90) return 'grade-a-plus';
    elseif ($percentage >= 80) return 'grade-a';
    elseif ($percentage >= 70) return 'grade-b';
    elseif ($percentage >= 60) return 'grade-c';
    elseif ($percentage >= 50) return 'grade-d';
    elseif ($percentage >= 40) return 'grade-e';
    else return 'grade-f';
}
?>