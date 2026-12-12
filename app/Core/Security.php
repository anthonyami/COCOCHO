<?php
namespace Core;
final class Security {
    public static function start(): void {
        if(getenv('SESSION_DRIVER')==='database' || getenv('VERCEL')) {
            session_set_save_handler(new DatabaseSessionHandler(),true);
        }
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params(['httponly'=>true,'secure'=>(bool)getenv('VERCEL') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),'samesite'=>'Lax','path'=>'/']);
        session_start();
        if (isset($_SESSION['last']) && time() - $_SESSION['last'] > 1800) { $_SESSION=[]; session_regenerate_id(true); }
        $_SESSION['last']=time();
    }
    public static function token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
    public static function verify(): void {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals(self::token(), $_POST['csrf'])) { http_response_code(419); exit('La sesión del formulario venció. Recargue la página.'); }
    }
    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function admin(): bool { return (self::user()['role'] ?? '') === 'admin'; }
    public static function revalidate(): bool {
        $u=self::user();
        if (!$u) return false;
        $q=Database::connection()->prepare('SELECT id,name,email,role FROM users WHERE id=? AND active=1');
        $q->execute([(int)$u['id']]);
        $row=$q->fetch();
        if (!$row) return false;
        $_SESSION['user']=$row;
        return true;
    }
    public static function requireAdmin(): void { if (!self::admin()) { http_response_code(403); exit('Acceso reservado al administrador.'); } }
    public static function text(mixed $value, int $max, bool $required = true): string {
        if (!is_scalar($value)) throw new \DomainException('Escriba un valor de texto válido.');
        $value=trim((string)$value);
        $value=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? $value;
        if ($required && $value==='') throw new \DomainException('Complete este campo.');
        $length=function_exists('mb_strlen')?mb_strlen($value,'UTF-8'):strlen($value);
        if ($length>$max) throw new \DomainException("El texto es demasiado largo: use hasta $max caracteres.");
        return $value;
    }
    public static function decimal(mixed $v, int $scale, bool $positive = true): int {
        if (!is_scalar($v)) throw new \DomainException('Escriba un número válido.');
        $raw=trim((string)$v);
        if ($raw==='') throw new \DomainException('Escriba un número.');
        if (str_contains($raw, ',') && !str_contains($raw, '.')) $raw=str_replace(',', '.', $raw);
        if (!preg_match('/^\d{1,6}(?:\.\d{1,'.$scale.'})?$/D', $raw)) {
            throw new \DomainException("Use solo números, con hasta $scale decimales. Ejemplo: ".self::decimalExample($scale).'.');
        }
        $parts=explode('.', $raw); $n=(int)$parts[0]*(10**$scale)+(int)str_pad($parts[1]??'', $scale,'0');
        if ($positive && $n<=0) throw new \DomainException('El valor debe ser mayor que cero.');
        if (!$positive && $n<0) throw new \DomainException('El valor no puede ser negativo.');
        if ($n>999999999) throw new \DomainException('El valor es demasiado grande.');
        return $n;
    }
    public static function id(mixed $value): int {
        if (!is_scalar($value) || !preg_match('/^\d{1,10}$/D', (string)$value)) return 0;
        return (int)$value;
    }
    private static function decimalExample(int $scale): string {
        return $scale===2 ? '60.00' : ($scale===3 ? '0.250' : '1.5');
    }
    public static function fixed(int $n, int $scale): string { return number_format($n/(10**$scale), $scale, '.', ''); }
}
