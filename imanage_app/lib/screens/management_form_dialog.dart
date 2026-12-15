import 'package:flutter/material.dart';

import '../services/api_service.dart';

class _Option {
  const _Option(this.value, this.label);

  final String value;
  final String label;
}

class _Field {
  const _Field(
    this.name,
    this.label, {
    this.required = false,
    this.options = const [],
    this.initialValue,
    this.multiline = false,
    this.numeric = false,
    this.integer = false,
    this.date = false,
  });

  final String name;
  final String label;
  final bool required;
  final List<_Option> options;
  final String? initialValue;
  final bool multiline;
  final bool numeric;
  final bool integer;
  final bool date;

  bool get isSelect =>
      options.isNotEmpty ||
      const {
        'room_type_id',
        'building_id',
        'floor_id',
        'room_id',
        'guest_id',
        'unit_id',
        'assigned_to',
        'category_id',
      }.contains(name);
}

class ManagementFormDialog extends StatefulWidget {
  const ManagementFormDialog({
    required this.apiService,
    required this.section,
    this.record,
    this.maintenanceRole = false,
    super.key,
  });

  final ApiService apiService;
  final String section;
  final Map<String, dynamic>? record;
  final bool maintenanceRole;

  static Future<bool> show(
    BuildContext context, {
    required ApiService apiService,
    required String section,
    Map<String, dynamic>? record,
    bool maintenanceRole = false,
  }) async {
    return await showDialog<bool>(
          context: context,
          barrierDismissible: false,
          builder: (_) => ManagementFormDialog(
            apiService: apiService,
            section: section,
            record: record,
            maintenanceRole: maintenanceRole,
          ),
        ) ??
        false;
  }

  @override
  State<ManagementFormDialog> createState() => _ManagementFormDialogState();
}

class _ManagementFormDialogState extends State<ManagementFormDialog> {
  final _formKey = GlobalKey<FormState>();
  final Map<String, TextEditingController> _controllers = {};
  final Map<String, String?> _values = {};
  final Map<String, List<_Option>> _options = {};
  final Map<String, bool> _toggles = {};
  List<_Field> _fields = const [];
  bool _loading = true;
  bool _saving = false;
  String? _errorMessage;

  bool get _editing => widget.record != null;

  String get _label => switch (widget.section) {
    'rooms' => 'room',
    'room-types' => 'room type',
    'units' => 'unit',
    'locations' || 'buildings' => 'building',
    'floors' => 'floor',
    'guests' => 'guest',
    'reservations' => 'reservation',
    'housekeeping' => 'housekeeping task',
    'maintenance' => 'maintenance request',
    'expenses' => 'expense',
    'expense-categories' => 'expense category',
    _ => 'record',
  };

  @override
  void initState() {
    super.initState();
    _loadOptions();
  }

