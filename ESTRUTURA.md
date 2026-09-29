# ESTRUTURA DO PROJETO — Pesquisa (campanhamaceio.com)

> Referência rápida para manutenção. Atualizado em 2026-06-24.

## Stack
- **PHP 7.4 + MySQL (PDO)**, arquitetura **MVC** própria (sem framework).
- Front controller: `public/index.php` (a raiz `index.php` só delega para ele).
- Roteamento manual em `routes/web.php` (formato `'METODO /caminho' => 'Controller@acao'`).
- PWA (manifest + service worker em `public/`).

## Diretórios
```
/www/wwwroot/campanhamaceio.com/
├── index.php                  -> wrapper que chama public/index.php
├── public/
│   ├── index.php              front controller (entrada real)
│   ├── manifest.json          PWA (name/short_name = "Pesquisa")
│   ├── sw.js                  service worker (const VERSAO controla cache)
│   ├── offline.html
│   └── assets/{css,js}, icons/, pwa/
├── config/
│   ├── config.php             CONSTANTES GLOBAIS (ver abaixo)
│   └── database.php           credenciais MySQL (host/db/user/pass)
├── routes/web.php             todas as rotas
├── app/
│   ├── controllers/           Auth, Cadastro, Dashboard, Eleitor,
│   │                          Indicacao, MapaRa, Relatorio, Usuario (+Controller base)
│   ├── models/                Database (PDO singleton), Usuario, Eleitor,
│   │                          Geografia, Publicacao, Tse
│   └── views/                 auth, cadastro, dashboard, eleitores, errors,
│                              indicacoes, layouts, mapa-ra, relatorios, usuarios
├── database/                  schema.sql, banco_zerado.sql, upgrades vN, seeds, backups
├── tse/                       app Laravel separado (importação TSE) — NÃO é o sistema principal
├── uploads/                   mídias enviadas (indicações/publicações)
└── credenciais.txt            senhas em texto puro (manter fora de backup público)
```

## Banco de dados (MySQL)
- Conexão: `config/database.php` → host `localhost`, db `politica`, user `politica`, senha `politica`.
- Tabelas:
  - **eleitores** — cadastros (dado operacional).
  - **usuarios** — `tipo` ENUM: `supervisao`, `coordenador`, `fiscal`, `admin_eleitores`. Hierarquia via `delegado_id`.
  - **publicacoes** — mural de mídias do supervisor.
  - **tags**, **tags_eleitor** — etiquetas.
  - **usuario_regioes** — vínculo usuário↔região.
  - **regioes**, **bairros**, **zonas** — geografia (REFERÊNCIA, não apagar).
  - **tse_secoes** — ~7.218 seções do TSE (REFERÊNCIA, não apagar).

### Como ZERAR o banco (estado limpo de produção)
Mantém geografia + TSE + só o admin (id 1). Sempre fazer backup antes:
```bash
mysqldump -upolitica -p politica > database/backup-pre-zerar-AAAAMMDD.sql
mysql -upolitica -p politica <<'SQL'
SET FOREIGN_KEY_CHECKS=0;
TRUNCATE TABLE tags_eleitor;
TRUNCATE TABLE eleitores;
TRUNCATE TABLE publicacoes;
TRUNCATE TABLE usuario_regioes;
DELETE FROM usuarios WHERE id <> 1;
ALTER TABLE eleitores AUTO_INCREMENT = 1;
ALTER TABLE usuarios  AUTO_INCREMENT = 2;
SET FOREIGN_KEY_CHECKS=1;
SQL
```
> `database/banco_zerado.sql` é o estado canônico "zerado" do projeto (admin + referência, eleitores vazio).

## Constantes / regras importantes (`config/config.php`)
- `APP_NAME` = **'Pesquisa'**
- `PERMITIR_TELEFONE_DUPLICADO` = **true** — mais de um eleitor pode usar o mesmo
  telefone (famílias que moram na mesma casa dividem um número só). Com `true` o
  formulário apenas **avisa** em amarelo e deixa salvar; com `false` volta a
  bloquear. Aplicado em `app/models/Eleitor.php` (criação e edição), no endpoint
  `/eleitores/checar-telefone` (`EleitorController`) e em `public/assets/js/app.js`.
  O índice UNIQUE de `eleitores.telefone` foi trocado por índice comum —
  ver `database/upgrade_v15_telefone_duplicado.sql`.
