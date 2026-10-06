<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/** Cadastra no banco as versoes novas de config/changelog.php. Uso: php app/cli/versoes_sync.php */
require __DIR__ . '/../../config/config.php';
require __DIR__ . '/../models/Database.php';
require __DIR__ . '/../models/Versao.php';
echo (new Versao())->sincronizar() . " versao(oes) cadastrada(s)\n";
