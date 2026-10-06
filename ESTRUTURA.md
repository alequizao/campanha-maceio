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
mysqldump -upolitica -ppolitica politica > database/backup-pre-zerar-AAAAMMDD.sql
mysql -upolitica -ppolitica politica <<'SQL'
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
**MySQL da VPS usa `traccar/traccar`, não `politica`.**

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

## Apuração de votos (`/apuracao`) — 04/10/2026 (v3.1.0; balanço v3.1.1)
Tela **só leitura** (exige login) com o resultado oficial do TSE de **Samyra do Basto**
(Dep. Federal, 5544, PSD) e **André Silva** (Dep. Estadual, 15444, MDB), cruzado com a zona e a
seção dos eleitores ativos cadastrados. Abas (`?aba=`): resumo, zonas, secoes, municipios, equipe, fontes.
- Controller `ApuracaoController`, view `apuracao/index.php`, link "Apuração" no menu lateral.
- **O voto é secreto**: o TSE só dá votos por seção. A tela mostra os votos das seções onde há
  eleitores cadastrados, nunca "o voto do eleitor". Hierarquia respeitada nos eleitores (supervisão/master
  tudo; coordenador a equipe; fiscal os próprios). `?aba=secoes&fiscal=ID` filtra as seções de um fiscal.
- **Fontes** (todas listadas na aba Fontes e nos links "BU"/"JSON" das tabelas), eleição estadual 6259, pleito 3220:
  - Resumo (estado): `.../ele2026/6259/dados/al/al-c000{6|7}-e006259-u.json`, cache 60 s em `storage/apuracao-c{6,7}.json`.
  - Município (JSON): `.../ele2026/6259/dados/al/al<mun5>-c000{6|7}-e006259-u.json` → `apuracao_municipios`.
  - Seção (boletim de urna): lista `.../arquivo-urna/3220/config/al/al-p003220-cs.json`; índice
    `.../arquivo-urna/3220/dados/al/<mun5>/<zona4>/<secao4>/p003220-al-m..-aux.json` (traz o hash);
    BU `.../<hash>/o03220al<mun5><zona4><secao4>-bu.dat` (BER/ASN.1, decodificado em `app/cli/apuracao_sync.php`) → `apuracao_secoes`.
- Banco (`database/upgrade_v20_apuracao.sql`): `apuracao_secoes` (1 linha por seção e cargo), `apuracao_municipios`,
  `apuracao_agregadas` (seção agregada → principal; o eleitor vota na urna da principal) e `apuracao_pendentes`
  (seções que o TSE lista mas ainda sem boletim). Tabelas das duas últimas são criadas pelo sync.
- Importador: `php app/cli/apuracao_sync.php` (tudo, ~3 min), `--so-mun` (só JSON de municípios),
  `--pendentes` (municípios + só seções sem boletim — rodar quando o TSE publicar as que faltam).
  Tenta de novo as falhas (o TSE às vezes responde vazio) e refaz a lista de pendentes.
- Conferências feitas: em cada seção nominais+legenda+brancos+nulos = comparecimento; votos por município somam o total do
  estado (52.204 / 36.535); zonas de Maceió + pendentes = JSON de Maceió.
- Estado em 04/10/2026 23:30: 7.094 de 7.101 seções com boletim (+145 agregadas); 7 pendentes, todas em Maceió.
- Para outra eleição/turno: trocar `ELEICAO`/`URL`/`BASE_TSE` no controller e `BASE`/pleito no sync.

### Balanço "os cadastrados votaram neles?" (v3.1.1)
Estimativa **por seção** (nunca por pessoa). "Aptos" = **todos os eleitores ativos cadastrados**: o cliente confirmou (04/10/2026)
que todos foram cadastrados para votar nos DOIS candidatos, então as marcações Federal/Estadual **não entram na conta**
(`n_fed = n_est = COUNT(*)` em `sqlEleitores()`/`porEquipe()`; a v3.1.1 usava as marcações e deixava ~953 de fora).
- `ApuracaoController::balanco(cad, votos, taxa)`: `cob` = min(votos, cad)/cad; `min` = max(cad − votos, 0) (mínimo que
  NÃO votou nele); `falta` = min(min, cad × (1 − comparecimento da seção)); `outro` = min − falta.
- Semáforo `semaforo()`: cobertura ≥ 80 % verde, ≥ 50 % amarelo, abaixo vermelho. Soma-se seção a seção (o excesso de votos
  numa seção não compensa falta em outra).
- Aparece no Resumo (bloco por candidato), Por seção (célula de votos + KPIs + CSV com 10 colunas novas) e Equipe (por fiscal
  e coordenador). Resultado v3.1.2 (4.799 cadastrados): Samyra cobertura 49,2 % (mín. 2.438 sem voto), André 25,9 % (mín. 3.554).

### Veredito eleito / não eleito (v3.1.3)
Faixa no topo do Resumo (verde = eleito, vermelho = não eleito) com a situação do TSE (`st`: Eleito por QP / por média / Suplente / Não eleito)
e, para quem não foi eleito, a posição na suplência (`ApuracaoController::resumo()` → `suplencia`, `eleitos_agr`): não eleitos da mesma
agremiação em ordem de votos. Conferido com o JSON bruto. Em 04/10/2026: Samyra não eleita (1ª suplente do PSD, que elegeu 2 de 9),
André não eleito (2º suplente do MDB, que elegeu 15 de 27).