- `LIMITE_ELEITORES_LIDERANCA` = **25** — máximo de eleitores que cada **fiscal** pode cadastrar.
  Aplicado no backend em `app/models/Eleitor.php` (criação ~linha 267 e edição/troca de fiscal ~linha 343).
- `DEBUG` = true (trocar para false em produção).

## Assinatura do desenvolvedor
- Fica **apenas no código**, em comentário no topo de cada arquivo:
  `Desenvolvido por @alequizao - WhatsApp 5582988717072`
  (`/* ... */` em PHP/JS/CSS, `-- ...` em SQL, `<!-- ... -->` nas views que
  começam com HTML). **Nunca exibir na interface** — o sistema é entregue a
  clientes.
- Ao criar arquivo novo, já nascer com a assinatura.

## Padrão AJAX progressivo (regra fixa)
Toda ação de tela acontece **sem recarregar**: filtros, busca, paginação, salvar,
inativar, excluir e status. Nunca vira SPA — o `<form>` HTML continua válido e,
com o JS desligado, o sistema funciona do jeito tradicional.
- Front: `public/assets/js/ajax.js` (toasts, intercepta `data-ajax`, troca listas,
  debounce de 350ms na busca, `AbortController` para cancelar a busca anterior).
  Estilos dos toasts/spinner no fim de `public/assets/css/style.css`.
- Marcação no HTML: `data-ajax` (form), `data-ajax-lista="#id"` (troca só o bloco),
  `data-ajax-busca` (filtra digitando), `data-ajax-auto` (select aplica na hora),
  `data-remove-linha` (some com a `<tr>` no sucesso).
- Back: `Controller::ehAjax()`, `jsonOk()`, `jsonErro()`, `viewParcial()`. A MESMA
  rota atende os dois modos — com o sinal devolve JSON/pedaço, sem ele a página toda.
- Nas views de listagem, `$ajax_parcial` faz renderizar só o bloco de resultados;
  a paginação recebe `$pgAjaxAlvo` antes do include de `layouts/_paginacao.php`.
- **Atenção:** `form.submit()` não dispara o evento `submit` — use `requestSubmit()`,
  senão a ação escapa do interceptador AJAX.
- Já aplicado: eleitores (lista/filtro/busca/paginação/excluir/form), usuários
  (idem + inativar) e o filtro de Contatos dos Fiscais. Falta: indicações, versões
  e os demais relatórios.

## Perfil `master` (suporte/desenvolvedor) — poder total
- `requerTipo()` já libera o master em qualquer rota, mas isso **não bastava**: as
  telas escondiam botões comparando `$usuario['tipo'] === 'supervisao'` na mão.
- Regra: **nunca comparar com `'supervisao'` direto**. Usar o helper global
  `eh_supervisao($usuario)` (`config/config.php`), que devolve true para
  `supervisao` **e** `master`. Em `in_array($user['tipo'], [...])`, incluir `'master'`.
- Com isso o master cadastra/edita/remove usuários e eleitores, vê senhas, RAs,
  relatórios, indicações e árvore — igual à supervisão — além das abas API e Versões.

## Acentuação de cidades vindas do TSE
- O TSE devolve o município em CAIXA ALTA. A capitalização fica em
  `app/views/layouts/tse_feedback_js.php` → `capitalizar()`.
- **Nunca usar `\w` / `\b` em regex JS para isso**: eles ignoram letras
  acentuadas e geravam "MaceiÓ", "TeotÔNio Vilela", "PÃO De AÇÚCar".
  A função atual usa `toLowerCase()` + `charAt(0).toUpperCase()` e mantém
  preposições (de/da/do/dos/e) em minúsculo.
- Dados já gravados foram corrigidos por `database/upgrade_v16_cidades_acentuacao.sql`.

## Relatório "Contatos dos Fiscais" (`/relatorios/contatos-fiscais`)
- Admin escolhe o coordenador (`?delegado_id=`) e recebe a lista dos fiscais dele
  com telefone/e-mail, para a equipe entrar em contato. Sem filtro, lista todos
  agrupados por coordenador. `?inativos=1` inclui desativados; `?csv=1` exporta.
- Coordenador logado só vê a própria equipe. Model: `Usuario::contatosFiscais()`.
- `?formato=pdf` abre a folha de impressão (`views/relatorios/contatos-fiscais-pdf.php`,
  sem layout, A4 retrato) — o PDF sai pelo navegador porque `shell_exec` está
  desabilitado no PHP do vhost (não dá pra usar o wkhtmltopdf do servidor).
