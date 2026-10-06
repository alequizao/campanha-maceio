<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Indicacoes: mural de campanha + link de indicacao + acompanhamento.
 * Variaveis: $usuario, $link_indicacao, $token, $indicados, $publicacoes, $pode_publicar
 */
$csrf = $_SESSION['_csrf'] ?? '';
$links = $links ?? [];
?>

<h1 class="al-page-title"><i class="fa-solid fa-bullhorn" style="color:var(--cor-primaria)"></i> Indicações</h1>

<?php if (!empty($links)): ?>
<!-- ============ LINKS DE INDICACAO ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><i class="fa-solid fa-link" style="color:var(--cor-primaria)"></i> Meus links de indicação</h2>
    </div>
    <?php foreach ($links as $lk): ?>
    <div style="padding:.85rem 0; border-bottom:1px solid var(--cor-borda);">
        <div style="font-weight:700; margin-bottom:.15rem;"><i class="fa-solid <?= htmlspecialchars($lk['icone']) ?>" style="color:var(--cor-primaria)"></i> <?= htmlspecialchars($lk['titulo']) ?></div>
        <p class="text-mute small" style="margin:.1rem 0 .5rem;"><?= htmlspecialchars($lk['desc']) ?></p>
        <div style="display:flex; gap:.5rem; flex-wrap:wrap; align-items:center;">
            <input type="text" class="al-input" readonly value="<?= htmlspecialchars($lk['url']) ?>"
                   onclick="this.select()" style="flex:1; min-width:240px; font-size:.85rem;">
            <button type="button" class="btn-al btn-al-primary" onclick="copiarTexto(this, '<?= htmlspecialchars($lk['url'], ENT_QUOTES) ?>')">
                <i class="fa-solid fa-copy"></i> Copiar
            </button>
            <a class="btn-al btn-whatsapp"
               href="https://wa.me/?text=<?= rawurlencode('Faça seu cadastro na campanha pelo link: ' . $lk['url']) ?>"
               target="_blank" rel="noopener">
                <i class="fa-brands fa-whatsapp"></i> WhatsApp
            </a>
        </div>
    </div>
    <?php endforeach; ?>
    <div style="height:.25rem;"></div>
</div>
<?php endif; ?>

