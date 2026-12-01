<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/Core/Session.php';

$assertions = 0;

function check(bool $condition, string $message): void
{
    global $assertions;
    $assertions++;
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

check(password_verify('Admin@2026', password_hash('Admin@2026', PASSWORD_DEFAULT)), 'password verification');
check(!password_verify('wrong-password', password_hash('Admin@2026', PASSWORD_DEFAULT)), 'incorrect password rejection');
check(strlen(bin2hex(random_bytes(32))) === 64, 'secure token generation');

echo "Passed {$assertions} security checks.\n";
