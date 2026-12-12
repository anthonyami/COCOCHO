<?php
declare(strict_types=1);
date_default_timezone_set('America/Lima');
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) require $file;
});
function e(mixed $v): string { return htmlspecialchars(is_scalar($v) || $v === null ? (string)$v : '', ENT_QUOTES, 'UTF-8'); }
function money(mixed $v): string { return 'S/ ' . number_format(is_numeric($v) ? (float)$v : 0.0, 2); }
function url(string $route, array $params = []): string { return 'index.php?' . http_build_query(['r'=>$route] + $params); }
function csrf(): string { return '<input type="hidden" name="csrf" value="'.e(Core\Security::token()).'">'; }
function page_url(string $route, int $page): string {
    $params=$_GET; unset($params['r'],$params['p']);
    if($page>1) $params['p']=$page;
    return url($route,$params);
}
function icon(string $name, int $size = 16, string $class = ''): string {
    static $paths = [
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'download' => '<path d="M12 3v12m0 0 4-4m-4 4-4-4"/><path d="M4 21h16"/>',
        'printer'  => '<path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v7H6z"/>',
        'arrow'    => '<path d="M8 3 4 7l4 4M4 7h16"/><path d="M16 21l4-4-4-4M20 17H4"/>',
        'back'     => '<path d="M19 12H5m0 0 6-6m-6 6 6 6"/>',
        'check'    => '<path d="M20 6 9 17l-5-5"/>',
        'edit'     => '<path d="m16 3 5 5-12 12-6 1 1-6z"/><path d="m14 5 5 5"/>',
        'send'     => '<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'login'    => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'key'      => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 10.3-10.3M16 6l3 3"/>',
        'save'     => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/>',
        'copy'     => '<rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'close'    => '<path d="M18 6 6 18M6 6l12 12"/>',
        'warning'  => '<path d="M10.3 3.8 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.8a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
    ];
    if (!isset($paths[$name])) return '';
    return '<svg class="'.e(trim('icon-'.$name.' '.$class)).'" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths[$name].'</svg>';
}
function redirect(string $route, array $params = []): never { header('Location: '.url($route, $params)); exit; }
