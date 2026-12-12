<?php
namespace Models;
use Core\Security as V;
final class Sale extends Store {
    public function create(array $d, int $user): int {
        if (!in_array($d['payment']??'', ['Efectivo','Yape','Transferencia'],true)) throw new \DomainException('Método de pago inválido.');
        $delivery=$d['delivery']??'local';
        if (!in_array($delivery,['local','shipping'],true)) throw new \DomainException('Modalidad de entrega inválida.');
        $notes=V::text($d['notes']??'',240,false);
        if ($delivery==='shipping') {
            $recipient=V::text($d['recipient']??'',100);
            $dni=V::text($d['recipient_dni']??'',8);
            $address=V::text($d['shipping_address']??'',120);
            if (!preg_match('/^[0-9]{8}$/D',$dni)) throw new \DomainException('El DNI del destinatario debe tener 8 dígitos.');
            $shippingInfo='ENVÍO | '.$recipient.' | DNI '.$dni.' | '.$address;
            $notes=$notes!=='' ? $shippingInfo.' | '.$notes : $shippingInfo;
            $length=function_exists('mb_strlen')?mb_strlen($notes,'UTF-8'):strlen($notes);
            if ($length>240) throw new \DomainException('El envío y las observaciones superan los 240 caracteres. Acorte la dirección o las notas.');
        }
        $d['notes']=$notes;
        $token=V::text($d['request_key']??'',64);
        if (!preg_match('/^[a-f0-9]{64}$/D',$token)) throw new \DomainException('Identificador de venta inválido.');
        if (!is_array($d['product_id']??null) || count($d['product_id'])<1 || count($d['product_id'])>50) throw new \DomainException('Agregue de 1 a 50 productos.');
        $ids=array_values($d['product_id']);
        $quantities=array_values(is_array($d['quantity']??null)?$d['quantity']:[]);
        $prices=array_values(is_array($d['price']??null)?$d['price']:[]);
        if (count($quantities)!==count($ids) || count($prices)!==count($ids)) throw new \DomainException('Complete la cantidad y el precio de cada producto.');
        $items=[];
        foreach ($ids as $i=>$rawId) {
            $id=V::id($rawId);
            if ($id<1) throw new \DomainException('Hay un producto inválido en la venta.');
            if (isset($items[$id])) throw new \DomainException('Cada producto debe figurar una sola vez.');
            $qty=V::decimal($quantities[$i]??'',3); $price=V::decimal($prices[$i]??'',2);
            if ($qty>999999) throw new \DomainException('Cada línea admite como máximo 999.999 kg.');
            if ($price>999999) throw new \DomainException('El precio por kg no puede superar S/ 9,999.99.');
            $items[$id]=['qty'=>$qty,'price'=>$price];
        }
        ksort($items); // Orden de bloqueo estable para ventas concurrentes.
        $this->db->beginTransaction();
        try {
            $existing=$this->one('SELECT id FROM sales WHERE request_key=?',[$token]);
            if ($existing) { $this->db->commit(); return (int)$existing['id']; }
            $clientId=V::id($d['client_id']??0);
            if (!$this->one('SELECT id FROM clients WHERE id=?',[$clientId])) throw new \DomainException('Seleccione un cliente registrado.');
            $total=0;
            foreach ($items as $id=>&$item) {
                $p=$this->one('SELECT * FROM products WHERE id=? FOR UPDATE',[$id]);
                if (!$p || !$p['active']) throw new \DomainException('Producto no disponible.');
                $stock=V::decimal($p['stock'],3,false);
                if ($stock<$item['qty']) throw new \DomainException('Stock insuficiente para '.$p['name'].'. Disponible: '.$p['stock'].' kg.');
                $item['product']=$p; $item['balance']=V::fixed($stock-$item['qty'],3);
                $item['subtotal']=intdiv($item['qty']*$item['price']+500,1000); $total+=$item['subtotal'];
            }
            unset($item);
            if ($total<=0 || $total>999999999) throw new \DomainException('El total está fuera del rango permitido.');
            $this->run('INSERT INTO sales(client_id,user_id,payment,total,request_key,notes) VALUES(?,?,?,?,?,?)',[$clientId,$user,$d['payment'],V::fixed($total,2),$token,$d['notes']]);
            $sale=(int)$this->db->lastInsertId();
            foreach ($items as $id=>$i) {
                $this->run('INSERT INTO sale_items(sale_id,product_id,product_name,quantity,price,subtotal) VALUES(?,?,?,?,?,?)',[$sale,$id,$i['product']['name'],V::fixed($i['qty'],3),V::fixed($i['price'],2),V::fixed($i['subtotal'],2)]);
                $this->run('UPDATE products SET stock=? WHERE id=?',[$i['balance'],$id]);
                $this->run("INSERT INTO inventory_movements(product_id,user_id,sale_id,type,quantity,balance,reason) VALUES(?,?,?,'venta',?,?,?)",[$id,$user,$sale,V::fixed(-$i['qty'],3),$i['balance'],'Venta V-'.str_pad((string)$sale,6,'0',STR_PAD_LEFT)]);
            }
            $this->db->commit(); return $sale;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            if ($e instanceof \PDOException && $e->getCode()==='23000') {
                $old=$this->one('SELECT id FROM sales WHERE request_key=?',[$token]);
                if ($old) return (int)$old['id'];
            }
            throw $e;
        }
    }
}
