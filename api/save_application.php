<?php
require_once 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid method.');
$user = requireApplicant();
$applicant_id = $user['id'];
$job_id = (int)($_POST['job_id'] ?? 0);
if (!$job_id) jsonResponse(false, 'Invalid job selected.');
$db = getDB();

$job = $db->prepare("SELECT id, title, deadline, is_active FROM job_circulars WHERE id=?");
$job->execute([$job_id]);
$jobData = $job->fetch();
if (!$jobData || !$jobData['is_active']) jsonResponse(false, 'This job is no longer active.');
if (strtotime($jobData['deadline']) < time()) jsonResponse(false, 'Deadline passed.');

// Update applicant personal info
$db->prepare("UPDATE applicants SET name=?,father_name=?,mother_name=?,dob=?,gender=?,nationality=?,religion=?,marital_status=?,national_id=?,birth_reg=?,passport_id=?,phone=?,department=? WHERE id=?")->execute([
    trim($_POST['name']??''), trim($_POST['father']??''), trim($_POST['mother']??''),
    trim($_POST['dob']??'')?:null, trim($_POST['gender']??''), trim($_POST['nationality']??''),
    trim($_POST['religion']??''), trim($_POST['marital']??''), trim($_POST['nid']??''),
    trim($_POST['birth_reg']??''), trim($_POST['passport']??''), trim($_POST['phone']??''),
    trim($_POST['dept']??''), $applicant_id
]);

// Update address in applicants table
$db->prepare("UPDATE applicants SET present_village=?,present_thana=?,present_district=?,present_po=?,permanent_village=?,permanent_thana=?,permanent_district=?,permanent_po=? WHERE id=?")->execute([
    trim($_POST['present_village']??''), trim($_POST['present_upazilla']??''),
    trim($_POST['present_district']??''), trim($_POST['present_postcode']??''),
    trim($_POST['permanent_village']??''), trim($_POST['permanent_upazilla']??''),
    trim($_POST['permanent_district']??''), trim($_POST['permanent_postcode']??''),
    $applicant_id
]);

// Also save to addresses table for compatibility
$db->prepare("DELETE FROM addresses WHERE applicant_id=?")->execute([$applicant_id]);
foreach (['present','permanent'] as $type) {
    $db->prepare("INSERT INTO addresses (applicant_id, type, village_road, district, upazilla, post_code) VALUES (?,?,?,?,?,?)")
       ->execute([$applicant_id, $type,
           trim($_POST["{$type}_village"]??''), trim($_POST["{$type}_district"]??''),
           trim($_POST["{$type}_upazilla"]??''), trim($_POST["{$type}_postcode"]??'')]);
}

// Education - includes PhD now
$validLevels = ['SSC','HSC','Graduation','Masters','PhD'];
$db->prepare("DELETE FROM education WHERE applicant_id=?")->execute([$applicant_id]);
foreach ($_POST['edu']??[] as $level => $data) {
    if (!in_array($level, $validLevels)) continue;
    if (empty($data['examination']) && empty($data['university'])) continue;
    $db->prepare("INSERT INTO education (applicant_id, level, examination, roll, group_name, board, university, subject_degree, result, passing_year, course_duration) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
       ->execute([$applicant_id, $level,
           $data['examination']??'', $data['roll']??'', $data['group_name']??'',
           $data['board']??'', $data['university']??'', $data['subject_degree']??'',
           $data['result']??'', !empty($data['passing_year'])?(int)$data['passing_year']:null,
           $data['course_duration']??'']);
}

// Experience
$expJson = $_POST['experience'] ?? '[]';
$experiences = json_decode($expJson, true) ?? [];
$db->prepare("DELETE FROM experience WHERE applicant_id=?")->execute([$applicant_id]);
foreach ($experiences as $ex) {
    if (empty($ex['organization']) && empty($ex['designation'])) continue;
    $db->prepare("INSERT INTO experience (applicant_id, organization, designation, department, from_date, to_date, responsibilities) VALUES (?,?,?,?,?,?,?)")
       ->execute([$applicant_id,
           $ex['organization']??'', $ex['designation']??'', $ex['department']??'',
           $ex['from_date']??null ?: null, $ex['to_date']??null ?: null,
           $ex['responsibilities']??'']);
}

// Publication
$pubJson = $_POST['publication'] ?? '[]';
$publications = json_decode($pubJson, true) ?? [];
$db->prepare("DELETE FROM publication WHERE applicant_id=?")->execute([$applicant_id]);
foreach ($publications as $pb) {
    if (empty($pb['title'])) continue;
    $db->prepare("INSERT INTO publication (applicant_id, title, type, year, publisher, doi) VALUES (?,?,?,?,?,?)")
       ->execute([$applicant_id,
           $pb['title']??'', $pb['type']??'',
           !empty($pb['year'])?(int)$pb['year']:null,
           $pb['publisher']??'', $pb['doi']??'']);
}

// Create or get application
$dup = $db->prepare("SELECT id FROM applications WHERE applicant_id=? AND job_id=?");
$dup->execute([$applicant_id, $job_id]);
$existing = $dup->fetch();
if ($existing) { $app_id = $existing['id']; }
else {
    $db->prepare("INSERT INTO applications (applicant_id, job_id) VALUES (?,?)")->execute([$applicant_id, $job_id]);
    $app_id = $db->lastInsertId();
}

jsonResponse(true, 'Saved!', ['application_id'=>$app_id, 'job_title'=>$jobData['title']]);
?>
