<?php
// Simple DB helper
define('DB_HOST','127.0.0.1');
define('DB_NAME','sintel_indonesia');
define('DB_USER','root');
define('DB_PASS','');

function getPDO(){
  static $pdo=null;
  if($pdo) return $pdo;
  $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4';
  $pdo = new PDO($dsn,DB_USER,DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  return $pdo;
}

function json($data){ header('Content-Type: application/json'); echo json_encode($data); exit; }
