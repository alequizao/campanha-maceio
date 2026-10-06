<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Login - <?= APP_NAME ?></title>
<?php include VIEW_PATH . '/layouts/pwa_meta.php'; ?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= APP_VERSION ?>">
<script>const BASE_URL = '<?= BASE_URL ?>';</script>
<?php include VIEW_PATH . '/layouts/pwa_install.php'; ?>
</head>
<body class="al-login-bg">

<div class="al-login-card">
    <div style="text-align:center; margin-bottom:1.5rem;">
        <div style="position:relative; display:inline-block;
                    width:84px; height:84px; border-radius:18px;
                    background: linear-gradient(180deg, #0033A0 0%, #0033A0 33%, #FFFFFF 33%, #FFFFFF 66%, #C8102E 66%, #C8102E 100%);
                    box-shadow: 0 8px 22px rgba(0,51,160,.35);">
            <div style="position:absolute; top:6px; left:6px; right:6px; bottom:6px;
                        background:#FFFFFF; border-radius:12px;
                        display:flex; align-items:center; justify-content:center;
                        font-family:inherit;
                        font-weight:900; font-size:42px; color:#0033A0;
                        letter-spacing:-2px; line-height:1;">M</div>
        </div>
    </div>

    <h1><?= htmlspecialchars(APP_NAME) ?></h1>
    <p class="subtitle">Maceio - AL</p>

    <?php if (!empty($erro)): ?>
        <div class="al-flash error"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= BASE_URL ?>/login">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($_SESSION['_csrf']) ?>">

        <div class="al-form-group">
            <label>Usuário ou e-mail <span class="req">*</span></label>
            <input type="text" name="email" class="al-input" required autofocus
                   autocapitalize="none" autocomplete="username"
                   placeholder="usuário ou seu@email.com"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>

        <div class="al-form-group">
            <label>Senha <span class="req">*</span></label>
            <input type="password" name="senha" class="al-input" required
                   placeholder="Sua senha">
        </div>

        <button type="submit" class="btn-al btn-al-primary" style="width:100%; margin-top:.5rem;">
            Entrar
        </button>
    </form>

    <button type="button" data-pwa-install
            class="btn-al btn-al-outline"
            hidden
            style="width:100%; margin-top:.75rem; display:none; align-items:center; justify-content:center; gap:.5rem;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"></path><path d="m7 10 5 5 5-5"></path><path d="M5 21h14"></path></svg>
        Instalar Aplicativo
    </button>
<!--
    <div style="margin-top:1.5rem; padding-top:1rem; border-top:1px solid #E1E5EA; font-size:.8rem; color:#6B7280;">
        <strong>Acessos de teste:</strong><br>
        admin@politica.com / admin123 (Supervisao)<br>
        gil@politica.com / 123456 (Coordenador)<br>
        maria@politica.com / 123456 (Fiscal)
    </div>
-->    
</div>

</body>
</html>
