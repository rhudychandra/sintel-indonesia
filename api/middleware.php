<?php
require __DIR__ . '/db.php';
session_start();

function require_auth(){
  if(empty($_SESSION['user'])){
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error'=>'Unauthenticated']);
    exit;
  }
  return $_SESSION['user'];
}

function require_role(array $roles){
  $user = require_auth();
  if(!in_array($user['role'],$roles)){
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error'=>'Forbidden']);
    exit;
  }
  return $user;
}

function send_csv($filename, $rows, $headers){
  header('Content-Type: text/csv');
  header('Content-Disposition: attachment; filename="'.basename($filename).'"');
  $out = fopen('php://output','w');
  fputcsv($out, $headers);
  foreach($rows as $r){
    $line = [];
    foreach($headers as $h){ $line[] = $r[$h] ?? ''; }
    fputcsv($out, $line);
  }
  fclose($out);
  exit;
}
