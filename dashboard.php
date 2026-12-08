<?php
require __DIR__ . '/backend/bootstrap.php';
require_login();
page_start('Dashboard');
show_flash();
?>
<p>Welcome, <?= h($_SESSION['user_name']) ?>. Choose an area to continue.</p><section class="grid">
<?php if ($_SESSION['role'] === 'ADMIN'): ?>
<a class="tile" href="<?=h(app_url('/admin/users.php'))?>"><strong>Users</strong><span>Create accounts and assign roles</span></a>
<a class="tile" href="<?=h(app_url('/admin/classes.php'))?>"><strong>Classes</strong><span>Create classrooms and enroll students</span></a>
<a class="tile" href="<?=h(app_url('/audit.php'))?>"><strong>Audit history</strong><span>Review exam publishing and result releases</span></a>
<?php endif; ?>
<?php if ($_SESSION['role'] === 'EXAMINER'): ?>
<a class="tile" href="<?=h(app_url('/examiner/exams.php'))?>"><strong>Exams</strong><span>Create and schedule objective exams</span></a>
<a class="tile" href="<?=h(app_url('/examiner/submissions.php'))?>"><strong>Submissions</strong><span>Review scores and release results</span></a>
<a class="tile" href="<?=h(app_url('/audit.php'))?>"><strong>Audit history</strong><span>Review your exam events</span></a>
<?php endif; ?>
<?php if ($_SESSION['role'] === 'STUDENT'): ?>
<a class="tile" href="<?=h(app_url('/student/exams.php'))?>"><strong>My exams</strong><span>View assigned exams and continue attempts</span></a>
<a class="tile" href="<?=h(app_url('/student/results.php'))?>"><strong>My results</strong><span>View released results</span></a>
<?php endif; ?></section>
<?php page_end(); ?>
