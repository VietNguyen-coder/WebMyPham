<?php
require_once __DIR__ . '/includes/functions.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "<pre>";
echo "PHP SESSION: "; var_dump(session_status() === PHP_SESSION_ACTIVE);
echo "\nUser session: "; var_dump($_SESSION);

echo "\nCurrent DB: ";
echo $pdo->query("SELECT DATABASE()")->fetchColumn();

echo "\nTables:\n";
$rows = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_NUM);
foreach ($rows as $r) echo "- {$r[0]}\n";

echo "\nmyuser structure:\n";
try {
  $desc = $pdo->query("DESCRIBE myuser")->fetchAll(PDO::FETCH_ASSOC);
  print_r($desc);
} catch (Throwable $e) {
  echo "DESCRIBE myuser ERROR: ".$e->getMessage()."\n";
}
echo "</pre>";
