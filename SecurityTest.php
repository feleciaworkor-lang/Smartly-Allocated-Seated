<?php
$passed=0;
function securityCheck(bool $condition,string $message){global $passed;if(!$condition){fwrite(STDERR,'FAIL: '.$message."\n");exit(1);}echo 'PASS: '.$message."\n";$passed++;}
securityCheck(password_verify('Admin@2026',password_hash('Admin@2026',PASSWORD_DEFAULT)),'password verification');
securityCheck(!password_verify('wrong-password',password_hash('Admin@2026',PASSWORD_DEFAULT)),'incorrect password rejection');
securityCheck(strlen(bin2hex(random_bytes(32)))===64,'secure token generation');
echo 'Passed 3 security checks.'."\n";
