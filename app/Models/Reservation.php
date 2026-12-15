<?php
namespace App\Models;

class Reservation extends Model
{
    public const PAYMENT_METHODS = ['CASH', 'CREDIT_CARD', 'DEBIT_CARD', 'BANK_TRANSFER', 'GCASH', 'MAYA', 'OTHER'];

    public function all(int $property): array
    {
        $stmt = $this->db->prepare("SELECT r.*, g.first_name, g.last_name,
                COALESCE(i.amount_paid, 0) AS amount_paid,
                COALESCE(i.balance, r.total_amount) AS balance
            FROM reservations r
            JOIN guests g ON g.guest_id = r.guest_id
            LEFT JOIN (
                SELECT reservation_id, SUM(amount_paid) AS amount_paid, SUM(balance) AS balance
                FROM invoices
                GROUP BY reservation_id
            ) i ON i.reservation_id = r.reservation_id
            WHERE r.property_id = ?
            ORDER BY r.created_at DESC
            LIMIT 300");
        $stmt->execute([$property]);

        return $stmt->fetchAll();
    }

    public function guests(int $propertyId): array
    {
        $stmt = $this->db->prepare('SELECT guest_id, first_name, last_name FROM guests WHERE property_id = ? ORDER BY last_name, first_name');
        $stmt->execute([$propertyId]);

        return $stmt->fetchAll();
    }

    public function units(int $property): array
    {
        $stmt = $this->db->prepare("SELECT u.unit_id, u.unit_code, u.unit_name, r.room_number, rt.type_name
            FROM rentable_units u
            JOIN rooms r ON r.room_id = u.room_id
            JOIN room_types rt ON rt.room_type_id = r.room_type_id
            WHERE r.property_id = ? AND u.unit_status NOT IN ('MAINTENANCE', 'INACTIVE')
            ORDER BY r.room_number, u.unit_code");
        $stmt->execute([$property]);

        return $stmt->fetchAll();
    }

    public function create(array $data, int $userId): int
    {
        $totalCents = $this->toCents($data['total_amount']);
        $paidCents = $this->toCents($data['initial_payment_amount'] ?? '0');
        $paymentMethod = (string) ($data['initial_payment_method'] ?? 'CASH');
        if ($paidCents > $totalCents) {
            throw new \InvalidArgumentException('Initial payment cannot exceed the reservation total.');
        }
        if (!in_array($paymentMethod, self::PAYMENT_METHODS, true)) {
            throw new \InvalidArgumentException('Choose a valid payment method.');
        }

        $this->db->beginTransaction();
        try {
            $unitLock = $this->db->prepare("SELECT ru.unit_id, ru.unit_status, rm.room_id, rm.room_status
                FROM rentable_units ru
                JOIN rooms rm ON rm.room_id = ru.room_id
                WHERE ru.unit_id = ? AND rm.property_id = ?
                FOR UPDATE");
            $unitLock->execute([$data['unit_id'], $data['property_id']]);
            $unit = $unitLock->fetch();
            if (!$unit) {
                throw new \RuntimeException('The selected unit does not belong to this property.');
            }
            if (in_array($unit['unit_status'], ['MAINTENANCE', 'INACTIVE'], true) || in_array($unit['room_status'], ['MAINTENANCE', 'INACTIVE'], true)) {
                throw new \RuntimeException('The selected unit or room is not bookable.');
            }

            $guestCheck = $this->db->prepare('SELECT 1 FROM guests WHERE guest_id = ? AND property_id = ?');
            $guestCheck->execute([$data['guest_id'], $data['property_id']]);
            if (!$guestCheck->fetchColumn()) {
                throw new \RuntimeException('The selected guest does not belong to this property.');
            }

            $check = $this->db->prepare("SELECT COUNT(*)
                FROM reservation_units ru
                JOIN reservations r ON r.reservation_id = ru.reservation_id
                WHERE ru.unit_id = ?
                  AND r.reservation_status IN ('PENDING', 'CONFIRMED', 'CHECKED_IN')
                  AND r.check_in_date < ?
                  AND r.check_out_date > ?");
            $check->execute([$data['unit_id'], $data['check_out_date'], $data['check_in_date']]);
            $block = $this->db->prepare('SELECT COUNT(*) FROM availability_blocks WHERE unit_id = ? AND start_date < ? AND end_date > ?');
            $block->execute([$data['unit_id'], $data['check_out_date'], $data['check_in_date']]);
            if ((int) $check->fetchColumn() > 0 || (int) $block->fetchColumn() > 0) {
                throw new \RuntimeException('That room or bed is not available for the selected dates.');
            }

            $code = 'RSV-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $stmt = $this->db->prepare("INSERT INTO reservations(
                    property_id, guest_id, reservation_code, booking_source, reservation_status,
                    check_in_date, check_out_date, number_of_adults, number_of_children,
                    total_amount, special_requests, created_by
                ) VALUES (?, ?, ?, ?, 'CONFIRMED', ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $data['property_id'],
                $data['guest_id'],
                $code,
                $data['booking_source'],
                $data['check_in_date'],
                $data['check_out_date'],
                $data['number_of_adults'],
                $data['number_of_children'],
                $this->decimal($totalCents),
                $data['special_requests'] ?: null,
                $userId,
            ]);
            $reservationId = (int) $this->db->lastInsertId();

            $unitInsert = $this->db->prepare("INSERT INTO reservation_units(
                    reservation_id, unit_id, assigned_rate, rate_duration, number_of_occupants, subtotal
                ) VALUES (?, ?, ?, ?, ?, ?)");
            $unitInsert->execute([
                $reservationId,
                $data['unit_id'],
                $data['assigned_rate'],
                $data['rate_duration'],
                $data['number_of_adults'] + $data['number_of_children'],
                $this->decimal($totalCents),
            ]);
            $this->createInvoice($reservationId, $totalCents, $paidCents, $paymentMethod, $userId);
            $this->synchronizeInventoryForUnits([(int) $data['unit_id']]);

            $this->db->commit();

            return $reservationId;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function recordPayment(int $reservationId, int $propertyId, string $amount, string $method, int $receivedBy): void
    {
        $amountCents = $this->toCents($amount);
        if ($amountCents < 1) {
            throw new \InvalidArgumentException('Payment amount must be greater than zero.');
        }
        if (!in_array($method, self::PAYMENT_METHODS, true)) {
            throw new \InvalidArgumentException('Choose a valid payment method.');
        }

        $this->db->beginTransaction();
        try {
            $reservationStmt = $this->db->prepare('SELECT reservation_id, total_amount, reservation_status FROM reservations WHERE reservation_id = ? AND property_id = ? FOR UPDATE');
            $reservationStmt->execute([$reservationId, $propertyId]);
            $reservation = $reservationStmt->fetch();
            if (!$reservation) {
                throw new \RuntimeException('Reservation not found.');
            }
            if (!in_array($reservation['reservation_status'], ['PENDING', 'CONFIRMED', 'CHECKED_IN', 'CHECKED_OUT'], true)) {
                throw new \RuntimeException('Payments cannot be recorded for a cancelled or inactive reservation.');
            }

            $invoiceStmt = $this->db->prepare('SELECT invoice_id, balance FROM invoices WHERE reservation_id = ? ORDER BY invoice_id LIMIT 1 FOR UPDATE');
            $invoiceStmt->execute([$reservationId]);
            $invoice = $invoiceStmt->fetch();
            if (!$invoice) {
                $totalCents = $this->toCents($reservation['total_amount']);
                $invoiceId = $this->createInvoice($reservationId, $totalCents, 0, 'CASH', $receivedBy);
                $invoice = ['invoice_id' => $invoiceId, 'balance' => $this->decimal($totalCents)];
            }

            $updateInvoice = $this->db->prepare("UPDATE invoices
                SET invoice_status = CASE WHEN amount_paid + ? >= total_amount THEN 'PAID' ELSE 'PARTIALLY_PAID' END,
                    amount_paid = amount_paid + ?,
                    balance = balance - ?
                WHERE invoice_id = ? AND balance >= ?");
            $amountDecimal = $this->decimal($amountCents);
            $updateInvoice->execute([$amountDecimal, $amountDecimal, $amountDecimal, $invoice['invoice_id'], $amountDecimal]);
            if ($updateInvoice->rowCount() !== 1) {
                throw new \RuntimeException('Payment cannot exceed the remaining balance.');
            }

            $this->insertPayment((int) $invoice['invoice_id'], $amountCents, $method, $receivedBy);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function updateInvoiceTotal(int $reservationId, string|int|float $total, int $receivedBy): bool
    {
        $totalCents = $this->toCents($total);
        $stmt = $this->db->prepare('SELECT invoice_id, amount_paid FROM invoices WHERE reservation_id = ? ORDER BY invoice_id LIMIT 1 FOR UPDATE');
        $stmt->execute([$reservationId]);
        $invoice = $stmt->fetch();
        if (!$invoice) {
            $this->createInvoice($reservationId, $totalCents, 0, 'CASH', $receivedBy);

            return true;
        }

        $paidCents = $this->toCents($invoice['amount_paid']);
        if ($paidCents > $totalCents) {
            return false;
        }

        $balanceCents = $totalCents - $paidCents;
        $status = $balanceCents === 0 ? 'PAID' : ($paidCents > 0 ? 'PARTIALLY_PAID' : 'UNPAID');
        $update = $this->db->prepare('UPDATE invoices
            SET subtotal = ?, total_amount = ?, balance = ?, invoice_status = ?
            WHERE invoice_id = ?');
        $update->execute([
            $this->decimal($totalCents),
            $this->decimal($totalCents),
            $this->decimal($balanceCents),
            $status,
            $invoice['invoice_id'],
        ]);

        return true;
    }

    public function cancel(int $id, int $property, ?string $reason = null): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT reservation_status FROM reservations WHERE reservation_id = ? AND property_id = ? FOR UPDATE');
            $stmt->execute([$id, $property]);
            $status = $stmt->fetchColumn();
            if (!in_array($status, ['PENDING', 'CONFIRMED'], true)) {
                $this->db->commit();

                return false;
            }

            $update = $this->db->prepare("UPDATE reservations
                SET reservation_status = 'CANCELLED', cancellation_reason = ?
                WHERE reservation_id = ? AND property_id = ?");
            $update->execute([$reason, $id, $property]);
            $this->synchronizeInventoryForUnits($this->unitIdsForReservation($id));
            $this->db->commit();

            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function transitionStay(int $id, int $property, string $action, int $user): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM reservations WHERE reservation_id = ? AND property_id = ? FOR UPDATE');
            $stmt->execute([$id, $property]);
            $reservation = $stmt->fetch();
            if (!$reservation) {
                throw new \RuntimeException('Reservation not found.');
            }

            if ($action === 'in' && $reservation['reservation_status'] === 'CONFIRMED') {
                $this->db->prepare("UPDATE reservations SET reservation_status = 'CHECKED_IN' WHERE reservation_id = ?")->execute([$id]);
                $stay = $this->db->prepare("INSERT INTO stays(reservation_id, guest_id, actual_check_in, stay_status, checked_in_by)
                    VALUES (?, ?, NOW(), 'CHECKED_IN', ?)");
                $stay->execute([$id, $reservation['guest_id'], $user]);
            } elseif ($action === 'out' && $reservation['reservation_status'] === 'CHECKED_IN') {
                $this->db->prepare("UPDATE reservations SET reservation_status = 'CHECKED_OUT' WHERE reservation_id = ?")->execute([$id]);
                $stay = $this->db->prepare("UPDATE stays
                    SET actual_check_out = NOW(), stay_status = 'CHECKED_OUT', checked_out_by = ?
                    WHERE reservation_id = ? AND stay_status = 'CHECKED_IN'");
                $stay->execute([$user, $id]);
            } else {
                throw new \RuntimeException('The reservation is not in a state that supports this stay transition.');
            }

            $this->synchronizeInventoryForUnits($this->unitIdsForReservation($id));
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function synchronizeInventoryForUnits(array $unitIds): void
    {
        $ids = [];
        foreach ($unitIds as $unitId) {
            $unitId = (int) $unitId;
            if ($unitId > 0) {
                $ids[$unitId] = $unitId;
            }
        }
        if (!$ids) {
            return;
        }

        $ids = array_values($ids);
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $unitStmt = $this->db->prepare("SELECT unit_id, room_id FROM rentable_units
            WHERE unit_id IN ({$placeholders})
            ORDER BY room_id, unit_id
            FOR UPDATE");
        $unitStmt->execute($ids);
        $units = $unitStmt->fetchAll();
        $roomIds = [];

        foreach ($units as $unit) {
            $unitId = (int) $unit['unit_id'];
            $roomId = (int) $unit['room_id'];
            $roomIds[$roomId] = $roomId;

            $statusStmt = $this->db->prepare("SELECT r.reservation_status
                FROM reservations r
                JOIN reservation_units ru ON ru.reservation_id = r.reservation_id
                WHERE ru.unit_id = ?
                  AND r.reservation_status IN ('PENDING', 'CONFIRMED', 'CHECKED_IN')
                FOR UPDATE");
            $statusStmt->execute([$unitId]);
            $status = $this->inventoryStatus($statusStmt->fetchAll(\PDO::FETCH_COLUMN));
            $update = $this->db->prepare("UPDATE rentable_units
                SET unit_status = ?
                WHERE unit_id = ? AND unit_status NOT IN ('MAINTENANCE', 'INACTIVE')");
            $update->execute([$status, $unitId]);
        }

        if (!$roomIds) {
            return;
        }

        $roomIds = array_values($roomIds);
        $roomPlaceholders = implode(', ', array_fill(0, count($roomIds), '?'));
        $roomLock = $this->db->prepare("SELECT room_id FROM rooms
            WHERE room_id IN ({$roomPlaceholders})
            ORDER BY room_id
            FOR UPDATE");
        $roomLock->execute($roomIds);

        foreach ($roomIds as $roomId) {
            $statusStmt = $this->db->prepare("SELECT r.reservation_status
                FROM reservations r
                JOIN reservation_units ru ON ru.reservation_id = r.reservation_id
                JOIN rentable_units u ON u.unit_id = ru.unit_id
                WHERE u.room_id = ?
                  AND r.reservation_status IN ('PENDING', 'CONFIRMED', 'CHECKED_IN')
                FOR UPDATE");
            $statusStmt->execute([$roomId]);
            $status = $this->inventoryStatus($statusStmt->fetchAll(\PDO::FETCH_COLUMN));
            $update = $this->db->prepare("UPDATE rooms
                SET room_status = ?
                WHERE room_id = ?
                  AND room_status NOT IN ('MAINTENANCE', 'INACTIVE')
                  AND (? <> 'AVAILABLE' OR room_status NOT IN ('DIRTY', 'CLEANING'))");
            $update->execute([$status, $roomId, $status]);
        }
    }

    private function createInvoice(int $reservationId, int $totalCents, int $paidCents, string $method, int $receivedBy): int
    {
        $balanceCents = $totalCents - $paidCents;
        $status = $balanceCents === 0 ? 'PAID' : ($paidCents > 0 ? 'PARTIALLY_PAID' : 'UNPAID');
        $stmt = $this->db->prepare('INSERT INTO invoices(
                reservation_id, invoice_number, subtotal, total_amount, amount_paid, balance, invoice_status
            ) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $reservationId,
            'INV-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(5))),
            $this->decimal($totalCents),
            $this->decimal($totalCents),
            $this->decimal($paidCents),
            $this->decimal($balanceCents),
            $status,
        ]);
        $invoiceId = (int) $this->db->lastInsertId();

        if ($paidCents > 0) {
            $this->insertPayment($invoiceId, $paidCents, $method, $receivedBy);
        }

        return $invoiceId;
    }

    private function insertPayment(int $invoiceId, int $amountCents, string $method, int $receivedBy): void
    {
        $stmt = $this->db->prepare("INSERT INTO payments(invoice_id, payment_method, amount, payment_status, received_by)
            VALUES (?, ?, ?, 'COMPLETED', ?)");
        $stmt->execute([$invoiceId, $method, $this->decimal($amountCents), $receivedBy]);
    }

    private function unitIdsForReservation(int $reservationId): array
    {
        $stmt = $this->db->prepare('SELECT unit_id FROM reservation_units WHERE reservation_id = ? ORDER BY unit_id');
        $stmt->execute([$reservationId]);

        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    private function inventoryStatus(array $reservationStatuses): string
    {
        if (in_array('CHECKED_IN', $reservationStatuses, true)) {
            return 'OCCUPIED';
        }
        if (count($reservationStatuses) > 0) {
            return 'RESERVED';
        }

        return 'AVAILABLE';
    }

    private function toCents(string|int|float $amount): int
    {
        $amount = trim((string) $amount);
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
            throw new \InvalidArgumentException('Enter an amount with no more than two decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;
        if (strlen($whole) > 10) {
            throw new \InvalidArgumentException('The amount exceeds the supported limit.');
        }

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function decimal(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
