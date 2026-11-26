/// App configuration.
///
/// Point this at your running E-KINAMBA backend (the public/ directory).
///   - MAMP Apache:              http://localhost:8888/ekinamba/backend/public
///   - php -S (dev):             http://localhost:8099
///   - Android emulator -> host: http://10.0.2.2:8888/ekinamba/backend/public
class AppConfig {
  static const String apiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://localhost:8888/ekinamba/backend/public',
  );

  static const String brandName = 'E-KINAMBA';
  static const String tagline = 'Book. We Pick. We Wash. We Deliver.';
}
