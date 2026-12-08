<?php
require __DIR__ . '/../backend/bootstrap.php';
require_role('ADMIN');
header('Cache-Control: no-store, private');

function safe_csv_cell(string $value): string {
    return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) ? "'" . $value : $value;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'preview') {
        $upload = $_FILES['user_csv'] ?? [];
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $error = 'Choose a CSV file to import.';
        } elseif (($upload['size'] ?? 0) > 524288 || empty($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
            $error = 'The CSV must be smaller than 512 KB.';
        } else {
            $handle = fopen($upload['tmp_name'], 'rb');
            if (!$handle) {
                $error = 'The uploaded CSV could not be read.';
            } else {
                $headers = fgetcsv($handle, 8192, ',', '"', '\\');
                if (!$headers) {
                    $error = 'The CSV is empty or missing its header row.';
                } else {
                    $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$headers[0]);
                    $headers = array_map(static fn($value) => strtolower(trim((string)$value)), $headers);
                    if ($headers !== ['name', 'email', 'role']) {
                        $error = 'CSV headers must be exactly: name,email,role.';
                    } else {
                        $rows = [];
                        $seenEmails = [];
                        $line = 1;
                        while (($fields = fgetcsv($handle, 8192, ',', '"', '\\')) !== false) {
                            $line++;
                            if ($fields === [null] || (count($fields) === 1 && trim((string)$fields[0]) === '')) continue;
                            if (count($fields) !== 3) {
                                $error = "Row {$line} must have exactly three columns.";
                                break;
                            }
                            $name = trim((string)$fields[0]);
                            $email = trim((string)$fields[1]);
                            $role = strtoupper(trim((string)$fields[2]));
                            $emailKey = strtolower($email);
                            if ($name === '' || text_length($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || !in_array($role, ['STUDENT', 'EXAMINER'], true)) {
                                $error = "Row {$line} has an invalid name, email, or role. Roles must be STUDENT or EXAMINER.";
                                break;
                            }
                            if (isset($seenEmails[$emailKey])) {
                                $error = "Row {$line} repeats an email address already listed in this file.";
                                break;
                            }
                            $seenEmails[$emailKey] = true;
                            $rows[] = ['name' => $name, 'email' => $email, 'role' => $role];
                            if (count($rows) > 100) {
                                $error = 'A single import is limited to 100 accounts.';
                                break;
                            }
                        }
                        if ($error === '' && !$rows) $error = 'The CSV contains no account rows.';
                        if ($error === '') {
                            $emailList = array_column($rows, 'email');
                            $placeholders = implode(',', array_fill(0, count($emailList), '?'));
                            $stmt = $pdo->prepare("SELECT email FROM users WHERE email IN ({$placeholders})");
                            $stmt->execute($emailList);
                            $existing = array_map('strtolower', $stmt->fetchAll(PDO::FETCH_COLUMN));
                            if ($existing) {
                                $error = 'These email addresses are already in use: ' . implode(', ', $existing) . '. Remove them from the CSV and upload it again.';
                            } else {
                                $_SESSION['user_import_preview'] = ['key' => bin2hex(random_bytes(24)), 'rows' => $rows];
                                flash(count($rows) . ' accounts are ready. Review the list before creating them.', 'warning');
                                fclose($handle);
                                redirect(app_url('/admin/import-users.php'));
                            }
                        }
                    }
                }
                fclose($handle);
            }
        }
    } elseif ($action === 'create_accounts') {
        $preview = $_SESSION['user_import_preview'] ?? null;
        $key = $_POST['preview_key'] ?? '';
        if (!$preview || !is_string($key) || !hash_equals($preview['key'], $key)) {
            $error = 'This preview expired. Upload and preview the CSV again.';
        } else {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('INSERT INTO users (name,email,password_hash,role,password_reset_required) VALUES (?,?,?,?,1)');
                $credentials = [];
                foreach ($preview['rows'] as $row) {
                    $temporaryPassword = bin2hex(random_bytes(9));
                    $stmt->execute([$row['name'], $row['email'], password_hash($temporaryPassword, PASSWORD_DEFAULT), $row['role']]);
                    $credentials[] = $row + ['password' => $temporaryPassword];
                }
                $pdo->commit();
                unset($_SESSION['user_import_preview']);
                $_SESSION['user_import_credentials'] = $credentials;
                flash(count($credentials) . ' accounts created. Download the temporary credentials now.');
                redirect(app_url('/admin/import-users.php'));
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'No accounts were created. One or more email addresses may have been added since the preview; check the account list and upload the CSV again.';
            }
        }
    } elseif ($action === 'cancel_preview') {
        unset($_SESSION['user_import_preview']);
        redirect(app_url('/admin/import-users.php'));
    } elseif ($action === 'download_credentials') {
        $credentials = $_SESSION['user_import_credentials'] ?? [];
        if (!$credentials) {
            flash('There are no temporary credentials waiting to download.', 'warning');
            redirect(app_url('/admin/import-users.php'));
        }
        unset($_SESSION['user_import_credentials']);
        session_write_close();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="examflow-temporary-credentials-' . gmdate('Ymd-His') . '.csv"');
        $output = fopen('php://output', 'wb');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['name', 'email', 'role', 'temporary_password']);
        foreach ($credentials as $credential) {
            fputcsv($output, [safe_csv_cell($credential['name']), safe_csv_cell($credential['email']), safe_csv_cell($credential['role']), $credential['password']]);
        }
        fclose($output);
        exit;
    }
}

