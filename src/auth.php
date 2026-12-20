<?php
declare(strict_types=1);
function start_session(): void {
    ini_set('session.use_strict_mode','1');
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function security_headers(): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'; object-src 'none'");
    header('Cache-Control: no-store');
}
function csrf_valid(): bool {
    return is_string($_POST['csrf']??null) && hash_equals($_SESSION['csrf'],$_POST['csrf']);
}
function current_user(PDO $db): ?array {
    if (!isset($_SESSION['uid'],$_SESSION['last'],$_SESSION['started'])) return null;
    if (time()-$_SESSION['last']>1800 || time()-$_SESSION['started']>28800) {
        clear_auth(); return null;
    }
    $q=$db->prepare('SELECT id,username,role,auth_version FROM users WHERE id=? AND enabled=1');
    $q->execute([$_SESSION['uid']]);
    $user=$q->fetch(PDO::FETCH_ASSOC);
    if (!$user || (int)$user['auth_version'] !== ($_SESSION['auth_version']??0)) { clear_auth(); return null; }
    $_SESSION['last']=time();
    return $user;
}
function clear_auth(): void {
    $_SESSION=[];
    session_regenerate_id(true);
    $_SESSION['csrf']=bin2hex(random_bytes(32));
}
function login_user(PDO $db,string $username,string $password): bool {
    if (strlen($username)>80 || strlen($password)>72 || strlen($password)===0) return false;
    $db->beginTransaction();
    try {
        $q=$db->prepare('SELECT id,password_hash,failed_attempts,locked_until,enabled,auth_version FROM users WHERE username=? FOR UPDATE');
        $q->execute([$username]); $u=$q->fetch(PDO::FETCH_ASSOC);
        if (!$u) {
            password_verify($password,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
            $db->commit(); return false;
        }
        if (!$u['enabled'] || ($u['locked_until'] && strtotime($u['locked_until'].' UTC')>time())) {
            $db->commit(); return false;
        }
        if (!password_verify($password,$u['password_hash'])) {
            $attempts=$u['locked_until'] ? 1 : (int)$u['failed_attempts']+1;
            $q=$db->prepare('UPDATE users SET failed_attempts=?,locked_until=? WHERE id=?');
            $q->execute([$attempts,$attempts>=5?gmdate('Y-m-d H:i:s',time()+300):null,$u['id']]);
            $db->commit(); return false;
        }
        $q=$db->prepare('UPDATE users SET failed_attempts=0,locked_until=NULL WHERE id=?'); $q->execute([$u['id']]);
        $db->commit();
        clear_auth();
        $_SESSION['uid']=(int)$u['id'];
        $_SESSION['auth_version']=(int)$u['auth_version'];
        $_SESSION['last']=$_SESSION['started']=time();
        return true;
    } catch (Throwable $e) { if($db->inTransaction()) $db->rollBack(); throw $e; }
}
function can_write(array $user): bool { return $user['role']==='admin'; }
