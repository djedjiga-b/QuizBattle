$(document).ready(function () {

    var pollingInterval = null;
    // Ce flag empeche de declencher plusieurs redirections si des reponses Ajax arrivent en meme temps
    var redirecting = false;

    function loadState() {
        $.get('api/lobby.php', { action: 'state', salon_id: SALON_ID })
            .done(function (data) {
                if (redirecting) return;

                // Le createur a lance la partie : on redirige tout le monde vers le jeu
                if (data.status === 'playing' && data.game_id) {
                    redirecting = true;
                    clearInterval(pollingInterval);
                    window.location.href = 'game.php?game_id=' + data.game_id;
                    return;
                }

                renderLobby(data);
            })
            .fail(function (xhr) {
                if (xhr.status === 404) {
                    // Le salon a ete supprime pendant qu'on attendait
                    window.location.href = 'salons.php';
                }
            });
    }

    function renderLobby(data) {
        $('#salon-name').text(data.salon_name || 'Salon');

        // On affiche toujours 4 slots meme si moins de joueurs sont presents
        var html = '';
        for (var i = 0; i < 4; i++) {
            if (i < data.players.length) {
                var p = data.players[i];
                html += '<div class="player-slot filled">';
                html +=   '<img src="assets/avatars/' + escHtml(p.avatar) + '" alt="avatar">';
                html +=   '<div class="p-name">' + escHtml(p.username) + '</div>';
                if (p.is_me) {
                    html += '<span class="you-badge">Vous</span>';
                }
                html += '</div>';
            } else {
                html += '<div class="player-slot empty">';
                html +=   '<div class="waiting-text">En attente...</div>';
                html += '</div>';
            }
        }
        $('#players-grid').html(html);

        var count = data.players.length;
        var statusText = '<strong>' + count + '/4</strong> joueur' + (count > 1 ? 's' : '') + ' connecté' + (count > 1 ? 's' : '');
        if (count < 2) {
            statusText += ' — En attente d\'au moins un autre joueur';
        }
        $('#lobby-status').html(statusText);

        // Le bouton "Lancer" n'est montre qu'au createur, les autres voient un message d'attente
        if (data.is_creator) {
            $('#btn-start').removeClass('hidden').prop('disabled', !data.can_start);
        } else {
            $('#btn-start').addClass('hidden');
            if ($('#waiting-creator-msg').length === 0) {
                $('#btn-start').after('<p id="waiting-creator-msg" style="color:var(--text-muted); font-size:13px; margin-top:8px;">En attente que le créateur lance la partie...</p>');
            }
        }
    }

    $('#btn-start').on('click', function () {
        if ($(this).prop('disabled')) return;
        $(this).prop('disabled', true).text('Lancement...');

        $.post('api/lobby.php', { action: 'start', salon_id: SALON_ID })
            .done(function (res) {
                if (res.success && res.game_id) {
                    redirecting = true;
                    clearInterval(pollingInterval);
                    window.location.href = 'game.php?game_id=' + res.game_id;
                } else {
                    showToast(res.error || 'Impossible de lancer', 'error');
                    $('#btn-start').prop('disabled', false).text('Lancer la partie');
                }
            })
            .fail(function (xhr) {
                var res = {};
                try { res = JSON.parse(xhr.responseText); } catch (e) {}
                showToast(res.error || 'Erreur serveur', 'error');
                $('#btn-start').prop('disabled', false).text('Lancer la partie');
            });
    });

    function showToast(msg, type) {
        var $t = $('<div class="toast ' + (type || '') + '">' + escHtml(msg) + '</div>');
        $('body').append($t);
        setTimeout(function () { $t.remove(); }, 3500);
    }

    function escHtml(str) {
        return $('<div>').text(String(str)).html();
    }

    $('#btn-leave-lobby').on('click', function () {
        clearInterval(pollingInterval);
        // On appelle leave mais on redirige dans tous les cas, meme si l'API echoue
        $.post('api/salons.php', { action: 'leave', salon_id: SALON_ID })
            .always(function () {
                window.location.href = 'salons.php';
            });
    });

    loadState();
    pollingInterval = setInterval(loadState, 1000);
});
