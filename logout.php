<?php
// Logout - destroy the session and go back to login
include 'functions.php';
startSession();
if ($_SERVER['REQUEST_METHOD'] === 'POST') checkCsrf();
$_SESSION = [];
session_destroy();
redirect('login.php');
