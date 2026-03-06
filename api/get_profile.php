<?php
require_once 'config.php';
$user = requireApplicant();
$id = $user['id'];
$db = getDB();

$stmt = $db->prepare("SELECT id, name, email, phone, photo, signature, department,
    father_name, mother_name, dob, gender, nationality, religion, marital_status,
    national_id, birth_reg, passport_id,
    present_village, present_po, present_thana, present_district,
    permanent_village, permanent_po, permanent_thana, permanent_district
    FROM applicants WHERE id = ?");
$stmt->execute([$id]);
$ap = $stmt->fetch();
if (!$ap) jsonResponse(false, 'Applicant not found.');

$addresses = [
    'present' => [
        'village_road' => $ap['present_village']  ?? '',
        'district'     => $ap['present_district'] ?? '',
        'upazilla'     => $ap['present_thana']    ?? '',
        'post_code'    => $ap['present_po']       ?? '',
    ],
    'permanent' => [
        'village_road' => $ap['permanent_village']  ?? '',
        'district'     => $ap['permanent_district'] ?? '',
        'upazilla'     => $ap['permanent_thana']    ?? '',
        'post_code'    => $ap['permanent_po']       ?? '',
    ],
];

$education = $db->prepare("SELECT * FROM education WHERE applicant_id=? ORDER BY FIELD(level,'SSC','HSC','Graduation','Masters','PhD')")->execute([$id]) ? $db->prepare("SELECT * FROM education WHERE applicant_id=? ORDER BY FIELD(level,'SSC','HSC','Graduation','Masters','PhD')"): null;
$eduStmt = $db->prepare("SELECT * FROM education WHERE applicant_id=? ORDER BY FIELD(level,'SSC','HSC','Graduation','Masters','PhD')");
$eduStmt->execute([$id]);
$education = $eduStmt->fetchAll();

$expStmt = $db->prepare("SELECT * FROM experience WHERE applicant_id=? ORDER BY from_date DESC");
$expStmt->execute([$id]);
$experience = $expStmt->fetchAll();

$pubStmt = $db->prepare("SELECT * FROM publication WHERE applicant_id=? ORDER BY year DESC");
$pubStmt->execute([$id]);
$publication = $pubStmt->fetchAll();

jsonResponse(true, 'OK', [
    'applicant'   => $ap,
    'addresses'   => $addresses,
    'education'   => $education,
    'experience'  => $experience,
    'publication' => $publication,
]);
?>
