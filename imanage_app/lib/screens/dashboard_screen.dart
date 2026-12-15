import 'package:flutter/material.dart';

import '../models/dashboard_data.dart';
import '../models/user_profile.dart';
import '../services/api_service.dart';
import 'management_list_screen.dart';
import 'settings_screen.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({
    required this.apiService,
    required this.themeMode,
    required this.onThemeModeChanged,
    required this.onSignOut,
    super.key,
  });

  final ApiService apiService;
  final ThemeMode themeMode;
  final ValueChanged<ThemeMode> onThemeModeChanged;
  final VoidCallback onSignOut;

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  DashboardData? _dashboard;
  UserProfile? _user;
  String? _errorMessage;
  bool _isLoading = true;
  int _selectedIndex = 0;
  String _activeSection = 'dashboard';

  @override
  void initState() {
    super.initState();
    _loadDashboard();
  }

  Future<void> _loadDashboard() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final results = await Future.wait([
        widget.apiService.getDashboard(),
        widget.apiService.getCurrentUser(),
      ]);
      if (!mounted) return;
      setState(() {
        _dashboard = results[0] as DashboardData;
        _user = results[1] as UserProfile;
        _isLoading = false;
      });
    } on ApiException catch (error) {
      if (error.statusCode == 401) {
        await widget.apiService.clearToken();
        if (mounted) widget.onSignOut();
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
          _errorMessage = 'Unable to load dashboard data. Please try again.';
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _signOut() async {
    String? logoutWarning;
    try {
      await widget.apiService.logout();
    } catch (error) {
      logoutWarning = 'Could not revoke the server session: $error';
    }
    if (!mounted) return;
    if (logoutWarning != null) {
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(logoutWarning)));
    }
    widget.onSignOut();
  }

  @override
  Widget build(BuildContext context) {
    final isAdmin = (_user?.role.toUpperCase() ?? '') == 'ADMIN';
    final sections = isAdmin
        ? const ['dashboard', 'rooms', 'guests', 'reservations']
        : const ['dashboard', 'rooms', 'housekeeping', 'maintenance'];
    final propertyName = _user?.propertyName ?? 'Property Manager';

    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            Container(
              width: 34,
              height: 34,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: Theme.of(context).colorScheme.primaryContainer,
                borderRadius: BorderRadius.circular(11),
              ),
              child: Icon(
                Icons.hotel_rounded,
                color: Theme.of(context).colorScheme.primary,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'iManage',
                    style: TextStyle(fontWeight: FontWeight.w700),
                  ),
                  Text(
                    propertyName,
                    style: Theme.of(context).textTheme.labelSmall,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
          ],
        ),
        actions: [
          IconButton(
            onPressed: _signOut,
            icon: const Icon(Icons.logout),
            tooltip: 'Sign out',
          ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _activeSection == 'dashboard'
          ? _errorMessage != null
                ? _LoadError(message: _errorMessage!, onRetry: _loadDashboard)
                : _dashboard == null || _user == null
                ? _LoadError(
                    message: 'Dashboard data is unavailable.',
                    onRetry: _loadDashboard,
                  )
                : _DashboardContent(
                    dashboard: _dashboard!,
                    user: _user!,
                    onRefresh: _loadDashboard,
                  )
          : _activeSection == 'settings'
          ? SettingsScreen(
              key: const ValueKey('settings'),
              apiService: widget.apiService,
              themeMode: widget.themeMode,
              onThemeModeChanged: widget.onThemeModeChanged,
              onUnauthorized: () async {
                await widget.apiService.clearToken();
                if (mounted) widget.onSignOut();
              },
              onSaved: _loadDashboard,
            )
          : ManagementListScreen(
              key: ValueKey(_activeSection),
              section: _activeSection,
              apiService: widget.apiService,
              maintenanceRole: !isAdmin,
              onUnauthorized: () async {
                await widget.apiService.clearToken();
                if (mounted) widget.onSignOut();
              },
            ),
      drawer: _NavigationDrawer(
        propertyName: propertyName,
        isAdmin: isAdmin,
        selectedSection: _activeSection,
        onSelected: (section, index) {
          Navigator.of(context).pop();
          setState(() {
            _activeSection = section;
            _selectedIndex = index;
          });
        },
        onSignOut: _signOut,
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selectedIndex,
        onDestinationSelected: (index) {
          setState(() {
            _selectedIndex = index;
            _activeSection = sections[index];
          });
        },
        destinations: isAdmin
            ? const [
                NavigationDestination(
                  icon: Icon(Icons.dashboard_customize_outlined),
                  selectedIcon: Icon(Icons.dashboard_customize),
                  label: 'Dashboard',
                ),
                NavigationDestination(
                  icon: Icon(Icons.bedroom_parent_outlined),
                  selectedIcon: Icon(Icons.bedroom_parent),
                  label: 'Rooms',
                ),
                NavigationDestination(
                  icon: Icon(Icons.people_alt_outlined),
                  selectedIcon: Icon(Icons.people_alt),
                  label: 'Guests',
                ),
                NavigationDestination(
                  icon: Icon(Icons.book_online_outlined),
                  selectedIcon: Icon(Icons.book_online),
                  label: 'Bookings',
                ),
              ]
            : const [
                NavigationDestination(
                  icon: Icon(Icons.dashboard_customize_outlined),
                  selectedIcon: Icon(Icons.dashboard_customize),
                  label: 'Dashboard',
                ),
                NavigationDestination(
                  icon: Icon(Icons.bedroom_parent_outlined),
                  selectedIcon: Icon(Icons.bedroom_parent),
                  label: 'Rooms',
                ),
                NavigationDestination(
                  icon: Icon(Icons.cleaning_services_outlined),
                  selectedIcon: Icon(Icons.cleaning_services),
                  label: 'Housekeeping',
                ),
                NavigationDestination(
                  icon: Icon(Icons.handyman_outlined),
                  selectedIcon: Icon(Icons.handyman),
                  label: 'Maintenance',
                ),
              ],
      ),
    );
  }
}

