<?php
require_once __DIR__.'/Db.php';

class Models {
  public static function getPart($kode) {
    $db = Db::get();
    $stmt = $db->prepare("SELECT * FROM part_item WHERE kode=:k");
    $stmt->execute([':k'=>$kode]);
    return $stmt->fetch();
  }
  public static function getSteelcasesByIds($ids) {
    if(empty($ids)) return [];
    $db = Db::get();
    $in = implode(',', array_fill(0,count($ids),'?'));
    $stmt = $db->prepare("SELECT * FROM steelcase WHERE id IN ($in) ORDER BY id");
    $stmt->execute($ids);
    return $stmt->fetchAll();
  }
  public static function savePackRequest($items, $steelcase_ids, $note=null) {
    $db = Db::get();
    $db->beginTransaction();
    $db->prepare("INSERT INTO pack_request (note) VALUES (?)")->execute([$note]);
    $request_id = $db->lastInsertId();
    $stmt = $db->prepare("INSERT INTO pack_request_item (request_id, part_kode, qty) VALUES (?,?,?)");
    foreach($items as $it) $stmt->execute([$request_id,$it['kode'],$it['qty']]);
    $db->commit();
    return $request_id;
  }
}
