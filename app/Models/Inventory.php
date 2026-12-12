<?php
namespace Models;
use Core\Security as V;
final class Inventory extends Store {
    public function save(array $data): void {
        $name=V::text($data['name']??'',100); $sku=V::text($data['sku']??'',30);
        if (!preg_match('/^[A-Za-z0-9._-]{2,30}$/D',$sku)) throw new \DomainException('El código debe tener entre 2 y 30 caracteres: letras, números, punto, guion o guion bajo.');
        $variety=$data['variety']??'';
        if (!in_array($variety,['Geisha','Sarchi','Marsellesa'],true)) throw new \DomainException('Seleccione una variedad válida.');
        $priceN=V::decimal($data['price']??'',2); $minN=V::decimal($data['min_stock']??'',3,false);
        if ($priceN>999999) throw new \DomainException('El precio por kg no puede superar S/ 9,999.99.');
        if ($minN>999999) throw new \DomainException('El stock mínimo no puede superar 999.999 kg.');
        $price=V::fixed($priceN,2); $min=V::fixed($minN,3);
        $values=[$sku,$name,$variety,$price,$min,isset($data['active'])?1:0];
        $rawId=$data['id']??null; $id=($rawId===null || $rawId==='')?0:V::id($rawId);
        if ($rawId!==null && $rawId!=='' && $id<1) throw new \DomainException('Producto inválido.');
        if ($id>0) {
            $values[]=$id;
            if (!$this->one('SELECT id FROM products WHERE id=?',[$id])) throw new \DomainException('Producto inexistente.');
            $this->run('UPDATE products SET sku=?,name=?,variety=?,price=?,min_stock=?,active=? WHERE id=?',$values);
        } else $this->run('INSERT INTO products(sku,name,variety,price,min_stock,active) VALUES(?,?,?,?,?,?)',$values);
    }
    public function move(array $d, int $user): void {
        $productId=V::id($d['product_id']??0);
        if ($productId<1) throw new \DomainException('Seleccione un producto.');
        $amount=V::decimal($d['quantity']??'',3); $reason=V::text($d['reason']??'',240);
        if ($amount>999999) throw new \DomainException('La cantidad por movimiento no puede superar 999.999 kg.');
        if (!in_array($d['type']??'', ['entrada','salida'], true)) throw new \DomainException('Tipo de movimiento inválido.');
        $this->db->beginTransaction();
        try {
            $p=$this->one('SELECT * FROM products WHERE id=? FOR UPDATE',[$productId]);
            if (!$p || !$p['active']) throw new \DomainException('Producto no disponible.');
            $stock=V::decimal($p['stock'],3,false); $delta=$d['type']==='entrada'?$amount:-$amount;
            if ($stock+$delta<0 || $stock+$delta>999999999) throw new \DomainException('Stock insuficiente o saldo fuera del rango permitido.');
            $balance=V::fixed($stock+$delta,3);
            $this->run('UPDATE products SET stock=? WHERE id=?',[$balance,$p['id']]);
            $this->run('INSERT INTO inventory_movements(product_id,user_id,type,quantity,balance,reason) VALUES(?,?,?,?,?,?)',[$p['id'],$user,$d['type'],V::fixed($delta,3),$balance,$reason]);
            $this->db->commit();
        } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }
    }
}
