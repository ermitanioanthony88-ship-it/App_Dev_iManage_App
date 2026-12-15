import 'package:flutter/material.dart';

import '../services/api_service.dart';
import 'management_form_dialog.dart';

class ManagementListScreen extends StatefulWidget {
  const ManagementListScreen({
    required this.section,
    required this.apiService,
    required this.onUnauthorized,
    this.maintenanceRole = false,
    super.key,
  });

  final String section;
  final ApiService apiService;
  final Future<void> Function() onUnauthorized;
  final bool maintenanceRole;

  @override
  State<ManagementListScreen> createState() => _ManagementListScreenState();
}

class _ManagementListScreenState extends State<ManagementListScreen> {
  List<Map<String, dynamic>> _items = const [];
  Map<String, dynamic> _expenseSummary = const {};
  String? _errorMessage;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void didUpdateWidget(covariant ManagementListScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.section != widget.section) {
      _load();
    }
  }

  Future<void> _load() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final items = await widget.apiService.getManagementList(widget.section);
      final expenseSummary = widget.section == 'expenses'
          ? await widget.apiService.getExpenseSummary()
          : const <String, dynamic>{};
      if (!mounted) return;
      setState(() {
        _items = items;
        _expenseSummary = expenseSummary;
        _isLoading = false;
      });
    } on ApiException catch (error) {
      if (error.statusCode == 401) {
        await widget.onUnauthorized();
        return;
      }
      if (mounted) {
        setState(() {
          _errorMessage = error.message;
          _isLoading = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _errorMessage = 'Unable to load ${_title.toLowerCase()}.';
          _isLoading = false;
        });
      }
    }
  }

  String get _title {
    return switch (widget.section) {
      'rooms' => 'Rooms',
      'room-types' => 'Room types',
      'units' => 'Beds / units',
      'locations' => 'Buildings & floors',
      'guests' => 'Guests',
      'reservations' => 'Bookings',
      'housekeeping' => 'Housekeeping',
      'maintenance' => 'Maintenance',
      'expenses' => 'Expenses',
      'expense-categories' => 'Expense categories',
      _ => 'Management',
    };
  }

  Future<void> _addRecord() async {
    var section = widget.section;
    if (section == 'locations') {
      section =
          await showDialog<String>(
            context: context,
            builder: (context) => SimpleDialog(
              title: const Text('Add location'),
              children: [
                SimpleDialogOption(
                  onPressed: () => Navigator.pop(context, 'buildings'),
                  child: const Text('Add building'),
                ),
                SimpleDialogOption(
                  onPressed: () => Navigator.pop(context, 'floors'),
                  child: const Text('Add floor'),
                ),
              ],
            ),
          ) ??
          '';
      if (!mounted || section.isEmpty) return;
    }

    final saved = await ManagementFormDialog.show(
      context,
      apiService: widget.apiService,
      section: section,
    );
    if (saved && mounted) await _load();
  }

  Future<void> _editRecord(Map<String, dynamic> item, {String? section}) async {
    final saved = await ManagementFormDialog.show(
      context,
      apiService: widget.apiService,
      section: section ?? widget.section,
      record: item,
      maintenanceRole: widget.maintenanceRole,
    );
    if (saved && mounted) await _load();
  }

  Future<void> _deleteRecord(
    Map<String, dynamic> item, {
    String? section,
    bool cancelReservation = false,
  }) async {
    final targetSection = section ?? widget.section;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(
          cancelReservation
              ? 'Cancel this reservation?'
              : targetSection == 'expenses'
              ? 'Void this expense?'
              : 'Delete record?',
        ),
        content: Text(
          cancelReservation
              ? 'The reservation will be cancelled.'
              : targetSection == 'expenses'
              ? 'This expense will be voided and excluded from spending totals.'
              : 'This action cannot be undone.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Keep'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: Text(
              cancelReservation
                  ? 'Cancel booking'
                  : targetSection == 'expenses'
                  ? 'Void expense'
                  : 'Delete',
            ),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    final idKey = _idKey(targetSection);
    final id = int.tryParse('${item[idKey]}');
    if (id == null) {
      _showMessage('Could not identify the selected record.');
      return;
    }

    try {
      if (cancelReservation) {
        await widget.apiService.reservationAction(id, 'cancel');
      } else {
        await widget.apiService.deleteManagementRecord(targetSection, id);
      }
      if (mounted) await _load();
    } on ApiException catch (error) {
      if (error.statusCode == 401) {
        await widget.onUnauthorized();
        return;
      }
      _showMessage(error.message);
    } catch (error) {
      _showMessage('Unable to delete this record: $error');
    }
  }

  String _idKey(String section) {
    return switch (section) {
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
  }

  Future<void> _reservationAction(
    Map<String, dynamic> item,
    String action,
  ) async {
    final id = int.tryParse('${item['reservation_id']}');
    if (id == null) {
      _showMessage('Could not identify this reservation.');
      return;
    }
    try {
      await widget.apiService.reservationAction(id, action);
      if (mounted) await _load();
    } on ApiException catch (error) {
      if (error.statusCode == 401) {
        await widget.onUnauthorized();
        return;
      }
      _showMessage(error.message);
    } catch (error) {
      _showMessage('Unable to update this reservation: $error');
    }
  }

  void _showMessage(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) return const Center(child: CircularProgressIndicator());
    if (_errorMessage != null) {
      return _ListError(message: _errorMessage!, onRetry: _load);
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(20, 24, 20, 24),
        children: [
          Text(
            _title,
            style: Theme.of(context).textTheme.headlineSmall
                ?.copyWith(fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 4),
          Text(
            '${_items.length} records',
            style: Theme.of(context).textTheme.bodyMedium?.copyWith(
              color: Theme.of(context).colorScheme.onSurfaceVariant,
            ),
          ),
          const SizedBox(height: 16),
          if (widget.section == 'expenses') ...[
            Card(
              margin: const EdgeInsets.only(bottom: 16),
              child: ListTile(
                leading: const CircleAvatar(
                  child: Icon(Icons.payments_outlined),
                ),
                title: Text(
                  '₱${_asDouble(_expenseSummary['total']).toStringAsFixed(2)} recorded',
                ),
                subtitle: Text(
                  '${_asInt(_expenseSummary['expense_count'])} active expense records',
                ),
              ),
            ),
          ],
          if (!widget.maintenanceRole) ...[
            Align(
              alignment: Alignment.centerLeft,
              child: FilledButton.icon(
                onPressed: _addRecord,
                icon: const Icon(Icons.add),
                label: Text(
                  widget.section == 'locations' ? 'Add location' : 'Add',
                ),
              ),
            ),
            const SizedBox(height: 16),
          ],
          if (_items.isEmpty)
            const Card(
              child: Padding(
                padding: EdgeInsets.all(22),
                child: Text(
                  'Nothing here yet. Add a record or pull down to refresh.',
                  textAlign: TextAlign.center,
                ),
              ),
            )
          else if (widget.section == 'locations')
            ..._locationCards()
          else
            ..._items.map(
              (item) => _ManagementCard(
                section: widget.section,
                item: item,
                maintenanceRole: widget.maintenanceRole,
                onEdit: () => _editRecord(item),
                onDelete: () => _deleteRecord(
                  item,
                  cancelReservation: widget.section == 'reservations',
                ),
                onReservationAction: (action) =>
                    _reservationAction(item, action),
                onPayment: () => _recordPayment(item),
              ),
            ),
          if (_items.length >= 50)
            const Padding(
              padding: EdgeInsets.only(top: 8),
              child: Text(
                'Showing the first 50 records.',
                textAlign: TextAlign.center,
              ),
            ),
        ],
      ),
    );
  }

  Future<void> _recordPayment(Map<String, dynamic> item) async {
    final reservationId = int.tryParse('${item['reservation_id']}');
    if (reservationId == null) {
      _showMessage('Could not identify this reservation.');
      return;
    }
    final amountController = TextEditingController();
    var method = 'CASH';
    final result = await showDialog<(String, String)>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: const Text('Record guest payment'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Align(
                alignment: Alignment.centerLeft,
                child: Text(
                  'Remaining balance: ₱${_asDouble(item['balance']).toStringAsFixed(2)}',
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: amountController,
                autofocus: true,
                keyboardType: const TextInputType.numberWithOptions(
                  decimal: true,
                ),
                decoration: const InputDecoration(
                  labelText: 'Amount received',
                  prefixText: '₱ ',
                ),
              ),
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: method,
                decoration: const InputDecoration(labelText: 'Payment method'),
                items: const [
                  DropdownMenuItem(value: 'CASH', child: Text('Cash')),
                  DropdownMenuItem(
                    value: 'BANK_TRANSFER',
                    child: Text('Bank transfer'),
                  ),
                  DropdownMenuItem(
                    value: 'CREDIT_CARD',
                    child: Text('Credit card'),
                  ),
                  DropdownMenuItem(
                    value: 'DEBIT_CARD',
                    child: Text('Debit card'),
                  ),
                  DropdownMenuItem(value: 'GCASH', child: Text('GCash')),
                  DropdownMenuItem(value: 'MAYA', child: Text('Maya')),
                  DropdownMenuItem(value: 'OTHER', child: Text('Other')),
                ],
                onChanged: (value) {
                  if (value != null) setDialogState(() => method = value);
                },
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Cancel'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(
                context,
                (amountController.text.trim(), method),
              ),
              child: const Text('Save payment'),
            ),
          ],
        ),
      ),
    );
    amountController.dispose();
    if (result == null || !mounted) return;
    final amount = double.tryParse(result.$1);
    if (amount == null || !amount.isFinite || amount <= 0) {
      _showMessage('Enter a valid payment amount greater than zero.');
      return;
    }
    try {
      await widget.apiService.recordReservationPayment(
        reservationId,
        amount: result.$1,
        paymentMethod: result.$2,
      );
      if (mounted) await _load();
    } on ApiException catch (error) {
      if (error.statusCode == 401) {
        await widget.onUnauthorized();
        return;
      }
      _showMessage(error.message);
    } catch (error) {
      _showMessage('Unable to record payment: $error');
    }
  }

  static int _asInt(dynamic value) {
    if (value is num) return value.toInt();
    return int.tryParse('$value') ?? 0;
  }

  static double _asDouble(dynamic value) {
    if (value is num) return value.toDouble();
    return double.tryParse('$value') ?? 0;
  }

  List<Widget> _locationCards() {
    final buildings = <String, Map<String, dynamic>>{};
    final floors = <String, List<Map<String, dynamic>>>{};
    for (final item in _items) {
      final buildingId = '${item['building_id'] ?? ''}';
      if (buildingId.isEmpty) continue;
      buildings.putIfAbsent(buildingId, () => item);
      if (item['floor_id'] != null) {
        final group = floors.putIfAbsent(buildingId, () => []);
        if (!group.any(
          (floor) => '${floor['floor_id']}' == '${item['floor_id']}',
        )) {
          group.add(item);
        }
      }
    }

    return buildings.entries.map((entry) {
      final building = entry.value;
      final buildingFloors = floors[entry.key] ?? const [];
      return Card(
        margin: const EdgeInsets.only(bottom: 12),
        child: Column(
          children: [
            ListTile(
              leading: const CircleAvatar(child: Icon(Icons.apartment)),
              title: Text(
                '${building['building_name'] ?? 'Building'}',
                style: const TextStyle(fontWeight: FontWeight.w600),
              ),
              subtitle: Text(
                '${building['description'] ?? ''}'.isEmpty
                    ? '${buildingFloors.length} floors'
                    : '${building['description']}',
              ),
              trailing: Wrap(
                children: [
                  IconButton(
                    tooltip: 'Edit building',
                    onPressed: () =>
                        _editRecord(building, section: 'buildings'),
                    icon: const Icon(Icons.edit_outlined),
                  ),
                  IconButton(
                    tooltip: 'Delete building',
                    onPressed: () =>
                        _deleteRecord(building, section: 'buildings'),
                    icon: const Icon(Icons.delete_outline),
                  ),
                ],
              ),
            ),
            for (final floor in buildingFloors)
              ListTile(
                dense: true,
                contentPadding: const EdgeInsets.only(left: 68, right: 12),
                leading: const Icon(Icons.layers_outlined),
                title: Text('${floor['floor_name'] ?? 'Floor'}'),
                subtitle: Text('Floor ${floor['floor_number'] ?? ''}'),
                trailing: Wrap(
                  children: [
                    IconButton(
                      tooltip: 'Edit floor',
                      onPressed: () => _editRecord(floor, section: 'floors'),
                      icon: const Icon(Icons.edit_outlined),
                    ),
                    IconButton(
                      tooltip: 'Delete floor',
                      onPressed: () => _deleteRecord(floor, section: 'floors'),
                      icon: const Icon(Icons.delete_outline),
                    ),
                  ],
                ),
              ),
          ],
        ),
      );
    }).toList();
  }
}

