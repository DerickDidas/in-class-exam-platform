<?php
require_once __DIR__ . '/bootstrap.php';
function managed_exam(PDO $pdo, int $examId, int $userId, string $role): array {
    $stmt = $pdo->prepare('SELECT * FROM exams WHERE id=? AND examiner_id=?');
    $stmt->execute([$examId,$userId]); $exam = $stmt->fetch();
    if (!$exam) { http_response_code(404); exit('Exam not found.'); }
    return $exam;
}
function exam_score(PDO $pdo, int $attemptId): float {
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(q.points),0) FROM responses r JOIN questions q ON q.id=r.question_id JOIN answer_options o ON o.id=r.option_id AND o.is_correct=1 WHERE r.attempt_id=?');
    $stmt->execute([$attemptId]); return (float)$stmt->fetchColumn();
}
function finalize_attempt(PDO $pdo, int $attemptId, int $studentId, string $status): void {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM attempts WHERE id=? AND student_id=? FOR UPDATE'); $stmt->execute([$attemptId,$studentId]); $attempt = $stmt->fetch();
        if (!$attempt) { $pdo->rollBack(); http_response_code(404); exit('Attempt not found.'); }
        if ($attempt['status'] !== 'IN_PROGRESS') { $pdo->commit(); return; }
        $score = exam_score($pdo, $attemptId);
        $stmt = $pdo->prepare('UPDATE attempts SET status=?,submitted_at=?,score=? WHERE id=? AND status=\'IN_PROGRESS\'');
        $stmt->execute([$status, db_datetime(now_utc()), $score, $attemptId]); $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}
function expire_if_due(PDO $pdo, array $attempt): array {
    if ($attempt['status'] === 'IN_PROGRESS' && now_utc() > new DateTimeImmutable($attempt['deadline_at'], new DateTimeZone('UTC'))) {
        finalize_attempt($pdo, (int)$attempt['id'], (int)$attempt['student_id'], 'EXPIRED');
        $stmt = $pdo->prepare('SELECT * FROM attempts WHERE id=?'); $stmt->execute([$attempt['id']]); $attempt = $stmt->fetch();
    }
    return $attempt;
}
function local_datetime_to_utc($value, $timezone = 'UTC'): ?string {
    if (!is_string($value) || !is_string($timezone)) return null;
    try { $zone = new DateTimeZone($timezone); } catch (Throwable $e) { return null; }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, $zone);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count']))) return null;
    return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}
function parse_question_csv(array $upload): array {
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return ['questions'=>[], 'error'=>'Choose a CSV file to import.'];
    if (($upload['size'] ?? 0) > 524288 || empty($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) return ['questions'=>[], 'error'=>'The CSV must be smaller than 512 KB.'];
    $handle = fopen($upload['tmp_name'], 'rb');
    if (!$handle) return ['questions'=>[], 'error'=>'The uploaded CSV could not be read.'];
    $headers = fgetcsv($handle, 8192, ',', '"', '\\');
    if (!$headers) { fclose($handle); return ['questions'=>[], 'error'=>'The CSV is empty or missing its header row.']; }
    $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$headers[0]);
    $headers = array_map(static fn($value)=>strtolower(trim((string)$value)), $headers);
    $expected = ['question','option_a','option_b','option_c','option_d','correct_option','points'];
    if ($headers !== $expected) { fclose($handle); return ['questions'=>[], 'error'=>'CSV headers must be exactly: question, option_a, option_b, option_c, option_d, correct_option, points.']; }
    $questions=[];$line=1;
    while(($fields=fgetcsv($handle, 8192, ',', '"', '\\'))!==false){
        $line++;
        if($fields===[null] || (count($fields)===1 && trim((string)$fields[0])===''))continue;
        if(count($fields)!==7){fclose($handle);return ['questions'=>[], 'error'=>"Row {$line} must have seven columns."];}
        $row=array_map(static fn($value)=>trim((string)$value),$fields);
        $points=filter_var($row[6],FILTER_VALIDATE_FLOAT);$correct=strtolower($row[5]);
        if($row[0]===''||text_length($row[0])>5000||$row[1]===''||$row[2]===''||$row[3]===''||$row[4]===''||text_length($row[1])>1000||text_length($row[2])>1000||text_length($row[3])>1000||text_length($row[4])>1000||!in_array($correct,['a','b','c','d'],true)||$points===false||$points<=0||$points>1000){fclose($handle);return ['questions'=>[], 'error'=>"Row {$line} has an invalid prompt, option, correct_option, or points value."];}
        $questions[]=['prompt'=>$row[0],'options'=>[$row[1],$row[2],$row[3],$row[4]],'correct'=>$correct,'points'=>$points];
        if(count($questions)>100){fclose($handle);return ['questions'=>[], 'error'=>'A single import is limited to 100 questions.'];}
    }
    fclose($handle);
    if(!$questions)return ['questions'=>[], 'error'=>'The CSV contains no question rows.'];
    return ['questions'=>$questions,'error'=>null];
}
