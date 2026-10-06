<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */ $editando = !empty($registro); ?>

<h1 class="al-page-title"><?= $editando ? 'Editar Usuario' : 'Novo Usuario' ?></h1>

<div class="al-card" style="max-width:920px;">
    <form method="post" action="<?= BASE_URL ?>/usuarios/salvar" id="form-usuario" data-ajax>
        <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
        <?php if ($editando): ?>
            <input type="hidden" name="id" value="<?= (int)$registro['id'] ?>">
        <?php endif; ?>

        <h3 style="color:var(--al-azul); margin:.25rem 0 1rem; font-size:1rem; border-bottom:2px solid var(--al-azul); padding-bottom:.4rem;">
            Identificacao
        </h3>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Nome <span class="req">*</span></label>
                <input type="text" name="nome" class="al-input" required maxlength="150"
                       value="<?= Controller::e($registro['nome'] ?? '') ?>">
            </div>
            <div class="al-form-group">
                <label>Usuário ou e-mail <span class="req">*</span></label>
                <input type="text" name="email" class="al-input" required
                       autocapitalize="none" autocomplete="username"
                       placeholder="ex.: alex  ou  alex@email.com"
                       value="<?= Controller::e($registro['email'] ?? '') ?>">
                <span class="text-mute small">Pode ser um usuário simples ou um e-mail.</span>
            </div>
        </div>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Senha <?= $editando ? '<span class="text-mute small">(deixe em branco para nao alterar)</span>' : '<span class="req">*</span>' ?></label>
                <input type="password" name="senha" class="al-input"
                       <?= $editando ? '' : 'required minlength="6"' ?>>
            </div>
            <div class="al-form-group">
                <!-- Obrigatorio para coordenador e fiscal (validado tambem no
                     model: Usuario::validarTelefoneObrigatorio). -->
                <label>Telefone <span class="req req-telefone">*</span></label>
                <input type="text" name="telefone" id="telefone" class="al-input" data-mask="telefone"
                       value="<?= Controller::e($registro['telefone'] ?? '') ?>">
            </div>
        </div>

        <h3 style="color:var(--al-azul); margin:1.25rem 0 1rem; font-size:1rem; border-bottom:2px solid var(--al-azul); padding-bottom:.4rem;">
            Funcao na campanha
        </h3>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Tipo <span class="req">*</span></label>
                <select name="tipo" id="tipo" class="al-select" required onchange="atualizarBlocos()">
                    <option value="">Selecione...</option>
                    <?php
                    $tiposDisponiveis = ($usuario['tipo'] === 'coordenador')
                        ? ['fiscal' => 'Fiscal']
                        : ['supervisao' => 'Supervisao', 'coordenador' => 'Coordenador',
                           'fiscal' => 'Fiscal',
                           'admin_eleitores' => 'Admin Eleitores (cadastra/edita eleitores)'];
                    // 'master' e o topo da hierarquia: so aparece para outro master
                    if (($usuario['tipo'] ?? '') === 'master') {
                        $tiposDisponiveis['master'] = 'Master (suporte - acesso total)';
                    }
                    foreach ($tiposDisponiveis as $k => $v): ?>
                        <option value="<?= $k ?>" <?= (($registro['tipo'] ?? '') === $k ? 'selected' : '') ?>>
                            <?= $v ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($usuario['tipo'] === 'coordenador'): ?>
                    <span class="small text-mute">Coordenadores podem cadastrar apenas fiscais.</span>
                <?php endif; ?>
            </div>
            <div class="al-form-group" id="grupo-delegado" style="display:none;">
                <label>Coordenador vinculado <span class="req">*</span></label>
                <?php if ($usuario['tipo'] === 'coordenador'): ?>
                    <input type="text" class="al-input" value="<?= Controller::e($usuario['nome']) ?>" readonly
                           style="background:var(--cor-fundo);">
                    <input type="hidden" name="delegado_id" value="<?= (int)$usuario['id'] ?>">
                <?php else: ?>
                    <select name="delegado_id" class="al-select">
                        <option value="">Selecione...</option>
                        <?php foreach ($delegados as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"
                                <?= ((int)($registro['delegado_id'] ?? 0) === (int)$c['id'] ? 'selected' : '') ?>>
                                <?= Controller::e($c['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
        </div>

        <h3 style="color:var(--al-azul); margin:1.25rem 0 1rem; font-size:1rem; border-bottom:2px solid var(--al-azul); padding-bottom:.4rem;">
            Dados eleitorais
        </h3>
        <p class="small text-mute" style="margin-top:0;" id="aviso-eleitorais">
            Numero do titulo, zona e secao sao obrigatorios para todos os tipos, exceto Supervisao. CPF e opcional.
        </p>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Numero do titulo <span class="req req-eleitoral">*</span></label>
                <input type="text" name="numero_titulo" id="numero_titulo" class="al-input"
                       data-mask="titulo" maxlength="14" inputmode="numeric"
                       placeholder="somente numeros"
                       value="<?= Controller::e($registro['numero_titulo'] ?? '') ?>">
            </div>
            <div class="al-form-group" style="flex: 0 0 160px;">
                <label>Zona <span class="req req-eleitoral">*</span></label>
                <input type="text" name="zona_eleitoral" id="zona_eleitoral" class="al-input"
                       list="lst-zonas" inputmode="numeric" maxlength="10"
                       value="<?= Controller::e($registro['zona_eleitoral'] ?? '') ?>">
                <datalist id="lst-zonas">
                    <?php foreach (($zonas ?? []) as $z): ?>
                        <option value="<?= (int)$z['numero'] ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="al-form-group" style="flex: 0 0 160px;">
                <label>Secao <span class="req req-eleitoral">*</span></label>
                <input type="text" name="secao" id="secao" class="al-input"
                       list="lst-secoes" inputmode="numeric" maxlength="10"
                       value="<?= Controller::e($registro['secao'] ?? '') ?>">
                <datalist id="lst-secoes"></datalist>
            </div>
            <div class="al-form-group" style="flex: 0 0 190px;">
                <label>CPF <span class="small text-mute">(opcional)</span></label>
                <input type="text" name="cpf" class="al-input" data-mask="cpf" maxlength="14"
                       value="<?= Controller::e($registro['cpf'] ?? '') ?>">
            </div>
        </div>

        <!-- Feedback TSE: confirma zona/secao -->
        <div id="tse-feedback" class="al-tse-box" style="display:none;"></div>

        <?php if (eh_supervisao($usuario)): ?>
        <div id="bloco-ras" style="display:none; margin-top: 1.25rem;">
            <h3 style="color:var(--al-azul); margin:1.25rem 0 1rem; font-size:1rem;
                       border-bottom:2px solid var(--al-azul); padding-bottom:.4rem;">
                Regioes Administrativas (RAs)
            </h3>
            <p class="small text-mute" style="margin-top:0;">
                Selecione as RAs sob responsabilidade deste delegado.
                Os fiscais e eleitores vinculados a ele serao referenciados a estas regioes.
            </p>
            <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(220px,1fr));
                        gap:.4rem .8rem; margin-top:.5rem;">
                <?php foreach ($regioes as $r):
                    $marcado = in_array((int)$r['id'], array_map('intval', $regioes_do_user ?? []), true);
                ?>
                    <label style="display:flex; align-items:center; gap:.55rem; padding:.4rem .6rem;
                                  border:1px solid var(--cor-borda); border-radius:6px; cursor:pointer;
                                  border-left:5px solid <?= Controller::e($r['cor']) ?>;">
                        <input type="checkbox" name="regioes[]" value="<?= (int)$r['id'] ?>"
                               <?= $marcado ? 'checked' : '' ?>
                               style="width:16px; height:16px; accent-color: <?= Controller::e($r['cor']) ?>;">
                        <span style="font-weight:600;"><?= Controller::e($r['nome']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div id="bloco-endereco" style="display:none;">
            <h3 style="color:var(--al-azul); margin:1.25rem 0 1rem; font-size:1rem; border-bottom:2px solid var(--al-azul); padding-bottom:.4rem;">
                Endereco completo <span class="req">*</span>
            </h3>

            <div class="al-form-row">
                <div class="al-form-group" style="flex: 0 0 180px;">
                    <label>CEP <span class="req">*</span></label>
                    <input type="text" name="cep" id="cep" class="al-input" maxlength="9"
                           placeholder="00000-000"
                           value="<?= Controller::e($registro['cep'] ?? '') ?>">
                    <span class="small text-mute" id="cep-status">Digite o CEP para preencher automatico</span>
                </div>
                <div class="al-form-group">
                    <label>Logradouro (rua / avenida) <span class="req">*</span></label>
                    <input type="text" name="logradouro" id="logradouro" class="al-input"
                           value="<?= Controller::e($registro['logradouro'] ?? '') ?>">
                </div>
                <div class="al-form-group" style="flex: 0 0 130px;">
                    <label>Numero <span class="req">*</span></label>
                    <input type="text" name="numero" id="numero" class="al-input"
                           value="<?= Controller::e($registro['numero'] ?? '') ?>">
                </div>
            </div>

            <div class="al-form-row">
                <div class="al-form-group">
                    <label>Complemento</label>
                    <input type="text" name="complemento" class="al-input"
                           value="<?= Controller::e($registro['complemento'] ?? '') ?>">
                </div>
                <div class="al-form-group">
                    <label>Bairro <span class="req">*</span></label>
                    <input type="text" name="bairro" id="bairro" class="al-input"
                           value="<?= Controller::e($registro['bairro'] ?? '') ?>">
                </div>
                <div class="al-form-group" style="flex: 0 0 180px;">
                    <label>Cidade</label>
                    <input type="text" name="cidade" id="cidade" class="al-input"
                           value="<?= Controller::e($registro['cidade'] ?? 'Maceio') ?>" readonly
                           style="background:var(--cor-fundo);">
                </div>
                <div class="al-form-group" style="flex: 0 0 80px;">
                    <label>UF</label>
                    <input type="text" name="estado" class="al-input"
                           value="<?= Controller::e($registro['estado'] ?? 'AL') ?>" readonly maxlength="2"
                           style="background:var(--cor-fundo);">
                </div>
            </div>

            <div class="al-form-group" style="margin-top:.5rem;">
                <label style="display:flex; align-items:center; justify-content:space-between;">
                    <span>Localizacao no mapa
                        <span class="small text-mute">(arraste o marcador para ajustar)</span>
                    </span>
                    <button type="button" class="btn-al btn-al-outline btn-sm"
                            onclick="usarMinhaLocalizacao()">
                        Usar minha localizacao
                    </button>
                </label>
                <div id="mapa-lideranca"
                     style="height:340px; width:100%; border:2px solid var(--al-azul);
                            border-radius:8px; background:var(--cor-borda);"></div>
                <div id="abrir-rota" class="flex gap-1" style="margin-top:.5rem; flex-wrap:wrap;">
                    <a id="link-gmaps" href="#" target="_blank" rel="noopener"
                       class="btn-al btn-al-outline btn-sm">Abrir no Google Maps</a>
                    <a id="link-waze" href="#" target="_blank" rel="noopener"
                       class="btn-al btn-al-outline btn-sm">Abrir no Waze</a>
                </div>
            </div>

            <div class="al-form-row">
                <div class="al-form-group">
                    <label>Latitude</label>
                    <input type="text" name="latitude" id="latitude" class="al-input"
                           value="<?= Controller::e($registro['latitude'] ?? '') ?>" readonly
                           style="background:var(--cor-fundo);">
                </div>
                <div class="al-form-group">
                    <label>Longitude</label>
                    <input type="text" name="longitude" id="longitude" class="al-input"
                           value="<?= Controller::e($registro['longitude'] ?? '') ?>" readonly
                           style="background:var(--cor-fundo);">
                </div>
            </div>
        </div>

        <div class="al-form-group" style="margin-top:1rem;">
            <label>
                <input type="checkbox" name="ativo" value="1"
                       <?= (!$editando || (int)($registro['ativo'] ?? 1) === 1) ? 'checked' : '' ?>
                       style="width:18px; height:18px; accent-color: var(--al-azul); vertical-align:middle;">
                Usuario ativo
            </label>
        </div>

        <div class="flex gap-1" style="margin-top:1rem;">
            <button type="submit" class="btn-al btn-al-primary">
                <?= $editando ? 'Atualizar' : 'Cadastrar' ?>
            </button>
            <a href="<?= BASE_URL ?>/usuarios" class="btn-al btn-al-outline">Cancelar</a>
        </div>
    </form>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<script>
function atualizarBlocos() {
    var tipo = document.getElementById('tipo').value;
    var ehLideranca = (tipo === 'fiscal');
    var ehCoordenador  = (tipo === 'coordenador');
    var exigeEndereco = ehLideranca || ehCoordenador;
    document.getElementById('grupo-delegado').style.display = ehLideranca ? 'block' : 'none';
    document.getElementById('bloco-endereco').style.display = exigeEndereco ? 'block' : 'none';
    ['cep', 'logradouro', 'numero', 'bairro'].forEach(function (id) {
        document.getElementById(id).required = exigeEndereco;
    });
    // Telefone: obrigatorio para coordenador e fiscal (a coordenacao precisa
    // conseguir ligar). Mesma regra do model, em Usuario::validarTelefoneObrigatorio.
    var tel = document.getElementById('telefone');
    if (tel) tel.required = exigeEndereco;
    document.querySelectorAll('.req-telefone').forEach(function (el) {
        el.style.display = exigeEndereco ? '' : 'none';
    });
    // Titulo, zona e secao: obrigatorios para todos, exceto supervisao
    var exigeEleitorais = (tipo !== '' && tipo !== 'supervisao');
    ['numero_titulo', 'zona_eleitoral', 'secao'].forEach(function (id) {
        document.getElementById(id).required = exigeEleitorais;
    });
    document.querySelectorAll('.req-eleitoral').forEach(function (el) {
        el.style.display = exigeEleitorais ? '' : 'none';
    });
    var blocoRas = document.getElementById('bloco-ras');
    if (blocoRas) blocoRas.style.display = ehCoordenador ? 'block' : 'none';
    if (exigeEndereco && !window.__mapaInit) {
        setTimeout(initMapaLideranca, 100);
    }
}

var MAPA = null, MARCADOR = null;
var DEFAULT_LATLNG = [-9.6498, -35.7089]; // Maceio centro

function initMapaLideranca() {
    if (window.__mapaInit) return;
    window.__mapaInit = true;
    var latInicial = parseFloat(document.getElementById('latitude').value) || DEFAULT_LATLNG[0];
    var lngInicial = parseFloat(document.getElementById('longitude').value) || DEFAULT_LATLNG[1];
    var zoom = (document.getElementById('latitude').value) ? 16 : 13;

    MAPA = L.map('mapa-lideranca').setView([latInicial, lngInicial], zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; OpenStreetMap'
    }).addTo(MAPA);

    MARCADOR = L.marker([latInicial, lngInicial], { draggable: true }).addTo(MAPA);
    MARCADOR.on('dragend', function () {
        var p = MARCADOR.getLatLng();
        atualizarLatLng(p.lat, p.lng);
    });
    MAPA.on('click', function (e) {
        MARCADOR.setLatLng(e.latlng);
        atualizarLatLng(e.latlng.lat, e.latlng.lng);
        MARCADOR.openPopup();
    });
    // Clique no mapa ou no marcador: popup com atalhos para Google Maps e Waze
    MARCADOR.bindPopup(function () {
        var l = linksRota(MARCADOR.getLatLng().lat, MARCADOR.getLatLng().lng);
        var bt = 'display:block;padding:8px 12px;border-radius:6px;color:#fff;' +
                 'text-align:center;font-weight:600;text-decoration:none;';
        return '<div style="display:flex;flex-direction:column;gap:6px;min-width:170px;">' +
               '<a href="' + l.gmaps + '" target="_blank" rel="noopener" style="' + bt +
               'background:#1a73e8;">Abrir no Google Maps</a>' +
               '<a href="' + l.waze + '" target="_blank" rel="noopener" style="' + bt +
               'background:#33ccff;color:#05324a;">Abrir no Waze</a></div>';
    });
    atualizarLinksRota(latInicial, lngInicial);
    setTimeout(function () { MAPA.invalidateSize(); }, 200);
}

function linksRota(lat, lng) {
    var ll = lat.toFixed(7) + ',' + lng.toFixed(7);
    return {
        gmaps: 'https://www.google.com/maps/search/?api=1&query=' + ll,
        waze:  'https://waze.com/ul?ll=' + ll + '&navigate=yes'
    };
}

function atualizarLinksRota(lat, lng) {
    var l = linksRota(lat, lng);
    document.getElementById('link-gmaps').href = l.gmaps;
    document.getElementById('link-waze').href  = l.waze;
}

function atualizarLatLng(lat, lng) {
    document.getElementById('latitude').value  = lat.toFixed(7);
    document.getElementById('longitude').value = lng.toFixed(7);
    atualizarLinksRota(lat, lng);
}

function moverMarcador(lat, lng) {
    if (!MAPA || !MARCADOR) return;
    MARCADOR.setLatLng([lat, lng]);
    MAPA.setView([lat, lng], 17);
    atualizarLatLng(lat, lng);
}

function usarMinhaLocalizacao() {
    if (!navigator.geolocation) {
        alert('Geolocalizacao nao suportada neste navegador.'); return;
    }
    navigator.geolocation.getCurrentPosition(function (pos) {
        moverMarcador(pos.coords.latitude, pos.coords.longitude);
    }, function () {
        alert('Nao foi possivel obter sua localizacao. Verifique permissoes.');
    });
}

document.getElementById('cep').addEventListener('blur', function () {
    var cep = (this.value || '').replace(/\D/g, '');
    if (cep.length !== 8) return;
    var status = document.getElementById('cep-status');
    status.textContent = 'Buscando endereco...';
    status.style.color = '#0033A0';

    fetch('https://viacep.com.br/ws/' + cep + '/json/')
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (d.erro) {
                status.textContent = 'CEP nao encontrado.';
                status.style.color = '#B00020';
                return null;
            }
            if (d.logradouro) document.getElementById('logradouro').value = d.logradouro;
            if (d.bairro)     document.getElementById('bairro').value     = d.bairro;
            status.textContent = 'Endereco preenchido. Geolocalizando...';
            status.style.color = '#1B5E20';

            var query = encodeURIComponent(
                (d.logradouro || '') + ', ' + (d.bairro || '') + ', Maceio, AL, Brazil'
            );
            return fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + query);
        })
        .then(function (r) { return r ? r.json() : null; })
        .then(function (results) {
            if (results && results.length) {
                var lat = parseFloat(results[0].lat);
                var lng = parseFloat(results[0].lon);
                if (!isNaN(lat) && !isNaN(lng)) {
                    moverMarcador(lat, lng);
                    document.getElementById('cep-status').textContent =
                        'Marcador posicionado. Arraste para ajustar.';
                }
            }
        })
        .catch(function () {
            document.getElementById('cep-status').textContent = 'Erro ao consultar CEP.';
            document.getElementById('cep-status').style.color = '#B00020';
        });
});

document.getElementById('cep').addEventListener('input', function () {
    var v = this.value.replace(/\D/g, '');
    if (v.length > 5) v = v.substring(0,5) + '-' + v.substring(5,8);
    this.value = v;
});

atualizarBlocos();
</script>

<?php include VIEW_PATH . '/layouts/tse_feedback_js.php'; ?>