<!-- ============ MURAL DA CAMPANHA ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><i class="fa-solid fa-photo-film" style="color:var(--cor-primaria)"></i> Mural da campanha</h2>
        <span class="text-mute small">Conteúdos para você compartilhar nas redes sociais</span>
    </div>

    <?php if ($pode_publicar): ?>
    <!-- Compositor (apenas supervisao) -->
    <form method="post" action="<?= BASE_URL ?>/indicacoes/publicar" enctype="multipart/form-data"
          style="border:1px dashed var(--cor-borda); border-radius:var(--raio); padding:1rem; margin-bottom:1.25rem; background:var(--cor-fundo);">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
        <div class="al-form-group">
            <label>Mensagem / legenda</label>
            <textarea name="texto" class="al-textarea" placeholder="Escreva uma mensagem para a equipe compartilhar..."></textarea>
        </div>
        <div class="al-form-row">
            <div class="al-form-group">
                <label><i class="fa-solid fa-image"></i> Imagem ou vídeo (opcional)</label>
                <input type="file" name="midia" class="al-input" accept="image/*,video/*">
                <span class="text-mute small">Imagens (jpg, png, gif, webp) ou vídeos (mp4, webm, mov). Máx. 80&nbsp;MB — vídeos maiores, use um link.</span>
            </div>
            <div class="al-form-group">
                <label><i class="fa-solid fa-link"></i> Link (rede social, opcional)</label>
                <input type="text" name="link_url" class="al-input" placeholder="https://instagram.com/p/...">
                <input type="text" name="link_label" class="al-input" placeholder="Texto do botão (ex.: Curtir no Instagram)" style="margin-top:.5rem;">
            </div>
        </div>
        <button type="submit" class="btn-al btn-al-primary"><i class="fa-solid fa-paper-plane"></i> Publicar no mural</button>
    </form>
    <?php endif; ?>

    <?php if (empty($publicacoes)): ?>
        <p class="text-mute" style="text-align:center; padding:1.5rem 0;">
            <i class="fa-regular fa-newspaper" style="font-size:1.6rem; display:block; margin-bottom:.5rem;"></i>
            Nenhuma publicação ainda.
            <?= $pode_publicar ? 'Use o formulário acima para criar a primeira.' : 'Aguarde os conteúdos da campanha.' ?>
        </p>
    <?php else: ?>
    <div class="ind-feed">
        <?php foreach ($publicacoes as $p): ?>
        <article class="ind-post">
            <header class="ind-post-head">
                <span class="al-avatar" style="width:34px;height:34px;background:var(--cor-primaria);color:#fff;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:800;">
                    <?= htmlspecialchars(strtoupper(substr($p['autor_nome'],0,1))) ?>
                </span>
                <div style="line-height:1.2;">
                    <strong><?= htmlspecialchars($p['autor_nome']) ?></strong><br>
                    <span class="text-mute small"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></span>
                </div>
                <?php if ($pode_publicar): ?>
                <form method="post" action="<?= BASE_URL ?>/indicacoes/publicacao/remover"
                      style="margin-left:auto;" onsubmit="return confirm('Remover esta publicação?');">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                    <button class="btn-al btn-al-danger btn-sm" title="Remover"><i class="fa-solid fa-trash"></i></button>
                </form>
                <?php endif; ?>
            </header>

            <?php if (!empty($p['texto'])): ?>
                <p class="ind-post-text"><?= nl2br(htmlspecialchars($p['texto'])) ?></p>
            <?php endif; ?>

            <?php if (!empty($p['midia_path']) && $p['midia_tipo'] === 'imagem'): ?>
                <img class="ind-post-media" src="<?= BASE_URL . '/' . htmlspecialchars($p['midia_path']) ?>" alt="Imagem da publicação" loading="lazy">
            <?php elseif (!empty($p['midia_path']) && $p['midia_tipo'] === 'video'): ?>
                <video class="ind-post-media" controls preload="metadata" src="<?= BASE_URL . '/' . htmlspecialchars($p['midia_path']) ?>"></video>
            <?php endif; ?>

            <div class="ind-post-actions">
                <?php if (!empty($p['link_url'])): ?>
                    <a class="btn-al btn-al-primary btn-sm" href="<?= htmlspecialchars($p['link_url']) ?>" target="_blank" rel="noopener">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        <?= htmlspecialchars($p['link_label'] ?: 'Acessar / Interagir') ?>
                    </a>
                <?php endif; ?>
                <a class="btn-al btn-whatsapp btn-sm"
                   href="https://wa.me/?text=<?= rawurlencode(trim(($p['texto'] ?? '') . ' ' . ($p['link_url'] ?? ''))) ?>"
                   target="_blank" rel="noopener">
                    <i class="fa-brands fa-whatsapp"></i> Compartilhar
                </a>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php if (eh_supervisao($usuario) && !empty($arvore)):
    // Renderizador recursivo da arvore
    if (!function_exists('render_no_arvore')) {
        function render_no_arvore(array $no, string $urlBase, int $nivel = 0) {
            $icone = $no['tipo'] === 'supervisao' ? 'fa-crown'
                   : ($no['tipo'] === 'coordenador' ? 'fa-user-tie' : 'fa-user');
            $link = !empty($no['indicacao_token'])
                ? $urlBase . '/cadastro?ref=' . $no['indicacao_token'] : null;
            ?>
            <li class="arv-no">
                <div class="arv-card">
                    <span class="arv-ico arv-<?= htmlspecialchars($no['tipo']) ?>"><i class="fa-solid <?= $icone ?>"></i></span>
                    <div class="arv-info">
                        <strong><?= htmlspecialchars($no['nome']) ?></strong>
                        <span class="al-tipo <?= htmlspecialchars($no['tipo']) ?>" style="margin-left:.35rem;"><?= htmlspecialchars(ucfirst($no['tipo'])) ?></span>
                        <?php if ((int)$no['ativo'] !== 1): ?><span class="al-status nao_apto" style="margin-left:.25rem;">Inativo</span><?php endif; ?>
                        <div class="arv-meta text-mute small">
                            <i class="fa-solid fa-users"></i> <?= (int)$no['qtd_eleitores'] ?> eleitores
                            &middot; <span style="color:#15803d;"><?= (int)$no['qtd_confirmados'] ?> confirmados</span>
                            <?php if (!empty($no['email'])): ?>&middot; <?= htmlspecialchars($no['email']) ?><?php endif; ?>
                        </div>
                        <?php if ($link): ?>
                        <div class="arv-link">
                            <i class="fa-solid fa-link text-mute"></i>
                            <input type="text" class="arv-link-input" readonly value="<?= htmlspecialchars($link) ?>" onclick="this.select()">
                            <button type="button" class="btn-al btn-al-outline btn-sm" onclick="copiarTexto(this, '<?= htmlspecialchars($link, ENT_QUOTES) ?>')"><i class="fa-solid fa-copy"></i></button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!empty($no['filhos'])): ?>
                    <ul class="arv-filhos">
                        <?php foreach ($no['filhos'] as $f) render_no_arvore($f, $urlBase, $nivel + 1); ?>
                    </ul>
                <?php endif; ?>
            </li>
            <?php
        }
    }
?>
<!-- ============ ARVORE DE INDICACOES ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><i class="fa-solid fa-sitemap" style="color:var(--cor-primaria)"></i> Rede de indicações</h2>
        <span class="text-mute small">Quem indicou quem &middot; links de cada coordenador</span>
    </div>
    <ul class="arv-raiz">
        <?php foreach ($arvore as $raiz) render_no_arvore($raiz, $url_base); ?>
    </ul>
</div>

