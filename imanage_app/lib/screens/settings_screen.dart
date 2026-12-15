import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../config/api_config.dart';
import '../models/user_profile.dart';
import '../services/api_service.dart';

class SettingsScreen extends StatefulWidget {
  const SettingsScreen({
    required this.apiService,
    required this.themeMode,
    required this.onThemeModeChanged,
    required this.onUnauthorized,
    required this.onSaved,
    super.key,
  });

  final ApiService apiService;
  final ThemeMode themeMode;
  final ValueChanged<ThemeMode> onThemeModeChanged;
  final Future<void> Function() onUnauthorized;
  final Future<void> Function() onSaved;

  @override
  State<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends State<SettingsScreen> {
  static const _propertyTypes = [
    'HOTEL',
    'DORMITORY',
    'PENSION_HOUSE',
    'BOARDING_HOUSE',
    'RENTAL_SPACE',
    'OTHER',
  ];

  final _profileFormKey = GlobalKey<FormState>();
  final _propertyFormKey = GlobalKey<FormState>();
  final Map<String, TextEditingController> _controllers = {};
  UserProfile? _user;
  Map<String, dynamic> _property = const {};
  String _propertyType = _propertyTypes.first;
  bool _loading = true;
  bool _savingProfile = false;
  bool _savingProperty = false;
  String? _selectedPhotoPath;
  bool _removeProfilePhoto = false;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    for (final field in const [
      'first_name',
      'last_name',
      'email',
      'phone',
      'property_name',
      'description',
      'property_email',
      'property_phone',
      'address',
      'city',
      'province',
      'country',
      'postal_code',
      'timezone',
      'currency',
    ]) {
      _controllers[field] = TextEditingController();
    }
    _load();
  }

