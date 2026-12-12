<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
header('Cache-Control: no-store');
try {
    Core\Security::start();
    $route=$_GET['r']??'dashboard';
    if (!is_string($route)) throw new DomainException('Ruta inválida.');
    if ($route==='assistant.ask') (new Controllers\AiController())->handle();
    else (new Controllers\AppController())->handle($route);
} catch (DomainException $e) {
    http_response_code(422);
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>COCOCHÓ</title><link rel="stylesheet" href="assets/app.css"><main class="standalone"><h1>Revise la solicitud</h1><p>'.e($e->getMessage()).'</p><a href="index.php">Volver al inicio</a></main></html>';
} catch (Throwable $e) {
    error_log((string)$e); http_response_code(503);
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>COCOCHÓ</title><link rel="stylesheet" href="assets/app.css"><main class="standalone"><h1>COCOCHÓ</h1><p>No fue posible completar la operación en este momento.</p><p>Vuelve a intentarlo en unos minutos. Si el problema continúa, comunícate con la persona que administra el sistema.</p></main></html>';
}
