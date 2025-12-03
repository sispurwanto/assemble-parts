<?php
require_once __DIR__.'/../src/Models.php';
require_once __DIR__.'/../src/Packer.php';

header('Content-Type: application/json');

// Simple input: JSON { items: [{kode, qty},...], steelcases: [1,2] }
$input = json_decode(file_get_contents('php://input'), true);
if(!$input) { echo json_encode(['error'=>'invalid input']); exit; }
$items = $input['items'] ?? [];
$steel_ids = $input['steelcases'] ?? [];

if(empty($items) || empty($steel_ids)) {
  echo json_encode(['error'=>'need items and steelcases']); exit;
}

error_log("Debug: " . json_encode($steel_ids));

// preload parts map
$db = Db::get();
$in = implode(',', array_fill(0,count($items),'?'));
$codes = array_map(function($i){return $i['kode'];}, $items);
$stmt = $db->prepare("SELECT * FROM part_item WHERE kode IN (".implode(',', array_fill(0,count($codes),'?')).")");
$stmt->execute($codes);
$parts = $stmt->fetchAll(PDO::FETCH_ASSOC);
$partsMap = [];
foreach($parts as $p) $partsMap[$p['kode']] = $p;

// load steelcases
$steelcases = Models::getSteelcasesByIds($steel_ids);

// run packer
$packer = new Packer($steelcases);
$results = $packer->pack($items, $partsMap);

// optionally, persist request and results
$request_id = Models::savePackRequest($items, $steel_ids, $input['note'] ?? null);

// persist packing_result summary (simplified)
$stmtRes = $db->prepare("INSERT INTO packing_result (request_id, steelcase_id, used_volume, used_weight) VALUES (?,?,?,?)");
foreach($results as $k=>$r){
  if($k === '__unplaced') continue;
  $stmtRes->execute([$request_id,$r['steelcase']['id'],$r['used_volume'],$r['used_weight']]);
  $result_id = $db->lastInsertId();
  $stmtItem = $db->prepare("INSERT INTO packing_result_item (result_id, part_kode, qty, pos_x, pos_y, pos_z) VALUES (?,?,?,?,?,?)");
  foreach($r['items'] as $it){
    $stmtItem->execute([$result_id, $it['kode'], $it['qty'], $it['pos']['x'], $it['pos']['y'], $it['pos']['z']]);
  }
}

// return response
echo json_encode(['request_id'=>$request_id,'results'=>$results], JSON_PRETTY_PRINT);
