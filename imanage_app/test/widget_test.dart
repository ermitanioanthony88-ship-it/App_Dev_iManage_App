import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:imanage_app/screens/login_screen.dart';
import 'package:imanage_app/screens/register_screen.dart';
import 'package:imanage_app/services/api_service.dart';

void main() {
  testWidgets('login form validates required credentials', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: LoginScreen(
          apiService: ApiService(),
          onLoginSuccess: () {},
          onCreateAccount: () {},
        ),
      ),
    );

    await tester.tap(find.text('Sign in'));
    await tester.pump();

    expect(find.text('Enter your username or email.'), findsOneWidget);
    expect(find.text('Enter your password.'), findsOneWidget);
  });

  testWidgets('login offers property registration', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: LoginScreen(
          apiService: ApiService(),
          onLoginSuccess: () {},
          onCreateAccount: () {},
        ),
      ),
    );

    expect(find.text('PROPERTY MANAGER'), findsOneWidget);
    expect(find.text('Register your property'), findsOneWidget);
  });

  testWidgets('registration presents property and administrator setup', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        home: RegisterScreen(
          apiService: ApiService(),
          onRegistrationSuccess: () {},
          onBackToLogin: () {},
        ),
      ),
    );

    expect(find.text('Property information'), findsOneWidget);
    expect(find.text('Administrator account'), findsOneWidget);
    expect(find.text('Create property and administrator'), findsOneWidget);
  });
}