<style>
.arv-raiz, .arv-filhos { list-style:none; margin:0; padding:0; }
.arv-filhos { margin-left:1.4rem; padding-left:1.1rem; border-left:2px solid var(--cor-borda); }
.arv-no { margin:.5rem 0; }
.arv-card { display:flex; gap:.7rem; align-items:flex-start; background:var(--cor-fundo); border:1px solid var(--cor-borda); border-radius:var(--raio); padding:.6rem .8rem; }
.arv-ico { width:34px; height:34px; flex:0 0 auto; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; color:#fff; }
.arv-supervisao { background:#334155; }
.arv-coordenador { background:var(--cor-primaria); }
.arv-fiscal { background:#64748b; }
.arv-info { min-width:0; }
.arv-meta { margin-top:.15rem; }
.arv-link { display:flex; align-items:center; gap:.4rem; margin-top:.4rem; }
.arv-link-input { flex:1; min-width:160px; max-width:420px; font-size:.78rem; padding:.25rem .5rem; border:1px solid var(--cor-borda); border-radius:6px; color:var(--cor-texto-sec); background:var(--cor-card); }
</style>
<?php endif; ?>

<?php if (in_array($usuario['tipo'], ['supervisao','coordenador','master'], true)): ?>
<!-- ============ MEUS INDICADOS ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><i class="fa-solid fa-people-arrows" style="color:var(--cor-primaria)"></i> Meus indicados</h2>
        <span class="text-mute small"><?= count($indicados) ?> cadastrado(s) pelo seu link</span>
    </div>

    <?php if (empty($indicados)): ?>
        <p class="text-mute" style="text-align:center; padding:1rem 0;">
            Ninguém se cadastrou pelo seu link ainda. Compartilhe o link acima para começar.
        </p>
    <?php else: ?>
    <div class="al-table-wrap">
    <table class="al-table">
        <thead>
            <tr>
                <th>Nome</th>
                <th>Tipo</th>
                <th style="text-align:center;">Eleitores</th>
                <th style="text-align:center;">Confirmados</th>
                <th style="text-align:center;">Taxa</th>
                <th>Último cadastro</th>
                <th style="text-align:center;">Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($indicados as $i):
            $q = (int)$i['qtd_eleitores'];
            $c = (int)$i['qtd_confirmados'];
            $taxa = $q > 0 ? round($c / $q * 100) : 0;
            $verUrl = $i['tipo'] === 'fiscal'
                ? BASE_URL . '/eleitores?lideranca_id=' . (int)$i['id']
                : BASE_URL . '/eleitores?delegado_id=' . (int)$i['id'];
        ?>
            <tr>
                <td>
                    <strong><?= htmlspecialchars($i['nome']) ?></strong><br>
                    <span class="text-mute small"><?= htmlspecialchars($i['email']) ?></span>
                </td>
                <td><span class="al-tipo <?= htmlspecialchars($i['tipo']) ?>"><?= htmlspecialchars(ucfirst($i['tipo'])) ?></span></td>
                <td style="text-align:center; font-weight:700;"><?= $q ?></td>
                <td style="text-align:center; color:#15803d; font-weight:700;"><?= $c ?></td>
                <td style="text-align:center;">
                    <div class="al-progress" style="margin-bottom:.2rem;"><div class="al-progress-bar" style="width:<?= $taxa ?>%;"></div></div>
                    <span class="small"><?= $taxa ?>%</span>
                </td>
                <td>
                    <?php if (!empty($i['ultimo_cadastro'])): ?>
                        <?= date('d/m/Y H:i', strtotime($i['ultimo_cadastro'])) ?>
                    <?php else: ?>
                        <span class="text-mute small">— sem cadastros —</span>
                    <?php endif; ?>
                </td>
                <td style="text-align:center;">
                    <?php if ((int)$i['ativo'] === 1): ?>
                        <span class="al-status confirmado">Ativo</span>
                    <?php else: ?>
                        <span class="al-status nao_apto">Inativo</span>
                    <?php endif; ?>
                </td>
                <td style="text-align:right; white-space:nowrap;">
                    <a class="btn-al btn-al-outline btn-sm" href="<?= $verUrl ?>" title="Ver eleitores cadastrados">
                        <i class="fa-solid fa-eye"></i> Ver dados
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<style>
.ind-feed { display:grid; grid-template-columns:repeat(auto-fill, minmax(300px,1fr)); gap:1rem; }
.ind-post { border:1px solid var(--cor-borda); border-radius:var(--raio); padding:1rem; background:#fff; display:flex; flex-direction:column; box-shadow:0 2px 8px rgba(15,23,42,.04); }
.ind-post-head { display:flex; align-items:center; gap:.6rem; margin-bottom:.75rem; }
.ind-post-text { margin:0 0 .75rem; color:var(--cor-texto); white-space:pre-line; }
.ind-post-media { width:100%; border-radius:8px; margin-bottom:.75rem; background:#000; max-height:420px; object-fit:cover; }
video.ind-post-media { object-fit:contain; }
.ind-post-actions { margin-top:auto; display:flex; gap:.5rem; flex-wrap:wrap; }
</style>

<script>
function copiarTexto(btn, texto) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(texto);
    } else {
        var t = document.createElement('textarea');
        t.value = texto; document.body.appendChild(t); t.select();
        document.execCommand('copy'); document.body.removeChild(t);
    }
    var html = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-check"></i> Copiado!';
    setTimeout(function(){ btn.innerHTML = html; }, 1800);
}
</script>
