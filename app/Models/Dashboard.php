<?php
namespace App\Models;

final class Dashboard extends Model
{
    public function overview(array $user): array
    {
        $propertyId = (int) $user['property_id'];
        $rooms = $this->rooms($propertyId);
        $occupancyRate = $rooms['active'] > 0
            ? (int) round(($rooms['occupied'] / $rooms['active']) * 100)
            : 0;
        if (strtoupper((string) ($user['role'] ?? $user['role_name'] ?? '')) === 'MAINTENANCE') {
            return [
                'rooms' => $rooms,
                'bookings' => 0,
                'guests' => 0,
                'revenue' => 0.0,
                'recentReservations' => [],
                'arrivalsToday' => [],
                'departuresToday' => [],
                'arrivalCount' => 0,
                'departureCount' => 0,
                'occupancyRate' => $occupancyRate,
                'assignedHousekeeping' => $this->assignedHousekeepingCount($propertyId, (int) $user['user_id']),
                'assignedMaintenance' => $this->assignedMaintenanceCount($propertyId, (int) $user['user_id']),
            ];
        }

        $overview = [
            'rooms' => $rooms,
            'bookings' => $this->upcomingBookingCount($propertyId),
            'guests' => $this->guestCount($propertyId),
            'revenue' => $this->monthlyRevenue($propertyId),
            'recentReservations' => $this->recentReservations($propertyId),
            'arrivalsToday' => [],
            'departuresToday' => [],
            'arrivalCount' => 0,
            'departureCount' => 0,
            'occupancyRate' => $occupancyRate,
        ];

        $overview['arrivalCount'] = $this->dailyReservationCount($propertyId, 'check_in_date', ['PENDING', 'CONFIRMED']);
        $overview['departureCount'] = $this->dailyReservationCount($propertyId, 'check_out_date', ['CHECKED_IN']);
        $overview['arrivalsToday'] = $this->dailyReservations($propertyId, 'check_in_date', ['PENDING', 'CONFIRMED']);
        $overview['departuresToday'] = $this->dailyReservations($propertyId, 'check_out_date', ['CHECKED_IN']);

        return $overview;
    }

    public function apiResponse(array $overview, bool $isMaintenance): array
    {
        $response = [
            'rooms' => $overview['rooms'],
            'bookings' => $isMaintenance ? 0 : $overview['bookings'],
            'guests' => $isMaintenance ? 0 : $overview['guests'],
            'revenue_this_month' => $isMaintenance ? 0 : $overview['revenue'],
            'recent_reservations' => $isMaintenance ? [] : $overview['recentReservations'],
            'arrivals_today' => $isMaintenance ? 0 : $overview['arrivalCount'],
            'departures_today' => $isMaintenance ? 0 : $overview['departureCount'],
            'occupancy_rate' => $overview['occupancyRate'],
        ];

        if ($isMaintenance) {
            $response['assigned_housekeeping_tasks'] = $overview['assignedHousekeeping'];
            $response['assigned_maintenance_requests'] = $overview['assignedMaintenance'];
        }

        return $response;
    }

    private function rooms(int $propertyId): array
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS total,
            COALESCE(SUM(room_status IS NULL OR room_status <> 'INACTIVE'), 0) AS active,
            COALESCE(SUM(room_status = 'AVAILABLE'), 0) AS available,
            COALESCE(SUM(room_status = 'OCCUPIED'), 0) AS occupied,
            COALESCE(SUM(room_status = 'RESERVED'), 0) AS reserved,
            COALESCE(SUM(room_status IN ('DIRTY', 'CLEANING')), 0) AS needs_service,
            COALESCE(SUM(room_status = 'DIRTY'), 0) AS dirty,
            COALESCE(SUM(room_status = 'CLEANING'), 0) AS cleaning,
            COALESCE(SUM(room_status = 'MAINTENANCE'), 0) AS maintenance
            FROM rooms
            WHERE property_id = ?");
        $stmt->execute([$propertyId]);
        $rooms = $stmt->fetch() ?: [];

        foreach (['total', 'active', 'available', 'occupied', 'reserved', 'needs_service', 'dirty', 'cleaning', 'maintenance'] as $key) {
            $rooms[$key] = (int) ($rooms[$key] ?? 0);
        }

