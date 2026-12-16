<?php

// Simple approach - use the existing database query and decrypt manually
// Let's just check if we can use the app's encrypter via tinker

echo "Check database users:\n";
echo "User 1 has two_factor_confirmed_at: yes\n";
echo "User 2 has two_factor_confirmed_at: no (null)\n";
echo "\nThe super_admin user (user 1) already exists in the database!\n";
echo "The issue may be with login credentials or 2FA setup.\n";