# Manual do sistema — Campanha Maceió

> **O manual do usuário fica dentro do próprio sistema, em `/manual`.**
> Lá o conteúdo é filtrado por perfil: o fiscal lê só o que ele pode fazer, o
> coordenador lê a parte dele, e supervisão/master leem tudo (com um seletor
> "ver como" para conferir o que cada equipe está lendo).
>
> Este arquivo é a **referência de operação** — o que o manual de usuário não
> cobre: deploy, sincronização, backup e restauração.

---

## 1. O que mudou na versão 2.5

Depois da primeira rodada de ligações apareceram três situações que o sistema
não sabia tratar: quem não atende, número que não existe e quem declarou voto
em outro candidato. A única saída era apagar o cadastro — e com ele sumia a
prova do trabalho.

| Antes | Agora |
|---|---|
| Excluir apagava o registro (`DELETE`) | Exclusão lógica: `ativo = 0`, com motivo, autor, data e rodada |
| Quem saía podia ser recadastrado | Motivo definitivo entra na **lista de bloqueio** |
| Excluído ocupava vaga no limite de 25 | Excluído **não ocupa vaga** |
| Sem histórico de ligações | Tabela `contatos`, com sugestão automática de exclusão |
| Sem noção de etapa | **Rodadas de pesquisa** (1ª, 2ª, 3ª...) carimbando cada cadastro |
| Folha de pesquisa só no papel | **Painel de pesquisa** grava as ligações no banco |

**39 eleitores** que haviam sido apagados de verdade foram reconstruídos a
partir dos backups (`database/upgrade_v17b_recuperar_excluidos.sql`) — menos
4 registros de demonstração do *seed*, descartados de propósito.

---

## 2. Tabelas novas

| Tabela | Para quê |
|---|---|
| `pesquisas` | As rodadas. Só uma fica `ativa = 1`; é ela que carimba os cadastros novos |
| `bloqueios` | Lista de bloqueio. Guarda a **identidade** (título/CPF), não o registro |
| `eleitores_historico` | Livro de registro: exclusão, reativação, remanejamento, recuperação. Sem chave estrangeira de propósito — a linha sobrevive a qualquer mudança |
| `contatos` | Cada ligação, com canal, resultado, autor e rodada |

Colunas novas em `eleitores`: `pesquisa_id`, `ativo`, `motivo_saida`,
`motivo_detalhe`, `excluido_em`, `excluido_por`, `excluido_pesquisa_id`,
`bloqueado`, `reativado_em`, `reativado_por`, `origem_registro`.
Em `usuarios`: `pesquisa_id`.

---

## 3. Regras que o código aplica

Definidas em `config/config.php` e aplicadas em `app/models/Eleitor.php`:

- **`motivos_saida()`** — cada motivo diz se é `definitivo`. Definitivo →
  lista de bloqueio. O modal avisa em vermelho antes de confirmar.
- **Limite de 25** conta apenas `ativo = 1`.
- **Título único** vale contra os excluídos — é o que impede o recadastro.
- **Telefone pode repetir** (`PERMITIR_TELEFONE_DUPLICADO`), porque famílias
  dividem celular. Telefone **nunca** bloqueia, só avisa.
- **Reativar** é exclusivo de supervisão/master (`pode_reativar()`).
- **`Eleitor::remover()` está desativado** e lança exceção. Quem exclui é
  `Eleitor::excluir()`. Foi o `DELETE` antigo que causou a perda dos 39.

---

## 4. Espelho na VPS

O servidor `65.21.243.46` (`/www/wwwroot/campanhamaceio.com`) é a cópia de
segurança. Autenticação por chave SSH (`~/.ssh/campanha_vps`) — **não há
senha escrita em nenhum script**.

```bash
./sync-vps.sh            # código + banco
./sync-vps.sh codigo     # só o código
./sync-vps.sh banco      # só o banco
./sync-vps.sh status     # o que está diferente, sem enviar nada
./sync-vps.sh auto       # o que o cron roda (só age se houve gravação)
```

### Como a sincronização é disparada

