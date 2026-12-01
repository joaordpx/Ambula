import 'package:flutter/foundation.dart';

/// Endereço da API, num único lugar.
///
/// Por padrão escolhe pela plataforma (API rodando com `php artisan serve`):
/// - emulador Android: http://10.0.2.2:8000/api (10.0.2.2 é o host visto do emulador)
/// - web, desktop e simulador iOS: http://127.0.0.1:8000/api
///
/// Para outro endereço (ex.: celular físico na mesma rede), passe na execução:
///   flutter run --dart-define=API_BASE_URL=http://192.168.0.10:8000/api
class ApiConfig {
  ApiConfig._();

  static const String androidEmulatorUrl = 'http://10.0.2.2:8000/api';
  static const String localUrl = 'http://127.0.0.1:8000/api';

  static const String _override = String.fromEnvironment('API_BASE_URL');

  static String get baseUrl {
    if (_override.isNotEmpty) return _override;
    if (!kIsWeb && defaultTargetPlatform == TargetPlatform.android) {
      return androidEmulatorUrl;
    }
    return localUrl;
  }
}
