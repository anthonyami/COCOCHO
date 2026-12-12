<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
if(PHP_SAPI!=='cli' || !preg_match('/^[a-zA-Z0-9_]+_test$/D',getenv('DB_NAME')?:''))exit("Use exclusivamente una base aislada con sufijo _test.\n");
$store=new Models\Store();
if(($argv[1]??'')==='worker') {
 echo "READY\n"; flush();
 try {
  $id=(new Models\Sale())->create(['client_id'=>1,'payment'=>'Efectivo','product_id'=>[(int)$argv[2]],'quantity'=>['0.750'],'price'=>['60.00'],'request_key'=>$argv[3]],1);
  echo "SAVED:$id\n";
 } catch(DomainException $e) {echo "REJECTED\n";}
 exit;
}
$sku='RACE-'.bin2hex(random_bytes(4));
(new Models\Inventory())->save(['sku'=>$sku,'name'=>'Café concurrencia','variety'=>'Sarchi','price'=>'60.00','min_stock'=>'0.100','active'=>1]);
$p=$store->one('SELECT id FROM products WHERE sku=?',[$sku]);$id=(int)$p['id'];
(new Models\Inventory())->move(['product_id'=>$id,'quantity'=>'1.000','type'=>'entrada','reason'=>'Prueba aislada de concurrencia'],1);
$db=Core\Database::connection();$db->beginTransaction();
$store->one('SELECT id FROM products WHERE id=? FOR UPDATE',[$id]);
$processes=[];
for($i=0;$i<2;$i++) {
 $process=proc_open([PHP_BINARY,__FILE__,'worker',(string)$id,bin2hex(random_bytes(32))],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
 if(!is_resource($process))throw new RuntimeException('No fue posible iniciar el proceso de prueba.');
 fclose($pipes[0]);
 if(trim(fgets($pipes[1]))!=='READY')throw new RuntimeException('El proceso no inició correctamente.');
 $processes[]=[$process,$pipes];
}
$db->commit();$answers=[];
foreach($processes as [$process,$pipes]) {
 $answers[]=trim(stream_get_contents($pipes[1]));$errors=stream_get_contents($pipes[2]);
 fclose($pipes[1]);fclose($pipes[2]);$status=proc_close($process);
 if($status!==0 || $errors!=='')throw new RuntimeException('Error en proceso: '.$errors);
}
$saved=count(array_filter($answers,fn($v)=>str_starts_with($v,'SAVED:')));$rejected=count(array_filter($answers,fn($v)=>$v==='REJECTED'));
$stock=$store->one('SELECT stock FROM products WHERE id=?',[$id])['stock'];
$sales=$store->one('SELECT COUNT(*) n FROM sale_items WHERE product_id=?',[$id])['n'];
if($saved!==1 || $rejected!==1 || $stock!=='0.250' || (int)$sales!==1)throw new RuntimeException('Fallo de concurrencia: '.json_encode([$answers,$stock,$sales]));
echo "OK Dos procesos compiten por el mismo stock: una venta confirmada y una rechazada.\nOK Saldo final 0.250 kg y un solo detalle de venta.\n";
