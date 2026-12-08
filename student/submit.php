<?php
require __DIR__ . '/../backend/exam_logic.php';require_role('STUDENT');if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed');}verify_csrf();$attemptId=filter_var($_POST['attempt_id']??null,FILTER_VALIDATE_INT);if(!$attemptId){http_response_code(422);exit('Invalid attempt.');}
$stmt=$pdo->prepare('SELECT * FROM attempts WHERE id=? AND student_id=?');$stmt->execute([$attemptId,$_SESSION['user_id']]);$attempt=$stmt->fetch();if(!$attempt){http_response_code(404);exit('Attempt not found.');}
if($attempt['status']==='IN_PROGRESS'&&now_utc()>new DateTimeImmutable($attempt['deadline_at'],new DateTimeZone('UTC')))expire_if_due($pdo,$attempt);else finalize_attempt($pdo,$attemptId,(int)$_SESSION['user_id'],'SUBMITTED');
flash('Your attempt has been submitted. Scores are available after the examiner releases results.');redirect(app_url('/student/exams.php'));
