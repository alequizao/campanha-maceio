<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Cadastro PUBLICO de ELEITOR via link de um fiscal (standalone).
 * Variaveis: $token, $fiscal, $zonas, $erro, $old
 */
$csrf = $_SESSION['_csrf'] ?? '';
$old  = $old ?? [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cadastro de Eleitor - <?= APP_NAME ?></title>
<?php include VIEW_PATH . '/layouts/pwa_meta.php'; ?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
  body.cad-bg { min-height:100vh; background:var(--cor-fundo); margin:0; display:flex; align-items:flex-start; justify-content:center; padding:2rem 1rem; }
  .cad-card { background:var(--cor-card); border:1px solid var(--cor-borda); border-radius:14px; box-shadow:0 20px 50px rgba(0,0,0,.10); width:100%; max-width:640px; padding:2rem; }
  .cad-logo { display:flex; align-items:center; gap:.7rem; margin-bottom:1.25rem; }
  .cad-logo .al-logo-m { width:46px; height:46px; background:var(--cor-primaria); color:#fff; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; font-weight:800; font-size:1.5rem; }
</style>
</head>
<body class="cad-bg">
<div class="cad-card">
    <div class="cad-logo">
        <span class="al-logo-m">M</span>
        <div style="line-height:1.15;">
            <strong style="font-size:1.05rem;">Campanha Maceió</strong><br>
            <span class="text-mute small">Cadastro de eleitor</span>
        </div>
    </div>

    <p style="margin:0 0 1.25rem;">
        Cadastro indicado por <strong><?= htmlspecialchars($fiscal['nome']) ?></strong>. Preencha seus dados:
    </p>

    <?php if (!empty($erro)): ?>
        <div class="al-flash error" style="margin-bottom:1rem;"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= BASE_URL ?>/cadastro/salvar">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="ref" value="<?= htmlspecialchars($token) ?>">

        <div class="al-form-group">
            <label>Nome completo <span class="req">*</span></label>
            <input type="text" name="nome" class="al-input" required value="<?= htmlspecialchars($old['nome'] ?? '') ?>">
        </div>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Telefone / WhatsApp <span class="req">*</span></label>
                <input type="text" name="telefone" class="al-input" required value="<?= htmlspecialchars($old['telefone'] ?? '') ?>" placeholder="(82) 9....">
            </div>
            <div class="al-form-group">
                <label>Telefone 2 (opcional)</label>
                <input type="text" name="telefone2" class="al-input" value="<?= htmlspecialchars($old['telefone2'] ?? '') ?>">
            </div>
        </div>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>CPF (opcional)</label>
                <input type="text" name="cpf" class="al-input" value="<?= htmlspecialchars($old['cpf'] ?? '') ?>">
            </div>
            <div class="al-form-group">
                <label>Título de eleitor <span class="req">*</span></label>
                <input type="text" name="numero_titulo" class="al-input" required maxlength="14" inputmode="numeric"
                       placeholder="somente números" value="<?= htmlspecialchars($old['numero_titulo'] ?? '') ?>">
            </div>
        </div>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Zona eleitoral <span class="req">*</span></label>
                <input type="text" name="zona_eleitoral" id="zona_eleitoral" class="al-input" required list="zonas-list" inputmode="numeric"
                       value="<?= htmlspecialchars($old['zona_eleitoral'] ?? '') ?>" placeholder="ex.: 1">
                <datalist id="zonas-list">
                    <?php foreach ($zonas as $z): ?>
                        <option value="<?= htmlspecialchars($z['numero'] ?? '') ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="al-form-group">
                <label>Seção <span class="req">*</span></label>
                <input type="text" name="secao" id="secao" class="al-input" required list="lst-secoes" inputmode="numeric"
                       value="<?= htmlspecialchars($old['secao'] ?? '') ?>" placeholder="ex.: 123">
                <datalist id="lst-secoes"></datalist>
            </div>
        </div>

        <!-- Feedback TSE: confirma zona/secao -->
        <div id="tse-feedback" class="al-tse-box" style="display:none;"></div>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Endereço</label>
                <input type="text" name="endereco" class="al-input" value="<?= htmlspecialchars($old['endereco'] ?? '') ?>">
            </div>
            <div class="al-form-group">
                <label>Bairro</label>
                <input type="text" name="bairro" class="al-input" value="<?= htmlspecialchars($old['bairro'] ?? '') ?>">
            </div>
        </div>

        <div class="al-form-group">
            <label>Intenção de voto</label>
            <div style="display:flex; gap:1.5rem; flex-wrap:wrap; margin-top:.25rem;">
                <label style="font-weight:500;"><input type="checkbox" name="estadual" value="1" <?= !empty($old['estadual']) ? 'checked' : '' ?>> Estadual</label>
                <label style="font-weight:500;"><input type="checkbox" name="federal" value="1" <?= !empty($old['federal']) ? 'checked' : '' ?>> Federal</label>
            </div>
        </div>

        <div class="al-form-group">
            <label>Observações</label>
            <textarea name="observacoes" class="al-textarea"><?= htmlspecialchars($old['observacoes'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn-al btn-al-primary" style="width:100%; margin-top:.5rem;">
            <i class="fa-solid fa-user-check"></i> Enviar cadastro
        </button>
    </form>
</div>
<?php
$tseInfoUrl   = BASE_URL . '/cadastro/info-secao?ref='      . urlencode($token);
$tseSecoesUrl = BASE_URL . '/cadastro/secoes-por-zona?ref=' . urlencode($token);
include VIEW_PATH . '/layouts/tse_feedback_js.php';
?>
</body>
</html>
