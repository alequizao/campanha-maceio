# Campanha AL - App iOS

Wrapper Capacitor que embrulha o PWA num app iOS instalavel.

## Pre-requisitos para compilar

- **macOS** (10.15 Catalina ou superior - exigencia do Xcode)
- Xcode 15+
- CocoaPods (`sudo gem install cocoapods`)
- Node.js 18+
- Conta Apple Developer (US$ 99/ano) para publicar na App Store
   _ou_ identidade gratuita para testar em dispositivo proprio (limite 7 dias)

## Compilar IPA em 5 passos

```bash
cd apps/ios

# 1. Dependencias do Capacitor
npm install

# 2. Adiciona a plataforma iOS (cria a pasta ios/App/ com projeto Xcode)
npx cap add ios

# 3. Sincroniza config + assets
npx cap sync ios

# 4. Abre o Xcode com o projeto
npx cap open ios

# 5. No Xcode:
#    - Selecione o time (Signing & Capabilities)
#    - Conecte o iPhone
#    - Product > Archive  (gera o .ipa para distribuicao ou TestFlight)
```

## Trocar o icone / splash

Substitua `resources/icon.png` (1024x1024) e `resources/splash.png` (2732x2732):

```bash
npm install -g @capacitor/assets
npx capacitor-assets generate --ios
npx cap sync ios
```

## Como o app funciona internamente

O `capacitor.config.json` aponta `server.url` para `https://publishdev.com.br/...`.
O app exibe o splash, abre uma WKWebView e carrega o sistema do servidor -
**nao precisa enviar nova versao toda vez que o sistema muda**.

## Distribuicao

| Caminho | Custo | Indicado para |
|---------|-------|---------------|
| **TestFlight** | Conta Developer US$ 99/ano | Beta com cliente / equipe (ate 100 testers) |
| **App Store** | Mesma conta + revisao da Apple | Distribuicao publica |
| **Ad Hoc** | UDID dos dispositivos no Developer Portal | Demos pontuais (ate 100 devices) |
| **Sideload** (AltStore) | Sem conta paga | Uso pessoal, requer renovacao a cada 7 dias |

## Apple e PWA

A Apple tem historico restritivo com PWAs (sem prompt de instalacao, sem push
notifications ate iOS 16.4). Por isso o app empacotado via Capacitor garante
experiencia consistente no iOS - usuario instala da App Store sem precisar
"Adicionar a Tela de Inicio" pelo Safari.

## Importante: privacy manifest

A partir de mai/2024 a Apple exige o arquivo `PrivacyInfo.xcprivacy`. O Capacitor
6.x ja gera esse arquivo automaticamente em `npx cap add ios`. Confirme antes
de submeter para revisao.
