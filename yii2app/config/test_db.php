<?php
$db = require __DIR__ . '/db.php';
// Use simple_profile (or override with a dedicated test DB if configured)
$db['dsn'] = 'mysql:host=127.0.0.1;port=3306;dbname=simple_profile';

return $db;
