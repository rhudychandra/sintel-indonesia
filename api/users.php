<?php
require __DIR__ . '/db.php';
require __DIR__ . '/middleware.php';
$pdo = getPDO();

// Only admin/administrator can manage users
$current = require_role(['Administrator']);

$method = $_SERVER['REQUEST_METHOD'];

if($method === 'GET'){
  // list with pagination
  $page = max(1,intval($_GET['page']??1)); $per = min(200,max(10,intval($_GET['per_page']??50)));
  $offset = ($page-1)*$per;
  $stmt = $pdo->prepare('SELECT id,username,role,display_name,branches,created_at FROM users ORDER BY id DESC LIMIT ? OFFSET ?');
  $stmt->bindValue(1,$per,PDO::PARAM_INT); $stmt->bindValue(2,$offset,PDO::PARAM_INT);
  $stmt->execute();
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $count = $pdo->query('SELECT COUNT(*) as c FROM users')->fetch(PDO::FETCH_ASSOC)['c'];
  json(['ok'=>true,'users'=>$rows,'meta'=>['page'=>$page,'per_page'=>$per,'total'=>intval($count)]]);
}

if($method === 'POST'){
  $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
  if(empty($data['username'])||empty($data['password'])||empty($data['role'])){ http_response_code(400); json(['error'=>'Missing fields']); }
  $hash = password_hash($data['password'],PASSWORD_DEFAULT);
  $stmt = $pdo->prepare('INSERT INTO users (username,password,role,display_name,branches) VALUES (?,?,?,?,?)');
  $stmt->execute([$data['username'],$hash,$data['role'],$data['display_name'] ?? null,$data['branches'] ?? '']);
  json(['ok'=>true,'id'=>$pdo->lastInsertId()]);
}

if($method === 'PUT'){
  parse_str(file_get_contents('php://input'), $data);
  if(empty($data['id'])){ http_response_code(400); json(['error'=>'Missing id']); }
  $fields = [];$params=[];
  if(isset($data['password']) && $data['password'] !== ''){ $fields[]='password=?'; $params[] = password_hash($data['password'],PASSWORD_DEFAULT);} 
  if(isset($data['role'])){ $fields[]='role=?'; $params[] = $data['role']; }
  if(isset($data['display_name'])){ $fields[]='display_name=?'; $params[] = $data['display_name']; }
  if(isset($data['branches'])){ $fields[]='branches=?'; $params[] = $data['branches']; }
  if(empty($fields)){ http_response_code(400); json(['error'=>'No fields to update']); }
  $params[] = $data['id'];
  $stmt = $pdo->prepare('UPDATE users SET '.implode(',',$fields).' WHERE id = ?');
  $stmt->execute($params);
  json(['ok'=>true]);
}

if($method === 'DELETE'){
  parse_str(file_get_contents('php://input'), $data);
  if(empty($data['id'])){ http_response_code(400); json(['error'=>'Missing id']); }
  $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
  $stmt->execute([$data['id']]);
  json(['ok'=>true]);
}
