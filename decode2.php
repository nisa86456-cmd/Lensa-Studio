<?php

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$key = base64_decode(config('app.key'));
$encrypter = new Illuminate\Support\Encrypter($key, 'aes-256-cbc');

$email1_encrypted = 'eyJpdiI6IklUWUZLU3lTNHRhUStsMmRPVjl2NUE9PSIsInZhbHVlIjoienVwcFl0S3RER0lmdktLcWJLdXNDUlI2L0lOT0psRml3Z1NGdkx6QVdpQT0iLCJtYWMiOiJiMWI4YTRmZWQzYWJmNzI4NjBhZjFlMzQyNjU5YTBkMDI5MmRmNWM1ZWIwZGUyMjAxYTMxOGNhZTExYjYxMDQwIiwidGFnIjoiIn0=';
$email2_encrypted = 'eyJpdiI6Ikd5TVJZWTloZ0t0SUJBa3ZmTU1LS3c9PSIsInZhbHVlIjoiNm8xRE16dWN3SjM3R1psVVZkMTNEdz09IiwibWFjIjoiZjYzNzhkM2MxMDdkNTA4Y2VmNjdmYWYwYWI1NzBkNzNjYWU5YzA3NDE1OGU0YTFkYThjMWNlNzc2ZGRmOTZhYyIsInRhZyI6IiJ9';

try {
    $email1 = $encrypter->decrypt($email1_encrypted);
    $email2 = $encrypter->decrypt($email2_encrypted);
    echo "Email 1 (Super Admin): " . $email1 . PHP_EOL;
    echo "Email 2 (Admin): " . $email2 . PHP_EOL;
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . PHP_EOL;
}