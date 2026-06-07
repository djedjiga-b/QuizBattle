<?php
require_once 'api/helpers.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$username = htmlspecialchars($_SESSION['username']);
$avatar   = htmlspecialchars($_SESSION['avatar']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Battle - Mon profil</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .profile-page { padding-bottom: 60px; }

        .profile-content {
            max-width: 520px;
            margin: 40px auto;
            padding: 0 20px;
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .profile-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 28px 32px;
        }
        .profile-card h3 {
            font-size: 15px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-bottom: 20px;
        }

        /* Aperçu actuel */
        .current-profile {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 16px 20px;
            background: var(--bg-dark);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            margin-bottom: 24px;
        }
        .current-profile img {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            border: 3px solid var(--blue);
        }
        .current-profile .cp-name {
            font-size: 20px;
            font-weight: 800;
        }
        .current-profile .cp-label {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 2px;
        }

        /* Grille d'avatars */
        .avatar-grid-profile {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-top: 8px;
        }
        .avatar-option-profile {
            border: 2.5px solid var(--border);
            border-radius: 50%;
            cursor: pointer;
            padding: 3px;
            transition: border-color 0.2s, transform 0.15s;
            aspect-ratio: 1;
        }
        .avatar-option-profile img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            display: block;
        }
        .avatar-option-profile:hover   { border-color: var(--blue); transform: scale(1.05); }
        .avatar-option-profile.selected { border-color: var(--yellow); box-shadow: 0 0 0 3px rgba(245,197,24,0.25); }

        .success-msg {
            color: var(--green);
            font-size: 13px;
            min-height: 18px;
            margin-bottom: 12px;
        }
    </style>
</head>
<body class="profile-page">

<header class="page-header">
    <div class="logo">
        <span class="quiz">Quiz</span> <span class="battle">Battle</span>
    </div>
    <div class="user-info">
        <img src="assets/avatars/<?= $avatar ?>" alt="avatar" id="header-avatar">
        <span id="header-username"><?= $username ?></span>
        <a href="salons.php" class="btn btn-outline" style="padding:7px 14px; font-size:13px;">
             Retour aux salons
        </a>
    </div>
</header>

<div class="profile-content">

    <!-- Aperçu -->
    <div class="current-profile">
        <img src="assets/avatars/<?= $avatar ?>" alt="avatar" id="preview-avatar">
        <div>
            <div class="cp-name" id="preview-name"><?= $username ?></div>
            <div class="cp-label">Votre profil actuel</div>
        </div>
    </div>

    <!-- Changer le pseudo -->
    <div class="profile-card">
        <h3>Nom d'utilisateur</h3>
        <form id="form-username" autocomplete="off">
            <div class="form-group">
                <label for="new-username">Nouveau nom</label>
                <input type="text" id="new-username" name="username"
                       placeholder="<?= $username ?>" maxlength="20">
            </div>
            <div class="error-msg"   id="username-error"></div>
            <div class="success-msg" id="username-success"></div>
            <button type="submit" class="btn btn-primary">Mettre à jour</button>
        </form>
    </div>

    <!-- Changer le mot de passe -->
    <div class="profile-card">
        <h3>Mot de passe</h3>
        <form id="form-password" autocomplete="off">
            <div class="form-group">
                <label for="new-password">Nouveau mot de passe</label>
                <input type="password" id="new-password" name="password"
                       placeholder="Au moins 4 caractères">
            </div>
            <div class="form-group">
                <label for="confirm-password">Confirmer</label>
                <input type="password" id="confirm-password" name="password_confirm"
                       placeholder="Répétez le mot de passe">
            </div>
            <div class="error-msg"   id="password-error"></div>
            <div class="success-msg" id="password-success"></div>
            <button type="submit" class="btn btn-primary">Mettre à jour</button>
        </form>
    </div>

    <!-- Changer l'avatar -->
    <div class="profile-card">
        <h3>Avatar</h3>
        <div class="avatar-grid-profile" id="avatar-grid-profile"></div>
        <input type="hidden" id="selected-avatar-profile" value="<?= $avatar ?>">
        <div style="margin-top: 16px;">
            <div class="error-msg"   id="avatar-error"></div>
            <div class="success-msg" id="avatar-success"></div>
            <button class="btn btn-primary" id="btn-save-avatar">Mettre à jour</button>
        </div>
    </div>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="assets/js/profile.js"></script>
</body>
</html>
