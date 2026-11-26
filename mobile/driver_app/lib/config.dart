/// Driver app configuration. Point at the running E-KINAMBA backend.
class AppConfig {
  static const String apiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://localhost:8888/ekinamba/backend/public',
  );
  static const String brandName = 'E-KINAMBA Driver';
}
