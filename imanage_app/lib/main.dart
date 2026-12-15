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
  Widget build(BuildContext context) => const _AppRoot();
}

class _AppRoot extends StatefulWidget {
  const _AppRoot();

  @override
  State<_AppRoot> createState() => _AppRootState();
}

class _AppRootState extends State<_AppRoot> {
  late final ApiService _apiService = ApiService();
  ThemeMode _themeMode = ThemeMode.system;

  @override
  void initState() {
    super.initState();
    _restoreTheme();
  }

  Future<void> _restoreTheme() async {
    try {
      final savedMode = await _apiService.readThemeMode();
      if (!mounted) return;
      setState(() {
        _themeMode = switch (savedMode) {
          'light' => ThemeMode.light,
          'dark' => ThemeMode.dark,
          _ => ThemeMode.system,
        };
      });
    } catch (error) {
      debugPrint('Could not restore appearance preference: $error');
    }
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'iManage',
      debugShowCheckedModeBanner: false,
      theme: _buildTheme(Brightness.light),
      darkTheme: _buildTheme(Brightness.dark),
      themeMode: _themeMode,
      home: _AuthGate(
        apiService: _apiService,
        themeMode: _themeMode,
        onThemeModeChanged: (mode) => setState(() => _themeMode = mode),
      ),
    );
  }

  ThemeData _buildTheme(Brightness brightness) {
    final isLight = brightness == Brightness.light;
    return ThemeData(
      colorScheme: ColorScheme.fromSeed(
        seedColor: const Color(0xFF176B68),
        brightness: brightness,
        primary: const Color(0xFF176B68),
        surface: isLight ? Colors.white : const Color(0xFF151F1F),
      ),
      scaffoldBackgroundColor:
          isLight ? const Color(0xFFF4F7F7) : const Color(0xFF101818),
      useMaterial3: true,
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: isLight ? Colors.white : const Color(0xFF202C2C),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: BorderSide(
            color: isLight
                ? const Color(0xFFDCE5E4)
                : const Color(0xFF394747),
          ),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: BorderSide(
            color: isLight
                ? const Color(0xFFDCE5E4)
                : const Color(0xFF394747),
          ),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(
            color: Color(0xFF176B68),
            width: 1.5,
          ),
        ),
      ),
    );
  }
}

class _AuthGate extends StatefulWidget {
  const _AuthGate({
    required this.apiService,
    required this.themeMode,
    required this.onThemeModeChanged,
  });

  final ApiService apiService;
  final ThemeMode themeMode;
  final ValueChanged<ThemeMode> onThemeModeChanged;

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
      themeMode: widget.themeMode,
      onThemeModeChanged: widget.onThemeModeChanged,
      onSignOut: () => setState(() => _authenticated = false),
    );
  }
}