  @override
  void dispose() {
    for (final controller in _controllers.values) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _loadOptions() async {
    try {
      switch (widget.section) {
        case 'rooms':
          final results = await Future.wait([
            widget.apiService.getManagementList('room-types'),
            widget.apiService.getManagementList('buildings'),
            widget.apiService.getManagementList('floors'),
          ]);
          _options['room_type_id'] = results[0]
              .map(
                (item) => _Option(
                  '${item['room_type_id']}',
                  '${item['type_name'] ?? 'Room type'}',
                ),
              )
              .toList();
          _options['building_id'] = [
            const _Option('', 'No building'),
            ...results[1].map(
              (item) => _Option(
                '${item['building_id']}',
                '${item['building_name'] ?? 'Building'}',
              ),
            ),
          ];
          _options['floor_id'] = [
            const _Option('', 'No floor'),
            ...results[2].map(
              (item) => _Option(
                '${item['floor_id']}',
                '${item['building_name'] ?? ''} · ${item['floor_name'] ?? 'Floor'}',
              ),
            ),
          ];
          break;
        case 'units':
          final rooms = await widget.apiService.getManagementList('rooms');
          _options['room_id'] = rooms
              .map(
                (item) => _Option(
                  '${item['room_id']}',
                  'Room ${item['room_number'] ?? ''}',
                ),
              )
              .toList();
          break;
        case 'reservations':
          final results = await Future.wait([
            widget.apiService.getManagementList('guests'),
            widget.apiService.getManagementList('units'),
          ]);
          _options['guest_id'] = results[0]
              .map(
                (item) => _Option(
                  '${item['guest_id']}',
                  '${item['first_name'] ?? ''} ${item['last_name'] ?? ''}'
                      .trim(),
                ),
              )
              .toList();
          _options['unit_id'] = results[1]
              .map(
                (item) => _Option(
                  '${item['unit_id']}',
                  'Room ${item['room_number'] ?? ''} · ${item['unit_code'] ?? ''}',
                ),
              )
              .toList();
          break;
        case 'housekeeping':
        case 'maintenance':
          final rooms = await widget.apiService.getManagementList('rooms');
          final staff = widget.maintenanceRole
              ? <Map<String, dynamic>>[]
              : await widget.apiService.getStaff();
          _options['room_id'] = rooms
              .map(
                (item) => _Option(
                  '${item['room_id']}',
                  'Room ${item['room_number'] ?? ''}',
                ),
              )
              .toList();
          _options['assigned_to'] = [
            const _Option('', 'Unassigned'),
            ...staff.map(
              (item) => _Option(
                '${item['user_id']}',
                '${item['first_name'] ?? ''} ${item['last_name'] ?? ''}'.trim(),
              ),
            ),
          ];
          break;
        case 'floors':
          final buildings = await widget.apiService.getManagementList(
            'buildings',
          );
          _options['building_id'] = buildings
              .map(
                (item) => _Option(
                  '${item['building_id']}',
                  '${item['building_name'] ?? 'Building'}',
                ),
              )
              .toList();
          break;
        case 'expenses':
          final categories = await widget.apiService.getManagementList(
            'expense-categories',
          );
          final selectedCategoryId = '${widget.record?['category_id'] ?? ''}';
          _options['category_id'] = categories
              .where(
                (item) =>
                    item['is_active'] == 1 ||
                    item['is_active'] == '1' ||
                    '${item['category_id']}' == selectedCategoryId,
              )
              .map(
                (item) => _Option(
                  '${item['category_id']}',
                  '${item['category_name'] ?? 'Category'}',
                ),
              )
              .toList();
          break;
      }

      _fields = _fieldSpecs();
      for (final field in _fields) {
        final value = widget.record?[field.name] ?? field.initialValue ?? '';
        if (field.isSelect) {
          _values[field.name] = value.toString();
        } else if (field.name == 'is_active') {
          _toggles[field.name] =
              value == 1 || value == '1' || value == true || value == '';
        } else {
          _controllers[field.name] = TextEditingController(
            text: _formatValue(field, value),
          );
        }
      }
      if (mounted) setState(() => _loading = false);
    } on ApiException catch (error) {
      if (mounted) {
        setState(() {
          _errorMessage = error.message;
          _loading = false;
        });
      }
    } catch (error) {
      if (mounted) {
        setState(() {
          _errorMessage = 'Unable to load form options: $error';
          _loading = false;
        });
      }
    }
  }

  String _formatValue(_Field field, dynamic value) {
    if (value == null) return '';
    final text = '$value';
    if (field.date) return text.replaceFirst('T', ' ').split('.').first;
    return text;
  }

  List<_Field> _fieldSpecs() {
    if (widget.maintenanceRole && widget.section == 'housekeeping') {
      return [
        const _Field(
          'task_status',
          'Task status',
          options: [
            _Option('PENDING', 'Pending'),
            _Option('IN_PROGRESS', 'In progress'),
            _Option('COMPLETED', 'Completed'),
          ],
        ),
        const _Field('notes', 'Work notes', multiline: true),
      ];
    }
    if (widget.maintenanceRole && widget.section == 'maintenance') {
      return [
        const _Field(
          'maintenance_status',
          'Request status',
          options: [
            _Option('REPORTED', 'Reported'),
            _Option('IN_PROGRESS', 'In progress'),
            _Option('ON_HOLD', 'On hold'),
            _Option('COMPLETED', 'Completed'),
          ],
        ),
      ];
    }
    const rates = [
      _Option('HOURLY', 'Hourly'),
      _Option('DAILY', 'Daily'),
      _Option('WEEKLY', 'Weekly'),
      _Option('MONTHLY', 'Monthly'),
      _Option('YEARLY', 'Yearly'),
    ];
    const priorities = [
      _Option('LOW', 'Low'),
      _Option('NORMAL', 'Normal'),
      _Option('HIGH', 'High'),
      _Option('URGENT', 'Urgent'),
    ];
    const roomStatuses = [
      _Option('AVAILABLE', 'Available'),
      _Option('OCCUPIED', 'Occupied'),
      _Option('RESERVED', 'Reserved'),
      _Option('DIRTY', 'Dirty'),
      _Option('CLEANING', 'Cleaning'),
      _Option('MAINTENANCE', 'Maintenance'),
      _Option('INACTIVE', 'Inactive'),
    ];
    const taskStatuses = [
      _Option('PENDING', 'Pending'),
      _Option('IN_PROGRESS', 'In progress'),
      _Option('COMPLETED', 'Completed'),
      _Option('CANCELLED', 'Cancelled'),
    ];

    return switch (widget.section) {
      'rooms' => [
        _Field('room_number', 'Room number', required: true),
        _Field(
          'room_type_id',
          'Room type',
          required: true,
          options: _options['room_type_id'] ?? const [],
        ),
        _Field(
          'building_id',
          'Building',
          options: _options['building_id'] ?? const [],
        ),
        _Field('floor_id', 'Floor', options: _options['floor_id'] ?? const []),
        const _Field('room_name', 'Room name'),
        const _Field('description', 'Description', multiline: true),
        const _Field(
          'capacity',
          'Capacity',
          required: true,
          integer: true,
          initialValue: '1',
        ),
        _Field(
          'room_status',
          'Status',
          options: roomStatuses,
          initialValue: 'AVAILABLE',
        ),
      ],
      'room-types' => [
        const _Field('type_name', 'Type name', required: true),
        const _Field('description', 'Description', multiline: true),
        const _Field(
          'default_capacity',
          'Default capacity',
          integer: true,
          initialValue: '1',
        ),
        const _Field(
          'base_rate',
          'Base rate',
          numeric: true,
          initialValue: '0',
        ),
        const _Field(
          'rate_duration',
          'Rate duration',
          options: rates,
          initialValue: 'DAILY',
        ),
        const _Field('is_active', 'Active'),
      ],
      'units' => [
        _Field(
          'room_id',
          'Room',
          required: true,
          options: _options['room_id'] ?? const [],
        ),
        const _Field('unit_code', 'Unit code', required: true),
        const _Field('unit_name', 'Unit name'),
        const _Field(
          'unit_type',
          'Unit type',
          options: [
            _Option('ENTIRE_ROOM', 'Entire room'),
            _Option('BED', 'Bed'),
            _Option('PRIVATE_SPACE', 'Private space'),
            _Option('OTHER', 'Other'),
          ],
          initialValue: 'ENTIRE_ROOM',
        ),
        const _Field('capacity', 'Capacity', integer: true, initialValue: '1'),
        const _Field(
          'unit_status',
          'Status',
          options: [
            _Option('AVAILABLE', 'Available'),
            _Option('OCCUPIED', 'Occupied'),
            _Option('RESERVED', 'Reserved'),
            _Option('MAINTENANCE', 'Maintenance'),
            _Option('INACTIVE', 'Inactive'),
          ],
          initialValue: 'AVAILABLE',
        ),
      ],
      'guests' => [
        const _Field('first_name', 'First name', required: true),
        const _Field('middle_name', 'Middle name'),
        const _Field('last_name', 'Last name', required: true),
        const _Field('email', 'Email'),
        const _Field('phone', 'Phone'),
        const _Field('address', 'Address', multiline: true),
        const _Field('identification_type', 'Identification type'),
        const _Field('identification_number', 'Identification number'),
        const _Field('date_of_birth', 'Date of birth', date: true),
        const _Field('emergency_contact_name', 'Emergency contact name'),
        const _Field('emergency_contact_phone', 'Emergency contact phone'),
        const _Field('notes', 'Notes', multiline: true),
      ],
      'reservations' => [
        _Field(
          'guest_id',
          'Guest',
          required: true,
          options: _options['guest_id'] ?? const [],
        ),
        _Field(
          'unit_id',
          'Room / unit',
          required: true,
          options: _options['unit_id'] ?? const [],
        ),
        const _Field('check_in_date', 'Check-in', required: true, date: true),
        const _Field('check_out_date', 'Check-out', required: true, date: true),
        const _Field(
          'number_of_adults',
          'Adults',
          integer: true,
          initialValue: '1',
        ),
        const _Field(
          'number_of_children',
          'Children',
          integer: true,
          initialValue: '0',
        ),
        const _Field(
          'booking_source',
          'Booking source',
          options: [
            _Option('WALK_IN', 'Walk-in'),
            _Option('PHONE', 'Phone'),
            _Option('WEBSITE', 'Website'),
            _Option('ONLINE_PLATFORM', 'Online platform'),
            _Option('AGENT', 'Agent'),
            _Option('OTHER', 'Other'),
          ],
          initialValue: 'WALK_IN',
        ),
        const _Field('special_requests', 'Special requests', multiline: true),
        const _Field('assigned_rate', 'Rate amount', numeric: true),
        const _Field(
          'rate_duration',
          'Rate duration',
          options: rates,
          initialValue: 'DAILY',
        ),
        const _Field(
          'total_amount',
          'Total amount',
          numeric: true,
          initialValue: '0',
        ),
        if (!_editing) ...[
          const _Field(
            'initial_payment_amount',
            'Initial payment',
            numeric: true,
            initialValue: '0',
          ),
          const _Field(
            'initial_payment_method',
            'Initial payment method',
            options: [
              _Option('CASH', 'Cash'),
              _Option('BANK_TRANSFER', 'Bank transfer'),
              _Option('CREDIT_CARD', 'Credit card'),
              _Option('DEBIT_CARD', 'Debit card'),
              _Option('GCASH', 'GCash'),
              _Option('MAYA', 'Maya'),
              _Option('OTHER', 'Other'),
            ],
            initialValue: 'CASH',
          ),
        ],
      ],
      'housekeeping' => [
        _Field(
          'room_id',
          'Room',
          required: true,
          options: _options['room_id'] ?? const [],
        ),
        _Field(
          'assigned_to',
          'Assign to',
          options: _options['assigned_to'] ?? const [],
        ),
        const _Field(
          'task_type',
          'Task type',
          options: [
            _Option('CLEANING', 'Cleaning'),
            _Option('ROOM_INSPECTION', 'Room inspection'),
            _Option('LINEN_CHANGE', 'Linen change'),
            _Option('RESTOCKING', 'Restocking'),
            _Option('OTHER', 'Other'),
          ],
          initialValue: 'CLEANING',
        ),
        _Field(
          'task_status',
          'Status',
          options: taskStatuses,
          initialValue: 'PENDING',
        ),
        _Field(
          'priority',
          'Priority',
          options: priorities,
          initialValue: 'NORMAL',
        ),
        const _Field('scheduled_at', 'Scheduled at', date: true),
        const _Field('notes', 'Notes', multiline: true),
      ],
      'maintenance' => [
        _Field(
          'room_id',
          'Room',
          required: true,
          options: _options['room_id'] ?? const [],
        ),
        _Field(
          'assigned_to',
          'Assign to',
          options: _options['assigned_to'] ?? const [],
        ),
        const _Field('issue_title', 'Issue title', required: true),
        const _Field('description', 'Description', multiline: true),
        _Field(
          'priority',
          'Priority',
          options: priorities,
          initialValue: 'NORMAL',
        ),
        const _Field(
          'maintenance_status',
          'Status',
          options: [
            _Option('REPORTED', 'Reported'),
            _Option('IN_PROGRESS', 'In progress'),
            _Option('ON_HOLD', 'On hold'),
            _Option('COMPLETED', 'Completed'),
            _Option('CANCELLED', 'Cancelled'),
          ],
          initialValue: 'REPORTED',
        ),
        const _Field(
          'estimated_cost',
          'Estimated cost',
          numeric: true,
          initialValue: '0',
        ),
        const _Field(
          'actual_cost',
          'Actual cost',
          numeric: true,
          initialValue: '0',
        ),
      ],
      'buildings' => [
        const _Field('building_name', 'Building name', required: true),
        const _Field('description', 'Description', multiline: true),
      ],
      'floors' => [
        _Field(
          'building_id',
          'Building',
          required: true,
          options: _options['building_id'] ?? const [],
        ),
        const _Field('floor_name', 'Floor name', required: true),
        const _Field(
          'floor_number',
          'Floor number',
          required: true,
          integer: true,
          initialValue: '1',
        ),
      ],
      'expenses' => [
        _Field(
          'category_id',
          'Category',
          required: true,
          options: _options['category_id'] ?? const [],
        ),
        const _Field('expense_title', 'Expense title', required: true),
        const _Field('amount', 'Amount', required: true, numeric: true),
        _Field(
          'expense_date',
          'Expense date',
          required: true,
          date: true,
          initialValue: DateTime.now().toIso8601String().substring(0, 10),
        ),
        const _Field('vendor', 'Vendor'),
        const _Field(
          'payment_method',
          'Payment method',
          options: [
            _Option('CASH', 'Cash'),
            _Option('BANK_TRANSFER', 'Bank transfer'),
            _Option('CREDIT_CARD', 'Credit card'),
            _Option('DEBIT_CARD', 'Debit card'),
            _Option('GCASH', 'GCash'),
            _Option('MAYA', 'Maya'),
            _Option('OTHER', 'Other'),
          ],
          initialValue: 'CASH',
        ),
        const _Field('reference_number', 'Reference number'),
        const _Field('description', 'Description', multiline: true),
      ],
      'expense-categories' => [
        const _Field('category_name', 'Category name', required: true),
        const _Field('description', 'Description', multiline: true),
        const _Field('is_active', 'Active'),
      ],
      _ => const [],
    };
  }

  String? _validate(_Field field, String? rawValue) {
    final value = rawValue?.trim() ?? '';
    if (field.required && value.isEmpty) {
      return 'Enter ${field.label.toLowerCase()}.';
    }
    if (value.isEmpty) return null;
    if (field.integer && int.tryParse(value) == null) {
      return 'Enter a whole number.';
    }
    if (field.numeric && double.tryParse(value) == null) {
      return 'Enter a valid number.';
    }
    if (field.name == 'amount' && (double.tryParse(value) ?? 0) <= 0) {
      return 'Amount must be greater than zero.';
    }
    if (field.name == 'initial_payment_amount' &&
        (double.tryParse(value) ?? 0) < 0) {
      return 'Payment cannot be negative.';
    }
    if (field.name == 'email' &&
        !RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(value)) {
      return 'Enter a valid email address.';
    }
    return null;
  }

  Future<void> _pickDate(_Field field, TextEditingController controller) async {
    final current = DateTime.tryParse(controller.text.replaceFirst(' ', 'T'));
    final selectedDate = await showDatePicker(
      context: context,
      initialDate: current ?? DateTime.now(),
      firstDate: DateTime(1900),
      lastDate: DateTime(2100),
    );
    if (selectedDate == null || !mounted) return;

    var result =
        '${selectedDate.year.toString().padLeft(4, '0')}-'
        '${selectedDate.month.toString().padLeft(2, '0')}-'
        '${selectedDate.day.toString().padLeft(2, '0')}';
    if (field.name == 'check_in_date' ||
        field.name == 'check_out_date' ||
        field.name == 'scheduled_at') {
      final selectedTime = await showTimePicker(
        context: context,
        initialTime: current == null
            ? const TimeOfDay(hour: 14, minute: 0)
            : TimeOfDay.fromDateTime(current),
      );
      if (selectedTime == null || !mounted) return;
      result =
          '$result ${selectedTime.hour.toString().padLeft(2, '0')}:'
          '${selectedTime.minute.toString().padLeft(2, '0')}:00';
    }
    controller.text = result;
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() {
      _saving = true;
      _errorMessage = null;
    });

    final data = <String, dynamic>{};
    for (final field in _fields) {
      if (field.name == 'is_active') {
        data[field.name] = _toggles[field.name] == true ? 1 : 0;
      } else if (field.isSelect) {
        final value = _values[field.name];
        if (value == null) continue;
        if (value.isEmpty &&
            (field.name == 'building_id' ||
                field.name == 'floor_id' ||
                field.name == 'assigned_to')) {
          data[field.name] = null;
        } else {
          data[field.name] = int.tryParse(value) ?? value;
        }
      } else {
        final value = _controllers[field.name]!.text.trim();
        if (value.isEmpty &&
            !field.required &&
            (field.integer || field.numeric)) {
          data[field.name] = null;
          continue;
        }
        if (field.integer && value.isNotEmpty) {
          data[field.name] = int.parse(value);
        } else if (field.numeric && value.isNotEmpty) {
          final numeric = double.parse(value);
          data[field.name] = numeric == numeric.truncateToDouble()
              ? numeric.toInt()
              : numeric;
        } else {
          data[field.name] = value;
        }
      }
    }

    try {
      if (_editing) {
        final idKey = switch (widget.section) {
          'rooms' => 'room_id',
          'room-types' => 'room_type_id',
          'units' => 'unit_id',
          'buildings' => 'building_id',
          'floors' => 'floor_id',
          'guests' => 'guest_id',
          'reservations' => 'reservation_id',
          'housekeeping' => 'task_id',
          'maintenance' => 'maintenance_id',
          'expenses' => 'expense_id',
          'expense-categories' => 'category_id',
          _ => 'id',
        };
        final id = int.tryParse('${widget.record?[idKey]}');
        if (id == null) throw StateError('The selected record has no ID.');
        await widget.apiService.updateManagementRecord(
          widget.section,
          id,
          data,
        );
      } else {
        await widget.apiService.createManagementRecord(widget.section, data);
      }
      if (mounted) Navigator.of(context).pop(true);
    } on ApiException catch (error) {
      if (mounted) setState(() => _errorMessage = error.message);
    } catch (error) {
      if (mounted) setState(() => _errorMessage = 'Unable to save: $error');
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Text('${_editing ? 'Edit' : 'Add'} $_label'),
      content: SizedBox(
        width: 520,
        child: _loading
            ? const SizedBox(
                height: 100,
                child: Center(child: CircularProgressIndicator()),
              )
            : _errorMessage != null && _fields.isEmpty
            ? Text(_errorMessage!)
            : SingleChildScrollView(
                child: Form(
                  key: _formKey,
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (_errorMessage != null) ...[
                        Text(
                          _errorMessage!,
                          style: TextStyle(
                            color: Theme.of(context).colorScheme.error,
                          ),
                        ),
                        const SizedBox(height: 12),
                      ],
                      ..._fields.map(_buildField),
                    ],
                  ),
                ),
              ),
      ),
      actions: [
        TextButton(
          onPressed: _saving ? null : () => Navigator.of(context).pop(false),
          child: const Text('Cancel'),
        ),
        FilledButton(
          onPressed: _loading || _saving || _fields.isEmpty ? null : _save,
          child: _saving
              ? const SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(strokeWidth: 2),
                )
              : const Text('Save'),
        ),
      ],
    );
  }

  Widget _buildField(_Field field) {
    if (field.name == 'is_active') {
      return CheckboxListTile(
        contentPadding: EdgeInsets.zero,
        title: Text(field.label),
        value: _toggles[field.name] ?? true,
        onChanged: _saving
            ? null
            : (value) => setState(() => _toggles[field.name] = value ?? false),
      );
    }
    if (field.isSelect) {
      final options = field.options;
      final value = _values[field.name];
      return Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: DropdownButtonFormField<String>(
          initialValue: options.any((option) => option.value == value)
              ? value
              : null,
          decoration: InputDecoration(labelText: field.label),
          items: options
              .map(
                (option) => DropdownMenuItem(
                  value: option.value,
                  child: Text(option.label),
                ),
              )
              .toList(),
          validator: field.required
              ? (selected) => selected == null || selected.isEmpty
                    ? 'Choose ${field.label.toLowerCase()}.'
                    : null
              : null,
          onChanged: _saving
              ? null
              : (value) => setState(() => _values[field.name] = value),
        ),
      );
    }
    final controller = _controllers[field.name]!;
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: TextFormField(
        controller: controller,
        enabled: !_saving,
        readOnly: field.date,
        onTap: field.date ? () => _pickDate(field, controller) : null,
        keyboardType: field.numeric || field.integer
            ? const TextInputType.numberWithOptions(decimal: true)
            : null,
        maxLines: field.multiline ? 3 : 1,
        decoration: InputDecoration(
          labelText: field.label,
          suffixIcon: field.date
              ? const Icon(Icons.calendar_today_outlined)
              : null,
        ),
        validator: (value) => _validate(field, value),
      ),
    );
  }
}
