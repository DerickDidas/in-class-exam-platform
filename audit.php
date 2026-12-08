<?php
require __DIR__ . '/backend/bootstrap.php';require_role('ADMIN','EXAMINER');
$sql="SELECT l.action,l.details,l.created_at,u.name AS actor_name,e.title AS exam_title FROM audit_log l LEFT JOIN users u ON u.id=l.actor_user_id LEFT JOIN exams e ON e.id=l.exam_id WHERE l.action IN ('EXAM_PUBLISHED','RESULTS_RELEASED')";$params=[];
if($_SESSION['role']==='EXAMINER'){$sql.=' AND e.examiner_id=?';$params[]=$_SESSION['user_id'];}
$sql.=' ORDER BY l.created_at DESC,l.id DESC';$stmt=$pdo->prepare($sql);$stmt->execute($params);$events=$stmt->fetchAll();
page_start('Audit history');?><p><a href="<?=h(app_url('/dashboard.php'))?>">Dashboard</a></p><p class="muted">Exam publishing and result releases are recorded here. Student answers and scores are not included.</p>
<?php if(!$events): ?><p class="empty">No exam events have been recorded yet.</p><?php else: ?><table><thead><tr><th>Event</th><th>Exam</th><th>Performed by</th><th>When (local)</th></tr></thead><tbody><?php foreach($events as $event): ?><tr><td><?= $event['action']==='EXAM_PUBLISHED'?'Exam published':'Results released' ?></td><td><?=h($event['exam_title']??'Exam no longer available')?></td><td><?=h($event['actor_name']??'Account no longer available')?></td><td><?=local_time_tag($event['created_at'])?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?><?php page_end(); ?>
