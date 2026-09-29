<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * config/database.php
 * --------------------------------------------------------------
 * Configuracao da conexao com MySQL via PDO.
 * Credenciais conforme especificado no projeto.
 * --------------------------------------------------------------
 */

return [
    'host'     => 'localhost',
    'database' => 'nome_do_banco',
    'username' => 'usuario_do_banco',
    'password' => 'senha_do_banco',
    'charset'  => 'utf8mb4',
    'options'  => [
        // PDO::ERRMODE_EXCEPTION -> erros viram exception (mais seguro)
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Retorna arrays associativos por padrao
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Desabilita prepared statements emulados -> previne SQL Injection real
        PDO::ATTR_EMULATE_PREPARES   => false,
        // Tipos retornados como string (consistencia)
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ],
];