class _NavigationDrawer extends StatelessWidget {
  const _NavigationDrawer({
    required this.propertyName,
    required this.isAdmin,
    required this.selectedSection,
    required this.onSelected,
    required this.onSignOut,
  });

  final String propertyName;
  final bool isAdmin;
  final String selectedSection;
  final void Function(String section, int bottomIndex) onSelected;
  final Future<void> Function() onSignOut;

  @override
  Widget build(BuildContext context) {
    return NavigationDrawer(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(28, 20, 20, 18),
          child: Row(
            children: [
              CircleAvatar(
                backgroundColor: Theme.of(context).colorScheme.primaryContainer,
                child: Icon(
                  Icons.hotel_rounded,
                  color: Theme.of(context).colorScheme.primary,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'iManage',
                      style: Theme.of(context).textTheme.titleMedium
                          ?.copyWith(fontWeight: FontWeight.w700),
                    ),
                    Text(
                      propertyName,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        if (isAdmin) ...[
          const _DrawerSectionLabel('WORKSPACE'),
          _drawerItem(
            context,
            'Dashboard',
            'dashboard',
            Icons.dashboard_customize_outlined,
          ),
          const _DrawerSectionLabel('PROPERTY'),
          _drawerItem(context, 'Rooms', 'rooms', Icons.bedroom_parent_outlined),
          _drawerItem(
            context,
            'Room types',
            'room-types',
            Icons.category_outlined,
          ),
          _drawerItem(
            context,
            'Beds / units',
            'units',
            Icons.bedroom_parent_outlined,
          ),
          _drawerItem(
            context,
            'Buildings & floors',
            'locations',
            Icons.apartment_outlined,
          ),
          _drawerItem(
            context,
            'Guests / tenants',
            'guests',
            Icons.people_outline,
          ),
          _drawerItem(
            context,
            'Reservations',
            'reservations',
            Icons.event_note_outlined,
          ),
          const _DrawerSectionLabel('OPERATIONS'),
          _drawerItem(
            context,
            'Housekeeping',
            'housekeeping',
            Icons.cleaning_services_outlined,
          ),
          _drawerItem(
            context,
            'Maintenance',
            'maintenance',
            Icons.handyman_outlined,
          ),
          const _DrawerSectionLabel('FINANCE'),
          _drawerItem(
            context,
            'Expenses',
            'expenses',
            Icons.receipt_long_outlined,
          ),
          _drawerItem(
            context,
            'Expense categories',
            'expense-categories',
            Icons.category_outlined,
          ),
          const _DrawerSectionLabel('PREFERENCES'),
          _drawerItem(context, 'Settings', 'settings', Icons.settings_outlined),
        ] else ...[
          const _DrawerSectionLabel('MY WORK'),
          _drawerItem(
            context,
            'Dashboard',
            'dashboard',
            Icons.dashboard_customize_outlined,
          ),
          _drawerItem(
            context,
            'Room details',
            'rooms',
            Icons.bedroom_parent_outlined,
          ),
          _drawerItem(
            context,
            'Assigned housekeeping',
            'housekeeping',
            Icons.cleaning_services_outlined,
          ),
          _drawerItem(
            context,
            'Assigned maintenance',
            'maintenance',
            Icons.handyman_outlined,
          ),
        ],
        ListTile(
          leading: const Icon(Icons.logout),
          title: const Text('Sign out'),
          onTap: onSignOut,
        ),
      ],
    );
  }

  Widget _drawerItem(
    BuildContext context,
    String label,
    String section,
    IconData icon,
  ) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 12),
      child: ListTile(
        selected: section == selectedSection,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        leading: Icon(icon),
        title: Text(label),
        onTap: () {
          final index = switch (section) {
            'dashboard' => 0,
            'rooms' || 'room-types' || 'units' || 'locations' => 1,
            'guests' => 2,
            'housekeeping' => isAdmin ? 3 : 2,
            'maintenance' => isAdmin ? 3 : 3,
            'expenses' || 'expense-categories' || 'settings' => 0,
            _ => 0,
          };
          onSelected(section, index);
        },
      ),
    );
  }
}

