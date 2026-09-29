# Campanha AL - PWA

Progressive Web App **completo** do Sistema de Campanha. Funciona em Android,
iOS, Windows, macOS, Linux. Roteiro de demonstracao para apresentacao ao cliente.

## Endereco em producao

```
https://publishdev.com.br/projeto-pesquisa-eleitoral/
```

## O que esta implementado

| Recurso | Status |
|---------|--------|
| `manifest.json` com nome, icones, theme, shortcuts | ✅ |
| Service Worker com cache-first / network-first | ✅ |
| Pagina offline customizada (`/offline.html`) | ✅ |
| Icones 192/512 + maskable (Android) | ✅ |
| Apple touch icons 120/152/167/180 (iOS) | ✅ |
| Splash screens iOS (6 resolucoes) | ✅ |
| Botao "Instalar app" no header (Android) | ✅ |
| Modal "Como instalar" no iOS Safari | ✅ |
| Suporte ao notch / safe area (iPhone X+) | ✅ |
| `theme-color` na barra de status | ✅ |
| Atalhos de app (Dashboard, +Eleitor, Eleitores, Relatorios) | ✅ |

## Roteiro de demonstracao para o cliente

### 1. Mostre o sistema rodando no navegador

Abra a URL no laptop, faca login e navegue por:
- Dashboard (graficos por status / regiao / coordenador)
- Eleitores > filtros
- Cadastro Rapido
- Relatorios > Imprimir + Exportar CSV

### 2. Instale como app no celular ao vivo

**Android (Chrome):**
1. Abra a URL do sistema
2. Aparece um banner "Instalar app" - aceite
   _ou_ menu (3 pontos) > **Instalar app**
3. O icone azul/vermelho aparece na tela inicial
4. Abra: nao tem barra do navegador, tela cheia, igual app nativo

**iPhone (Safari - obrigatorio, nao funciona no Chrome iOS):**
1. Abra a URL no Safari
2. Toque no botao Compartilhar (icone quadrado com seta para cima)
3. Role e toque em **Adicionar a Tela de Inicio**
4. Confirme **Adicionar**
5. O app aparece com icone de campanha e abre em tela cheia

### 3. Mostre o modo offline

1. Com o app aberto, ative o **modo aviao** no celular
2. Tente navegar - paginas ja visitadas continuam abrindo (cache)
3. Tente uma pagina nova - aparece a tela offline customizada
4. Desligue o aviao - volta a funcionar automaticamente

### 4. Mostre os atalhos do app (apenas Android)

Pressione e segure o icone do app na tela inicial - aparecem 4 atalhos diretos:
**Dashboard**, **+ Eleitor**, **Eleitores**, **Relatorios**.

## Como ativar / desativar nas proximas releases

O service worker tem versionamento (`VERSAO` em `public/sw.js`). Quando subir
uma versao nova do sistema, incremente o numero - todos os clientes recebem o
update automaticamente na proxima vez que abrirem o app.

```js
const VERSAO = 'v1.0.2';   // bump para forcar refresh
```

## Auditoria de qualidade

Apos colocar no ar, rode o **Lighthouse** no Chrome DevTools (aba Lighthouse,
escolha "PWA" + "Mobile") - o esperado e tirar 100/100 nos criterios de PWA.

## Limitacoes do PWA no iOS

A Apple ainda restringe alguns recursos no iOS:
- Push notifications **so funcionam a partir de iOS 16.4** (Safari) e exigem
  que o usuario tenha instalado pelo "Adicionar a Tela de Inicio".
- Limite de 50MB de cache no Service Worker
- Sem acesso a `BluetoothLE`, `Web NFC`, etc.

Se o cliente precisa de notificacoes push em iOS para usuarios em massa, o
caminho e o app nativo Capacitor (pasta `apps/ios/`).
