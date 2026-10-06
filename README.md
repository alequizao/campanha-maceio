# Sistema de Gestão de Campanha Política — Alagoas

**Versão atual: 3.4.0** (05/10/2026) — `APP_VERSION` em `config/config.php`.

Sistema completo em **PHP 7.4 + MySQL** com arquitetura **MVC**, identidade visual da bandeira de Alagoas, hierarquia de usuários (Supervisão / Coordenador / Liderança) e segmentação geográfica.

---

## ✔️ Funcionalidades

- Login seguro com `password_hash()` / `password_verify()` + sessão PHP
- Dashboard com estatísticas (total, por status, por liderança, por coordenador, por região, por zona)
- CRUD completo de **Usuários** (somente Supervisão pode editar)
- CRUD completo de **Eleitores** com:
  - **Limite de 30 eleitores por liderança** (bloqueado no backend)
  - **Telefone pode repetir** entre eleitores (famílias dividem o mesmo número);
    o sistema apenas avisa. Controlado por `PERMITIR_TELEFONE_DUPLICADO`
  - **Edição inline de status** (clique no badge)
  - **Botão WhatsApp direto** (link `wa.me`)
- Cadastro **rápido (mobile)** com poucos campos
- Filtros por nome, bairro, cidade, zona, região, liderança e status
- **Exportação CSV** com BOM UTF-8 (compatível com Excel)
- Hierarquia de visualização:
  - Supervisão → vê tudo
  - Coordenador → vê apenas suas lideranças e seus eleitores
  - Liderança → vê apenas seus próprios eleitores
- Proteção CSRF em todos os formulários POST
- PDO com `prepared statements` (proteção contra SQL Injection)
- Sessão segura (HttpOnly, SameSite=Strict, regenerate ID no login)

---

## 📁 Estrutura

```
projeto-pesquisa-eleitoral/
├── index.php                       (wrapper -> public/index.php)
├── .htaccess                       (Apache: rewrite + bloqueio de arquivos)
├── app/
│   ├── .htaccess                   (deny all)
│   ├── controllers/
│   │   ├── Controller.php          (classe base)
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── UsuarioController.php
│   │   ├── EleitorController.php
│   │   └── RelatorioController.php
│   ├── models/
│   │   ├── Database.php            (PDO singleton)
│   │   ├── Usuario.php
│   │   ├── Eleitor.php
│   │   └── Geografia.php           (Regiao, Bairro, Zona)
│   └── views/
│       ├── layouts/                (header, footer)
│       ├── auth/                   (login)
│       ├── dashboard/
│       ├── usuarios/
│       ├── eleitores/
│       ├── relatorios/
│       └── errors/                 (403, 404)
├── config/
│   ├── .htaccess                   (deny all)
│   ├── database.php                (host, banco, user, senha)
│   └── config.php                  (constantes globais; BASE_URL auto)
├── public/
│   ├── index.php                   (front controller real)
│   ├── .htaccess                   (rewrite interno do public)
│   └── assets/
│       ├── css/style.css
│       └── js/app.js
├── routes/
│   ├── .htaccess                   (deny all)
│   └── web.php                     (mapa de rotas)
└── database/
    ├── .htaccess                   (deny all)
    └── schema.sql                  (script SQL completo)
```

---

## 🛠️ Instalação

### 1) Banco de dados

Crie o usuário e o banco no MySQL:

```sql
CREATE USER 'politica'@'localhost' IDENTIFIED BY 'politica';
GRANT ALL PRIVILEGES ON politica.* TO 'politica'@'localhost';
FLUSH PRIVILEGES;
```

Importe o schema:

```bash
mysql -u politica -ppolitica < database/schema.sql
```

Isso cria a base `politica`, todas as tabelas, **dados iniciais** (regiões, bairros de Maceió/Arapiraca/Palmeira dos Índios, zonas, tags) e **usuários de teste**:

| Email | Senha | Tipo |
|---|---|---|
| `admin@politica.com` | `admin123` | Supervisão |
| `gil@politica.com` | `123456` | Coordenador |
| `maria@politica.com` | `123456` | Liderança |
| `joao@politica.com` | `123456` | Liderança |

> Credenciais do banco em `config/database.php`. Em produção, troque a senha.

