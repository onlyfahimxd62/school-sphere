# School Sphere — Mobile (Flutter)

Companion mobile app for parents and students. Targets the same backend
as the web product and authenticates via Sanctum personal-access tokens.

## Requirements

- Flutter **3.24+** (Dart 3.5+)
- Android Studio / Xcode for signing & device deploys

## Getting Started

```bash
cd mobile
flutter pub get
flutter run --dart-define=API_BASE=https://schoolsphere.example.com
```

## Architecture

- `lib/api/api_client.dart` — Dio + Sanctum bearer token + secure storage.
- `lib/api/auth_api.dart` — login / logout / me.
- `lib/api/student_api.dart` — children, attendance, marks, fees, routines, notices, events.
- `lib/screens/` — login + home + module screens.
- `lib/state/` — Riverpod providers.
- Push notifications are handled via Firebase Cloud Messaging; tokens
  are uploaded via `POST /api/v1/devices/push-token`.

## Building Release APKs

```bash
flutter build apk --release --split-per-abi \
  --dart-define=API_BASE=https://schoolsphere.example.com
```
