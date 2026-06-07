<?php
require_once 'helpers.php';
requireAuth();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get':    getProfile();    break;
    case 'update': updateProfile(); break;
    default: jsonResponse(['error' => 'Action inconnue'], 400);
}

// ====== RÉCUPÉRER LE PROFIL ========
function getProfile() {
    $uid   = $_SESSION['user_id'];
    $users = readJSON(USERS_FILE);

    foreach ($users as $u) {
        if ($u['id'] === $uid) {
            jsonResponse([
                'id'       => $u['id'],
                'username' => $u['username'],
                'avatar'   => $u['avatar'],
            ]);
        }
    }
    jsonResponse(['error' => 'Utilisateur introuvable'], 404);
}

// ===== METTRE À JOUR LE PROFIL =======
function updateProfile() {
    $uid      = $_SESSION['user_id'];
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $avatar   = $_POST['avatar']   ?? '';

    // Validations
    if (!empty($username)) {
        if (strlen($username) < 3 || strlen($username) > 20) {
            jsonResponse(['error' => 'Le nom doit contenir entre 3 et 20 caractères'], 400);
        }
    }
    if (!empty($password) && strlen($password) < 4) {
        jsonResponse(['error' => 'Le mot de passe doit contenir au moins 4 caractères'], 400);
    }
    $avatarsValides = ['avatar1.svg','avatar2.svg','avatar3.svg','avatar4.svg',
                       'avatar5.svg','avatar6.svg','avatar7.svg','avatar8.svg'];
    if (!empty($avatar) && !in_array($avatar, $avatarsValides)) {
        jsonResponse(['error' => 'Avatar invalide'], 400);
    }

    // On prend un verrou exclusif pour eviter deux mises a jour simultanees du meme utilisateur
    $fp = fopen(USERS_FILE, 'c+');
    if (!$fp) jsonResponse(['error' => 'Erreur serveur'], 500);
    flock($fp, LOCK_EX);

    $content = stream_get_contents($fp);
    $users   = json_decode($content, true) ?: [];

    // Verification unicite du pseudo uniquement si on essaie de le changer
    if (!empty($username)) {
        foreach ($users as $u) {
            if ($u['id'] !== $uid && strtolower($u['username']) === strtolower($username)) {
                flock($fp, LOCK_UN); fclose($fp);
                jsonResponse(['error' => 'Ce nom d\'utilisateur est déjà pris'], 400);
            }
        }
    }

    $updated = false;
    foreach ($users as &$u) {
        if ($u['id'] !== $uid) continue;

        // On ne met a jour que les champs envoyes, les autres restent intacts
        if (!empty($username)) $u['username'] = $username;
        if (!empty($password))  $u['password'] = password_hash($password, PASSWORD_DEFAULT);
        if (!empty($avatar))    $u['avatar']   = $avatar;

        // On met a jour la session immediatement pour que le header se rafraichisse sans rechargement
        if (!empty($username)) $_SESSION['username'] = $u['username'];
        if (!empty($avatar))   $_SESSION['avatar']   = $u['avatar'];

        $updated = true;
        break;
    }
    unset($u);

    if (!$updated) {
        flock($fp, LOCK_UN); fclose($fp);
        jsonResponse(['error' => 'Utilisateur introuvable'], 404);
    }

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fp, LOCK_UN);
    fclose($fp);

    jsonResponse([
        'success'  => true,
        'username' => $_SESSION['username'],
        'avatar'   => $_SESSION['avatar'],
    ]);
}