### 2) Deploy do código (portátil)

O sistema **não tem caminho fixo** — `BASE_URL` é detectada automaticamente. Basta enviar a pasta inteira para qualquer subdiretório do seu site e acessar.

Exemplos válidos sem editar nada:

| Onde você instala | URL de acesso |
|---|---|
| `/var/www/html/` (raiz do domínio) | `https://seudominio.com/` |
| `/var/www/html/politica/` | `https://seudominio.com/politica/` |
| `/www/wwwroot/seusite.com.br/eleicao/` | `https://seusite.com.br/eleicao/` |

Você também pode forçar a URL base via variável de ambiente `APP_BASE_URL` (útil em containers).

#### Apache

Funciona automaticamente com o `.htaccess` na raiz do projeto. Requer `mod_rewrite` ativo e `AllowOverride All` no `<Directory>` correspondente.

#### Nginx

`.htaccess` é ignorado pelo Nginx — adicione um snippet ao `server { ... }` do seu site, **substituindo `/politica/` pelo caminho onde instalou**:

```nginx
# Bloqueia acesso direto às pastas internas
location ~ ^/politica/(app|config|database|routes)(/|$) {
    deny all;
    return 404;
}

# Bloqueia arquivos sensíveis
location ~ ^/politica/.*\.(env|sql|md|log)$ {
    deny all;
    return 404;
}

# URLs amigáveis -> front controller
location /politica/ {
    try_files $uri $uri/ /politica/index.php?$query_string;
}
```

Depois: `nginx -t && nginx -s reload`.

Se o domínio aponta direto para a pasta do projeto (raiz), use `/` em vez de `/politica/`.

#### Servidor embutido do PHP (testes locais)

```bash
cd projeto-pesquisa-eleitoral
php -S localhost:8000 index.php
```

Acesse: `http://localhost:8000/`

---

## 🎨 Identidade visual (Bandeira de Alagoas)

| Elemento | Cor |
|---|---|
| Header | Azul `#0033A0` |
| Botões principais | Vermelho `#C8102E` |
| Fundo geral | Branco `#FFFFFF` |
| Cards | Branco com borda azul |
| Destaques | Vermelho |

---

## 🔐 Regras de negócio implementadas

- ✅ **Liderança limitada a 30 eleitores** (validado em `Eleitor::criar()` e `Eleitor::atualizar()`)
- ✅ **Telefone duplicado permitido** (v2.2) — famílias que moram na mesma casa
  dividem um único número. O UNIQUE do banco virou índice comum e a validação
  virou aviso. Para voltar a bloquear: `PERMITIR_TELEFONE_DUPLICADO = false`
  em `config/config.php` (o índice UNIQUE precisa ser recriado à mão)
- ✅ **Relatório "Eleitores fora de Maceió"** (v2.3) — `/relatorios/fora-maceio`.
  Cruza a zona/seção de cada eleitor com a base `tse_secoes` e lista, agrupado
  por coordenador → fiscal, quem tem título de outro município (não vota na
  eleição municipal de Maceió). Filtros por coordenador e por fiscal. Traz
  também um bloco com as zona/seção que não existem no TSE (erro de leitura
  do título). Supervisão vê tudo; coordenador vê só os fiscais dele; fiscal vê
  só os próprios eleitores
- ✅ **Hierarquia respeitada** em todas as queries (joins por `coordenador_id`)
- ✅ Apenas **Supervisão** pode criar/editar/inativar usuários
- ✅ Coordenadores só veem suas próprias lideranças
- ✅ Lideranças só veem seus próprios eleitores

---

## 📍 Cidades cobertas

- Maceió (20 bairros)
- Arapiraca (8 bairros)
- Palmeira dos Índios (5 bairros)

Você pode adicionar mais cidades/bairros/zonas direto no MySQL ou nas tabelas correspondentes.

---

## 📤 Extras incluídos

- Tabela `tags` + `tags_eleitor` (estrutura pronta para tags de eleitores)
- Botão WhatsApp por eleitor (link `wa.me/55<DDD><número>`)
- Campo de observações (TEXT, sem limite prático)

---

## 🧪 Testes rápidos

