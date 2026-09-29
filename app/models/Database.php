<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/models/Database.php
 * --------------------------------------------------------------
 * Conexao PDO em padrao Singleton.
 * Toda query deve passar por prepared statements (PDO).
 * --------------------------------------------------------------
 */

class Database
{
    private static ?PDO $instance = null;

    /** Construtor privado: classe utilitaria */
    private function __construct() {}

    /**
     * Retorna a unica instancia da conexao PDO.
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $config = require CONFIG_PATH . '/database.php';

            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                $config['host'],
                $config['database'],
                $config['charset']
            );

            try {
                self::$instance = new PDO(
                    $dsn,
                    $config['username'],
                    $config['password'],
                    $config['options']
                );
            } catch (PDOException $e) {
                // Em producao, logar o erro e mostrar mensagem generica
                if (DEBUG) {
                    die('Erro de conexao: ' . $e->getMessage());
                }
                error_log('DB_ERROR: ' . $e->getMessage());
                die('Falha na conexao com o banco de dados.');
            }
        }
        return self::$instance;
    }
}
