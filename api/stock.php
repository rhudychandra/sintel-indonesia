<?php
require __DIR__ . '/db.php';
require __DIR__ . '/middleware.php';
$pdo = getPDO();

// protect route
$user = require_auth();

function validate_stock($data){
  $errors = [];
  if(empty($data['branch'])) $errors[]='branch';
  if(empty($data['sku'])) $errors[]='sku';
  if(!isset($data['qty']) || !is_numeric($data['qty']) || intval($data['qty'])==0) $errors[]='qty';
  return $errors;
}

if($_SERVER['REQUEST_METHOD']==='POST'){
  $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
  $errs = validate_stock($data);
  if($errs){ http_response_code(400); json(['error'=>'validation','fields'=>$errs]); }
  // restrict branch if user has limited branches
  if($user['branches'] !== 'all' && is_array($user['branches']) && !in_array($data['branch'],$user['branches'])){
    http_response_code(403); json(['error'=>'Forbidden branch']);
  }
  $stmt = $pdo->prepare('INSERT INTO stocks (branch,sku,description,qty) VALUES (?,?,?,?)');
  $stmt->execute([$data['branch'],$data['sku'],$data['desc'] ?? null,intval($data['qty'])]);
  json(['ok'=>true,'id'=>$pdo->lastInsertId()]);
}

// GET: list stocks with pagination and optional export
$page = max(1,intval($_GET['page']??1)); $per = min(200,max(10,intval($_GET['per_page']??50)));
$branchFilter = $_GET['branch'] ?? null;
$params = [];
$where = '';
if($branchFilter){ $where = ' WHERE branch = ? '; $params[] = $branchFilter; }
// if user limited, enforce
if($user['branches'] !== 'all' && is_array($user['branches'])){
  if($where) { $where .= ' AND branch IN ('.implode(',',array_fill(0,count($user['branches'],'?'))).')'; }
  else { $where = ' WHERE branch IN ('.implode(',',array_fill(0,count($user['branches']),'?')).')'; }
  $params = array_merge($params, $user['branches']);
}

$offset = ($page-1)*$per;
$countStmt = $pdo->prepare('SELECT COUNT(*) as cnt FROM stocks '.$where);
$countStmt->execute($params);
$total = $countStmt->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;

$stmt = $pdo->prepare('SELECT * FROM stocks '.$where.' ORDER BY created_at DESC LIMIT ? OFFSET ?');
$execParams = array_merge($params, [$per,$offset]);
// PDO requires proper types for LIMIT,OFFSET — bind separately
foreach($execParams as $i=>$v){ $stmt->bindValue($i+1,$v); }
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// export CSV
if(isset($_GET['export']) && $_GET['export']==='csv'){
  $headers = ['created_at','branch','sku','description','qty'];
  send_csv('stocks.csv',$rows,$headers);
}

json(['ok'=>true,'stocks'=>$rows,'meta'=>['page'=>$page,'per_page'=>$per,'total'=>intval($total)]]);
