<?php
namespace Core;
use PDO;
final class Database {
    private static ?PDO $pdo = null;
    public static function connection(): PDO {
        if (!self::$pdo) {
            self::$pdo = self::open();
        }
        return self::$pdo;
    }
    public static function open(): PDO {
        $c = require dirname(__DIR__, 2).'/config/config.php';
        $options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>10];
        $ca=getenv('DB_SSL_CA') ?: ((getenv('TIDB_HOST') || getenv('DB_SSL')==='1')?dirname(__DIR__,2).'/config/certs/cacert.pem':null);
        if($ca) {
            $caOption=defined('Pdo\\Mysql::ATTR_SSL_CA')?constant('Pdo\\Mysql::ATTR_SSL_CA'):PDO::MYSQL_ATTR_SSL_CA;
            $verifyOption=defined('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')?constant('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT'):PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT;
            $options[$caOption]=$ca;$options[$verifyOption]=true;
        }
        $pdo=new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4",$c['username'],$c['password'],$options);
        $pdo->exec("SET time_zone = '-05:00'");return $pdo;
    }
}
