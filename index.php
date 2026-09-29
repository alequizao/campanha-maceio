<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * index.php (raiz do projeto)
 * --------------------------------------------------------------
 * Wrapper que delega para o front controller real em public/.
 * Permite acessar o sistema pela raiz do projeto, sem precisar
 * digitar /public/ na URL ou configurar o DocumentRoot do servidor
 * apontando para public/.
 *
 * Em ambientes onde o servidor (Apache/Nginx) pode apontar
 * DocumentRoot diretamente para public/, este arquivo nao e usado.
 * --------------------------------------------------------------
 */
require __DIR__ . '/public/index.php';
