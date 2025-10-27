<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';

function auth_user() {
    return isset($_SESSION['user']) ? $_SESSION['user'] : null; // ['id','username','full_name','role','department']
}

function auth_require() {
    if (!auth_user()) {
        header('Location: index.php?page=login');
        exit;
    }
}

function auth_login($username, $password) {
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM users WHERE username = :u AND active = TRUE');
    $st->execute(array(':u' => $username));
    $u = $st->fetch();
    if (!$u) return false;
    if (!password_verify($password, $u['pass_hash'])) return false;

    $_SESSION['user'] = array(
        'id' => (int)$u['id'],
        'username' => $u['username'],
        'full_name' => $u['full_name'],
        'role' => $u['role'],
        'department' => $u['department']
    );

    // обновим last_login / last_ip
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    $pdo->prepare('UPDATE users SET last_login = NOW(), last_ip = :ip WHERE id = :id')->execute(array(':ip'=>$ip, ':id'=>$u['id']));

    log_action($u['id'], $u['full_name'], 'login', 'auth', 'Успешный вход');
    return true;
}

function auth_logout() {
    $user = auth_user();
    if ($user) log_action($user['id'], $user['full_name'], 'logout', 'auth', 'Выход');
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
}

function log_action($userId, $userName, $action, $page, $details) {
    try {
        $pdo = db();
        $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        $host = $ip ? @gethostbyaddr($ip) : '';
        $st = $pdo->prepare('INSERT INTO action_logs (user_id, user_name, action, page, details, ip, host)
                             VALUES (:uid,:uname,:act,:page,:det,:ip,:host)');
        $st->execute(array(
            ':uid'=>$userId, ':uname'=>$userName, ':act'=>$action, ':page'=>$page, ':det'=>$details,
            ':ip'=>$ip, ':host'=>$host
        ));
    } catch(Exception $e) {
        // молча
    }
}

function require_role($roles) {
    $u = auth_user();
    if (!$u) { header('Location: index.php?page=login'); exit; }
    if (!is_array($roles)) $roles = array($roles);
    if (!in_array($u['role'], $roles)) {
        header('HTTP/1.1 403 Forbidden'); echo '<div class="container"><h3>Доступ запрещён</h3></div>'; exit;
    }
}