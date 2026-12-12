<?php
namespace Core;
use PDO;
// Conexión independiente: el bloqueo de sesión no interfiere con las transacciones de venta.
final class DatabaseSessionHandler implements \SessionHandlerInterface, \SessionUpdateTimestampHandlerInterface {
    private PDO $db;
    public function __construct() { $this->db=Database::open(); }
    public function open(string $path,string $name): bool { return true; }
    public function close(): bool { if($this->db->inTransaction())$this->db->rollBack();return true; }
    public function read(string $id): string|false {
        $this->db->beginTransaction();
        $q=$this->db->prepare('INSERT INTO web_sessions(id,payload,expires_at) VALUES(?,?,?) ON DUPLICATE KEY UPDATE id=id');
        $q->execute([$id,'',time()+1800]);
        $q=$this->db->prepare('SELECT payload,expires_at FROM web_sessions WHERE id=? FOR UPDATE');$q->execute([$id]);$row=$q->fetch();
        return $row && (int)$row['expires_at']>time()?(string)$row['payload']:'';
    }
    public function write(string $id,string $data): bool {
        $q=$this->db->prepare('INSERT INTO web_sessions(id,payload,expires_at) VALUES(?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload),expires_at=VALUES(expires_at)');
        $ok=$q->execute([$id,$data,time()+1800]);if($this->db->inTransaction())$this->db->commit();return $ok;
    }
    public function destroy(string $id): bool {
        $q=$this->db->prepare('DELETE FROM web_sessions WHERE id=?');$ok=$q->execute([$id]);if($this->db->inTransaction())$this->db->commit();return $ok;
    }
    public function gc(int $max_lifetime): int|false {
        $q=$this->db->prepare('DELETE FROM web_sessions WHERE expires_at<?');$q->execute([time()]);return $q->rowCount();
    }
    public function validateId(string $id): bool {
        $q=$this->db->prepare('SELECT id FROM web_sessions WHERE id=? AND expires_at>?');$q->execute([$id,time()]);return (bool)$q->fetch();
    }
    public function updateTimestamp(string $id,string $data): bool { return $this->write($id,$data); }
}
