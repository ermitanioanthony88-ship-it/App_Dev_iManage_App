import 'package:flutter/material.dart';

import 'screens/dashboard_screen.dart';
import 'screens/login_screen.dart';
import 'screens/register_screen.dart';
import 'services/api_service.dart';

void main() {
  runApp(const MyApp());
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    final apiService = ApiService();

    return MaterialApp(
      title: 'iManage',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF176B68),
          primary: const Color(0xFF176B68),
          surface: Colors.white,
        ),
        scaffoldBackgroundColor: const Color(0xFFF4F7F7),
        useMaterial3: true,
        inputDecorationTheme: InputDecorationTheme(
          filled: true,
          fillColor: Colors.white,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(14),
            borderSide: const BorderSide(color: Color(0xFFDCE5E4)),
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(14),
            borderSide: const BorderSide(color: Color(0xFFDCE5E4)),
          ),
          focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(14),
            borderSide: const BorderSide(color: Color(0xFF176B68), width: 1.5),
          ),
        ),
      ),
      home: _AuthGate(apiService: apiService),
    );
  }
}

class _AuthGate extends StatefulWidget {
  const _AuthGate({required this.apiService});

  final ApiService apiService;

  @override
  State<_AuthGate> createState() => _AuthGateState();
}

class _AuthGateState extends State<_AuthGate> {
  bool _checkingSession = true;
  bool _authenticated = false;
  bool _registering = false;

  @override
  void initState() {
    super.initState();
    _restoreSession();
  }

  Future<void> _restoreSession() async {
    final token = await widget.apiService.readToken();
    if (!mounted) return;
    setState(() {
      _authenticated = token != null;
      _checkingSession = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    if (_checkingSession) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    if (!_authenticated) {
      if (_registering) {
        return RegisterScreen(
          apiService: widget.apiService,
          onRegistrationSuccess: () => setState(() {
            _authenticated = true;
            _registering = false;
          }),
          onBackToLogin: () => setState(() => _registering = false),
        );
      }
      return LoginScreen(
        apiService: widget.apiService,
        onLoginSuccess: () => setState(() => _authenticated = true),
        onCreateAccount: () => setState(() => _registering = true),
      );
    }

    return DashboardScreen(
      apiService: widget.apiService,
      onSignOut: () => setState(() => _authenticated = false),
    );
  }
}
