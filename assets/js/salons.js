$(document).ready(function () {

    var pollingInterval = null;
    var activePanel = 'public';

    $('.page-tab').on('click', function () {
        var panel = $(this).data('panel');
        activePanel = panel;
        $('.page-tab').removeClass('active');
        $(this).addClass('active');
        $('.tab-panel').removeClass('active');
        $('#panel-' + panel).addClass('active');
        loadAll();
    });

    function loadAll() {
        loadPublic();
        loadMine();
    }

    function loadPublic() {
        $.get('api/salons.php', { action: 'list' })
            .done(function (salons) { renderPublic(salons); });
    }

    function loadMine() {
        $.get('api/salons.php', { action: 'mine' })
            .done(function (salons) { renderMine(salons); });
    }

    function renderPublic(salons) {
        var $list = $('#list-public');
        if (!salons || salons.length === 0) {
            $list.html(
                '<div class="no-salons">' +
                '<p style="font-size:22px;">🎮</p>' +
                '<p>Aucun salon disponible pour le moment.</p>' +
                '</div>'
            );
            return;
        }

        var html = '';
        $.each(salons, function (i, salon) {
            html += buildSalonCard(salon, false);
        });
        $list.html(html);
    }

    function renderMine(salons) {
        var $list = $('#list-mine');
        if (!salons || salons.length === 0) {
            $list.html(
                '<div class="no-salons">' +
                '<p style="font-size:22px;">➕</p>' +
                '<p>Vous n\'avez aucun salon.</p>' +
                '<p>Créez-en un !</p>' +
                '</div>'
            );
            return;
        }

        var html = '';
        $.each(salons, function (i, salon) {
            html += buildSalonCard(salon, true);
        });
        $list.html(html);
    }

    function buildSalonCard(salon, isMine) {
        // On construit les points de couleur pour visualiser le nombre de joueurs presents
        var dots = '';
        for (var j = 0; j < salon.player_count; j++) {
            dots += '<span class="dot" style="background:var(--green); width:8px; height:8px; border-radius:50%; display:inline-block; margin-right:2px;"></span>';
        }
        for (var k = salon.player_count; k < 4; k++) {
            dots += '<span class="dot" style="background:var(--border); width:8px; height:8px; border-radius:50%; display:inline-block; margin-right:2px;"></span>';
        }

        var html = '<div class="salon-card">';
        html +=   '<div class="salon-info">';
        html +=     '<img src="assets/avatars/' + escHtml(salon.creator_avatar) + '" alt="avatar">';
        html +=     '<div>';
        html +=       '<div class="salon-name">' + escHtml(salon.name) + '</div>';
        html +=       '<div class="salon-creator">Créé par ' + escHtml(salon.creator_name) + '</div>';
        html +=     '</div>';
        html +=   '</div>';
        html +=   '<div class="salon-players">';
        html +=     '<div class="player-count">' + dots + ' ' + salon.player_count + '/4</div>';

        if (isMine) {
            // Pour ses propres salons, on passe quand meme par action=join pour s'ajouter dans players[]
            html += '<button class="btn btn-secondary join-btn" data-id="' + salon.id + '" style="padding:8px 16px; font-size:13px;">Rejoindre</button>';
            html += '<button class="btn-delete-salon delete-btn" data-id="' + salon.id + '" data-name="' + escHtml(salon.name) + '">Supprimer</button>';
        } else {
            html += '<button class="btn btn-secondary join-btn" data-id="' + salon.id + '" style="padding:8px 16px; font-size:13px;">Rejoindre</button>';
        }

        html +=   '</div>';
        html += '</div>';
        return html;
    }

    $(document).on('click', '.join-btn', function () {
        var $btn = $(this);
        var salon_id = $btn.data('id');
        $btn.prop('disabled', true).text('...');

        $.post('api/salons.php', { action: 'join', salon_id: salon_id })
            .done(function (res) {
                if (res.success) {
                    window.location.href = 'lobby.php?salon_id=' + res.salon_id;
                } else {
                    showToast(res.error || 'Impossible de rejoindre', 'error');
                    $btn.prop('disabled', false).text('Rejoindre');
                }
            })
            .fail(function (xhr) {
                var res = {};
                try { res = JSON.parse(xhr.responseText); } catch (e) {}
                showToast(res.error || 'Erreur', 'error');
                $btn.prop('disabled', false).text('Rejoindre');
            });
    });

    $(document).on('click', '.delete-btn', function () {
        var salon_id   = $(this).data('id');
        var salon_name = $(this).data('name');
        var $btn       = $(this);

        if (!confirm('Supprimer le salon "' + salon_name + '" ?')) return;

        $btn.prop('disabled', true).text('...');

        $.post('api/salons.php', { action: 'delete', salon_id: salon_id })
            .done(function (res) {
                if (res.success) {
                    showToast('Salon supprimé', 'success');
                    loadMine();
                } else {
                    showToast(res.error || 'Impossible de supprimer', 'error');
                    $btn.prop('disabled', false).text('Supprimer');
                }
            })
            .fail(function (xhr) {
                var res = {};
                try { res = JSON.parse(xhr.responseText); } catch (e) {}
                showToast(res.error || 'Erreur', 'error');
                $btn.prop('disabled', false).text('Supprimer');
            });
    });

    $('#btn-open-modal').on('click', function () {
        $('#modal-create').addClass('active');
        $('#salon-name').focus();
    });

    function closeModal() {
        $('#modal-create').removeClass('active');
        $('#salon-name').val('');
        $('#create-error').text('');
    }

    $('#btn-close-modal').on('click', closeModal);
    $('#modal-create').on('click', function (e) {
        if ($(e.target).is('#modal-create')) closeModal();
    });

    $('#form-create-salon').on('submit', function (e) {
        e.preventDefault();
        $('#create-error').text('');
        var name = $('#salon-name').val().trim();

        if (!name) {
            $('#create-error').text('Veuillez entrer un nom');
            return;
        }

        var $btn = $(this).find('button[type="submit"]');
        $btn.prop('disabled', true).text('Création...');

        $.post('api/salons.php', { action: 'create', name: name })
            .done(function (res) {
                if (res.success) {
                    window.location.href = 'lobby.php?salon_id=' + res.salon_id;
                } else {
                    $('#create-error').text(res.error || 'Erreur lors de la création');
                    $btn.prop('disabled', false).text('Créer');
                }
            })
            .fail(function (xhr) {
                var res = {};
                try { res = JSON.parse(xhr.responseText); } catch (e) {}
                $('#create-error').text(res.error || 'Erreur serveur');
                $btn.prop('disabled', false).text('Créer');
            });
    });

    $('#btn-logout').on('click', function () {
        $.post('api/auth.php', { action: 'logout' })
            .always(function () { window.location.href = 'index.php'; });
    });

    function showToast(msg, type) {
        var $t = $('<div class="toast ' + (type || '') + '">' + escHtml(msg) + '</div>');
        $('body').append($t);
        setTimeout(function () { $t.remove(); }, 3500);
    }

    function escHtml(str) {
        return $('<div>').text(String(str)).html();
    }

    // On charge les deux listes au demarrage puis on rafraichit toutes les 2s
    loadAll();
    pollingInterval = setInterval(loadAll, 2000);
});
