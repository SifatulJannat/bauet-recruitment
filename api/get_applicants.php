<?php
require_once 'config.php';
$user = requireAdmin();
$db = getDB();

$search     = trim($_GET['search']     ?? '');
$job_id     = (int)($_GET['job_id']    ?? 0);
$status     = trim($_GET['status']     ?? '');
$department = trim($_GET['department'] ?? '');

$where = ['1=1'];
$params = [];

if ($search) {
    $where[] = '(ap.name LIKE ? OR ap.email LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%";
}
if ($job_id) {
    $where[] = 'a.job_id = ?';
    $params[] = $job_id;
}
if ($status) {
    $where[] = 'a.status = ?';
    $params[] = $status;
}
if ($department) {
    $where[] = 'j.department = ?';
    $params[] = $department;
}

$whereStr = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT a.id AS app_id, a.status, a.applied_at,
           ap.id AS applicant_id, ap.name, ap.email, ap.phone, ap.photo,
           j.id AS job_id, j.title AS job_title, j.department,
           p.status AS payment_status, p.transaction_id,
           ac.roll_number, ac.exam_date, ac.exam_time, ac.exam_center
    FROM applications a
    JOIN applicants ap ON ap.id = a.applicant_id
    JOIN job_circulars j ON j.id = a.job_id
    LEFT JOIN payments p ON p.application_id = a.id
    LEFT JOIN admit_cards ac ON ac.application_id = a.id
    WHERE $whereStr
    ORDER BY a.applied_at DESC
");
$stmt->execute($params);
$applicants = $stmt->fetchAll();

// Global stats (no filters)
$statsStmt = $db->query("
    SELECT
        COUNT(*) AS total,
        SUM(a.status='shortlisted') AS shortlisted,
        SUM(a.status='pending') AS pending,
        SUM(a.status='rejected') AS rejected
    FROM applications a
");
$stats = $statsStmt->fetch();

// Jobs for filter dropdown
$jobWhere = $department ? 'WHERE department = ?' : '';
$jobParams = $department ? [$department] : [];
$jobStmt = $db->prepare("SELECT id, title, department FROM job_circulars $jobWhere ORDER BY title");
$jobStmt->execute($jobParams);
$jobs = $jobStmt->fetchAll();

jsonResponse(true, 'OK', [
    'applicants' => $applicants,
    'jobs'       => $jobs,
    'stats'      => [
        'total'       => (int)$stats['total'],
        'shortlisted' => (int)$stats['shortlisted'],
        'pending'     => (int)$stats['pending'],
        'rejected'    => (int)$stats['rejected'],
    ],
]);
?>
