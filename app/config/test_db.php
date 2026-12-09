<?php

$db = require (file_exists(__DIR__ . '/db.local.php') ? __DIR__ . '/db.local.php' : __DIR__ . '/db.php');
//// test database! Important not to run tests on production or development databases
//$db['dsn'] = 'mysql:host=localhost;dbname=yii2basic_test';

return $db;
