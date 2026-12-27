<?php // Hanya menampilkan nomor server. Dipakai untuk pengujian load balancer.
$cfg = parse_ini_file(getenv('WEBAPP_INI') ?: '/etc/webapp.ini', false, INI_SCANNER_RAW);
header('Content-Type: text/plain'); header('Cache-Control: no-store');
echo 'Server ' . $cfg['server_id'] . "\n";
