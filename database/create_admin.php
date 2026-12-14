<?php
declare(strict_types=1);

/**
 * Creates the first Admin account from the command line, so no password is ever stored in a file.
 *
 *   php database/create_admin.php <username> <password> "<full name>"
 */
if (PHP_SAPI !== 'cli') {
    exit('Run this script from the command line.');
}

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/UserRepository.php';

$config = require __DIR__ . '/../config/config.php';

[$script, $username, $password, $fullName] = array_pad($argv, 4, '');
if ($username === '' || $password === '') {
    exit("Usage: php database/create_admin.php <username> <password> \"<full name>\"\n");
}

$repo  = new PharmaSync\UserRepository(PharmaSync\Database::connection($config['db']));
$input = [
    'username'  => $username,
    'password'  => $password,
    'full_name' => $fullName !== '' ? $fullName : 'Administrator',
    'role'      => 'admin',
];

$errors = $repo->validate($input);
if ($errors) {
    exit("Could not create the Admin:\n - " . implode("\n - ", $errors) . "\n");
}

$repo->create($input);
echo "Admin '{$username}' created. You can now log in.\n";
