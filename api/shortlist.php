<?php
require_once 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid method.');
$user = requireAdmin();
$db = getDB();

$action  = trim($_POST['action'] ?? '');
$app_ids = $_POST['app_ids'] ?? [];

if (empty($app_ids) || !is_array($app_ids)) {
    jsonResponse(false, 'No applicants selected.');
}
$app_ids = array_map('intval', $app_ids);
$placeholders = implode(',', array_fill(0, count($app_ids), '?'));

// ============================================================
// Shortlist / Reject
// ============================================================
if ($action === 'shortlist' || $action === 'reject') {
    $status = ($action === 'shortlist') ? 'shortlisted' : 'rejected';
    $stmt = $db->prepare("UPDATE applications SET status=? WHERE id IN ($placeholders)");
    $stmt->execute(array_merge([$status], $app_ids));
    jsonResponse(true, count($app_ids) . ' applicant(s) ' . $status . ' successfully.');
}

// ============================================================
// Generate Admit Cards
// ============================================================
if ($action === 'generate_admit') {
    $exam_date   = trim($_POST['exam_date']   ?? '');
    $exam_time   = trim($_POST['exam_time']   ?? '');
    $exam_center = trim($_POST['exam_center'] ?? '');

    if (!$exam_date || !$exam_time || !$exam_center) {
        jsonResponse(false, 'Exam date, time and center are required.');
    }

    // Validate date
    $dateObj = DateTime::createFromFormat('Y-m-d', $exam_date);
    if (!$dateObj) {
        jsonResponse(false, 'Invalid exam date format.');
    }

    $generated = 0;
    $skipped   = 0;

    foreach ($app_ids as $app_id) {
        // Check application is shortlisted
        $check = $db->prepare("SELECT a.id, a.applicant_id, a.status FROM applications a WHERE a.id=?");
        $check->execute([$app_id]);
        $app = $check->fetch();

        if (!$app || $app['status'] !== 'shortlisted') {
            $skipped++;
            continue;
        }

        // Check if admit card already exists
        $existing = $db->prepare("SELECT id FROM admit_cards WHERE application_id=?");
        $existing->execute([$app_id]);

        if ($existing->fetch()) {
            // Update existing admit card
            $db->prepare("UPDATE admit_cards SET exam_date=?, exam_time=?, exam_center=? WHERE application_id=?")
               ->execute([$exam_date, $exam_time, $exam_center, $app_id]);
        } else {
            // Generate roll number: BAUET-YYYY-NNNNN
            $year = date('Y');
            $lastRoll = $db->query("SELECT MAX(CAST(SUBSTRING(roll_number, -5) AS UNSIGNED)) as last_num FROM admit_cards WHERE roll_number LIKE 'BAUET-{$year}-%'")->fetch();
            $nextNum = ($lastRoll['last_num'] ?? 0) + 1;
            $rollNumber = sprintf('BAUET-%s-%05d', $year, $nextNum);

            $db->prepare("INSERT INTO admit_cards (application_id, applicant_id, roll_number, exam_date, exam_time, exam_center) VALUES (?,?,?,?,?,?)")
               ->execute([$app_id, $app['applicant_id'], $rollNumber, $exam_date, $exam_time, $exam_center]);
        }
        $generated++;
    }

    if ($generated > 0) {
        jsonResponse(true, "Admit cards generated for $generated applicant(s)." . ($skipped > 0 ? " ($skipped skipped — not shortlisted)" : ''));
    } else {
        jsonResponse(false, 'No admit cards generated. Make sure selected applicants are shortlisted.');
    }
}

jsonResponse(false, 'Unknown action.');
?>
