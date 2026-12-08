<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$name = trim($argv[1] ?? '');
$email = trim($argv[2] ?? '');
if ($name === '' || text_length($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    fwrite(STDERR, "Usage: php tools/create-hosted-admin-sql.php \"Administrator Name\" admin@example.test\n");
    exit(2);
}

function text_length(string $value): int {
    $count = preg_match_all('/./us', $value);
    return $count === false ? strlen($value) : $count;
}
function sql_utf8_literal(string $value): string {
    return 'CONVERT(0x' . bin2hex($value) . ' USING utf8mb4)';
}

$temporaryPassword = bin2hex(random_bytes(9));
$passwordHash = password_hash($temporaryPassword, PASSWORD_DEFAULT);
echo "Paste this SQL into phpMyAdmin with the hosted database selected:\n\n";
echo 'INSERT INTO users (name,email,password_hash,role,password_reset_required) VALUES ('
    . sql_utf8_literal($name) . ','
    . sql_utf8_literal($email) . ','
    . sql_utf8_literal($passwordHash)
    . ",'ADMIN',1);\n\n";
echo "Temporary admin password (change it at first sign-in): {$temporaryPassword}\n";
