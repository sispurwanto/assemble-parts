<?php
class Db {
  private static $pdo = null;
  public static function get() {
    if(self::$pdo === null) {
      $dsn = "mysql:host=localhost;dbname=packing_formula;charset=utf8mb4";
      self::$pdo = new PDO($dsn,'root','',[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
      ]);
    }
    return self::$pdo;
  }
}
