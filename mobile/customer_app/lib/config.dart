/// App configuration.
///
/// Run against the E-KINAMBA API by giving its address:
///   flutter run --dart-define=API_BASE_URL=http://127.0.0.1:8099
///     - php -S (dev):             http://127.0.0.1:8099
///     - Android emulator -> host: http://10.0.2.2:8099
/// Without API_BASE_URL the app runs in design mode on sample data (any sign in works).
class AppConfig {
  static const String apiBaseUrl = String.fromEnvironment('API_BASE_URL', defaultValue: '');
  static bool get useApi => apiBaseUrl.isNotEmpty;

  static const String brandName = 'E-KINAMBA';
  static const String tagline = 'Book. We Pick. We Wash. We Deliver.';
}
