<?php
// Solo CLI: datos de ejemplo. No borra ni reemplaza datos.
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
require dirname(__DIR__).'/app/bootstrap.php';
$db=Core\Database::connection();
if ((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()>0) { fwrite(STDERR,"Instale los datos de ejemplo solo en una base vacía.\n"); exit(1); }
$db->beginTransaction();
try {
 $q=$db->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)');
 $q->execute(['Administrador','admin@cococho.demo',password_hash('CocochoDemo2026!',PASSWORD_DEFAULT),'admin']);
 $q->execute(['Operador','operador@cococho.demo',password_hash('OperadorDemo2026!',PASSWORD_DEFAULT),'operator']);
 $q=$db->prepare('INSERT INTO products(sku,name,variety,price,min_stock) VALUES(?,?,?,?,?)');
 foreach([['CAF-GEI','Café Geisha tostado','Geisha','85.00','3.000'],['CAF-SAR','Café Sarchi tostado','Sarchi','60.00','3.000'],['CAF-MAR','Café Marsellesa tostado','Marsellesa','50.00','2.000']] as $p) $q->execute($p);
 $q=$db->prepare('INSERT INTO clients(name,document,phone,email,address) VALUES(?,?,?,?,?)');
 foreach([['Público general',null,'','',''],['Cafetería El Mirador','20123456789','900000001','mirador@example.com','Jr. Comercio 101, Luya'],['Ana Torres','12345678','900000002','ana@example.com','Jr. Triunfo 202, Luya'],['Restaurante Valle Verde','20987654321','900000003','valle@example.com','Av. Amazonas 303, Luya']] as $c) $q->execute($c);
 $db->commit();
 $inventory=new Models\Inventory();
 foreach([1=>'15.000',2=>'18.000',3=>'4.000'] as $id=>$amount) $inventory->move(['product_id'=>$id,'quantity'=>$amount,'type'=>'entrada','reason'=>'Saldo inicial'],1);
 $sale=new Models\Sale();
 $examples=[['p'=>[1,2],'q'=>['0.500','1.000'],'v'=>['85.00','60.00'],'c'=>2,'pay'=>'Transferencia','days'=>5],['p'=>[2],'q'=>['2.000'],'v'=>['60.00'],'c'=>3,'pay'=>'Yape','days'=>2],['p'=>[3],'q'=>['2.500'],'v'=>['50.00'],'c'=>4,'pay'=>'Efectivo','days'=>1],['p'=>[1,2],'q'=>['0.250','0.500'],'v'=>['85.00','60.00'],'c'=>2,'pay'=>'Yape','days'=>0],['p'=>[2],'q'=>['1.000'],'v'=>['60.00'],'c'=>1,'pay'=>'Efectivo','days'=>0]];
 // Fechas coherentes para la trazabilidad inicial: entradas antes de las ventas.
 $db->exec('UPDATE inventory_movements SET created_at=DATE_SUB(NOW(),INTERVAL 7 DAY)');
 foreach($examples as $ex) {
  $id=$sale->create(['client_id'=>$ex['c'],'payment'=>$ex['pay'],'product_id'=>$ex['p'],'quantity'=>$ex['q'],'price'=>$ex['v'],'request_key'=>bin2hex(random_bytes(32))],2);
  $stamp=date('Y-m-d H:i:s',strtotime('-'.$ex['days'].' days'));
  $q=$db->prepare('UPDATE sales SET created_at=? WHERE id=?');$q->execute([$stamp,$id]);
  $q=$db->prepare('UPDATE inventory_movements SET created_at=? WHERE sale_id=?');$q->execute([$stamp,$id]);
 }
 echo "Datos de ejemplo instalados. Usuarios: admin@cococho.demo / operador@cococho.demo. Consulte README.\n";
} catch (Throwable $e) { if($db->inTransaction())$db->rollBack(); fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
