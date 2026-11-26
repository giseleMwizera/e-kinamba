import 'package:flutter/material.dart';

import 'app_state.dart';
import 'config.dart';
import 'screens/login_screen.dart';
import 'screens/home_screen.dart';

void main() {
  runApp(const EkinambaCustomerApp());
}

/// Brand palette.
const kBrand = Color(0xFF0EA5B5);
const kBrandDark = Color(0xFF04222F);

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
    return MaterialApp(
      title: '${AppConfig.brandName} — Customer',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: kBrand,
          primary: kBrand,
        ),
        scaffoldBackgroundColor: const Color(0xFFF5F7FA),
        inputDecorationTheme: const InputDecorationTheme(
          border: OutlineInputBorder(),
          filled: true,
          fillColor: Colors.white,
        ),
        filledButtonTheme: FilledButtonThemeData(
          style: FilledButton.styleFrom(
            minimumSize: const Size.fromHeight(50),
            backgroundColor: kBrand,
          ),
        ),
      ),
      home: ListenableBuilder(
        listenable: _state,
        builder: (context, _) {
          if (_state.loading) {
            return const Scaffold(body: Center(child: CircularProgressIndicator()));
          }
          return _state.isLoggedIn
              ? HomeScreen(state: _state)
              : LoginScreen(state: _state);
        },
      ),
    );
  }
}
