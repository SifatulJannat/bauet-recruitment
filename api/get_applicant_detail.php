<?php
require_once 'config.php';
$user = requireAdmin();
$app_id = (int)($_GET['app_id'] ?? 0);
if (!$app_id) jsonResponse(false, 'Invalid application ID.');

$db = getDB();

// Application + applicant + job info
$stmt = $db->prepare("
    SELECT ap.*, a.id AS app_id, a.status, a.applied_at,
           j.title AS job_title, j.department AS job_dept,
           p.method AS payment_method, p.transaction_id, p.status AS payment_status
    FROM applications a
    JOIN applicants ap ON ap.id = a.applicant_id
    JOIN job_circulars j ON j.id = a.job_id
    LEFT JOIN payments p ON p.application_id = a.id
    WHERE a.id = ?
");
$stmt->execute([$app_id]);
$row = $stmt->fetch();
if (!$row) jsonResponse(false, 'Application not found.');

// Addresses from applicants table columns
$addresses = [
    'present' => [
        'village_road' => $row['present_village']  ?? '',
        'district'     => $row['present_district'] ?? '',
        'upazilla'     => $row['present_thana']    ?? '',
        'post_code'    => $row['present_po']       ?? '',
    ],
    'permanent' => [
        'village_road' => $row['permanent_village']  ?? '',
        'district'     => $row['permanent_district'] ?? '',
        'upazilla'     => $row['permanent_thana']    ?? '',
        'post_code'    => $row['permanent_po']       ?? '',
    ],
];

// Also try addresses table if columns are empty
$hasAddr = array_filter($addresses['present']) || array_filter($addresses['permanent']);
if (!$hasAddr) {
    $addrStmt = $db->prepare("SELECT * FROM addresses WHERE applicant_id = ?");
    $addrStmt->execute([$row['id']]);
    foreach ($addrStmt->fetchAll() as $addr) {
        $addresses[$addr['type']] = [
            'village_road' => $addr['village_road'] ?? '',
            'district'     => $addr['district'] ?? '',
            'upazilla'     => $addr['upazilla'] ?? '',
            'post_code'    => $addr['post_code'] ?? '',
        ];
    }
}

// Education (SSC → HSC → Graduation → Masters → PhD)
$eduStmt = $db->prepare("SELECT * FROM education WHERE applicant_id = ? ORDER BY FIELD(level,'SSC','HSC','Graduation','Masters','PhD')");
$eduStmt->execute([$row['id']]);
$education = $eduStmt->fetchAll();

// Experience
$expStmt = $db->prepare("SELECT * FROM experience WHERE applicant_id = ? ORDER BY from_date DESC");
$expStmt->execute([$row['id']]);
$experience = $expStmt->fetchAll();

// Publication
$pubStmt = $db->prepare("SELECT * FROM publication WHERE applicant_id = ? ORDER BY year DESC");
$pubStmt->execute([$row['id']]);
$publication = $pubStmt->fetchAll();

jsonResponse(true, 'OK', [
    'application' => $row,
    'addresses'   => $addresses,
    'education'   => $education,
    'experience'  => $experience,
    'publication' => $publication,
]);
?>