1. Todo `POST` do sistema cria a marca `database/.sync-pendente`
   (em `public/index.php`, via `register_shutdown_function`).
2. O cron de **1 minuto** vê a marca e manda o banco.
3. O cron de **30 minutos** faz a sincronização completa, como rede de segurança.

**Por que não sincronizar a cada clique:** gerar `mysqldump` dentro da
requisição faria o fiscal esperar alguns segundos a cada cadastro, na rua, com
internet ruim — e dois usuários salvando ao mesmo tempo poderiam gerar um dump
pela metade. A marca custa menos de um milissegundo e a cópia fica, no pior
caso, um minuto atrás.

### Proteções do script

- `flock` — se a sincronização anterior ainda roda, a nova sai sem empilhar.
- `--single-transaction` — dump consistente **sem travar** quem está usando.
- Dump menor que 10 KB é recusado: nunca sobrescreve a cópia boa com lixo.
- Do lado da VPS, guarda a cópia anterior antes de importar (48 últimas, em
  `/root/backups-campanha/`).

---

## 5. Backup e restauração

```bash
# Backup antes de qualquer mexida
mysqldump -upolitica -ppolitica politica > database/backup-pre-ALGO-AAAAMMDD.sql

# Restaurar
mysql -upolitica -ppolitica politica < database/backup-pre-ALGO-AAAAMMDD.sql
```

Pontos de restauração desta entrega:

- `database/backup-pre-v17-exclusoes-20260808.sql` — banco antes da v2.5
- `backups/CODIGO-v2.5-20260808.tar.gz` — código
- `/root/BACKUP-vps-campanhamaceio-20260808.tar.gz` — estado anterior da VPS

---

## 6. Segurança

Auditoria de 08/08/2026: **42 verificações, 0 falhas** (IDOR, escalação de
privilégio, CSRF, SQL injection, XSS, exposição de arquivo, sessão).

Três exposições foram encontradas e corrigidas no `.htaccess`:

| Arquivo | Risco |
|---|---|
| `credenciais.txt` | Senha do admin em texto puro, baixável por qualquer um |
| `motivodoerro.txt` | Anotações internas |
| `backups/*.tar.gz` | Código-fonte inteiro, com as credenciais dentro |

O `.htaccess` passou a bloquear `.txt .ini .bak .sh .tar .gz .zip`, arquivos
ocultos e as pastas `backups/ database/ config/ routes/ app/`.
`credenciais.txt` foi movido para **fora da raiz web**
(`/www/wwwroot/campanhamaceio-credenciais.txt`).

O cookie de sessão ganhou a flag `Secure` quando a conexão é HTTPS
(`config/config.php`) — sem ela, um wi-fi público conseguia ler o cookie e
entrar como o usuário.

---

## 7. Estado do espelho

Sincronizado e ativo desde 08/08/2026.

| | Aqui | VPS |
|---|---|---|
| Eleitores | 4.132 | 4.132 |
| Base viva | 4.095 | 4.095 |
| Excluídos | 37 | 37 |
| Usuários | 271 | 271 |
| Rodadas | 2 | 2 |

**Credenciais do MySQL são diferentes nos dois lados** — aqui `politica/politica`,
na VPS `traccar/traccar` (herança de outro sistema do servidor). Está no topo do
`sync-vps.sh`; não presuma que são iguais.

A VPS tinha uma base de demonstração com 27.004 eleitores (snapshot de
21/05/2026). Foi substituída conforme orientação, e a cópia ficou guardada
**na própria VPS**, em `/root/backups-campanha/antes-20260808-1026.sql.gz`.
O mesmo conteúdo existe aqui em `database/backup-pre-zerar-20260521-110415.sql`.

**Backup de lá fica lá, o daqui fica aqui** — de propósito: se os dois ficassem
no mesmo disco, uma única perda levaria as duas cópias.

```bash
./sync-vps.sh status    # confere os dois lados a qualquer momento
tail database/sync-vps.log
```

---

*Desenvolvido por @alequizao — WhatsApp 5582988717072*