class _DrawerSectionLabel extends StatelessWidget {
  const _DrawerSectionLabel(this.label);

  final String label;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(28, 8, 20, 6),
      child: Text(
        label,
        style: Theme.of(context).textTheme.labelSmall?.copyWith(
          color: Theme.of(context).colorScheme.primary,
          letterSpacing: 1.2,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }
}

class _DashboardContent extends StatelessWidget {
  const _DashboardContent({
    required this.dashboard,
    required this.user,
    required this.onRefresh,
  });

  final DashboardData dashboard;
  final UserProfile user;
  final Future<void> Function() onRefresh;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final firstName = user.name.split(' ').first;

    return RefreshIndicator(
      onRefresh: onRefresh,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(20, 12, 20, 28),
        children: [
          Text(
            'Good to see you, $firstName',
            style: theme.textTheme.headlineSmall?.copyWith(
              fontWeight: FontWeight.w700,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            'Here is how your property is doing today.',
            style: theme.textTheme.bodyMedium?.copyWith(
              color: theme.colorScheme.onSurfaceVariant,
            ),
          ),
          const SizedBox(height: 20),
          LayoutBuilder(
            builder: (context, constraints) {
              final width = (constraints.maxWidth - 12) / 2;
              return Wrap(
                spacing: 12,
                runSpacing: 12,
                children: [
                  _MetricCard(
                    width: width,
                    title: 'Rooms',
                    value: '${dashboard.totalRooms}',
                    detail: '${dashboard.availableRooms} available',
                    icon: Icons.bed_outlined,
                    color: const Color(0xFF176B68),
                  ),
                  if (user.role.toUpperCase() == 'MAINTENANCE') ...[
                    _MetricCard(
                      width: width,
                      title: 'Assigned housekeeping',
                      value: '${dashboard.assignedHousekeepingTasks}',
                      detail: 'Open tasks',
                      icon: Icons.cleaning_services_outlined,
                      color: const Color(0xFF7B61A8),
                    ),
                    _MetricCard(
                      width: width,
                      title: 'Assigned maintenance',
                      value: '${dashboard.assignedMaintenanceRequests}',
                      detail: 'Open requests',
                      icon: Icons.handyman_outlined,
                      color: const Color(0xFFBC7A25),
                    ),
                  ] else ...[
                    _MetricCard(
                      width: width,
                      title: 'Bookings',
                      value: '${dashboard.bookings}',
                      detail: 'Pending or confirmed',
                      icon: Icons.event_available_outlined,
                      color: const Color(0xFF7B61A8),
                    ),
                    _MetricCard(
                      width: width,
                      title: 'Guests',
                      value: '${dashboard.guests}',
                      detail: 'Registered guests',
                      icon: Icons.people_outline,
                      color: const Color(0xFFBC7A25),
                    ),
                    _MetricCard(
                      width: width,
                      title: 'Revenue',
                      value:
                          '₱${dashboard.revenueThisMonth.toStringAsFixed(2)}',
                      detail: 'This month',
                      icon: Icons.payments_outlined,
                      color: const Color(0xFF3B7A50),
                    ),
                  ],
                ],
              );
            },
          ),
          const SizedBox(height: 24),
          Text(
            'Room status',
            style: theme.textTheme.titleLarge?.copyWith(
              fontWeight: FontWeight.w700,
            ),
          ),
          const SizedBox(height: 12),
          Card(
            margin: EdgeInsets.zero,
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Wrap(
                spacing: 14,
                runSpacing: 12,
                children: [
                  _StatusCount(
                    label: 'Ready',
                    count: dashboard.availableRooms,
                    color: const Color(0xFF176B68),
                    icon: Icons.check_circle_outline,
                  ),
                  _StatusCount(
                    label: 'Occupied',
                    count: dashboard.occupiedRooms,
                    color: const Color(0xFF5475B5),
                    icon: Icons.person_pin_circle_outlined,
                  ),
                  _StatusCount(
                    label: 'Reserved',
                    count: dashboard.reservedRooms,
                    color: const Color(0xFF7B61A8),
                    icon: Icons.event_available_outlined,
                  ),
                  _StatusCount(
                    label: 'Needs service',
                    count: dashboard.needsServiceRooms,
                    color: const Color(0xFFBC7A25),
                    icon: Icons.cleaning_services_outlined,
                  ),
                  _StatusCount(
                    label: 'Maintenance',
                    count: dashboard.maintenanceRooms,
                    color: theme.colorScheme.error,
                    icon: Icons.build_outlined,
                  ),
                  _StatusCount(
                    label: 'Inactive',
                    count: dashboard.inactiveRooms,
                    color: theme.colorScheme.onSurfaceVariant,
                    icon: Icons.pause_circle_outline,
                  ),
                ],
              ),
            ),
          ),
          if (user.role.toUpperCase() == 'ADMIN') ...[
            const SizedBox(height: 24),
            Text(
              'Recent reservations',
              style: theme.textTheme.titleLarge?.copyWith(
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 12),
            if (dashboard.recentReservations.isEmpty)
              const Card(
                margin: EdgeInsets.zero,
                child: Padding(
                  padding: EdgeInsets.all(20),
                  child: Text('No recent reservations.'),
                ),
              )
            else
              ...dashboard.recentReservations.map(
                (reservation) => _ReservationCard(reservation: reservation),
              ),
          ],
        ],
      ),
    );
  }
}