        return $rooms;
    }

    private function upcomingBookingCount(int $propertyId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*)
            FROM reservations
            WHERE property_id = ?
              AND reservation_status IN ('PENDING', 'CONFIRMED')
              AND check_in_date >= CURRENT_DATE()");
        $stmt->execute([$propertyId]);

        return (int) $stmt->fetchColumn();
    }

    private function guestCount(int $propertyId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM guests WHERE property_id = ?');
        $stmt->execute([$propertyId]);

        return (int) $stmt->fetchColumn();
    }

    private function monthlyRevenue(int $propertyId): float
    {
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(py.amount), 0)
            FROM payments py
            JOIN invoices i ON i.invoice_id = py.invoice_id
            JOIN reservations r ON r.reservation_id = i.reservation_id
            WHERE r.property_id = ?
              AND py.payment_status = 'COMPLETED'
              AND py.payment_date >= DATE_FORMAT(CURRENT_DATE(), '%Y-%m-01')
              AND py.payment_date < DATE_ADD(LAST_DAY(CURRENT_DATE()), INTERVAL 1 DAY)");
        $stmt->execute([$propertyId]);

        return (float) $stmt->fetchColumn();
    }

    private function recentReservations(int $propertyId): array
    {
        $stmt = $this->db->prepare("SELECT r.reservation_id, r.reservation_code, r.check_in_date,
                r.check_out_date, r.reservation_status, r.total_amount,
                g.guest_id, g.first_name, g.last_name,
                (SELECT GROUP_CONCAT(DISTINCT rm.room_number ORDER BY rm.room_number SEPARATOR ', ')
                 FROM reservation_units ru
                 JOIN rentable_units u ON u.unit_id = ru.unit_id
                 JOIN rooms rm ON rm.room_id = u.room_id
                 WHERE ru.reservation_id = r.reservation_id) AS room_numbers
            FROM reservations r
            JOIN guests g ON g.guest_id = r.guest_id
            WHERE r.property_id = ?
            ORDER BY r.created_at DESC, r.reservation_id DESC
            LIMIT 6");
        $stmt->execute([$propertyId]);

        return $stmt->fetchAll();
    }

    private function dailyReservationCount(int $propertyId, string $dateColumn, array $statuses): int
    {
        $statusPlaceholders = implode(', ', array_fill(0, count($statuses), '?'));
        $stmt = $this->db->prepare("SELECT COUNT(*)
            FROM reservations
            WHERE property_id = ?
              AND reservation_status IN ({$statusPlaceholders})
              AND {$dateColumn} >= CURRENT_DATE()
              AND {$dateColumn} < DATE_ADD(CURRENT_DATE(), INTERVAL 1 DAY)");
        $stmt->execute(array_merge([$propertyId], $statuses));

        return (int) $stmt->fetchColumn();
    }

    private function dailyReservations(int $propertyId, string $dateColumn, array $statuses): array
    {
        $statusPlaceholders = implode(', ', array_fill(0, count($statuses), '?'));
        $stmt = $this->db->prepare("SELECT r.reservation_id, r.reservation_code, r.{$dateColumn} AS event_date,
                r.reservation_status, g.first_name, g.last_name,
                (SELECT GROUP_CONCAT(DISTINCT rm.room_number ORDER BY rm.room_number SEPARATOR ', ')
                 FROM reservation_units ru
                 JOIN rentable_units u ON u.unit_id = ru.unit_id
                 JOIN rooms rm ON rm.room_id = u.room_id
                 WHERE ru.reservation_id = r.reservation_id) AS room_numbers
            FROM reservations r
            JOIN guests g ON g.guest_id = r.guest_id
            WHERE r.property_id = ?
              AND r.reservation_status IN ({$statusPlaceholders})
              AND r.{$dateColumn} >= CURRENT_DATE()
              AND r.{$dateColumn} < DATE_ADD(CURRENT_DATE(), INTERVAL 1 DAY)
            ORDER BY r.{$dateColumn} ASC, r.reservation_id ASC
            LIMIT 6");
        $stmt->execute(array_merge([$propertyId], $statuses));

        return $stmt->fetchAll();
    }

    private function assignedHousekeepingCount(int $propertyId, int $userId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*)
            FROM housekeeping_tasks h
            JOIN rooms r ON r.room_id = h.room_id
            WHERE r.property_id = ?
              AND h.assigned_to = ?
              AND h.task_status IN ('PENDING', 'IN_PROGRESS')");
        $stmt->execute([$propertyId, $userId]);

        return (int) $stmt->fetchColumn();
    }

    private function assignedMaintenanceCount(int $propertyId, int $userId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*)
            FROM maintenance_requests m
            JOIN rooms r ON r.room_id = m.room_id
            WHERE r.property_id = ?
              AND m.assigned_to = ?
              AND m.maintenance_status IN ('REPORTED', 'IN_PROGRESS', 'ON_HOLD')");
        $stmt->execute([$propertyId, $userId]);

        return (int) $stmt->fetchColumn();
    }
}
