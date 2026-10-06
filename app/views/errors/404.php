<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>404 - Pagina nao encontrada</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= APP_VERSION ?>">
</head>
<body>
<div style="max-width:520px; margin:5rem auto; width:calc(100% - 32px); box-sizing:border-box; padding: 2rem; text-align:center;
            background:var(--cor-card); border:1px solid var(--cor-borda); box-shadow:0 2px 12px rgba(0,0,0,.06); border-radius:8px;">
    <h1 style="color:var(--cor-primaria-d); font-size:3.5rem; margin:0;">404</h1>
    <p style="font-size:1.15rem; color:var(--cor-texto); margin:.5rem 0 1.5rem;">
        Pagina nao encontrada
    </p>
    <a href="<?= BASE_URL ?>/dashboard" class="btn-al btn-al-primary">
        Voltar ao painel
    </a>
</div>
</body>
</html>