class _MetricCard extends StatelessWidget {
  const _MetricCard({
    required this.width,
    required this.title,
    required this.value,
    required this.detail,
    required this.icon,
    required this.color,
  });

  final double width;
  final String title;
  final String value;
  final String detail;
  final IconData icon;
  final Color color;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return SizedBox(
      width: width,
      child: Card(
        margin: EdgeInsets.zero,
        child: Padding(
          padding: const EdgeInsets.all(15),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(icon, color: color),
              const SizedBox(height: 12),
              Text(title, style: theme.textTheme.bodyMedium),
              const SizedBox(height: 3),
              Text(
                value,
                style: theme.textTheme.titleLarge?.copyWith(
                  fontWeight: FontWeight.w700,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
              const SizedBox(height: 3),
              Text(
                detail,
                style: theme.textTheme.bodySmall?.copyWith(
                  color: theme.colorScheme.onSurfaceVariant,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _StatusCount extends StatelessWidget {
  const _StatusCount({
    required this.label,
    required this.count,
    required this.color,
    required this.icon,
  });

  final String label;
  final int count;
  final Color color;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 19, color: color),
        const SizedBox(width: 7),
        Text('$label  $count'),
      ],
    );
  }
}

class _ReservationCard extends StatelessWidget {
  const _ReservationCard({required this.reservation});

  final RecentReservation reservation;

  @override
  Widget build(BuildContext context) {
    final guest = '${reservation.guestFirstName} ${reservation.guestLastName}'
        .trim();
    final dates =
        '${_formatDate(reservation.checkInDate)} – ${_formatDate(reservation.checkOutDate)}';

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: ListTile(
        leading: CircleAvatar(
          backgroundColor: Theme.of(context).colorScheme.primaryContainer,
          child: const Icon(Icons.person_outline),
        ),
        title: Text(
          guest.isEmpty ? 'Guest' : guest,
          style: const TextStyle(fontWeight: FontWeight.w600),
        ),
        subtitle: Text('${reservation.reservationCode}  •  $dates'),
        trailing: Text(
          reservation.status.replaceAll('_', ' '),
          style: Theme.of(context).textTheme.labelSmall?.copyWith(
            color: Theme.of(context).colorScheme.primary,
            fontWeight: FontWeight.w700,
          ),
          textAlign: TextAlign.end,
        ),
      ),
    );
  }

  String _formatDate(String value) {
    if (value.length < 10) return value;
    final parts = value.substring(0, 10).split('-');
    if (parts.length != 3) return value;
    return '${parts[1]}/${parts[2]}/${parts[0]}';
  }
}

class _LoadError extends StatelessWidget {
  const _LoadError({required this.message, required this.onRetry});

  final String message;
  final Future<void> Function() onRetry;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(28),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.cloud_off_outlined, size: 44),
            const SizedBox(height: 14),
            Text(message, textAlign: TextAlign.center),
            const SizedBox(height: 16),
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
