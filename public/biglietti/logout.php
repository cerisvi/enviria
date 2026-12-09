<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

startStaffSession();
$_SESSION = [];
session_destroy();

header('Location: /biglietti/login.php');
