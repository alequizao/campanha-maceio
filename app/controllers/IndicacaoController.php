<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/IndicacaoController.php
 * --------------------------------------------------------------
 * Painel de Indicacoes:
 *   - Mural de campanha (publicacoes de midias sociais)
 *   - Link de indicacao (supervisao / coordenador)
 *   - Acompanhamento dos indicados e seu desempenho
 * --------------------------------------------------------------
 */

class IndicacaoController extends Controller
{
    private Usuario $usuarioModel;
    private Publicacao $pubModel;

    public function __construct()
    {
        $this->usuarioModel = new Usuario();
        $this->pubModel     = new Publicacao();
    }

    /** Pagina principal de Indicacoes */
    public function index(): void
    {
        $user = $this->requerAutenticacao();

        // admin_eleitores nao participa do mural/indicacoes
        if ($user['tipo'] === 'admin_eleitores') {
            $this->redirect('/eleitores');
        }

        // Links de indicacao conforme o tipo de usuario
        //  supervisao  -> link p/ coordenador e link p/ fiscal
        //  coordenador -> link p/ fiscal
        //  fiscal      -> link p/ eleitor
        $token = $this->usuarioModel->garantirToken((int)$user['id']);
        $base  = $this->urlBase();
        $links = [];
        if ($token) {
            if (eh_supervisao($user)) {
                $links[] = [
                    'titulo' => 'Link para Coordenador',
                    'icone'  => 'fa-user-tie',
                    'url'    => $base . '/cadastro?ref=' . $token . '&papel=coordenador',
                    'desc'   => 'Para cadastrar um novo coordenador (vinculado a você).',
                ];
                $links[] = [
                    'titulo' => 'Link para Fiscal',
                    'icone'  => 'fa-user',
                    'url'    => $base . '/cadastro?ref=' . $token . '&papel=fiscal',
                    'desc'   => 'Para cadastrar um fiscal. Ele deverá informar o coordenador dele.',
                ];
            } elseif ($user['tipo'] === 'coordenador') {
                $links[] = [
                    'titulo' => 'Link para Fiscal',
                    'icone'  => 'fa-user',
                    'url'    => $base . '/cadastro?ref=' . $token,
                    'desc'   => 'Para cadastrar fiscais vinculados a você.',
                ];
            } elseif ($user['tipo'] === 'fiscal') {
                $links[] = [
                    'titulo' => 'Link para Eleitor',
                    'icone'  => 'fa-id-card',
                    'url'    => $base . '/cadastro?ref=' . $token,
                    'desc'   => 'Envie para os eleitores se cadastrarem vinculados a você.',
                ];
            }
        }

        // Indicados (com desempenho)
        $indicados = in_array($user['tipo'], ['supervisao','coordenador','master'], true)
            ? $this->usuarioModel->listarIndicados((int)$user['id'])
            : [];

        // Mural de campanha (todos veem)
        $publicacoes = $this->pubModel->listar(100);

        // Arvore de indicacoes (apenas supervisao): quem indicou quem
        $arvore = (eh_supervisao($user))
            ? $this->usuarioModel->arvoreIndicacoes((int)$user['id'])
            : [];

        $this->view('indicacoes/index', [
            'usuario'        => $user,
            'links'          => $links,
            'token'          => $token,
            'indicados'      => $indicados,
            'publicacoes'    => $publicacoes,
            'pode_publicar'  => (eh_supervisao($user)),
            'arvore'         => $arvore,
            'url_base'       => $base,
        ]);
    }

    /** Cria uma publicacao no mural (apenas supervisao). */
    public function publicar(): void
    {
        $user = $this->requerTipo(['supervisao']);
        $this->verificarCsrf();

        $dados = [
            'autor_id'   => (int)$user['id'],
            'texto'      => $_POST['texto']      ?? '',
            'link_url'   => $_POST['link_url']   ?? '',
            'link_label' => $_POST['link_label'] ?? '',
            'midia_path' => null,
            'midia_tipo' => 'nenhum',
        ];

        try {
            // Upload opcional de midia
            if (!empty($_FILES['midia']['name']) && $_FILES['midia']['error'] !== UPLOAD_ERR_NO_FILE) {
                [$path, $tipo] = $this->processarUpload($_FILES['midia']);
                $dados['midia_path'] = $path;
                $dados['midia_tipo'] = $tipo;
            }
            $this->pubModel->criar($dados);
            $this->flash('success', 'Publicacao adicionada ao mural.');
        } catch (Exception $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/indicacoes');
    }

    /** Remove uma publicacao (apenas supervisao). */
    public function removerPublicacao(): void
    {
        $this->requerTipo(['supervisao']);
        $this->verificarCsrf();
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->pubModel->remover($id);
            $this->flash('success', 'Publicacao removida.');
        }
        $this->redirect('/indicacoes');
    }

    // -----------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------

    /** Monta a URL base absoluta (esquema + host + BASE_URL). */
    private function urlBase(): string
    {
        $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                  || (($_SERVER['SERVER_PORT'] ?? '') == 443)
                  || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme = $https ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . BASE_URL;
    }

    /**
     * Valida e move o arquivo enviado para uploads/publicacoes.
     * @return array [caminho_relativo, tipo('imagem'|'video')]
     */
    private function processarUpload(array $file): array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Falha no upload (codigo ' . $file['error'] . '). Arquivo muito grande?');
        }

        $maxBytes = 80 * 1024 * 1024; // 80 MB
        if ($file['size'] > $maxBytes) {
            throw new Exception('Arquivo muito grande (limite 80 MB). Para videos maiores, use um link.');
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $imagens = ['jpg','jpeg','png','gif','webp'];
        $videos  = ['mp4','webm','mov','m4v','ogg'];

        if (in_array($ext, $imagens, true)) {
            $tipo = 'imagem';
        } elseif (in_array($ext, $videos, true)) {
            $tipo = 'video';
        } else {
            throw new Exception('Formato nao suportado. Use imagem (jpg, png, gif, webp) ou video (mp4, webm, mov).');
        }

        $dir = BASE_PATH . '/uploads/publicacoes';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $nome = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        $destino = $dir . '/' . $nome;

        if (!move_uploaded_file($file['tmp_name'], $destino)) {
            throw new Exception('Nao foi possivel salvar o arquivo enviado.');
        }
        @chmod($destino, 0664);

        return ['uploads/publicacoes/' . $nome, $tipo];
    }
}
