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
    <title>Quiz Battle Salons</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .salons-page { padding-bottom: 40px; }

        .refresh-indicator {
            font-size: 12px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .refresh-dot {
            width: 7px; height: 7px;
            background: var(--green);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50%       { opacity: 0.3; }
        }

        /* Onglets de navigation */
        .page-tabs {
            display: flex;
            gap: 4px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 4px;
            margin-bottom: 24px;
        }
        .page-tab {
            flex: 1;
            padding: 9px 16px;
            border: none;
            border-radius: 7px;
            background: transparent;
            color: var(--text-muted);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, color 0.2s;
            text-align: center;
        }
        .page-tab.active {
            background: var(--bg-card2);
            color: var(--text);
        }

        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        /* Bouton supprimer sur les cartes */
        .btn-delete-salon {
            padding: 7px 13px;
            font-size: 12px;
            background: transparent;
            border: 1.5px solid var(--red);
            color: var(--red);
            border-radius: var(--radius);
            cursor: pointer;
            font-weight: 600;
            transition: background 0.15s, color 0.15s;
        }
        .btn-delete-salon:hover { background: var(--red); color: white; }
    </style>
</head>
<body class="salons-page">

<!-- En-tête -->
<header class="page-header">
    <div class="logo">
        <span class="quiz">Quiz</span> <span class="battle">Battle</span>
    </div>
    <div class="user-info">
        <img src="assets/avatars/<?= $avatar ?>" alt="avatar">
        <span><?= $username ?></span>
        <a href="profile.php" class="btn btn-outline" style="padding:7px 14px; font-size:13px;">
            Mon profil
        </a>
        <button class="btn btn-outline" id="btn-logout" style="padding:7px 14px; font-size:13px;">
            Déconnexion
        </button>
    </div>
</header>

<!-- Contenu -->
<div class="page-content">

    <!-- Onglets -->
    <div class="page-tabs">
        <button class="page-tab active" data-panel="public">Salons publics</button>
        <button class="page-tab" data-panel="mine">Mes salons</button>
    </div>

    <!-- Salons publics -->
    <div class="tab-panel active" id="panel-public">
        <div class="section-header">
            <h2>Salons disponibles</h2>
            <div class="refresh-indicator">
                <div class="refresh-dot"></div>
                <span>Actualisation auto</span>
            </div>
        </div>
        <div class="salons-list" id="list-public">
            <div class="no-salons"><p>Chargement...</p></div>
        </div>
    </div>

    <!-- Mes salons -->
    <div class="tab-panel" id="panel-mine">
        <div class="section-header">
            <h2>Mes salons</h2>
            <button class="btn btn-secondary" id="btn-open-modal">+ Créer un salon</button>
        </div>
        <div class="salons-list" id="list-mine">
            <div class="no-salons"><p>Chargement...</p></div>
        </div>
    </div>

</div>

<!-- Modal création de salon -->
<div class="modal-overlay" id="modal-create">
    <div class="modal">
        <h3>Créer un salon</h3>
        <form id="form-create-salon" autocomplete="off">
            <div class="form-group">
                <label for="salon-name">Nom du salon</label>
                <input type="text" id="salon-name" name="name" placeholder="Ex: Les pros du quiz" maxlength="30" required>
            </div>
            <div class="error-msg" id="create-error"></div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" id="btn-close-modal">Annuler</button>
                <button type="submit" class="btn btn-secondary">Créer</button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="assets/js/salons.js"></script>
</body>
</html>
