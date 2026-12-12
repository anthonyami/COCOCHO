<?php
namespace Controllers;
use Core\Security as V;
use Models\{Store,Inventory,Sale,Auth};
final class AppController {
    private Store $store;
    public function __construct() { $this->store=new Store(); }
    private function view(string $view, array $data=[]): void {
        extract($data, EXTR_SKIP); $page=$view; $user=V::user();
        $helpProducts=V::admin()?$this->store->products():[];
        $helpSales=V::admin()?$this->store->sales(date('Y-m-d'),date('Y-m-d')):[];
        require dirname(__DIR__).'/Views/layout.php';
    }
    public function handle(string $route): void {
        if (!V::user()) {
            if ($route!=='login') redirect('login');
            $error=null; $email='';
            if ($_SERVER['REQUEST_METHOD']==='POST') {
                V::verify();
                try {
                    $email=strtolower(V::text($_POST['email']??'',120)); $pass=V::text($_POST['password']??'',255);
                    if ((new Auth())->login($email,$pass)) redirect('dashboard');
                    $error='Correo o contraseña incorrectos.';
                } catch (\DomainException $e) { $error=$e->getMessage(); }
            }
            $this->view('login',['error'=>$error,'email'=>$email]); return;
        }
        if (!V::revalidate()) { $_SESSION=[]; session_destroy(); setcookie(session_name(),'',time()-42000,'/'); redirect('login'); }
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            V::verify();
            try { $this->mutate($route); }
            catch (\DomainException $e) { $_SESSION['error']=$e->getMessage(); }
            catch (\PDOException $e) {
                error_log((string)$e);
                $_SESSION['error']=$e->getCode()==='23000'?'El código, correo o documento ya está registrado o el registro está relacionado con otra operación.':'No se pudo guardar. Intente nuevamente.';
            }
            $_SESSION['old']=$_POST; unset($_SESSION['old']['password'],$_SESSION['old']['current'],$_SESSION['old']['csrf']);
            $back=['product.save'=>'products','inventory.move'=>'movements','client.save'=>'clients','sale.save'=>'sale-new','user.save'=>'users','user.update'=>'users','user.password'=>'users','user.toggle'=>'users','password.save'=>'account'];
            $backRoute=$back[$route]??'dashboard'; $backParams=[];
            $editBack=is_scalar($_POST['id']??null)?V::id($_POST['id']):0;
            if (in_array($route,['user.update','user.password'],true) && $editBack>0) $backParams=['edit'=>$editBack];
            if ($route==='product.save' && $editBack>0) $backParams=['edit'=>$editBack];
            if ($route==='client.save' && $editBack>0) $backParams=['edit'=>$editBack];
            redirect($backRoute,$backParams);
        }
        if ($route==='login') redirect('dashboard');
        switch ($route) {
            case 'dashboard':
                $today=date('Y-m-d'); $month=date('Y-m-01');
                $salesCount=(int)($this->store->one('SELECT COUNT(*) n FROM sales')['n']??0);
                $this->view('dashboard',['products'=>$this->store->products(),'todaySales'=>$this->store->sales($today,$today),'monthSales'=>$this->store->sales($month,$today),'top'=>$this->store->top($month,$today),'clientCount'=>$this->store->clientsCount(),'salesCount'=>$salesCount]); break;
            case 'products':
                $q=$this->search(); $summary=$this->store->productsSummary(); $total=$this->store->productsCount($q);
                [$p,$pages,$offset]=$this->paging($total);
                $editId=$this->idParam('edit'); $edit=$editId>0?$this->store->one('SELECT * FROM products WHERE id=?',[$editId]):null;
                if($editId>0 && !$edit) $_SESSION['error']='Producto no encontrado.';
                $this->view('products',['products'=>$this->store->products($q,20,$offset),'summary'=>$summary,'total'=>$total,'q'=>$q,'p'=>$p,'pages'=>$pages,'edit'=>$edit]); break;
            case 'movements':
                [$from,$to]=$this->dates(); $q=$this->search(); $total=$this->store->movementsCount($from,$to,$q);
                [$p,$pages,$offset]=$this->paging($total);
                $this->view('movements',['products'=>$this->store->products(),'movements'=>$this->store->movements($from,$to,$q,20,$offset),'total'=>$total,'q'=>$q,'p'=>$p,'pages'=>$pages,'from'=>$from,'to'=>$to]); break;
            case 'sales':
                [$from,$to]=$this->dates(); $q=$this->search(); $payment=$this->payment();
                $summary=$this->store->salesSummary($from,$to,$q,$payment); $total=(int)$summary['count'];
                [$p,$pages,$offset]=$this->paging($total);
                $this->view('sales',['sales'=>$this->store->sales($from,$to,$q,20,$offset,$payment),'summary'=>$summary,'total'=>$total,'q'=>$q,'payment'=>$payment,'p'=>$p,'pages'=>$pages,'from'=>$from,'to'=>$to]); break;
            case 'sale-new':
                $this->view('sale-new',['products'=>$this->store->products(),'clients'=>$this->store->clients()]); break;
            case 'receipt':
                $sale=$this->store->one('SELECT s.*,c.name client,c.document,c.address,u.name seller FROM sales s JOIN clients c ON c.id=s.client_id JOIN users u ON u.id=s.user_id WHERE s.id=?',[$this->idParam('id')]);
                if (!$sale) { http_response_code(404); $this->view('error',['message'=>'Venta no encontrada.']); break; }
                $this->view('receipt',['sale'=>$sale,'items'=>$this->store->all('SELECT * FROM sale_items WHERE sale_id=?',[$sale['id']])]); break;
            case 'clients':
                $q=$this->search(); $total=$this->store->clientsCount($q);
                [$p,$pages,$offset]=$this->paging($total);
                $editId=$this->idParam('edit'); $historyId=$this->idParam('history');
                $edit=$editId>0?$this->store->one('SELECT * FROM clients WHERE id=?',[$editId]):null;
                $historyClient=$historyId>0?$this->store->one('SELECT id FROM clients WHERE id=?',[$historyId]):null;
                if(($editId>0 && !$edit) || ($historyId>0 && !$historyClient)) $_SESSION['error']='Cliente no encontrado.';
                $this->view('clients',['clients'=>$this->store->clients($q,20,$offset),'total'=>$total,'q'=>$q,'p'=>$p,'pages'=>$pages,'edit'=>$edit,'history'=>$historyClient?$this->store->all('SELECT * FROM sales WHERE client_id=? ORDER BY id DESC',[$historyId]):null]); break;
            case 'reports': case 'export':
                V::requireAdmin(); [$from,$to]=$this->dates();
                $sales=$this->store->sales($from,$to); $movements=$this->store->movements($from,$to); $top=$this->store->top($from,$to);
                $daily=$this->store->all('SELECT DATE(created_at) period,COUNT(*) count,SUM(total) total FROM sales WHERE created_at>=? AND created_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY DATE(created_at) ORDER BY period',[$from,$to]);
                $monthly=$this->store->all("SELECT DATE_FORMAT(created_at,'%Y-%m') period,COUNT(*) count,SUM(total) total FROM sales WHERE created_at>=? AND created_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY period",[$from,$to]);
                if ($route==='export') { $kind=$_GET['kind']??'sales'; $kind=is_string($kind)?$kind:'sales'; $sets=['sales'=>$sales,'movements'=>$movements,'top'=>$top,'daily'=>$daily,'monthly'=>$monthly]; $this->csv($sets[$kind]??$sales); return; }
                $this->view('reports',compact('from','to','sales','movements','top','daily','monthly')); break;
            case 'users':
                V::requireAdmin(); $editId=$this->idParam('edit'); $editUser=$editId>0?$this->store->one('SELECT id,name,email,role,active FROM users WHERE id=?',[$editId]):null;
                if($editId>0 && !$editUser) $_SESSION['error']='Usuario no encontrado.';
                $this->view('users',['users'=>$this->store->all('SELECT id,name,email,role,active FROM users ORDER BY id'),'edit'=>$editUser]); break;
            case 'account': $this->view('account'); break;
            default: http_response_code(404); $this->view('error',['message'=>'Página no encontrada.']);
        }
    }
    private function mutate(string $route): never {
        $user=(int)V::user()['id'];
        switch ($route) {
            case 'logout':
                $_SESSION=[]; session_destroy(); setcookie(session_name(),'',time()-42000,'/'); redirect('login');
            case 'product.save': V::requireAdmin(); (new Inventory())->save($_POST); $back='products'; break;
            case 'inventory.move': V::requireAdmin(); (new Inventory())->move($_POST,$user); $back='movements'; break;
            case 'sale.save':
                $id=(new Sale())->create($_POST,$user); unset($_SESSION['old']); $_SESSION['success']='Venta confirmada. El inventario fue actualizado.'; redirect('receipt',['id'=>$id]);
            case 'client.save':
                $name=V::text($_POST['name']??'',120);
                $doc=V::text($_POST['document']??'',20,false); $doc=preg_replace('/[\s.-]+/','',$doc) ?? $doc;
                if ($doc!=='' && !preg_match('/^(\d{8}|\d{11})$/D',$doc)) throw new \DomainException('Use un DNI de 8 dígitos o RUC de 11 dígitos; también puede dejarlo vacío.');
                $email=V::text($_POST['email']??'',120,false);
                if ($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new \DomainException('Correo inválido.');
                $phone=V::text($_POST['phone']??'',20,false); $phone=preg_replace('/[\s.-]+/','',$phone) ?? $phone;
                if ($phone!=='' && !preg_match('/^9[0-9]{8}$/D',$phone)) throw new \DomainException('El teléfono debe tener 9 dígitos y comenzar con 9.');
                $v=[$name,$doc?:null,$phone,$email,V::text($_POST['address']??'',240,false)];
                $rawId=$_POST['id']??null; $id=($rawId===null || $rawId==='')?0:V::id($rawId);
                if ($rawId!==null && $rawId!=='' && $id<1) throw new \DomainException('Cliente inválido.');
                if ($id>0) {
                    if (!$this->store->one('SELECT id FROM clients WHERE id=?',[$id])) throw new \DomainException('Cliente inexistente.');
                    $v[]=$id; $this->store->run('UPDATE clients SET name=?,document=?,phone=?,email=?,address=? WHERE id=?',$v);
                }
                else $this->store->run('INSERT INTO clients(name,document,phone,email,address) VALUES(?,?,?,?,?)',$v);
                $back='clients'; break;
            case 'password.save':
                $u=$this->store->one('SELECT * FROM users WHERE id=?',[$user]);
                if (!password_verify((string)($_POST['current']??''),$u['password_hash'])) throw new \DomainException('La contraseña actual no coincide.');
                $pass=$this->password($_POST['password']??'');
                $this->store->run('UPDATE users SET password_hash=? WHERE id=?',[password_hash($pass,PASSWORD_DEFAULT),$user]);
                session_regenerate_id(true); $back='account'; break;
            case 'user.save':
                V::requireAdmin(); $name=V::text($_POST['name']??'',100); $email=strtolower(V::text($_POST['email']??'',120)); $role=$_POST['role']??'';
                if (!filter_var($email,FILTER_VALIDATE_EMAIL) || !in_array($role,['admin','operator'],true)) throw new \DomainException('Correo o rol inválido.');
                $this->store->run('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)',[$name,$email,password_hash($this->password($_POST['password']??''),PASSWORD_DEFAULT),$role]);
                $back='users'; break;
            case 'user.update':
                V::requireAdmin(); $uid=$this->postId('id');
                if (!$this->store->one('SELECT id FROM users WHERE id=?',[$uid])) throw new \DomainException('Usuario inexistente.');
                if ($uid===$user && empty($_POST['active'])) throw new \DomainException('No puede desactivar su propia cuenta.');
                $name=V::text($_POST['name']??'',100); $email=strtolower(V::text($_POST['email']??'',120)); $role=$_POST['role']??'';
                if (!filter_var($email,FILTER_VALIDATE_EMAIL) || !in_array($role,['admin','operator'],true)) throw new \DomainException('Correo o rol inválido.');
                if (($this->store->one('SELECT role FROM users WHERE id=?',[$uid])['role']??'')==='admin' && $role!=='admin' && $this->store->one("SELECT COUNT(*) n FROM users WHERE role='admin' AND active=1")['n']<=1) throw new \DomainException('Debe quedar al menos un administrador activo.');
                $active=empty($_POST['active'])?0:1;
                if ($uid===$user) $active=1;
                $this->store->run('UPDATE users SET name=?,email=?,role=?,active=? WHERE id=?',[$name,$email,$role,$active,$uid]);
                $back='users'; break;
            case 'user.password':
                V::requireAdmin(); $uid=$this->postId('id');
                if (!$this->store->one('SELECT id FROM users WHERE id=?',[$uid])) throw new \DomainException('Usuario inexistente.');
                $this->store->run('UPDATE users SET password_hash=? WHERE id=?',[password_hash($this->password($_POST['password']??''),PASSWORD_DEFAULT),$uid]);
                $back='users'; break;
            case 'user.toggle':
                V::requireAdmin(); $uid=$this->postId('id');
                $target=$this->store->one('SELECT id,role,active FROM users WHERE id=?',[$uid]);
                if (!$target) throw new \DomainException('Usuario inexistente.');
                if ($uid===$user) throw new \DomainException('No puede desactivar su propia cuenta.');
                $newActive=$target['active']?0:1;
                if (!$newActive && $target['role']==='admin' && $this->store->one("SELECT COUNT(*) n FROM users WHERE role='admin' AND active=1")['n']<=1) throw new \DomainException('Debe quedar al menos un administrador activo.');
                $this->store->run('UPDATE users SET active=? WHERE id=?',[$newActive,$uid]);
                $back='users'; break;
            default: http_response_code(405); exit('Operación no permitida.');
        }
        unset($_SESSION['old']); $_SESSION['success']='Registro guardado correctamente.'; redirect($back);
    }
    private function password(mixed $value): string {
        $p=V::text($value,72);
        if (strlen($p)<12) throw new \DomainException('La contraseña debe tener de 12 a 72 caracteres.');
        return $p;
    }
    private function search(): string {
        $q=$_GET['q']??'';
        if (!is_string($q)) return '';
        $q=trim(preg_replace('/[\x00-\x1F\x7F]/u',' ',$q) ?? $q);
        return function_exists('mb_substr')?mb_substr($q,0,80,'UTF-8'):substr($q,0,80);
    }
    private function payment(): string {
        $p=$_GET['payment']??'';
        return is_string($p)&&in_array($p,['Efectivo','Yape','Transferencia'],true)?$p:'';
    }
    private function paging(int $total,int $perPage=20): array {
        $pages=max(1,(int)ceil($total/$perPage));
        $raw=$_GET['p']??1; $current=is_scalar($raw)?(int)$raw:1;
        $p=min($pages,max(1,$current));
        return [$p,$pages,($p-1)*$perPage];
    }
    private function idParam(string $name): int {
        $value=$_GET[$name]??0;
        return is_scalar($value)?V::id($value):0;
    }
    private function postId(string $name): int {
        $value=$_POST[$name]??0;
        return is_scalar($value)?V::id($value):0;
    }
    private function dates(): array {
        $from=$_GET['from']??date('Y-m-01'); $to=$_GET['to']??date('Y-m-d');
        $valid=fn(mixed $d): bool => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/D',$d) && date('Y-m-d',strtotime($d))===$d;
        if (!$valid($from) || !$valid($to)) {
            $_SESSION['error']='Revisa las fechas: usa el calendario o el formato año-mes-día.';
            redirect('reports');
        }
        if ($from>$to) {
            $_SESSION['error']='La fecha "Desde" debe ser anterior o igual a la fecha "Hasta".';
            redirect('reports');
        }
        return [$from,$to];
    }
    private function csv(array $rows): void {
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="cococho-reporte.csv"');
        $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF");
        if ($rows) { fputcsv($out,array_keys($rows[0]),';'); foreach ($rows as $row) {
            $safe=array_map(fn($v)=>preg_match('/^[\s]*[=+@-]/u',(string)$v)?"'".$v:$v,$row); fputcsv($out,$safe,';');
        }} else fputcsv($out,['Sin registros en el período seleccionado'],';');
        fclose($out);
    }
}