$preview = $_SESSION['user_import_preview'] ?? null;
$credentials = $_SESSION['user_import_credentials'] ?? null;
page_start('Import accounts from CSV');
show_flash();
?>
<p><a href="<?=h(app_url('/admin/users.php'))?>">Back to user management</a></p>
<?php if ($error): ?><p class="notice error"><?=h($error)?></p><?php endif; ?>

<?php if ($credentials): ?>
  <section class="card import-result-card">
    <p class="account-kicker">IMPORT COMPLETE</p>
    <h2>Accounts created</h2>
    <p class="muted">Temporary passwords are shown only once. Download this file and share each person's sign-in details privately. Everyone will be required to change their password at first sign-in.</p>
    <div class="import-table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Temporary password</th></tr></thead><tbody>
    <?php foreach ($credentials as $credential): ?><tr><td><?=h($credential['name'])?></td><td><?=h($credential['email'])?></td><td><?=h($credential['role'])?></td><td><code><?=h($credential['password'])?></code></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="download_credentials"><button type="submit">Download credentials CSV</button></form>
  </section>
<?php elseif ($preview): ?>
  <section class="card import-preview-card">
    <p class="account-kicker">REVIEW BEFORE CREATING</p>
    <h2><?=count($preview['rows'])?> accounts ready to create</h2>
    <p class="muted">The platform will generate a temporary password for each person. All imported users must change it at first sign-in.</p>
    <div class="import-table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th></tr></thead><tbody>
    <?php foreach ($preview['rows'] as $row): ?><tr><td><?=h($row['name'])?></td><td><?=h($row['email'])?></td><td><?=h($row['role'])?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <div class="import-actions">
      <form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="create_accounts"><input type="hidden" name="preview_key" value="<?=h($preview['key'])?>"><button type="submit" onclick="return confirm('Create all <?=count($preview['rows'])?> accounts?')">Create all accounts</button></form>
      <form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="cancel_preview"><button class="secondary" type="submit">Cancel</button></form>
    </div>
  </section>
<?php else: ?>
  <section class="card import-upload-card">
    <p class="account-kicker">BULK ACCOUNT SETUP</p>
    <h2>Import student and examiner accounts</h2>
    <p class="muted">Upload a CSV roster. We’ll validate every row, let you review the accounts, and generate secure temporary passwords after you confirm.</p>
    <p><a href="<?=h(app_url('/docs/user-import-template.csv'))?>" download>Download the CSV template</a></p>
    <form method="post" enctype="multipart/form-data" data-user-csv-form>
      <input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="preview">
      <label class="csv-dropzone" for="user-csv"><span class="csv-drop-icon" aria-hidden="true">⇧</span><strong>Drop your CSV file here</strong><span>or click to browse · up to 100 accounts</span><input id="user-csv" type="file" name="user_csv" accept=".csv,text/csv" required></label>
      <p class="muted csv-file-name" data-csv-file-name>No file selected.</p>
      <button type="submit">Preview accounts</button>
    </form>
    <div class="import-format"><strong>Required columns</strong><code>name,email,role</code><span>Use STUDENT or EXAMINER for each role. Header names must match exactly.</span></div>
  </section>
<?php endif; ?>
<script>
const csvInput=document.getElementById('user-csv');
const csvDropzone=document.querySelector('.csv-dropzone');
const csvFileName=document.querySelector('[data-csv-file-name]');
if(csvInput&&csvDropzone){
  const showFile=()=>{csvFileName.textContent=csvInput.files.length?csvInput.files[0].name:'No file selected.';};
  csvInput.addEventListener('change',showFile);
  ['dragenter','dragover'].forEach(type=>csvDropzone.addEventListener(type,event=>{event.preventDefault();csvDropzone.classList.add('is-dragging');}));
  ['dragleave','drop'].forEach(type=>csvDropzone.addEventListener(type,event=>{event.preventDefault();csvDropzone.classList.remove('is-dragging');}));
  csvDropzone.addEventListener('drop',event=>{if(event.dataTransfer.files.length){csvInput.files=event.dataTransfer.files;showFile();}});
}
</script>
<?php page_end(); ?>
