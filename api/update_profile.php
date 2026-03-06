<?php
header('Content-Type: application/json');
require_once 'config.php';

$user = requireApplicant();
$apId = (int)$user['id'];
$db = getDB();

$name           = trim($_POST['name'] ?? '');
$father_name    = trim($_POST['father_name'] ?? '');
$mother_name    = trim($_POST['mother_name'] ?? '');
$dob            = trim($_POST['dob'] ?? '');
$gender         = trim($_POST['gender'] ?? '');
$nationality    = trim($_POST['nationality'] ?? '');
$religion       = trim($_POST['religion'] ?? '');
$national_id    = trim($_POST['national_id'] ?? '');
$birth_reg      = trim($_POST['birth_reg'] ?? '');
$passport_id    = trim($_POST['passport_id'] ?? '');
$marital_status = trim($_POST['marital_status'] ?? '');
$phone          = trim($_POST['phone'] ?? '');
$department     = trim($_POST['department'] ?? '');

// HTML: upazilla/postcode → DB: thana/po
$present_village  = trim($_POST['present_village']  ?? '');
$present_district = trim($_POST['present_district'] ?? '');
$present_thana    = trim($_POST['present_upazilla'] ?? '');
$present_po       = trim($_POST['present_postcode'] ?? '');

$permanent_village  = trim($_POST['permanent_village']  ?? '');
$permanent_district = trim($_POST['permanent_district'] ?? '');
$permanent_thana    = trim($_POST['permanent_upazilla'] ?? '');
$permanent_po       = trim($_POST['permanent_postcode'] ?? '');

if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Full name is required.']);
    exit;
}

try {
    // Update applicants table
    $db->prepare("
        UPDATE applicants SET
            name=?, father_name=?, mother_name=?, dob=?, gender=?,
            nationality=?, religion=?, national_id=?, birth_reg=?,
            passport_id=?, marital_status=?, phone=?, department=?,
            present_village=?, present_po=?, present_thana=?, present_district=?,
            permanent_village=?, permanent_po=?, permanent_thana=?, permanent_district=?
        WHERE id=?
    ")->execute([
        $name, $father_name, $mother_name, $dob ?: null, $gender,
        $nationality, $religion, $national_id, $birth_reg,
        $passport_id, $marital_status, $phone, $department,
        $present_village, $present_po, $present_thana, $present_district,
        $permanent_village, $permanent_po, $permanent_thana, $permanent_district,
        $apId
    ]);

    // Education - JS sends: edu[SSC][...], edu[HSC][...], edu[Graduation][...], edu[Masters][...]
    $validLevels = ['SSC', 'HSC', 'Graduation', 'Masters'];
    $eduData = $_POST['edu'] ?? [];

    foreach ($validLevels as $dbLevel) {
        $info = $eduData[$dbLevel] ?? [];
        $exam = trim($info['examination'] ?? '');
        $roll = trim($info['roll'] ?? '');

        // Skip if empty
        if (empty($exam) && empty($roll)) continue;

        $group   = trim($info['group_name'] ?? '');
        $board   = trim($info['board'] ?? '');
        $result  = trim($info['result'] ?? '');
        $year    = trim($info['passing_year'] ?? '') ?: null;
        $uni     = trim($info['university'] ?? '');
        $subject = trim($info['subject_degree'] ?? '');

        $chk = $db->prepare("SELECT id FROM education WHERE applicant_id=? AND level=?");
        $chk->execute([$apId, $dbLevel]);
        $exists = $chk->fetch();

        if ($exists) {
            $db->prepare("
                UPDATE education SET
                    examination=?, roll=?, group_name=?, board=?,
                    university=?, subject_degree=?, result=?, passing_year=?
                WHERE applicant_id=? AND level=?
            ")->execute([
                $exam, $roll, $group, $board,
                $uni, $subject, $result, $year,
                $apId, $dbLevel
            ]);
        } else {
            $db->prepare("
                INSERT INTO education
                    (applicant_id, level, examination, roll, group_name, board,
                     university, subject_degree, result, passing_year)
                VALUES (?,?,?,?,?,?,?,?,?,?)
            ")->execute([
                $apId, $dbLevel,
                $exam, $roll, $group, $board,
                $uni, $subject, $result, $year
            ]);
        }
    }

    echo json_encode(['success' => true, 'message' => 'Profile updated successfully!']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()]);
}
?>