### Selo e filtro da apuração em /eleitores (v3.2.0)
Na lista de eleitores, sob "Zona / Seção", dois chips (Samyra %, André %) com o **balanço da SEÇÃO** (cobertura = min(votos, cadastrados)/cadastrados;
cadastrados = ativos de TODA a campanha na seção, seção agregada → principal). É igual para todos da seção e **nunca** diz como a pessoa votou
(decisão: sem rótulo "votou/não votou" por eleitor — voto secreto, risco de coação, LGPD). "↑" = votos acima dos cadastrados; "Seção sem boletim" = pendente.
- Filtro "Apuração da seção" (`apur=`): `baixa6`/`baixa7` (cobertura < 50 %), `excesso6`/`excesso7` (votos > cadastrados), `pendente`.
- Código: `Eleitor::chavesSecoesApuracao()` (filtro, via chave "zona-secao" efetiva em `montarFiltros`), `Eleitor::balancoDasSecoes()` (selo da página),
  `EleitorController::index` (`balanco_secao`), `eleitores/index.php`. Backups `*.bak-pre-apuracao` ao lado dos originais.
- Conferido contra SQL independente: baixa6 2.598, baixa7 3.783, excesso6 594, excesso7 143, pendente 9 eleitores (supervisão); coordenador/fiscal respeitam a hierarquia.

### Apuração no Mapa RA (v3.3.0)
`/mapa-ra` ganhou o modo **Apuração (local de votação)** (padrão quando há dados) ao lado de **Cadastros (bairro)**. Cada círculo é um local de votação de
Maceió (230), posicionado pelas coordenadas do TSE; escolha o candidato (Samyra/André) e a cor: **cobertura** (semáforo; tamanho = cadastrados do local),
**votos** ou **% dos válidos**. Cards das regiões e gaveta mostram votos, % válidos, cobertura, bairros (onde se vota) e locais com mais votos.
- É onde o eleitor **vota**, não onde mora. O bairro do local vem do TSE e é casado com os bairros do mapa pelo nome; se não casar, vale o mais próximo.
- Dados: tabela `apuracao_locais` (endereço/bairro/lat/lng de `eleitorado_local_votacao_2026_AL.csv`, TSE), carregada por `php app/cli/apuracao_sync.php --locais`
  (ou `--locais-csv=ARQ`). Agregação em `MapaRaController::dadosApuracao()` (confere: Maceió 3.619 / 1.585 votos = soma das seções com boletim; +17/+7 nas 7 pendentes = JSON do município).
- **Correções feitas junto:** (1) o mapa-base CARTO passou a devolver só "API KEY REQUIRED" → trocado por OpenStreetMap (como já era em `usuarios/form`);
  (2) cadastros por região usavam o `regiao_id` do banco, que diverge das listas de bairros do mapa (Centro-Lagunar aparecia com 0) → agora casa pelo nome do bairro
  e conta só eleitores ativos (total 2.090 → 1.835). Backups `*.bak-pre-apuracao` ao lado de `MapaRaController.php` e `mapa-ra/index.php`.

### Aba "Por eleitor" em /apuracao (v3.3.1)
Lista os eleitores ativos (hierarquia respeitada, via `Eleitor::listarPaginado`/`listar`) com o **balanço da SEÇÃO** de cada um (cadastrados, votos e cobertura de Samyra e André).
Filtros: nome, fiscal, zona, seção e "Apuração da seção" (mesmas opções de /eleitores). Planilha `?formato=csv` (4.811 linhas) com coluna de observação.
Mesma regra de sempre: o número é da seção, igual para todos que votam nela; **não há "votou/não votou" por pessoa** (voto secreto, risco de coação, LGPD) e a aba avisa isso no topo.
Seção agregada vota na urna da principal; seção sem boletim e zona/seção inexistente aparecem sinalizadas. Código: `ApuracaoController::porEleitor()/csvEleitores()`, `apuracao/index.php`
(backups `*.bak-pre-poreleitor`). Conferido: 4.811 / 143 (excesso André) / 9 (pendente) / 148 (coordenador 2) / 25 (fiscal 216) iguais aos de /eleitores.

### Apuração no Dashboard (v3.4.0)
Bloco "Apuração · eleição de 04/10/2026" no topo do `/dashboard` (todos os perfis): por candidato, veredito (ELEITO / NÃO ELEITO + posição na suplência), votos, % dos válidos,
posição geral e a **cobertura** dos cadastrados. Dados: `ApuracaoController::dadosPainel($user)` — usa a **cópia salva** do JSON do TSE (`storage/apuracao-c*.json`, não espera a rede; 0,05–0,14 s)
e o balanço por seção. Para coordenador/fiscal a cobertura é calculada sobre os cadastrados da **campanha inteira** nas seções onde a pessoa tem eleitores (os votos da seção incluem eleitores
de outros fiscais; comparar só com os do usuário inflava para 75–84 %). Supervisão: 49 % / 26 %. Conferido em SQL (fiscal 216: 59 de 99 = 60 %).
Backups `*.bak-pre-dashboard` (ApuracaoController) e `*.bak-pre-apuracao` (DashboardController, dashboard/index.php).
