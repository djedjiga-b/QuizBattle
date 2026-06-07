<?php
require_once 'api/helpers.php';

// Si déjà connecté, rediriger vers les salons
if (!empty($_SESSION['user_id'])) {
    header('Location: salons.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Battle - Connexion</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="auth-page">

    <div class="auth-logo">
        <h1><span class="quiz">Quiz</span> <span class="battle">Battle</span></h1>
        <p>Le jeu de quiz multijoueur en temps réel</p>
    </div>

    <div class="auth-container">

        <!-- Onglets -->
        <div class="tabs">
            <button class="tab-btn active" data-tab="login">Se connecter</button>
            <button class="tab-btn" data-tab="register">S'inscrire</button>
        </div>

        <!-- Connexion -->
        <div id="tab-login" class="tab-content active">
            <form id="form-login" autocomplete="off">

                <div class="form-group">
                    <label for="login-username">Nom d'utilisateur</label>
                    <input type="text" id="login-username" name="username" placeholder="Entrez votre pseudo" required>
                </div>

                <div class="form-group">
                    <label for="login-password">Mot de passe</label>
                    <input type="password" id="login-password" name="password" placeholder="Entrez votre mot de passe" required>
                </div>

                <div class="error-msg" id="login-error"></div>

                <button type="submit" class="btn btn-primary">Se connecter</button>

            </form>
            <p style="text-align:center; margin-top:16px; font-size:13px; color:var(--text-muted);">
                Pas encore de compte ?
                <a href="#" class="tab-btn-link" data-tab="register">S'inscrire</a>
            </p>
        </div>

        <!-- Inscription -->
        <div id="tab-register" class="tab-content">
            <form id="form-register" autocomplete="off">

                <div class="form-group">
                    <label for="reg-username">Nom d'utilisateur</label>
                    <input type="text" id="reg-username" name="username" placeholder="Entre 3 et 20 caractères" required>
                </div>

                <div class="form-group">
                    <label for="reg-password">Mot de passe</label>
                    <input type="password" id="reg-password" name="password" placeholder="Au moins 4 caractères" required>
                </div>

                <div class="form-group">
                    <label for="reg-confirm">Confirmer le mot de passe</label>
                    <input type="password" id="reg-confirm" name="password_confirm" placeholder="Répétez le mot de passe" required>
                </div>

                <div class="form-group">
                    <label>Choisissez votre avatar</label>
                    <div class="avatar-grid" id="avatar-grid"></div>
                    <input type="hidden" name="avatar" id="selected-avatar">
                </div>

                <div class="error-msg" id="register-error"></div>

                <button type="submit" class="btn btn-primary">S'inscrire</button>

            </form>
            <p style="text-align:center; margin-top:16px; font-size:13px; color:var(--text-muted);">
                Déjà un compte ?
                <a href="#" class="tab-btn-link" data-tab="login">Se connecter</a>
            </p>
        </div>

    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="assets/js/auth.js"></script>
<script>
    // Liens "Pas encore de compte ?" / "Déjà un compte ?"
    $(document).on('click', '.tab-btn-link', function(e) {
        e.preventDefault();
        var target = $(this).data('tab');
        $('.tab-btn[data-tab="' + target + '"]').trigger('click');
    });
</script>

</body>
</html>
