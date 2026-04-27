<?php
require_once 'db.php';

function getStudentById($id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT s.*, c.class_name 
        FROM students s 
        JOIN classes c ON s.class_id = c.id 
        WHERE s.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getSubjectById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, subject_code, subject_name, class_id, section, total_marks FROM subjects WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getResultsByStudent($student_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT r.*, s.subject_name, s.subject_code, s.total_marks,
               (r.marks_obtained / s.total_marks) * 100 as percentage
        FROM results r 
        JOIN subjects s ON r.subject_id = s.id 
        WHERE r.student_id = ? 
        ORDER BY r.exam_date DESC, r.exam_type
    ");
    $stmt->execute([$student_id]);
    return $stmt->fetchAll();
}

function getStudentsByClass($class_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT s.*, c.class_name 
        FROM students s 
        JOIN classes c ON s.class_id = c.id 
        WHERE s.class_id = ? 
        ORDER BY s.section, s.roll_no
    ");
    $stmt->execute([$class_id]);
    return $stmt->fetchAll();
}

function getStudentsByClassAndSection($class_id, $section = null) {
    global $pdo;
    if ($section) {
        $stmt = $pdo->prepare("
            SELECT s.*, c.class_name 
            FROM students s 
            JOIN classes c ON s.class_id = c.id 
            WHERE s.class_id = ? AND s.section = ?
            ORDER BY s.roll_no
        ");
        $stmt->execute([$class_id, $section]);
    } else {
        $stmt = $pdo->prepare("
            SELECT s.*, c.class_name 
            FROM students s 
            JOIN classes c ON s.class_id = c.id 
            WHERE s.class_id = ?
            ORDER BY s.section, s.roll_no
        ");
        $stmt->execute([$class_id]);
    }
    return $stmt->fetchAll();
}

function getSubjectsByClassAndSection($class_id, $section = null) {
    global $pdo;
    if ($section) {
        // Get subjects for specific section + subjects for all sections
        $stmt = $pdo->prepare("
            SELECT * FROM subjects 
            WHERE class_id = ? AND (section = ? OR section IS NULL)
            ORDER BY subject_name
        ");
        $stmt->execute([$class_id, $section]);
    } else {
        // Get all subjects for the class (all sections)
        $stmt = $pdo->prepare("
            SELECT * FROM subjects 
            WHERE class_id = ?
            ORDER BY subject_name
        ");
        $stmt->execute([$class_id]);
    }
    return $stmt->fetchAll();
}

function getAllSubjectsByClass($class_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT s.*, c.class_name,
               CASE 
                   WHEN s.section IS NULL THEN 'All Sections'
                   ELSE CONCAT('Section ', s.section)
               END as section_display
        FROM subjects s
        JOIN classes c ON s.class_id = c.id
        WHERE s.class_id = ?
        ORDER BY s.section IS NULL DESC, s.section, s.subject_name
    ");
    $stmt->execute([$class_id]);
    return $stmt->fetchAll();
}

function getSubjectsByClass($class_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, subject_code, subject_name, class_id, section, total_marks FROM subjects WHERE class_id = ? ORDER BY subject_name");
    $stmt->execute([$class_id]);
    return $stmt->fetchAll();
}

function getAllClasses() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM classes ORDER BY class_name");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getClassById($class_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ?");
    $stmt->execute([$class_id]);
    return $stmt->fetch();
}

function getStudentOverallPercentage($student_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(r.id) as total_subjects,
            SUM(r.marks_obtained) as total_obtained,
            SUM(s.total_marks) as total_possible,
            CASE 
                WHEN SUM(s.total_marks) > 0 THEN (SUM(r.marks_obtained) / SUM(s.total_marks)) * 100 
                ELSE 0 
            END as overall_percentage
        FROM results r 
        JOIN subjects s ON r.subject_id = s.id 
        WHERE r.student_id = ?
    ");
    $stmt->execute([$student_id]);
    return $stmt->fetch();
}

function getClassResults($class_id) {
    global $pdo;
    $stmt = $pdo->prepare("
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
        GROUP BY s.id, s.roll_no, s.name, s.section, c.class_name
        ORDER BY s.section, s.roll_no
    ");
    $stmt->execute([$class_id]);
    return $stmt->fetchAll();
}

function getStudentResultByRollNo($roll_no) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT s.id, s.roll_no, s.name, s.section, c.class_name
        FROM students s
        JOIN classes c ON s.class_id = c.id
        WHERE s.roll_no = ?
    ");
    $stmt->execute([$roll_no]);
    return $stmt->fetch();
}

function getClassSections($class_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT DISTINCT section FROM students WHERE class_id = ? ORDER BY section");
    $stmt->execute([$class_id]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function getRecentResultsByClass($class_id = null, $search = '', $hours = 24) {
    global $pdo;
    
    $sql = "
        SELECT r.*, s.name as student_name, s.roll_no, s.section, sub.subject_name, sub.subject_code, c.class_name,
               sub.total_marks,
               DATE_FORMAT(r.created_at, '%Y-%m-%d %H:%i:%s') as formatted_created_at,
               (r.marks_obtained / sub.total_marks) * 100 as percentage
        FROM results r
        JOIN students s ON r.student_id = s.id
        JOIN subjects sub ON r.subject_id = sub.id
        JOIN classes c ON sub.class_id = c.id
        WHERE r.created_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)
    ";
    
    $params = [$hours];
    
    if ($class_id) {
        $sql .= " AND c.id = ?";
        $params[] = $class_id;
    }
    
    if (!empty($search)) {
        $sql .= " AND (s.name LIKE ? OR s.roll_no LIKE ? OR sub.subject_name LIKE ? OR r.exam_date LIKE ?)";
        $search_param = '%' . $search . '%';
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $sql .= " ORDER BY r.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
?>