class _ManagementCard extends StatelessWidget {
  const _ManagementCard({
    required this.section,
    required this.item,
    required this.maintenanceRole,
    required this.onEdit,
    required this.onDelete,
    required this.onReservationAction,
    required this.onPayment,
  });

  final String section;
  final Map<String, dynamic> item;
  final bool maintenanceRole;
  final VoidCallback onEdit;
  final VoidCallback onDelete;
  final ValueChanged<String> onReservationAction;
  final VoidCallback onPayment;

  String _value(String key) => '${item[key] ?? ''}'.trim();

  @override
  Widget build(BuildContext context) {
    final title = switch (section) {
      'rooms' => 'Room ${_value('room_number')}',
      'room-types' => _value('type_name'),
      'units' => _value('unit_code'),
      'locations' => _value('building_name'),
      'guests' => '${_value('first_name')} ${_value('last_name')}'.trim(),
      'reservations' => '${_value('first_name')} ${_value('last_name')}'.trim(),
      'housekeeping' => 'Room ${_value('room_number')}',
      'maintenance' => 'Room ${_value('room_number')}',
      'expenses' => _value('expense_title'),
      'expense-categories' => _value('category_name'),
      _ => 'Record',
    };

    final status = switch (section) {
      'rooms' => _value('room_status'),
      'reservations' => _value('reservation_status'),
      'housekeeping' => _value('task_status'),
      'maintenance' => _value('maintenance_status'),
      'expenses' => _value('expense_status'),
      'expense-categories' =>
        _value('is_active') == '1' ? 'ACTIVE' : 'INACTIVE',
      _ => '',
    };

    final details = switch (section) {
      'rooms' => [
        _value('type_name'),
        if (_value('capacity').isNotEmpty) 'Capacity ${_value('capacity')}',
        if (_value('unit_count').isNotEmpty) '${_value('unit_count')} units',
        _value('building_name'),
      ].where((value) => value.isNotEmpty).join(' • '),
      'room-types' => [
        if (_value('default_capacity').isNotEmpty)
          'Capacity ${_value('default_capacity')}',
        if (_value('base_rate').isNotEmpty) 'Rate ${_value('base_rate')}',
        _value('rate_duration'),
      ].where((value) => value.isNotEmpty).join(' • '),
      'units' => [
        if (_value('room_number').isNotEmpty) 'Room ${_value('room_number')}',
        _value('type_name'),
        _value('unit_type').replaceAll('_', ' '),
        if (_value('capacity').isNotEmpty) 'Capacity ${_value('capacity')}',
      ].where((value) => value.isNotEmpty).join(' • '),
      'locations' => [
        _value('floor_name'),
        if (_value('floor_number').isNotEmpty)
          'Floor ${_value('floor_number')}',
      ].where((value) => value.isNotEmpty).join(' • '),
      'guests' => [
        _value('email'),
        _value('phone'),
      ].where((value) => value.isNotEmpty).join(' • '),
      'reservations' => [
        _value('reservation_code'),
        if (_value('room_number').isNotEmpty) 'Room ${_value('room_number')}',
        _value('check_in_date'),
        _value('check_out_date'),
        'Total ₱${_value('total_amount')}',
        'Paid ₱${_value('amount_paid')}',
        'Due ₱${_value('balance')}',
      ].where((value) => value.isNotEmpty).join(' • '),
      'housekeeping' => [
        _value('task_type'),
        _value('scheduled_at'),
        '${_value('staff_first_name')} ${_value('staff_last_name')}'.trim(),
      ].where((value) => value.isNotEmpty).join(' • '),
      'maintenance' => [
        _value('priority'),
        _value('description'),
        '${_value('staff_first_name')} ${_value('staff_last_name')}'.trim(),
      ].where((value) => value.isNotEmpty).join(' • '),
      'expenses' => [
        _value('category_name'),
        _value('expense_date'),
        if (_value('amount').isNotEmpty) '₱${_value('amount')}',
        _value('vendor'),
        _value('payment_method').replaceAll('_', ' '),
      ].where((value) => value.isNotEmpty).join(' • '),
      'expense-categories' => [
        if (_value('expense_count').isNotEmpty)
          '${_value('expense_count')} expense records',
        _value('description'),
      ].where((value) => value.isNotEmpty).join(' • '),
      _ => '',
    };

    final icon = switch (section) {
      'rooms' => Icons.bed_outlined,
      'room-types' => Icons.category_outlined,
      'units' => Icons.bedroom_parent_outlined,
      'locations' => Icons.apartment_outlined,
      'guests' => Icons.person_outline,
      'reservations' => Icons.event_note_outlined,
      'housekeeping' => Icons.cleaning_services_outlined,
      'maintenance' => Icons.handyman_outlined,
      'expenses' => Icons.receipt_long_outlined,
      'expense-categories' => Icons.category_outlined,
      _ => Icons.folder_outlined,
    };

    final reservationStatus = _value('reservation_status');
    final canCancel =
        section == 'reservations' &&
        (reservationStatus == 'PENDING' || reservationStatus == 'CONFIRMED');
    final canCheckIn =
        section == 'reservations' && reservationStatus == 'CONFIRMED';
    final canCheckOut =
        section == 'reservations' && reservationStatus == 'CHECKED_IN';
    final canRecordPayment =
        section == 'reservations' &&
        double.tryParse(_value('balance')) != null &&
        (double.tryParse(_value('balance')) ?? 0) > 0 &&
        reservationStatus != 'CANCELLED';

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: Column(
        children: [
          ListTile(
            leading: CircleAvatar(
              backgroundColor: Theme.of(context).colorScheme.primaryContainer,
              child: Icon(icon, color: Theme.of(context).colorScheme.primary),
            ),
            title: Text(
              title.isEmpty ? 'Record' : title,
              style: const TextStyle(fontWeight: FontWeight.w600),
            ),
            subtitle: Text(details.isEmpty ? 'No additional details' : details),
            trailing: status.isEmpty
                ? null
                : ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 100),
                    child: Text(
                      status.replaceAll('_', ' '),
                      textAlign: TextAlign.end,
                      style: Theme.of(context).textTheme.labelSmall?.copyWith(
                        color: Theme.of(context).colorScheme.primary,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
          ),
          Padding(
            padding: const EdgeInsets.only(left: 12, right: 12, bottom: 8),
            child: Wrap(
              alignment: WrapAlignment.end,
              spacing: 4,
              runSpacing: 0,
              children: [
                if (canCheckIn)
                  TextButton.icon(
                    onPressed: () => onReservationAction('check-in'),
                    icon: const Icon(Icons.login),
                    label: const Text('Check in'),
                  ),
                if (canCheckOut)
                  TextButton.icon(
                    onPressed: () => onReservationAction('check-out'),
                    icon: const Icon(Icons.logout),
                    label: const Text('Check out'),
                  ),
                if (canRecordPayment)
                  TextButton.icon(
                    onPressed: onPayment,
                    icon: const Icon(Icons.payments_outlined),
                    label: const Text('Payment'),
                  ),
                if (!maintenanceRole || section == 'housekeeping' || section == 'maintenance')
                  IconButton(
                    tooltip: maintenanceRole ? 'Update task status' : 'Edit',
                    onPressed: onEdit,
                    icon: const Icon(Icons.edit_outlined),
                  ),
                if (!maintenanceRole && (section != 'reservations' || canCancel))
                  IconButton(
                    tooltip: canCancel
                        ? 'Cancel reservation'
                        : section == 'expenses'
                        ? 'Void expense'
                        : 'Delete',
                    onPressed: onDelete,
                    icon: Icon(
                      canCancel
                          ? Icons.event_busy_outlined
                          : Icons.delete_outline,
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _ListError extends StatelessWidget {
  const _ListError({required this.message, required this.onRetry});

  final String message;
  final Future<void> Function() onRetry;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(message, textAlign: TextAlign.center),
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: onRetry,
              icon: const Icon(Icons.refresh),
              label: const Text('Try again'),
            ),
          ],
        ),
      ),
    );
  }
}
