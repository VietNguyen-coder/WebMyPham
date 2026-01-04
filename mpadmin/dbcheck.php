<?php
require_once __DIR__.'/includes/config.php';
$r = $conn->query("SELECT DATABASE() db, @@port p, @@hostname h");
$info = $r ? $r->fetch_assoc() : ['db'=>null,'p'=>null,'h'=>null];
header('Content-Type: text/plain; charset=utf-8');
echo "DB app dùng : ".($info['db'] ?? 'NULL')."\n";
echo "MySQL host  : ".($info['h'] ?? 'NULL')."\n";
echo "MySQL port  : ".($info['p'] ?? 'NULL')."\n";
