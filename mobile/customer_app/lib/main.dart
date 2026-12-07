import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'app_state.dart';
import 'config.dart';
import 'screens/login_screen.dart';
import 'screens/shell.dart';
import 'screens/welcome_screen.dart';
import 'ui/theme.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setSystemUIOverlayStyle(const SystemUiOverlayStyle(statusBarColor: Colors.transparent));
  runApp(const EkinambaCustomerApp());
}

class EkinambaCustomerApp extends StatefulWidget {
  const EkinambaCustomerApp({super.key});

  @override
  State<EkinambaCustomerApp> createState() => _EkinambaCustomerAppState();
}

class _EkinambaCustomerAppState extends State<EkinambaCustomerApp> {
  final AppState _state = AppState();

  @override
  void initState() {
    super.initState();
    _state.bootstrap();
  }

  @override
  Widget build(BuildContext context) {
    return AppScope(
      state: _state,
      child: MaterialApp(
        title: AppConfig.brandName,
        debugShowCheckedModeBanner: false,
        theme: ekTheme(),
        home: ListenableBuilder(
          listenable: _state,
          builder: (context, _) {
            final Widget page;
            if (_state.loading) {
              page = const Scaffold(key: ValueKey('load'), body: Center(child: CircularProgressIndicator(color: Ek.accent)));
            } else if (_state.signedIn) {
              page = const Shell(key: ValueKey('shell'));
            } else if (!_state.welcomed) {
              page = const WelcomeScreen(key: ValueKey('welcome'));
            } else {
              page = const LoginScreen(key: ValueKey('login'));
            }
            return AnimatedSwitcher(duration: const Duration(milliseconds: 350), child: page);
          },
        ),
      ),
    );
  }
}

/// Gives every screen the app state: AppScope.of(context).
class AppScope extends InheritedNotifier<AppState> {
  const AppScope({super.key, required AppState state, required super.child}) : super(notifier: state);

  static AppState of(BuildContext context) => context.dependOnInheritedWidgetOfExactType<AppScope>()!.notifier!;
  static AppState read(BuildContext context) => context.getInheritedWidgetOfExactType<AppScope>()!.notifier!;
}
