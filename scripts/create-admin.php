<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
require dirname(__DIR__).'/app/bootstrap.php';
echo "Crear administrador (la contraseña se introduce en consola).\n";
$name=Core\Security::text(readline('Nombre: '),100);
$email=Core\Security::text(readline('Correo: '),120);
if (!filter_var($email,FILTER_VALIDATE_EMAIL)) exit("Correo inválido.\n");
$pass=readline('Contraseña de 12 a 72 caracteres: ');
if (strlen($pass)<12 || strlen($pass)>72) exit("Longitud inválida.\n");
$q=Core\Database::connection()->prepare("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'admin')");
$q->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]);
echo "Administrador creado.\n";
