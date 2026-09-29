# Publish Resultados — Plataforma de Apuração Eleitoral

> ⚠ **Aviso importante**: este sistema **NÃO é oficial** e **NÃO é endossado pelo TSE**.
> Ele apenas consome os arquivos JSON públicos que o TSE disponibiliza em
> `https://resultados.tse.jus.br/oficial/` e os reorganiza em um banco próprio
> com API REST e visualizações próprias. **Use sempre branding distinto** do
> oficial e exiba o disclaimer em todas as telas.

Stack: **PHP 7.4 · Laravel 8 · MySQL 8 · Apache 2.4 · Redis · Laravel WebSockets · Vue 2 · TailwindCSS · aaPanel-friendly**.

---

## Sumário rápido

```
project/
├── app/
│   ├── Console/Commands/      # tse:metadata, tse:candidates, tse:totals, tse:seed-defaults
│   ├── Events/ResultsUpdated.php
│   ├── Http/Controllers/Api/  # 7 controllers cobrindo todos os endpoints REST
│   ├── Jobs/                  # 3 jobs assíncronos
│   ├── Models/                # 16 models Eloquent
│   └── Services/Tse/          # Coletor, parser, resolver de URLs
├── apache/                    # VirtualHost pronto
├── config/                    # database, queue, broadcasting, websockets, app
├── database/migrations/       # 3 migrations cobrindo 20+ tabelas
├── public/                    # index.php + .htaccess otimizado
├── resources/views/           # Blade + Tailwind + Vue 2 inline
├── routes/                    # api.php, web.php, channels.php, console.php
├── scripts/install.sh         # instalador automatizado para Ubuntu 22 + aaPanel
├── supervisor/                # 3 configs (queue x2 + websockets) + crontab
└── README.md
```

---

## 1. Pré-requisitos

* Ubuntu 22 com aaPanel já instalado
* MySQL 8 (criar DB `tse_resultados` no painel)
* PHP 7.4 com extensões: `bcmath, ctype, fileinfo, json, mbstring, openssl, pdo_mysql, redis, tokenizer, xml, zip, gd`
* Redis (instale via aaPanel App Store, ou: `apt install redis-server`)
* Apache 2.4 com módulos: `mod_rewrite, mod_headers, mod_proxy, mod_proxy_fcgi, mod_proxy_http, mod_proxy_wstunnel, mod_deflate, mod_expires`
* Supervisor: `apt install supervisor`

---

## 2. Instalação

```bash
# 2.1) Suba o código
cd /www/wwwroot
git clone <sua-url-git> tse-resultados
cd tse-resultados

# 2.2) Configure
cp .env.example .env
nano .env  # ajuste DB, REDIS, TSE_DEFAULT_ANO, TSE_DEFAULT_ELEICAO, PUSHER_*

# 2.3) Rode o instalador
sudo bash scripts/install.sh /www/wwwroot/tse-resultados
```

O script faz:

1. Instala Composer (se faltar)
2. `composer install --no-dev --optimize-autoloader`
3. `php artisan key:generate`
4. `php artisan migrate --force`
5. `php artisan tse:seed-defaults` (cria a eleição padrão + cargos + 27 UFs)
6. Cache de config/rotas/views
7. Copia configs do Supervisor para `/etc/supervisor/conf.d/`
8. Instala crontab para `php artisan schedule:run` a cada minuto

---

## 3. Configurando o site no aaPanel

1. **Site → Add Site**: domínio = `resultados.seudominio.com.br`, document root = `/www/wwwroot/tse-resultados/public`
2. **Site → Configurações → Configuração**: cole o conteúdo de `apache/resultados.seudominio.com.br.conf` (ajuste paths e domínio)
3. **SSL**: emita Let's Encrypt pelo painel
4. **PHP**: certifique-se de estar usando PHP 7.4 (selecione no aaPanel → PHP)

---

## 4. Códigos de eleição do TSE (referência)

A variável `TSE_DEFAULT_ELEICAO` no `.env` define a eleição que o coletor vai consumir. Códigos típicos:

| Eleição        | Ano  | Cód. |
| -------------- | ---- | ---- |
| Eleições Gerais | 2022 | 545 (1º turno) / 546 (2º) |
| Municipais      | 2024 | 619 (1º turno) / 620 (2º) |

> Esses códigos podem mudar — verifique no portal oficial do TSE antes de configurar.

---

## 5. APIs (resumo)