- `?formato=excel` baixa `.xls` (planilha HTML nativa do Excel, sem biblioteca);
  `?formato=csv` baixa CSV com BOM.
- **Telefones repetidos**: sinalizados com etiqueta vermelha na linha + bloco próprio
  no topo + coluna "Telefone repetido com" no Excel/CSV. A conferência roda sobre
  **toda a base de fiscais**, não só sobre o filtro (dois coordenadores diferentes
  com o mesmo número é justamente o caso a mostrar). Chave de comparação = DDD +
  8 últimos dígitos, para casar o mesmo número digitado com e sem o nono dígito.

## Relatório "Folha de Pesquisa" (`/relatorios/pesquisa`)
- Default de eleitores por folha = **25** (`RelatorioController::pesquisa`, var `$porPagina`).
- Seleção de "Por folha" e texto descritivo em `app/views/relatorios/index.php`.

## Login / credenciais
- Login por **usuário OU e-mail + senha**.
- Admin (supervisão, acesso total): e-mail `admin@politica.com` / senha `admin123` — **trocar em produção**.
- Detalhes completos e senhas em `credenciais.txt`.

## Regras de cadastro (usuarios)
- **Número do título, zona e seção**: obrigatórios em TODAS as hierarquias
  (coordenador, fiscal, admin_eleitores), EXCETO **supervisão** (admin master).
  Colunas em `usuarios` (NULL no banco; obrigatoriedade na aplicação):
  `cpf`, `numero_titulo`, `zona_eleitoral`, `secao` (upgrade_v14).
  Validação em `app/models/Usuario.php::validarDadosEleitorais()` — aplicada em
  `criar()`, `atualizar()` e `criarIndicado()` (link de indicação).
- **Telefone**: OBRIGATÓRIO para coordenador e fiscal (DDD + número, 10 ou 11
  dígitos). Validado em `Usuario::validarTelefoneObrigatorio()` — aplicado em
  `criar()`, `atualizar()` e `criarIndicado()` (link de indicação) — e no
  formulário (`usuarios/form.php`, via `atualizarBlocos()`; `cadastro/index.php`).
  Motivo: fiscal sem telefone some da agenda de contatos e a coordenação não
  consegue falar com quem está em campo.
- **Endereço completo**: obrigatório para coordenador e fiscal (liderança),
  inclusive no cadastro público via link (`validarEnderecoObrigatorio`).
- **CPF**: OPCIONAL em todos os cadastros (usuários e eleitores).
- **Eleitores**: número do título também é OBRIGATÓRIO (além de zona/seção),
  no painel e no cadastro público via link de fiscal
  (`app/models/Eleitor.php::criar()/atualizar()`).