1. Faça login como `admin@politica.com / admin123`
2. Acesse o dashboard — deve mostrar 3 eleitores de exemplo
3. Crie um novo eleitor pelo botão "+ Novo Eleitor"
4. Tente cadastrar um telefone repetido → erro
5. Cadastre 30 eleitores em uma liderança → o 31º é bloqueado
6. Faça logout e entre como `maria@politica.com / 123456` → vê apenas seus eleitores
7. Exporte CSV e abra no Excel

---

## 🔌 API REST v1 (a partir da versão 2.4)

Autenticação por token: `Authorization: Bearer SEU_TOKEN`.
Os tokens são gerados na aba **API**, disponível apenas para o perfil `master`.
O sistema guarda somente o hash do token — o valor aparece uma única vez.

| Método | Endpoint | Exige |
|--------|----------|-------|
| GET  | `/api/v1/ping` | leitura |
| GET  | `/api/v1/eleitores` (`pagina`, `por_pagina`, `busca`, `lideranca_id`, `zona`, `secao`) | leitura |
| POST | `/api/v1/eleitores` (JSON: `nome`, `telefone`, `lideranca_id`) | escrita |
| GET  | `/api/v1/usuarios` (`tipo`) | leitura |
| GET  | `/api/v1/estatisticas` | leitura |
| GET  | `/api/v1/tse/fila` (`limite`, 1–200) | leitura |
| POST | `/api/v1/tse/resultado` (JSON: `resultados[]` com `id`, `situacao`, `biometria`, `observacao`) | escrita |

Os parâmetros vão por query string — o roteador casa a URL exata, sem parâmetros de caminho.
Toda chamada fica registrada em `api_log` e aparece no painel.

## 🗳️ Conferência no TSE (a partir da versão 2.5.2)

Cada eleitor pode ser conferido na base do TSE: situação do título, biometria e
observação, com registro de quem conferiu e quando (`tse_situacao`, `tse_biometria`,
`tse_conferido_por`). Na ficha completa há o botão **Confere** (um clique) e filtros por
situação e por biometria; a conferência pode ser desfeita, voltando o cadastro a pendente.

O atalho **Preencher no TSE** (bookmarklet montado em `ficha-completa.php`) tem dois passos:
o 1º clique digita o título e envia; o 2º, com o resultado na tela, **lê a resposta** e abre
`/relatorios/tse-retorno` já preenchido para conferir e confirmar. O retorno vai pela URL
porque o cookie é `SameSite=Strict` — assim usa a própria sessão, sem token de escrita na
mão da equipe. O contexto do eleitor (`camp_id`, `camp_titulo`, `camp_zona`, `camp_secao`)
viaja na URL do TSE e fica no `sessionStorage` daquela aba.

A conferência também roda automática: `/relatorios/tse-script` gera, a partir do núcleo
único `public/assets/js/tse-core.js`, as duas variantes do script — **extensão
(Tampermonkey)** e **console do navegador**. Ele lê a fila em `GET /api/v1/tse/fila`,
consulta o autoatendimento do TSE e devolve em `POST /api/v1/tse/resultado` (até 200 por
chamada, cada item independente). O resultado é gravado em nome do dono do token, nunca
como "o sistema".

## 🗂️ Versões (prestação de contas)

Aba **Versões**: histórico de entregas do sistema, versão por versão, classificado em
novo / melhoria / correção.

A partir da **2.5.1** ela é exclusiva da conta do desenvolvedor — não basta ser `master`.
A regra fica em `config/config.php` (`DEV_LOGIN` + função `ehDev()`), é aplicada no menu
(`app/views/layouts/header.php`) e no servidor (`VersaoController::requerMaster()`), então
acesso direto por URL e as ações de salvar/remover também retornam 403.

As versões anteriores à 2.4 estão marcadas como **estimada**: foram reconstruídas a
partir das datas dos arquivos e dos pacotes datados do projeto, porque não havia
registro. Precisam de revisão antes de virar prestação de contas oficial.

## 👤 Perfil master

Tipo de usuário `master`: passa em qualquer exigência de perfil (`requerTipo`) e é o
único que enxerga a aba API. A aba **Versões** é mais restrita ainda: só a conta do
desenvolvedor (`DEV_LOGIN`).
