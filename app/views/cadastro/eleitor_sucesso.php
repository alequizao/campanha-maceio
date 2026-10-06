<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/** Eleitor cadastrado (standalone). Variaveis: $nome, $fiscal */
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cadastro concluído - <?= APP_NAME ?></title>
<?php include VIEW_PATH . '/layouts/pwa_meta.php'; ?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
  body.cad-bg { min-height:100vh; background:var(--cor-fundo); margin:0; display:flex; align-items:center; justify-content:center; padding:2rem 1rem; }
  .cad-card { background:var(--cor-card); border:1px solid var(--cor-borda); border-radius:14px; box-shadow:0 20px 50px rgba(0,0,0,.10); width:100%; max-width:460px; padding:2.5rem 2rem; text-align:center; }
  .cad-ok { width:72px; height:72px; border-radius:50%; background:#e6f7ee; color:#137a40; display:inline-flex; align-items:center; justify-content:center; font-size:2rem; margin-bottom:1rem; }
</style>
</head>
<body class="cad-bg">
<div class="cad-card">
    <div class="cad-ok"><i class="fa-solid fa-check"></i></div>
    <h1 style="font-size:1.4rem; margin:0 0 .5rem;">Cadastro enviado!</h1>
    <p class="text-mute" style="margin:0;">
        Obrigado, <strong><?= htmlspecialchars($nome) ?></strong>! Seu cadastro foi registrado com sucesso
        junto ao fiscal <strong><?= htmlspecialchars($fiscal['nome']) ?></strong>.
    </p>
</div>
</body>
</html>