- **Feedback TSE (#tse-feedback)**: todo formulário com zona/seção mostra a
  confirmação da base TSE (município, local de votação, nº de eleitores).
  Script compartilhado: `app/views/layouts/tse_feedback_js.php` (espera
  `#zona_eleitoral`, `#secao` e `#tse-feedback`). Presente em:
  `/eleitores/form`, `/usuarios/form`, `/cadastro?ref=` (usuário e eleitor).
  Páginas públicas usam `GET /cadastro/info-secao` e `/cadastro/secoes-por-zona`
  (exigem `?ref=` com token de indicação válido); painel usa `/eleitores/*`.

## Hierarquia de acesso
- **supervisão** → vê tudo.
- **coordenador** → vê apenas suas lideranças/fiscais e seus eleitores.
- **fiscal** → vê apenas os próprios eleitores (limite 25).
- **admin_eleitores** → perfil auxiliar focado em `/eleitores`.

## Rotas principais (`routes/web.php`)
- Auth: `GET /login`, `POST /login`, `GET /logout`
- Cadastro público (link de indicação, sem login): `GET /cadastro`, `POST /cadastro/salvar`
- `GET /dashboard`, `GET /mapa-ra`, `GET /indicacoes`
- Usuários: `GET /usuarios`, `/usuarios/form`, `POST /usuarios/salvar`, `/usuarios/inativar`
- Eleitores: `/eleitores`, `/eleitores/form`, `POST /eleitores/salvar`, `/status`, `/remover`; AJAX `/info-secao`, `/secoes-por-zona`, `/checar-telefone`
- Relatórios: `/relatorios`, `/desempenho`, `/csv`, `/imprimir`, `/pesquisa`, `/mapa`,
  `/relatorios/ficha-completa` (+ `POST /eleitores/tse` para a conferência no TSE)

## Ficha completa dos cadastros + conferência no TSE (`/relatorios/ficha-completa`)
Tela onde a equipe **confere título por título no site do TSE**. Traz todos os 33
campos de cada cadastro, filtros (inclusive **falta conferir / já conferidos /
com problema**) e exportação Excel/CSV.

- Controller: `RelatorioController@fichaCompleta` (+ `filtrosFichaCompleta()`,
  `colunasFichaCompleta()`, `linhaFichaCompleta()`, `exportarFichaCompleta()`).
- Views: `relatorios/ficha-completa.php` (tela) e
  `relatorios/ficha-completa-linhas.php` (as `<tr>`; usada também no AJAX).
- Marcação: `POST /eleitores/tse` → `EleitorController@conferenciaTse` →
  `Eleitor::marcarConferenciaTse()`. Situação vazia desfaz (volta a pendente).
- Situações e cores: `situacoes_tse()` em `config/config.php`.
- Migração: `database/upgrade_v18_conferencia_tse.sql`
  (`tse_situacao`, `tse_conferido_em`, `tse_conferido_por`, `tse_observacao`).

### Pré-conferência automática (sem consultar o site do TSE)
Roda a cada abertura da tela, de graça, e monta a fila de prioridade:
- `checar_titulo_eleitoral()` (`config/config.php`) valida os **dígitos verificadores**
  do número do título (8 seq + 2 UF + 2 DV; **Alagoas = UF `17`**). Número digitado
  errado é matematicamente impossível de existir.
- Zona/seção conferida contra `tse_secoes` (base oficial já importada): seção
  inexistente e município ≠ MACEIÓ.
- Filtros `?alerta=titulo|secao|fora_maceio`. O `titulo` não dá para calcular em SQL,
  então `Eleitor::idsComTituloInvalido()` varre `id + numero_titulo` e o filtro vira
  `e.id IN (...)` (via `$filtros['ids']`).

**Consultar o site do TSE em massa NÃO é feito pelo servidor** — nada de robô contra o
autoatendimento. O que existe é o botão *Consultar no TSE* (copia + abre o deep link
`#/?id=1786536593656` com `&camp_titulo=`) e o bookmarklet "Preencher no TSE", que
roda na página do TSE e preenche `TSE_CAMPO_TITULO`.

### Biometria (v19)
Coluna **própria** (`tse_biometria`, `tse_biometria_em` — `database/upgrade_v19_biometria.sql`),
NUNCA um valor de `tse_situacao`: título regular + biometria pendente é o caso mais
comum, e no mesmo campo uma marcação apagaria a outra. Botão liga/desliga na linha
(`POST /eleitores/biometria` → `EleitorController@biometria` → `Eleitor::marcarBiometria()`),
chip **Falta biometria** (`?bio=falta`), rótulos em `situacoes_biometria()` e coluna
"Biometria" na exportação.

> As linhas da ficha usam `$COL['<Rótulo>']` (array_flip de `colunasFichaCompleta()`),
> não índices numéricos — foi assim que a coluna Biometria entrou no meio sem quebrar
> o resto. Não voltar a escrever `$l[29]`.

### Automação da consulta no TSE
O sistema **não** consulta o TSE. Ele expõe a fila e recebe resultados; quem consulta é
um ajudante externo:
- `GET /api/v1/tse/fila?limite=25` → `Eleitor::filaConferenciaTse()` (só id, nome, título,
  zona, seção; título com DV inválido não entra — vai para correção, não para consulta).
- `POST /api/v1/tse/resultado` → grava em lote (≤200), item a item, autoria = `criado_por`
  do token. Resposta 207 quando parte falha.
- Cliente de referência: `public/assets/js/tse-conferencia.user.js` (Tampermonkey, roda na
  página do TSE, na máquina do operador, com pausa configurável entre consultas).
  **Ele para diante de captcha em vez de tentar passar** — automatizar digitação sim,
  furar proteção não. A leitura da tela é por texto (`interpretar()`), não por seletor,
  e guarda o último texto não reconhecido para calibragem.

### Trabalho simultâneo (várias pessoas conferindo)
- Filtrar, clicar num atalho e "carregar mais" são **AJAX** na própria rota
  (`?ajax=1`), que devolve `{html, ultimo_id, tem_mais, total, tse, alertas}`.
  A URL acompanha via `history.replaceState`; sem JS os links/form recarregam normal.
- `GET /relatorios/ficha-completa/estado` → `RelatorioController@fichaCompletaEstado`:
  recebe os ids na tela e devolve só `{s, rotulo, em, por}` de cada + placar.
  A tela chama a cada **15s** (pausada com a aba em segundo plano) e após cada
  marcação. Linha alterada por outra pessoa pisca em **azul**; a própria pisca verde.
- **Não** devolver `alertas` nesse endpoint: eles exigem varrer os títulos e não
  mudam durante a conferência (custo × nº de pessoas × 4/min à toa).

**PESO — não regredir:** nada aqui carrega a base inteira. A tela lê um bloco por
vez com `Eleitor::listarLote()` (keyset: `id < :antes`, sem OFFSET) e a exportação
usa `Eleitor::percorrer()` (generator, 500 em 500) escrevendo direto na saída com
`flush()`. Trocar isso por `Eleitor::listar()` estoura a memória do PHP e trava o
navegador de quem abre.

## Onde mexer no NOME do sistema ("Pesquisa")
`config/config.php` (APP_NAME), `public/manifest.json`, `app/views/layouts/pwa_meta.php`,
`public/offline.html`, `public/sw.js`, `public/assets/js/app.js`, `public/assets/css/style.css`.
Após mudar PWA, bumpar `const VERSAO` em `public/sw.js` para forçar atualização do cache.

## Versão 2.5 — exclusão com histórico, bloqueio e rodadas (08/08/2026)

### Regra central: nada é apagado
`Eleitor::remover()` (DELETE físico) foi **desativado** e lança exceção — foi ele
que causou a perda de 39 eleitores, reconstruídos dos backups em
`database/upgrade_v17b_recuperar_excluidos.sql`. Quem exclui é `Eleitor::excluir()`,
que exige motivo e grava autor, data e rodada.

### Tabelas novas
`pesquisas` · `bloqueios` · `eleitores_historico` · `contatos`
Migração: `database/upgrade_v17_pesquisas_exclusoes.sql`

### Onde ficam as regras
`config/config.php` → `motivos_saida()` (o campo `definitivo` decide se bloqueia),
`resultados_contato()`, `pode_reativar()`.
Aplicadas em `app/models/Eleitor.php`: limite de 25 conta só `ativo=1`;
`garantirTituloUnico()` inclui os excluídos de propósito (impede recadastro);
`garantirNaoBloqueado()` barra pela identidade (título/CPF).

### Telas novas
`/excluidos` · `/bloqueios` · `/pesquisas` · `/manual` (filtrado por perfil) ·
`/relatorios/exclusoes` · `/relatorios/pesquisas` · `/relatorios/ligacoes`

### /relatorios/pesquisa mudou de significado
Agora é o **painel de trabalho** (visual iOS, escopado em `.al-painel-ios`), onde
as marcações **gravam no banco**. A folha em papel virou `?modo=impressao` —
qualquer link antigo para essa rota precisa do parâmetro.

### Espelho na VPS
`sync-vps.sh` + cron. Todo POST cria `database/.sync-pendente` (em
`public/index.php`); o cron de 1 minuto vê a marca e sincroniza.
**MySQL da VPS usa usuário/senha próprios, não `politica`.**

### Segurança
`.htaccess` passou a bloquear `.txt .ini .bak .sh .tar .gz .zip`, arquivos ocultos
e as pastas `backups/ database/ config/ routes/ app/`. `credenciais.txt` saiu da
raiz web. Cookie de sessão com `Secure` em HTTPS.

## Projeção de corte (`/projecao-corte`) — 26/09/2026
Planejamento **só leitura** (não grava nada): quantos eleitores cada coordenador corta
para cada fiscal ficar com no máximo N (padrão 15). Controller
`ProjecaoCorteController`, view `projecao-corte/index.php`, link no menu lateral
(supervisão/master/coordenador; coordenador vê só a própria equipe).
- Alternativas (`?criterio=`): `proporcional` (padrão — corte total = eleitores − 15×fiscais,
  cada coordenador corta o mesmo % da própria base, maiores restos; dentro da equipe
  sai primeiro de quem tem mais), `teto` (só o excedente de cada fiscal) e `fixo`
  (tira `?tirar=` eleitores de cada fiscal; campo pode ficar em branco = alternativa
  desligada, fora do comparativo). Quadro "Comparar alternativas".
- Coordenadora **odilene (id 20) fica sempre fora** (`EXCLUIDOS_FIXOS`), pedido do cliente;
  os demais podem ser desmarcados na tela (`?fora[]=`). `?formato=csv` exporta por fiscal.