```
GET /api/health
GET /api/elections                           # lista paginada
GET /api/elections/{id}
GET /api/states
GET /api/cities?state_id=&q=&per_page=
GET /api/cities/{id}
GET /api/cities/{id}/results                 # atalho para /api/results?scope=city&city_id=
GET /api/zones?city_id=
GET /api/sections?zone_id=
GET /api/sections/{id}
GET /api/candidates?election_id=&office=&state_id=&party=&q=&elected=
GET /api/candidates/{id}
GET /api/parties
GET /api/parties/{id}
GET /api/results?scope=federal|state|city&office=1&state_id=&city_id=&election_id=
GET /api/ranking?office=&scope=&limit=
GET /api/analytics?election_id=
GET /api/audits
GET /api/audits/logs
GET /api/export/candidates?format=csv|json|xlsx&election_id=&state_id=&office=
```

Todas com `throttle:120,1` (120 requisições/minuto) e cache Redis nos endpoints pesados.

---

## 6. Realtime

O cliente conecta no servidor próprio Laravel WebSockets (porta 6001, atrás de proxy reverso Apache):

```js
window.Echo.channel('results').listen('.ResultsUpdated', (e) => {
    console.log('Update:', e);
});

window.Echo.channel('results.state.5').listen('.ResultsUpdated', (e) => {
    // só atualizações do estado 5
});
```

Canais disponíveis: `results`, `results.election.{id}`, `results.office.{id}`, `results.state.{id}`, `results.city.{id}`.

---

## 7. Operação

```bash
# Forçar uma importação manual
php artisan tse:metadata
php artisan tse:candidates
php artisan tse:totals 1 --all

# Ver workers
supervisorctl status

# Logs
tail -f /www/wwwlogs/tse-worker-totals.log
tail -f /www/wwwlogs/tse-websockets.log
tail -f storage/logs/laravel.log

# Limpar caches
php artisan optimize:clear
```

---

## 8. Segurança & disclaimers

* **Banner permanente** "site não oficial" em todas as telas (já está no `layouts/app.blade.php`).
* **Identidade visual distinta** do TSE: cores `brand` em verde escuro próprio, logotipo "Publish Resultados".
* **CORS restritivo** no `.htaccess` (só seu domínio).
* **Rate limit** Laravel + `mod_evasive` recomendado no Apache.
* **Sanitização**: Eloquent + Blade escapam por padrão; APIs retornam JSON.
* **CSRF**: ativo nas rotas web.
* **HTTPS obrigatório** em produção (descomentar bloco no `.htaccess`).
* **User-Agent identificável** ao TSE: ajude o órgão a saber quem está consumindo (`TseResultados/1.0 (+https://seudominio.com.br) PublishDigital`).

---

## 9. Performance

* Eager loading nas relações principais (`Candidate::with(['party','office','state'])`).
* Índices em todos os FKs e nos campos de filtro mais comuns.
* Cache Redis 5–60s nos resultados agregados.
* Paginação cursor-friendly (offset com `paginate()`).
* Pool Guzzle paralelo (`TSE_CONCURRENCY=8`) na coleta de municípios em massa.
* Workers Supervisor: 4 processos para `totals`, 2 para `default`.
* Compressão gzip no `.htaccess`.

---

## 10. O que ainda precisa ser feito

Esta entrega é uma **base sólida e funcional**, mas a coleta de dados do TSE
exige ajustes específicos por ciclo eleitoral porque o TSE muda nomes de
arquivos a cada eleição. Antes da apuração:

1. Abra `https://resultados.tse.jus.br/oficial/ele2024/619/dados-simplificados/al/`
   e confirme os nomes reais dos arquivos JSON.
2. Atualize `app/Services/Tse/TseEndpointResolver.php` se algum padrão mudou.
3. Rode `php artisan tse:metadata` e olhe `/api/audits/logs` — endpoints que
   retornaram 404 indicam padrões de URL desatualizados.
4. Implemente os endpoints adicionais (boletim de urna, votação por seção)
   na medida em que forem necessários — a estrutura `TseHttpClient` +
   `TsePayloadParser` já está pronta para receber novos métodos.

---

## 11. Licença & responsabilidade

MIT no código próprio. Os dados são propriedade do TSE / União e regidos pela
**Lei de Acesso à Informação (12.527/2011)**. Não atribua ao TSE qualquer
inferência feita pelo seu sistema; identifique sempre a fonte e o caráter
não-oficial das visualizações.
