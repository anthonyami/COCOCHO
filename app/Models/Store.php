<?php
namespace Models;
use Core\Database;
use PDO;
class Store {
    protected PDO $db;
    public function __construct() { $this->db=Database::connection(); }
    public function all(string $sql, array $params=[]): array { $q=$this->db->prepare($sql); $q->execute($params); return $q->fetchAll(); }
    public function one(string $sql, array $params=[]): ?array { return $this->all($sql,$params)[0] ?? null; }
    public function run(string $sql, array $params=[]): void { $q=$this->db->prepare($sql); $q->execute($params); }
    public function products(?string $search=null, ?int $limit=null, int $offset=0): array {
        $where="NOT (active=0 AND sku LIKE 'HTTP-%')"; $params=[];
        if($search!==null && trim($search)!=='') { $like='%'.trim($search).'%'; $where.=' AND (name LIKE ? OR sku LIKE ? OR variety LIKE ?)'; $params=[$like,$like,$like]; }
        $sql="SELECT * FROM products WHERE $where ORDER BY active DESC, name";
        if($limit!==null) $sql.=' LIMIT '.(int)$limit.' OFFSET '.(int)$offset;
        return $this->all($sql,$params);
    }
    public function productsCount(?string $search=null): int {
        $where="NOT (active=0 AND sku LIKE 'HTTP-%')"; $params=[];
        if($search!==null && trim($search)!=='') { $like='%'.trim($search).'%'; $where.=' AND (name LIKE ? OR sku LIKE ? OR variety LIKE ?)'; $params=[$like,$like,$like]; }
        return (int)($this->one("SELECT COUNT(*) n FROM products WHERE $where",$params)['n']??0);
    }
    public function productsSummary(): array {
        return $this->one("SELECT COUNT(*) total, COALESCE(SUM(active),0) active, COALESCE(SUM(stock),0) stock FROM products WHERE NOT (active=0 AND sku LIKE 'HTTP-%')")
            ?? ['total'=>0,'active'=>0,'stock'=>0];
    }
    public function clients(?string $search=null, ?int $limit=null, int $offset=0): array {
        $where=''; $params=[];
        if($search!==null && trim($search)!=='') { $like='%'.trim($search).'%'; $where='WHERE (c.name LIKE ? OR c.document LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)'; $params=[$like,$like,$like,$like]; }
        $sql="SELECT c.*, COALESCE(SUM(s.total),0) spent, COUNT(s.id) purchases FROM clients c LEFT JOIN sales s ON s.client_id=c.id $where GROUP BY c.id ORDER BY c.name";
        if($limit!==null) $sql.=' LIMIT '.(int)$limit.' OFFSET '.(int)$offset;
        return $this->all($sql,$params);
    }
    public function clientsCount(?string $search=null): int {
        $where=''; $params=[];
        if($search!==null && trim($search)!=='') { $like='%'.trim($search).'%'; $where='WHERE (c.name LIKE ? OR c.document LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)'; $params=[$like,$like,$like,$like]; }
        return (int)($this->one("SELECT COUNT(*) n FROM clients c $where",$params)['n']??0);
    }
    private function salesFilter(string $from,string $to,?string $search,string $payment): array {
        $where='s.created_at>=? AND s.created_at<DATE_ADD(?, INTERVAL 1 DAY)'; $params=[$from,$to];
        if($payment!=='') { $where.=' AND s.payment=?'; $params[]=$payment; }
        if($search!==null && trim($search)!=='') {
            $like='%'.trim($search).'%';
            $where.=" AND (c.name LIKE ? OR s.payment LIKE ? OR s.notes LIKE ? OR CAST(s.total AS CHAR) LIKE ? OR CONCAT('V-',LPAD(s.id,6,'0')) LIKE ?)";
            array_push($params,$like,$like,$like,$like,$like);
        }
        return [$where,$params];
    }
    public function sales(string $from, string $to, ?string $search=null, ?int $limit=null, int $offset=0, string $payment=''): array {
        [$where,$params]=$this->salesFilter($from,$to,$search,$payment);
        $sql="SELECT s.*, c.name client, u.name seller FROM sales s JOIN clients c ON c.id=s.client_id JOIN users u ON u.id=s.user_id WHERE $where ORDER BY s.id DESC";
        if($limit!==null) $sql.=' LIMIT '.(int)$limit.' OFFSET '.(int)$offset;
        return $this->all($sql,$params);
    }
    public function salesSummary(string $from,string $to,?string $search=null,string $payment=''): array {
        [$where,$params]=$this->salesFilter($from,$to,$search,$payment);
        return $this->one("SELECT COUNT(*) count, COALESCE(SUM(s.total),0) total FROM sales s JOIN clients c ON c.id=s.client_id WHERE $where",$params)
            ?? ['count'=>0,'total'=>0];
    }
    private function movementsFilter(string $from,string $to,?string $search): array {
        $where='m.created_at>=? AND m.created_at<DATE_ADD(?, INTERVAL 1 DAY)'; $params=[$from,$to];
        if($search!==null && trim($search)!=='') {
            $like='%'.trim($search).'%';
            $where.=' AND (p.name LIKE ? OR m.reason LIKE ? OR u.name LIKE ? OR m.type LIKE ?)';
            array_push($params,$like,$like,$like,$like);
        }
        return [$where,$params];
    }
    public function movements(string $from, string $to, ?string $search=null, ?int $limit=null, int $offset=0): array {
        [$where,$params]=$this->movementsFilter($from,$to,$search);
        $sql="SELECT m.*, p.name product, u.name operator FROM inventory_movements m JOIN products p ON p.id=m.product_id JOIN users u ON u.id=m.user_id WHERE $where ORDER BY m.id DESC";
        if($limit!==null) $sql.=' LIMIT '.(int)$limit.' OFFSET '.(int)$offset;
        return $this->all($sql,$params);
    }
    public function movementsCount(string $from,string $to,?string $search=null): int {
        [$where,$params]=$this->movementsFilter($from,$to,$search);
        return (int)($this->one("SELECT COUNT(*) n FROM inventory_movements m JOIN products p ON p.id=m.product_id JOIN users u ON u.id=m.user_id WHERE $where",$params)['n']??0);
    }
    public function top(string $from, string $to): array { return $this->all('SELECT d.product_name name, SUM(d.quantity) quantity, SUM(d.subtotal) total FROM sale_items d JOIN products p ON p.id=d.product_id JOIN sales s ON s.id=d.sale_id WHERE s.created_at>=? AND s.created_at<DATE_ADD(?, INTERVAL 1 DAY) AND p.sku NOT LIKE \'HTTP-%\' GROUP BY d.product_name ORDER BY quantity DESC',[$from,$to]); }
}
