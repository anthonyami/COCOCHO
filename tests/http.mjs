// Node 18+. Servidor PHP iniciado y datos demo instalados en una base aislada.
const base=process.env.TEST_URL||'http://127.0.0.1:8088/index.php';
const nonce=Date.now().toString(36),clientName='Cliente HTTP Demo '+nonce,sku='HTTP-'+nonce;
let cookie='';const results=[];
function check(ok,label){if(!ok)throw Error(label);results.push('OK '+label);}
async function request(route,{data,raw,method}={}){
 const headers={};if(cookie)headers.Cookie=cookie;
 if(data){headers['Content-Type']='application/x-www-form-urlencoded';raw=new URLSearchParams(data);}
 const res=await fetch(base+'?r='+route,{method:method||(data?'POST':'GET'),headers,body:raw,redirect:'manual'});
 const set=res.headers.get('set-cookie');if(set)cookie=set.split(';')[0];
 return {res,text:await res.text()};
}
function token(text){const v=text.match(/name="csrf" value="([a-f0-9]+)"/);if(!v)throw Error('CSRF ausente');return v[1];}
let r=await request('dashboard');check(r.res.status===302 && r.res.headers.get('location').includes('login'),'Autenticación obligatoria');
r=await request('login');check(r.res.status===200 && r.text.includes('Bienvenido'),'Página de acceso disponible');
let csrf=token(r.text);
r=await request('login',{data:{email:'admin@cococho.demo',password:'CocochoDemo2026!'}});check(r.res.status===419,'Login rechaza CSRF ausente');
r=await request('login',{data:{csrf,email:'admin@cococho.demo',password:'CocochoDemo2026!'}});check(r.res.status===302,'Administrador inicia sesión');
for(const route of ['dashboard','products','movements','sales','sale-new','clients','reports','users','account','receipt&id=1']){
 r=await request(route);check(r.res.status===200 && !/Warning:|Fatal error:|Notice:/.test(r.text),'Pantalla '+route);csrf=token(r.text);
}
r=await request('export&kind=sales');check(r.res.status===200 && r.res.headers.get('content-type').includes('csv') && r.text.includes('Yape'),'CSV con datos reales de la base');
r=await request('sales&from=2026-20-01');check(r.res.status===422,'Fecha inválida rechazada');
r=await request('inventory.move',{data:{csrf:'incorrecto'}});check(r.res.status===419,'Mutación rechaza CSRF incorrecto');
r=await request('client.save',{data:{csrf,name:clientName,document:'',phone:'900000004',email:'http@example.com',address:'Dirección ficticia'}});check(r.res.status===302,'Formulario crea cliente');
r=await request('clients');check(r.text.includes(clientName),'Cliente creado persiste');csrf=token(r.text);
r=await request('product.save',{data:{csrf,sku,name:'Café HTTP Demo',variety:'Geisha',price:'12.00',min_stock:'0.100',active:'1'}});check(r.res.status===302,'Formulario crea producto');
r=await request('products');
const productRow=r.text.split('<tr>').find(row=>row.includes(sku));
const productId=productRow?.match(/edit=(\d+)/)?.[1];check(!!productId,'Producto creado persiste');csrf=token(r.text);
r=await request('product.save',{data:{csrf,id:productId,sku,name:'Café HTTP editado Demo',variety:'Geisha',price:'12.00',min_stock:'0.100',active:'1'}});
r=await request('products');check(r.text.includes('Café HTTP editado Demo'),'Formulario edita producto');csrf=token(r.text);
r=await request('inventory.move',{data:{csrf,product_id:productId,type:'entrada',quantity:'1.000',reason:'DEMOSTRACIÓN: entrada HTTP'}});check(r.res.status===302,'Formulario registra entrada');
r=await request('sale-new');csrf=token(r.text);
const requestKey=r.text.match(/name="request_key" value="([a-f0-9]+)"/)[1];
const saleData={csrf,client_id:'1',payment:'Yape','product_id[]':productId,'quantity[]':'0.250','price[]':'12.00',request_key:requestKey,notes:'DEMOSTRACIÓN: venta HTTP'};
r=await request('sale.save',{data:saleData});const receipt=r.res.headers.get('location');check(r.res.status===302 && receipt?.includes('receipt'),'Formulario confirma venta');
r=await request(receipt.split('?r=')[1]);check(r.text.includes('S/ 3.00') && r.text.includes('0.250'),'Comprobante conserva cantidades e importe');
r=await request('sale.save',{data:saleData});check(r.res.headers.get('location')===receipt,'Doble envío HTTP retorna el mismo comprobante');
r=await request('products');check(r.text.split('<tr>').find(row=>row.includes(sku)).includes('0.750'),'Stock actualizado una sola vez');csrf=token(r.text);
r=await request('sale.save',{data:{...saleData,csrf,request_key:'f'.repeat(64),'quantity[]':'2.000'}});
check(r.res.status===302 && r.res.headers.get('location').includes('sale-new'),'Servidor devuelve venta sin stock al formulario');
r=await request('sale-new');check(r.text.includes('Stock insuficiente'),'Error de stock visible y formulario recuperado');csrf=token(r.text);

// Validación de envíos a domicilio
const shippingInvalid={...saleData,csrf,request_key:'a'.repeat(64),delivery:'shipping',recipient:'Juan Pérez',recipient_dni:'1234',shipping_address:'Calle Real 123'};
r=await request('sale.save',{data:shippingInvalid});
check(r.res.status===302 && r.res.headers.get('location').includes('sale-new'),'Servidor rechaza envío con DNI inválido');
r=await request('sale-new');check(r.text.includes('DNI de 8 dígitos'),'Error de validación de envío visible');csrf=token(r.text);

const shippingValid={...saleData,csrf,request_key:'b'.repeat(64),delivery:'shipping',recipient:'Carlos Meléndez',recipient_dni:'87654321',shipping_address:'Jr. Comercio 520, Luya'};
r=await request('sale.save',{data:shippingValid});
const shippingReceipt=r.res.headers.get('location');check(r.res.status===302 && shippingReceipt?.includes('receipt'),'Servidor confirma venta con envío a domicilio');
r=await request(shippingReceipt.split('?r=')[1]);
check(r.text.includes('Carlos Meléndez') && r.text.includes('87654321') && r.text.includes('Jr. Comercio 520'),'Comprobante muestra bloque de datos de envío');
csrf=token(r.text);

r=await request('logout',{data:{csrf}});check(r.res.status===302,'Cierre de sesión');
r=await request('reports');check(r.res.status===302,'Cierre revoca acceso');
r=await request('login');csrf=token(r.text);
r=await request('login',{data:{csrf,email:'operador@cococho.demo',password:'OperadorDemo2026!'}});check(r.res.status===302,'Operador inicia sesión');
r=await request('dashboard');csrf=token(r.text);
for(const route of ['reports','users','export']){r=await request(route);check(r.res.status===403,'Operador sin acceso a '+route);}
r=await request('product.save',{data:{csrf,sku:'NO-AUTH'}});check(r.res.status===403,'Permiso de inventario comprobado en servidor');
r=await request('sale-new');check(r.res.status===200,'Operador puede registrar ventas');
for(const line of results)console.log(line);console.log(results.length+' pruebas HTTP completadas.');
