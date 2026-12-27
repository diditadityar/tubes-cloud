<?php
require __DIR__ . '/../inc/app.php'; mulai();
if ($_SERVER['REQUEST_METHOD'] === 'POST') { cek_token(); session_destroy(); }
header('Location: /login.php');
