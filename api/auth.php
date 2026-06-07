<?php
require_once 'helpers.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'register': register(); break;
    case 'login':    login();    break;
    case 'logout':   logout();   break;
    case 'check':    check();    break;
    default: jsonResponse(['error' => 'Action inconnue'], 400);
}

function register() {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $avatar   = $_POST['avatar']   ?? 'avatar1.svg';

    if (empty($username) || empty($password)) {
        jsonResponse(['error' => 'Tous les champs sont requis'], 400);
    }
    if (strlen($username) < 3 || strlen($username) > 20) {
        jsonResponse(['error' => 'Le nom doit contenir entre 3 et 20 caractères'], 400);
    }
    if (strlen($password) < 4) {
        jsonResponse(['error' => 'Le mot de passe doit contenir au moins 4 caractères'], 400);
    }

    $avatarsValides = ['avatar1.svg','avatar2.svg','avatar3.svg','avatar4.svg',
                       'avatar5.svg','avatar6.svg','avatar7.svg','avatar8.svg'];
    // Si l'avatar recu est bizarre, on prend le premier par defaut plutot que de rejeter
    if (!in_array($avatar, $avatarsValides)) {
        $avatar = 'avatar1.svg';
    }

    $users = readJSON(USERS_FILE);

    // Comparaison en minuscules pour que "Alice" et "alice" soient consideres identiques
    foreach ($users as $user) {
        if (strtolower($user['username']) === strtolower($username)) {
            jsonResponse(['error' => 'Ce nom d\'utilisateur est déjà pris'], 400);
        }
    }

    $newUser = [
        'id'       => generateId(),
        'username' => $username,
        // PASSWORD_DEFAULT utilise bcrypt, le hash change a chaque appel donc c'est normal
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'avatar'   => $avatar
    ];

    $users[] = $newUser;
    writeJSON(USERS_FILE, $users);

    // On connecte directement apres inscription pour eviter de faire re-login l'utilisateur
    $_SESSION['user_id']  = $newUser['id'];
    $_SESSION['username'] = $newUser['username'];
    $_SESSION['avatar']   = $newUser['avatar'];

    jsonResponse(['success' => true, 'redirect' => 'salons.php']);
}

function login() {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        jsonResponse(['error' => 'Tous les champs sont requis'], 400);
    }

    $users = readJSON(USERS_FILE);
    $found = null;
    foreach ($users as $user) {
        if (strtolower($user['username']) === strtolower($username)) {
            $found = $user;
            break;
        }
    }

    // On verifie le hash avec password_verify, jamais de comparaison directe de mot de passe
    if (!$found || !password_verify($password, $found['password'])) {
        jsonResponse(['error' => 'Nom d\'utilisateur ou mot de passe incorrect'], 400);
    }

    $_SESSION['user_id']  = $found['id'];
    $_SESSION['username'] = $found['username'];
    $_SESSION['avatar']   = $found['avatar'];

    jsonResponse(['success' => true, 'redirect' => 'salons.php']);
}

function logout() {
    session_destroy();
    jsonResponse(['success' => true, 'redirect' => 'index.php']);
}

function check() {
    if (!empty($_SESSION['user_id'])) {
        jsonResponse([
            'logged_in' => true,
            'user_id'   => $_SESSION['user_id'],
            'username'  => $_SESSION['username'],
            'avatar'    => $_SESSION['avatar']
        ]);
    } else {
        jsonResponse(['logged_in' => false]);
    }
}
