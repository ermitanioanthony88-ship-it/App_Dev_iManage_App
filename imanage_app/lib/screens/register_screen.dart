import 'package:flutter/material.dart';

import '../services/api_service.dart';

class RegisterScreen extends StatefulWidget {
  const RegisterScreen({
    required this.apiService,
    required this.onRegistrationSuccess,
    required this.onBackToLogin,
    super.key,
  });

  final ApiService apiService;
  final VoidCallback onRegistrationSuccess;
  final VoidCallback onBackToLogin;

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _formKey = GlobalKey<FormState>();
  final _controllers = <String, TextEditingController>{
    'property_name': TextEditingController(),
    'property_email': TextEditingController(),
    'property_phone': TextEditingController(),
    'city': TextEditingController(),
    'province': TextEditingController(),
    'address': TextEditingController(),
    'first_name': TextEditingController(),
    'last_name': TextEditingController(),
    'username': TextEditingController(),
    'email': TextEditingController(),
    'password': TextEditingController(),
    'password_confirmation': TextEditingController(),
  };
  String _propertyType = 'HOTEL';
  bool _isLoading = false;
  bool _obscurePassword = true;
  String? _errorMessage;

  @override
  void dispose() {
    for (final controller in _controllers.values) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    final fields = {
      for (final entry in _controllers.entries)
        entry.key: entry.value.text.trim(),
      'property_type': _propertyType,
    };

    try {
      await widget.apiService.register(fields);
      if (mounted) widget.onRegistrationSuccess();
    } on ApiException catch (error) {
      if (mounted) setState(() => _errorMessage = error.message);
    } catch (_) {
      if (mounted) {
        setState(() => _errorMessage = 'Unable to register. Please try again.');
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  String? _required(String? value, String label) {
    return value == null || value.trim().isEmpty ? 'Enter $label.' : null;
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Scaffold(
      appBar: AppBar(
        leading: IconButton(
          onPressed: _isLoading ? null : widget.onBackToLogin,
          icon: const Icon(Icons.arrow_back),
          tooltip: 'Back to sign in',
        ),
        title: const Text('Create account'),
      ),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(20, 8, 20, 28),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 560),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text(
                      'PROPERTY MANAGER',
                      style: theme.textTheme.labelSmall?.copyWith(
                        letterSpacing: 1.8,
                        fontWeight: FontWeight.w700,
                        color: theme.colorScheme.primary,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      'Set up your workspace',
                      style: theme.textTheme.headlineSmall?.copyWith(
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      'Create your property and its first administrator account.',
                      style: theme.textTheme.bodyMedium?.copyWith(
                        color: theme.colorScheme.onSurfaceVariant,
                      ),
                    ),
                    const SizedBox(height: 22),
                    _sectionHeading('Property information'),
                    const SizedBox(height: 12),
                    _textField(
                      'property_name',
                      'Property name',
                      required: true,
                    ),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<String>(
                      initialValue: _propertyType,
                      decoration: const InputDecoration(
                        labelText: 'Property type',
                        prefixIcon: Icon(Icons.apartment_outlined),
                      ),
                      items: const [
                        DropdownMenuItem(value: 'HOTEL', child: Text('Hotel')),
                        DropdownMenuItem(
                          value: 'DORMITORY',
                          child: Text('Dormitory'),
                        ),
                        DropdownMenuItem(
                          value: 'PENSION_HOUSE',
                          child: Text('Pension house'),
                        ),
                        DropdownMenuItem(
                          value: 'BOARDING_HOUSE',
                          child: Text('Boarding house'),
                        ),
                        DropdownMenuItem(
                          value: 'RENTAL_SPACE',
                          child: Text('Rental space'),
                        ),
                        DropdownMenuItem(value: 'OTHER', child: Text('Other')),
                      ],
                      onChanged: _isLoading
                          ? null
                          : (value) {
                              if (value != null) {
                                setState(() => _propertyType = value);
                              }
                            },
                    ),
                    const SizedBox(height: 12),
                    _textField(
                      'property_email',
                      'Property email (optional)',
                      keyboardType: TextInputType.emailAddress,
                    ),
                    const SizedBox(height: 12),
                    _textField(
                      'property_phone',
                      'Property phone (optional)',
                      keyboardType: TextInputType.phone,
                    ),
                    const SizedBox(height: 12),
                    _textField('address', 'Street address (optional)'),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(child: _textField('city', 'City (optional)')),
                        const SizedBox(width: 12),
                        Expanded(
                          child: _textField('province', 'Province (optional)'),
                        ),
                      ],
                    ),
                    const SizedBox(height: 24),
                    _sectionHeading('Administrator account'),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: _textField(
                            'first_name',
                            'First name',
                            required: true,
                            textCapitalization: TextCapitalization.words,
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: _textField(
                            'last_name',
                            'Last name',
                            required: true,
                            textCapitalization: TextCapitalization.words,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    _textField(
                      'username',
                      'Username',
                      required: true,
                      autofillHints: const [AutofillHints.newUsername],
                    ),
                    const SizedBox(height: 12),
                    _textField(
                      'email',
                      'Administrator email',
                      required: true,
                      keyboardType: TextInputType.emailAddress,
                      autofillHints: const [AutofillHints.email],
                    ),
                    const SizedBox(height: 12),
                    _passwordField(
                      'password',
                      'Password (at least 10 characters)',
                      validator: (value) {
                        if (value == null || value.isEmpty) {
                          return 'Enter a password.';
                        }
                        if (value.length < 10) {
                          return 'Use at least 10 characters.';
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: 12),
                    _passwordField(
                      'password_confirmation',
                      'Confirm password',
                      validator: (value) {
                        if (value == null || value.isEmpty) {
                          return 'Confirm your password.';
                        }
                        if (value != _controllers['password']!.text) {
                          return 'Passwords do not match.';
                        }
                        return null;
                      },
                    ),
                    if (_errorMessage != null) ...[
                      const SizedBox(height: 16),
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: theme.colorScheme.errorContainer,
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Text(
                          _errorMessage!,
                          style: TextStyle(
                            color: theme.colorScheme.onErrorContainer,
                          ),
                        ),
                      ),
                    ],
                    const SizedBox(height: 20),
                    FilledButton(
                      onPressed: _isLoading ? null : _submit,
                      style: FilledButton.styleFrom(
                        minimumSize: const Size.fromHeight(54),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                        ),
                      ),
                      child: _isLoading
                          ? const SizedBox(
                              height: 22,
                              width: 22,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: Colors.white,
                              ),
                            )
                          : const Text('Create property and administrator'),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _sectionHeading(String text) {
    return Text(
      text,
      style: Theme.of(context).textTheme.titleMedium
          ?.copyWith(fontWeight: FontWeight.w700),
    );
  }

  Widget _textField(
    String key,
    String label, {
    bool required = false,
    TextInputType? keyboardType,
    TextCapitalization textCapitalization = TextCapitalization.none,
    Iterable<String>? autofillHints,
  }) {
    return TextFormField(
      controller: _controllers[key],
      keyboardType: keyboardType,
      textCapitalization: textCapitalization,
      autofillHints: autofillHints,
      enabled: !_isLoading,
      decoration: InputDecoration(labelText: label),
      validator: required ? (value) => _required(value, label) : null,
    );
  }

  Widget _passwordField(
    String key,
    String label, {
    required String? Function(String?) validator,
  }) {
    return TextFormField(
      controller: _controllers[key],
      enabled: !_isLoading,
      obscureText: _obscurePassword,
      autofillHints: const [AutofillHints.newPassword],
      decoration: InputDecoration(
        labelText: label,
        suffixIcon: IconButton(
          onPressed: () {
            setState(() => _obscurePassword = !_obscurePassword);
          },
          icon: Icon(
            _obscurePassword
                ? Icons.visibility_outlined
                : Icons.visibility_off_outlined,
          ),
        ),
      ),
      validator: validator,
    );
  }
}
