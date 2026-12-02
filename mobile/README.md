# Kathua Fresh POS — Android & iOS Mobile App

This directory contains the Capacitor native wrapper for Android (`android/`) and iOS (`ios/`).

## Server URL Configuration
Edit `capacitor.config.json` and update `server.url` to your live HTTPS domain (e.g. `https://pos.kathuafresh.com`) or your local Wi-Fi IP (`http://192.168.29.241:8000`), then run:

```bash
cd mobile
npm install
npx cap sync
```

## Build Android APK
Requires **Android Studio / Android SDK**:
```bash
npx cap open android
# Or via CLI once Android SDK is installed:
cd android && ./gradlew assembleDebug
```

## Build iOS App
Requires **Xcode** (Mac App Store) + CocoaPods:
```bash
npx cap open ios
```
