<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Cadastro publico de USUARIO via link (standalone, sem layout).
 * Variaveis: $token, $indicador, $papel, $precisa_coordenador, $coordenadores, $erro, $old
 */
$csrf = $_SESSION['_csrf'] ?? '';
$old  = $old ?? [];
$papelLabel = $papel === 'coordenador' ? 'Coordenador' : ($papel === 'fiscal' ? 'Fiscal' : '');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cadastro - <?= APP_NAME ?></title>
<?php include VIEW_PATH . '/layouts/pwa_meta.php'; ?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
  body.cad-bg { min-height:100vh; background:var(--cor-fundo); margin:0; display:flex; align-items:flex-start; justify-content:center; padding:2rem 1rem; }
  .cad-card { background:var(--cor-card); border:1px solid var(--cor-borda); border-radius:14px; box-shadow:0 20px 50px rgba(0,0,0,.10); width:100%; max-width:620px; padding:2rem; }
  .cad-logo { display:flex; align-items:center; gap:.7rem; margin-bottom:1.25rem; }
  .cad-logo .al-logo-m { width:46px; height:46px; background:var(--cor-primaria); color:#fff; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; font-weight:800; font-size:1.5rem; }
  .cad-badge { display:inline-block; background:#eef4ff; color:var(--cor-primaria-d); font-weight:700; padding:.3rem .8rem; border-radius:30px; font-size:.8rem; }
</style>
</head>
<body class="cad-bg">
<div class="cad-card">
    <div class="cad-logo">
        <span class="al-logo-m">M</span>
        <div style="line-height:1.15;">
            <strong style="font-size:1.05rem;">Campanha Maceió</strong><br>
            <span class="text-mute small">Cadastro da equipe</span>
        </div>
    </div>

<?php if (!$indicador || !$papelLabel): ?>
    <div class="al-flash error" style="margin-bottom:1rem;">
        <i class="fa-solid fa-triangle-exclamation"></i>
        Link de indicação inválido ou expirado. Solicite um novo link a quem te convidou.
    </div>
    <a href="<?= BASE_URL ?>/login" class="btn-al btn-al-outline">Ir para o login</a>
<?php else: ?>
    <p style="margin:0 0 .35rem;">
        Você foi indicado por <strong><?= htmlspecialchars($indicador['nome']) ?></strong>.
    </p>
    <p style="margin:0 0 1.25rem;">
        Seu cadastro será como <span class="cad-badge"><?= htmlspecialchars($papelLabel) ?></span>
    </p>

    <?php if (!empty($erro)): ?>
        <div class="al-flash error" style="margin-bottom:1rem;"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= BASE_URL ?>/cadastro/salvar">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="ref" value="<?= htmlspecialchars($token) ?>">
        <input type="hidden" name="papel" value="<?= htmlspecialchars($papel) ?>">

        <div class="al-form-group">
            <label>Nome completo <span class="req">*</span></label>
            <input type="text" name="nome" class="al-input" required value="<?= htmlspecialchars($old['nome'] ?? '') ?>" placeholder="Seu nome">
        </div>

        <?php if (!empty($precisa_coordenador)): ?>
        <div class="al-form-group">
            <label>Seu coordenador <span class="req">*</span></label>
            <select name="coordenador_id" class="al-select" required>
                <option value="">Selecione o coordenador...</option>
                <?php foreach ($coordenadores as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= ((int)($old['coordenador_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="text-mute small">Informe a qual coordenador você pertence.</span>
        </div>
        <?php endif; ?>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Usuário ou e-mail <span class="req">*</span></label>
                <input type="text" name="login" class="al-input" required autocapitalize="none" autocomplete="username"
                       value="<?= htmlspecialchars($old['login'] ?? '') ?>" placeholder="ex.: alex  ou  alex@email.com">
                <span class="text-mute small">Pode ser um nome de usuário simples ou um e-mail. É o que você usará para entrar.</span>
            </div>
            <div class="al-form-group">
                <label>Senha <span class="req">*</span></label>
                <input type="password" name="senha" class="al-input" required minlength="4" placeholder="Crie uma senha">
            </div>
        </div>

        <div class="al-form-group">
            <label>Telefone (WhatsApp) *</label>
            <input type="text" name="telefone" class="al-input" required
                   value="<?= htmlspecialchars($old['telefone'] ?? '') ?>" placeholder="(82) 9....">
        </div>

        <h3 style="font-size:.95rem; margin:1rem 0 .5rem; color:var(--cor-texto-sec); text-transform:uppercase; letter-spacing:.5px;">Dados eleitorais</h3>
        <div class="al-form-row">
            <div class="al-form-group">
                <label>Número do título <span class="req">*</span></label>
                <input type="text" name="numero_titulo" class="al-input" required maxlength="14" inputmode="numeric"
                       value="<?= htmlspecialchars($old['numero_titulo'] ?? '') ?>" placeholder="somente números">
            </div>
            <div class="al-form-group" style="max-width:120px;">
                <label>Zona <span class="req">*</span></label>
                <input type="text" name="zona_eleitoral" id="zona_eleitoral" class="al-input" required list="zonas-list" inputmode="numeric" maxlength="10"
                       value="<?= htmlspecialchars($old['zona_eleitoral'] ?? '') ?>" placeholder="ex.: 1">
                <datalist id="zonas-list">
                    <?php foreach (($zonas ?? []) as $z): ?>
                        <option value="<?= (int)$z['numero'] ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="al-form-group" style="max-width:120px;">
                <label>Seção <span class="req">*</span></label>
                <input type="text" name="secao" id="secao" class="al-input" required list="lst-secoes" inputmode="numeric" maxlength="10"
                       value="<?= htmlspecialchars($old['secao'] ?? '') ?>" placeholder="ex.: 123">
                <datalist id="lst-secoes"></datalist>
            </div>
        </div>

        <!-- Feedback TSE: confirma zona/secao -->
        <div id="tse-feedback" class="al-tse-box" style="display:none;"></div>
        <div class="al-form-group">
            <label>CPF (opcional)</label>
            <input type="text" name="cpf" class="al-input" maxlength="14"
                   value="<?= htmlspecialchars($old['cpf'] ?? '') ?>" placeholder="000.000.000-00">
        </div>

        <h3 style="font-size:.95rem; margin:1rem 0 .5rem; color:var(--cor-texto-sec); text-transform:uppercase; letter-spacing:.5px;">Endereço</h3>
        <div class="al-form-row">
            <div class="al-form-group">
                <label>CEP <span class="req">*</span></label>
                <input type="text" name="cep" class="al-input" required value="<?= htmlspecialchars($old['cep'] ?? '') ?>" placeholder="57000-000">
            </div>
            <div class="al-form-group">
                <label>Logradouro <span class="req">*</span></label>
                <input type="text" name="logradouro" class="al-input" required value="<?= htmlspecialchars($old['logradouro'] ?? '') ?>" placeholder="Rua / Av.">
            </div>
        </div>
        <div class="al-form-row">
            <div class="al-form-group">
                <label>Número <span class="req">*</span></label>
                <input type="text" name="numero" class="al-input" required value="<?= htmlspecialchars($old['numero'] ?? '') ?>">
            </div>
            <div class="al-form-group">
                <label>Complemento</label>
                <input type="text" name="complemento" class="al-input" value="<?= htmlspecialchars($old['complemento'] ?? '') ?>">
            </div>
        </div>
        <div class="al-form-row">
            <div class="al-form-group">
                <label>Bairro <span class="req">*</span></label>
                <input type="text" name="bairro" class="al-input" required value="<?= htmlspecialchars($old['bairro'] ?? '') ?>">
            </div>
            <div class="al-form-group">
                <label>Cidade</label>
                <input type="text" name="cidade" class="al-input" value="<?= htmlspecialchars($old['cidade'] ?? 'Maceio') ?>">
            </div>
            <div class="al-form-group" style="max-width:90px;">
                <label>UF</label>
                <input type="text" name="estado" class="al-input" maxlength="2" value="<?= htmlspecialchars($old['estado'] ?? 'AL') ?>">
            </div>
        </div>

        <button type="submit" class="btn-al btn-al-primary" style="width:100%; margin-top:.5rem;">
            <i class="fa-solid fa-user-check"></i> Concluir cadastro
        </button>
        <p class="text-center small" style="margin-top:1rem;">
            Já tem conta? <a href="<?= BASE_URL ?>/login">Entrar</a>
        </p>
    </form>
<?php
$tseInfoUrl   = BASE_URL . '/cadastro/info-secao?ref='      . urlencode($token);
$tseSecoesUrl = BASE_URL . '/cadastro/secoes-por-zona?ref=' . urlencode($token);
include VIEW_PATH . '/layouts/tse_feedback_js.php';
?>
<?php endif; ?>
</div>
</body>
</html>
