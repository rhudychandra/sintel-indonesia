<?php
require __DIR__ . '/db.php';
$pdo = getPDO();

function createIfNotExists($pdo,$username,$password,$role,$display,$branches){
  $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?'); $stmt->execute([$username]);
  if($stmt->fetch()) return;
  $hash = password_hash($password, PASSWORD_DEFAULT);
  $stmt = $pdo->prepare('INSERT INTO users (username,password,role,display_name,branches) VALUES (?,?,?,?,?)');
  $stmt->execute([$username,$hash,$role,$display,$branches]);
}

createIfNotExists($pdo,'admin','admin','Administrator','Administrator','all');
createIfNotExists($pdo,'manager','manager','Manager','Manager','all');
createIfNotExists($pdo,'spv_lubuk','spv123','SPV','SPV Lubuklinggau','TAP Kota Lubuklinggau');
createIfNotExists($pdo,'admin_pagar','adminp','Admin','Admin Pagar Alam','TAP Kota Pagar Alam');

echo "Seed complete\n";
