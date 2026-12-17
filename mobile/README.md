# MDMS Mobile

Flutter client for the MDMS Laravel REST API.

## Requirements

- Flutter stable 3.19+
- Android SDK or a supported browser for web development
- Laravel API running with HTTPS in production

## Run

```powershell
cd "C:\xampp\htdocs\motorcycle app\mobile"
flutter pub get
flutter run
```

Set `apiBaseUrl` in `lib/config.dart`. For Android Emulator use
`http://10.0.2.2:8000/api/v1`; for iOS Simulator use
`http://127.0.0.1:8000/api/v1`. Android may require cleartext HTTP
permission for local development.
