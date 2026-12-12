<?php
namespace Models;
final class Auth extends Store {
    public function login(string $email, string $password): bool {
        $identity=hash('sha256', strtolower($email).'|'.($_SERVER['REMOTE_ADDR']??'cli'));
        $count=$this->one('SELECT COUNT(*) n FROM login_attempts WHERE identity_hash=? AND attempted_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)',[$identity]);
        if ($count['n']>=5) throw new \DomainException('Demasiados intentos. Espere 15 minutos.');
        $u=$this->one('SELECT * FROM users WHERE email=? AND active=1',[$email]);
        if (!$u || !password_verify($password,$u['password_hash'])) {
            $this->run('INSERT INTO login_attempts(identity_hash) VALUES(?)',[$identity]);
            return false;
        }
        $this->run('DELETE FROM login_attempts WHERE identity_hash=? OR attempted_at<DATE_SUB(NOW(),INTERVAL 1 DAY)',[$identity]);
        session_regenerate_id(true);
        $_SESSION['user']=array_intersect_key($u,array_flip(['id','name','role','email']));
        $_SESSION['csrf']=bin2hex(random_bytes(32));
        return true;
    }
}
