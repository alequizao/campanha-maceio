# Apps Mobile - Sistema de Campanha Alagoas

Esta pasta contem os "embrulhos" mobile para o sistema web. Como o servidor onde
o sistema esta hospedado nao tem Android SDK nem macOS/Xcode, **a compilacao
final dos binarios (.apk / .ipa) deve ser feita em uma maquina dev**.

## Estrategia

| Plataforma | Forma de entrega | Compila aqui? | Onde compilar |
|-----------|------------------|---------------|---------------|
| **Web / PWA** | Direto no navegador, instalavel pelo proprio Chrome/Safari | ✅ pronto | Ja em producao |
| **Android** | APK gerado a partir do PWA (Capacitor ou TWA via Bubblewrap) | ❌ falta JDK + Android SDK | Android Studio ou maquina com SDK |
| **iOS**     | IPA gerado a partir do PWA (Capacitor) | ❌ exige macOS | Mac com Xcode + conta Apple Developer |

## Atalho mais rapido para gerar o APK (sem instalar SDK)

Use o servico oficial **PWABuilder** da Microsoft:

1. Abra <https://www.pwabuilder.com>
2. Cole a URL do PWA: `https://publishdev.com.br/projeto-pesquisa-eleitoral/`
3. Clique em **Package for Stores** > **Android**
4. Baixe o APK assinado (~2 minutos)

O mesmo site tambem gera o pacote para iOS, Windows e Meta Quest.

## Rota oficial Capacitor (controle total do app nativo)

A pasta `apps/android/` ja tem o `capacitor.config.json` e `package.json`.
Em uma maquina dev:

```bash
cd apps/android
npm install
npx cap add android
npx cap sync
npx cap open android   # abre o Android Studio
```

Para iOS, em um Mac:

```bash
cd apps/ios
npm install
npx cap add ios
npx cap sync
npx cap open ios       # abre o Xcode
```

## O que esta dentro do app nativo?

O Capacitor monta um WebView que aponta para o PWA hospedado. Toda a logica
fica do lado do servidor PHP - o app nao precisa de update na loja para refletir
mudancas no sistema. Apenas a "casca" (icone, splash, permissoes) e nativa.

## Como apresentar ao cliente HOJE

Mostre o sistema no celular como **PWA instalado**:

- **Android (Chrome)**: abra `https://publishdev.com.br/projeto-pesquisa-eleitoral/`
  o Chrome vai sugerir "Instalar app" automaticamente. Se nao sugerir, abra o
  menu de tres pontos > **Instalar app**.
- **iPhone (Safari)**: abra a mesma URL no Safari, toque no botao Compartilhar
  e em **Adicionar a Tela de Inicio**. Vai aparecer com icone azul/vermelho da
  campanha e abrir em tela cheia (sem barra do Safari).

Visualmente e indistinguivel de um app nativo.
