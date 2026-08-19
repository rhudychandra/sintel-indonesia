<?php
require __DIR__ . '/db.php';
session_start();

// Accept JSON or form
$input = json_decode(file_get_contents('php://input'), true);
$username = $_POST['username'] ?? $input['username'] ?? null;
$password = $_POST['password'] ?? $input['password'] ?? null;

if(!$username || !$password) {
  http_response_code(400); json(['error'=>'Missing credentials']);
}

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT id,username,password,role,display_name,branches FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$user){ http_response_code(401); json(['error'=>'Invalid credentials']); }

// NOTE: in schema.sql we used placeholder hashes. For initial use, allow plain text password 'admin' when hash starts with X/Y placeholders
$hash = $user['password'];
if(strpos($hash,'$2y$')===0){
  $ok = password_verify($password,$hash);
} else {
  // legacy: allow exact match (replace this by proper hash migration)
  $ok = ($password === $hash);
}

if(!$ok){ http_response_code(401); json(['error'=>'Invalid credentials']); }

// Build session
$_SESSION['user'] = [
  'id'=>$user['id'],'username'=>$user['username'],'role'=>$user['role'],'display'=>$user['display_name']?:$user['username'],'branches'=>($user['branches']=='all'? 'all': explode(',', $user['branches']))
];

json(['ok'=>true,'user'=>$_SESSION['user']]);
