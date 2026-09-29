# Campanha AL - App Android

Wrapper Capacitor que embrulha o PWA num APK Android instalavel.

## Pre-requisitos para compilar

- Node.js 18+
- JDK 17 (Eclipse Temurin recomendado)
- Android Studio Hedgehog ou superior (com Android SDK 33+ e Build Tools)
- `ANDROID_HOME` configurado

## Compilar APK em 5 passos

```bash
cd apps/android

# 1. Instala dependencias do Capacitor
npm install

# 2. Adiciona a plataforma Android (cria a pasta android/ com projeto Gradle)
npx cap add android

# 3. Sincroniza o config + assets
npx cap sync android

# 4. Gera o APK debug (chave debug auto-assinada)
cd android
./gradlew assembleDebug

# APK gerado em: android/app/build/outputs/apk/debug/app-debug.apk
```

Para um APK release assinado para a Play Store, gere uma keystore e configure
em `android/app/build.gradle`:

```bash
keytool -genkey -v -keystore campanha-al.keystore \
        -alias campanha -keyalg RSA -keysize 2048 -validity 10000
./gradlew assembleRelease
```

## Atalho sem compilar localmente

Use [PWABuilder.com](https://www.pwabuilder.com) - cole a URL do PWA, ele
gera um APK assinado em ~2 minutos. Util para entregas urgentes.

## Como o app funciona internamente

O `capacitor.config.json` define `server.url` apontando para o PWA hospedado.
O app abre uma WebView no fim do splash e carrega o sistema direto do servidor -
**nao precisa atualizar o APK toda vez que o sistema muda**, so quando alterar
o icone, splash, permissoes ou plugin nativo.

## Trocar o icone / splash

Substitua `resources/icon.png` (1024x1024) e `resources/splash.png` (2732x2732),
depois rode:

```bash
npm install -g @capacitor/assets
npx capacitor-assets generate --android
npx cap sync android
```

## Publicacao na Play Store

1. Gere um AAB (Android App Bundle) ao inves do APK:
   ```bash
   ./gradlew bundleRelease
   ```
2. Suba o `.aab` no Google Play Console (necessario conta Developer - US$ 25 unico).
3. Categoria sugerida: **Politica** ou **Negocios**.