  @override
  void dispose() {
    for (final controller in _controllers.values) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _errorMessage = null;
    });
    try {
      final userFuture = widget.apiService.getCurrentUser();
      final propertyFuture = widget.apiService.getSettings();
      final user = await userFuture;
      final property = await propertyFuture;
      if (!mounted) return;
      _user = user;
      _property = property;
      _selectedPhotoPath = null;
      _removeProfilePhoto = false;
      _propertyType = _propertyTypes.contains(property['property_type'])
          ? '${property['property_type']}'
          : _propertyTypes.first;
      _setControllerValues(user, property);
      setState(() => _loading = false);
    } on ApiException catch (error) {
      if (error.statusCode == 401) {
        await widget.onUnauthorized();
        return;
      }
      if (mounted) {
        setState(() {
          _errorMessage = error.message;
          _loading = false;
        });
      }
    } catch (error) {
      if (mounted) {
        setState(() {
          _errorMessage = 'Unable to load settings: $error';
          _loading = false;
        });
      }
    }
  }

  void _setControllerValues(UserProfile user, Map<String, dynamic> property) {
    _controllers['first_name']!.text = user.firstName;
    _controllers['last_name']!.text = user.lastName;
    _controllers['email']!.text = user.email;
    _controllers['phone']!.text = user.phone;
    _controllers['property_name']!.text = '${property['property_name'] ?? ''}';
    _controllers['description']!.text = '${property['description'] ?? ''}';
    _controllers['property_email']!.text = '${property['email'] ?? ''}';
    _controllers['property_phone']!.text = '${property['phone'] ?? ''}';
    _controllers['address']!.text = '${property['address'] ?? ''}';
    _controllers['city']!.text = '${property['city'] ?? ''}';
    _controllers['province']!.text = '${property['province'] ?? ''}';
    _controllers['country']!.text = '${property['country'] ?? 'Philippines'}';
    _controllers['postal_code']!.text = '${property['postal_code'] ?? ''}';
    _controllers['timezone']!.text = '${property['timezone'] ?? ''}';
    _controllers['currency']!.text = '${property['currency'] ?? 'PHP'}';
  }

  String _text(String key) => _controllers[key]!.text.trim();

  Future<void> _saveProfile() async {
    if (!_profileFormKey.currentState!.validate()) return;
    setState(() {
      _savingProfile = true;
      _errorMessage = null;
    });
    try {
      final user = await widget.apiService.updateProfile(
        {
          'first_name': _text('first_name'),
          'last_name': _text('last_name'),
          'email': _text('email'),
          'phone': _text('phone'),
        },
        photoPath: _selectedPhotoPath,
        removeProfilePhoto: _removeProfilePhoto,
      );
      if (!mounted) return;
      setState(() {
        _user = user;
        _selectedPhotoPath = null;
        _removeProfilePhoto = false;
      });
      _showMessage('Profile updated.');
      await widget.onSaved();
    } on ApiException catch (error) {
      if (error.statusCode == 401) {
        await widget.onUnauthorized();
        return;
      }
      if (mounted) _showMessage(error.message, isError: true);
    } catch (error) {
      if (mounted) {
        _showMessage('Unable to save profile: $error', isError: true);
      }
    } finally {
      if (mounted) setState(() => _savingProfile = false);
    }
  }

  Future<void> _pickProfilePhoto() async {
    try {
      final selected = await ImagePicker().pickImage(
        source: ImageSource.gallery,
        maxWidth: 2048,
        maxHeight: 2048,
        imageQuality: 85,
      );
      if (selected == null || !mounted) return;
      if (await File(selected.path).length() > 2 * 1024 * 1024) {
        _showMessage('Choose an image smaller than 2 MB.', isError: true);
        return;
      }
      setState(() {
        _selectedPhotoPath = selected.path;
        _removeProfilePhoto = false;
      });
    } catch (error) {
      if (mounted) {
        _showMessage('Unable to select a profile photo: $error', isError: true);
      }
    }
  }

  void _removeSelectedPhoto() {
    setState(() {
      _selectedPhotoPath = null;
      _removeProfilePhoto = true;
    });
  }

  Future<void> _saveProperty() async {
    if (!_propertyFormKey.currentState!.validate()) return;
    setState(() {
      _savingProperty = true;
      _errorMessage = null;
    });
    try {
      await widget.apiService.updateSettings({
        'property_name': _text('property_name'),
        'property_type': _propertyType,
        'description': _text('description'),
        'email': _text('property_email'),
        'phone': _text('property_phone'),
        'address': _text('address'),
        'city': _text('city'),
        'province': _text('province'),
        'country': _text('country'),
        'postal_code': _text('postal_code'),
        'timezone': _text('timezone'),
        'currency': _text('currency').toUpperCase(),
        'settings': _property['settings'] is Map
            ? _property['settings']
            : const <String, dynamic>{},
      });
      if (!mounted) return;
      _property = await widget.apiService.getSettings();
      _setControllerValues(_user!, _property);
      _showMessage('Property details updated.');
      await widget.onSaved();
      if (mounted) setState(() {});
    } on ApiException catch (error) {
      if (error.statusCode == 401) {
        await widget.onUnauthorized();
        return;
      }
      if (mounted) _showMessage(error.message, isError: true);
    } catch (error) {
      if (mounted) {
        _showMessage('Unable to save property details: $error', isError: true);
      }
    } finally {
      if (mounted) setState(() => _savingProperty = false);
    }
  }

  void _changeTheme(ThemeMode? mode) {
    if (mode == null) return;
    widget.onThemeModeChanged(mode);
    widget.apiService.saveThemeMode(mode.name).catchError((Object error) {
      if (mounted) {
        _showMessage(
          'Unable to save appearance preference: $error',
          isError: true,
        );
      }
    });
  }

  void _showMessage(String message, {bool isError = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text(message),
          backgroundColor: isError ? Theme.of(context).colorScheme.error : null,
        ),
      );
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_errorMessage != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(_errorMessage!, textAlign: TextAlign.center),
              const SizedBox(height: 12),
              OutlinedButton.icon(
                onPressed: _load,
                icon: const Icon(Icons.refresh),
                label: const Text('Try again'),
              ),
            ],
          ),
        ),
      );
    }

    return ListView(
      padding: const EdgeInsets.fromLTRB(20, 24, 20, 32),
      children: [
        Text(
          'Settings',
          style: Theme.of(context).textTheme.headlineSmall
              ?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 4),
        Text(
          'Personalize your workspace and keep your property details current.',
          style: Theme.of(context).textTheme.bodyMedium
              ?.copyWith(color: Theme.of(context).colorScheme.onSurfaceVariant),
        ),
        const SizedBox(height: 20),
        _SettingsSection(
          icon: Icons.palette_outlined,
          title: 'Appearance',
          subtitle: 'Choose how iManage looks on this device.',
          child: DropdownButtonFormField<ThemeMode>(
            initialValue: widget.themeMode,
            decoration: const InputDecoration(labelText: 'Color theme'),
            items: const [
              DropdownMenuItem(
                value: ThemeMode.system,
                child: Text('Use device setting'),
              ),
              DropdownMenuItem(value: ThemeMode.light, child: Text('Light')),
              DropdownMenuItem(value: ThemeMode.dark, child: Text('Dark')),
            ],
            onChanged: _changeTheme,
          ),
        ),
        const SizedBox(height: 16),
        _SettingsSection(
          icon: Icons.person_outline,
          title: 'Your profile',
          subtitle:
              'Update the name and contact details shown in your workspace.',
          child: Form(
            key: _profileFormKey,
            child: Column(
              children: [
                Builder(
                  builder: (context) {
                    final photo = _user?.profilePhoto;
                    final ImageProvider<Object>? image =
                        _selectedPhotoPath != null
                        ? FileImage(File(_selectedPhotoPath!))
                        : photo != null && !_removeProfilePhoto
                        ? NetworkImage(
                            '${ApiConfig.baseUrl}/${photo.replaceFirst(RegExp(r'^/+'), '')}',
                          )
                        : null;
                    return CircleAvatar(
                      radius: 32,
                      backgroundColor: Theme.of(context)
                          .colorScheme
                          .primaryContainer,
                      backgroundImage: image,
                      child: image == null
                          ? Text(
                              (_user?.firstName.isNotEmpty ?? false)
                                  ? _user!.firstName
                                        .substring(0, 1)
                                        .toUpperCase()
                                  : '?',
                              style: Theme.of(context).textTheme.headlineSmall,
                            )
                          : null,
                    );
                  },
                ),
                const SizedBox(height: 8),
                Align(
                  alignment: Alignment.centerLeft,
                  child: Wrap(
                    spacing: 8,
                    children: [
                      TextButton.icon(
                        onPressed: _savingProfile ? null : _pickProfilePhoto,
                        icon: const Icon(Icons.add_a_photo_outlined),
                        label: const Text('Change photo'),
                      ),
                      if ((_user?.profilePhoto != null) ||
                          _selectedPhotoPath != null)
                        TextButton.icon(
                          onPressed: _savingProfile
                              ? null
                              : _removeSelectedPhoto,
                          icon: const Icon(Icons.delete_outline),
                          label: const Text('Remove'),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
                _input('first_name', 'First name', required: true),
                _input('last_name', 'Last name', required: true),
                _input('email', 'Email', required: true, email: true),
                _input('phone', 'Phone'),
                const SizedBox(height: 4),
                Align(
                  alignment: Alignment.centerLeft,
                  child: FilledButton.icon(
                    onPressed: _savingProfile ? null : _saveProfile,
                    icon: const Icon(Icons.save_outlined),
                    label: const Text('Save profile'),
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 16),
        _SettingsSection(
          icon: Icons.apartment_outlined,
          title: 'Property information',
          subtitle: 'These details identify your hotel or accommodation.',
          child: Form(
            key: _propertyFormKey,
            child: Column(
              children: [
                _input('property_name', 'Property name', required: true),
                DropdownButtonFormField<String>(
                  initialValue: _propertyType,
                  decoration: const InputDecoration(labelText: 'Property type'),
                  items: _propertyTypes
                      .map(
                        (type) => DropdownMenuItem(
                          value: type,
                          child: Text(_humanize(type)),
                        ),
                      )
                      .toList(),
                  onChanged: _savingProperty
                      ? null
                      : (value) {
                          if (value != null) {
                            setState(() => _propertyType = value);
                          }
                        },
                ),
                _input('property_email', 'Property email', email: true),
                _input('property_phone', 'Property phone'),
                _input('city', 'City'),
                _input('province', 'Province'),
                _input('country', 'Country'),
                _input('postal_code', 'Postal code'),
                _input('currency', 'Currency code', required: true),
                _input('timezone', 'Timezone'),
                _input('address', 'Street address', multiline: true),
                _input('description', 'Description', multiline: true),
                const SizedBox(height: 4),
                Align(
                  alignment: Alignment.centerLeft,
                  child: FilledButton.icon(
                    onPressed: _savingProperty ? null : _saveProperty,
                    icon: const Icon(Icons.save_outlined),
                    label: const Text('Save property details'),
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _input(
    String key,
    String label, {
    bool required = false,
    bool email = false,
    bool multiline = false,
  }) {
    const profileFields = {'first_name', 'last_name', 'email', 'phone'};
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: TextFormField(
        controller: _controllers[key],
        enabled: profileFields.contains(key)
            ? !_savingProfile
            : !_savingProperty,
        keyboardType: email ? TextInputType.emailAddress : null,
        maxLines: multiline ? 3 : 1,
        decoration: InputDecoration(labelText: label),
        validator: (value) {
          final text = value?.trim() ?? '';
          if (required && text.isEmpty) return 'Enter ${label.toLowerCase()}.';
          if (email &&
              text.isNotEmpty &&
              !RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(text)) {
            return 'Enter a valid email address.';
          }
          if (key == 'currency' && !RegExp(r'^[A-Za-z]{3}$').hasMatch(text)) {
            return 'Enter a three-letter currency code.';
          }
          return null;
        },
      ),
    );
  }

  static String _humanize(String value) => value
      .toLowerCase()
      .split('_')
      .map((part) {
        if (part.isEmpty) return part;
        return '${part[0].toUpperCase()}${part.substring(1)}';
      })
      .join(' ');
}

class _SettingsSection extends StatelessWidget {
  const _SettingsSection({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.child,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(icon, color: Theme.of(context).colorScheme.primary),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        title,
                        style: Theme.of(context).textTheme.titleMedium
                            ?.copyWith(fontWeight: FontWeight.w700),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        subtitle,
                        style: Theme.of(context).textTheme.bodySmall?.copyWith(
                          color: Theme.of(context).colorScheme.onSurfaceVariant,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            child,
          ],
        ),
      ),
    );
  }
}
