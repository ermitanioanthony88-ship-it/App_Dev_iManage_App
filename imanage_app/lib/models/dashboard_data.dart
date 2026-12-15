class DashboardData {
  const DashboardData({
    required this.totalRooms,
    required this.availableRooms,
    required this.occupiedRooms,
    required this.reservedRooms,
    required this.needsServiceRooms,
    required this.cleaningRooms,
    required this.maintenanceRooms,
    required this.dirtyRooms,
    required this.inactiveRooms,
    required this.bookings,
    required this.guests,
    required this.revenueThisMonth,
    required this.recentReservations,
    required this.assignedHousekeepingTasks,
    required this.assignedMaintenanceRequests,
  });

  final int totalRooms;
  final int availableRooms;
  final int occupiedRooms;
  final int reservedRooms;
  final int needsServiceRooms;
  final int cleaningRooms;
  final int maintenanceRooms;
  final int dirtyRooms;
  final int inactiveRooms;
  final int bookings;
  final int guests;
  final double revenueThisMonth;
  final List<RecentReservation> recentReservations;
  final int assignedHousekeepingTasks;
  final int assignedMaintenanceRequests;

  factory DashboardData.fromJson(Map<String, dynamic> json) {
    final rooms = _asMap(json['rooms']);
    final reservations = json['recent_reservations'];
    final inactiveRooms = _asInt(rooms['total']) - _asInt(rooms['active']);

    return DashboardData(
      totalRooms: _asInt(rooms['total']),
      availableRooms: _asInt(rooms['available']),
      occupiedRooms: _asInt(rooms['occupied']),
      reservedRooms: _asInt(rooms['reserved']),
      needsServiceRooms: _asInt(rooms['needs_service']),
      cleaningRooms: _asInt(rooms['cleaning']),
      maintenanceRooms: _asInt(rooms['maintenance']),
      dirtyRooms: _asInt(rooms['dirty']),
      inactiveRooms: inactiveRooms < 0 ? 0 : inactiveRooms,
      bookings: _asInt(json['bookings']),
      guests: _asInt(json['guests']),
      revenueThisMonth: _asDouble(json['revenue_this_month']),
      recentReservations: reservations is List
          ? reservations
                .whereType<Map<String, dynamic>>()
                .map(RecentReservation.fromJson)
                .toList()
          : const [],
      assignedHousekeepingTasks: _asInt(json['assigned_housekeeping_tasks']),
      assignedMaintenanceRequests: _asInt(json['assigned_maintenance_requests']),
    );
  }

  static Map<String, dynamic> _asMap(dynamic value) {
    return value is Map<String, dynamic> ? value : const {};
  }

  static int _asInt(dynamic value) {
    if (value is num) return value.toInt();
    return int.tryParse('$value') ?? 0;
  }

  static double _asDouble(dynamic value) {
    if (value is num) return value.toDouble();
    return double.tryParse('$value') ?? 0;
  }
}

class RecentReservation {
  const RecentReservation({
    required this.reservationId,
    required this.reservationCode,
    required this.checkInDate,
    required this.checkOutDate,
    required this.status,
    required this.guestFirstName,
    required this.guestLastName,
  });

  final int reservationId;
  final String reservationCode;
  final String checkInDate;
  final String checkOutDate;
  final String status;
  final String guestFirstName;
  final String guestLastName;

  factory RecentReservation.fromJson(Map<String, dynamic> json) {
    return RecentReservation(
      reservationId: DashboardData._asInt(json['reservation_id']),
      reservationCode: '${json['reservation_code'] ?? ''}',
      checkInDate: '${json['check_in_date'] ?? ''}',
      checkOutDate: '${json['check_out_date'] ?? ''}',
      status: '${json['reservation_status'] ?? ''}',
      guestFirstName: '${json['first_name'] ?? ''}',
      guestLastName: '${json['last_name'] ?? ''}',
    );
  }
}
