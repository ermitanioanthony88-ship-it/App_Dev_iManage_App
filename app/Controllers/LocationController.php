<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

class LocationController extends Controller
{
    public function index(): void
    {
        $user = $this->requireAuth();
        $db = Database::connection();
        $propertyId = (int) $user['property_id'];

        $stmt = $db->prepare('SELECT building_id, building_name, description FROM buildings WHERE property_id = ? ORDER BY building_name');
        $stmt->execute([$propertyId]);
        $buildings = $stmt->fetchAll();

        $stmt = $db->prepare(
            'SELECT f.floor_id, f.building_id, f.floor_name, f.floor_number, b.building_name
             FROM floors f
             INNER JOIN buildings b ON b.building_id = f.building_id
             WHERE b.property_id = ?
             ORDER BY b.building_name, f.floor_number'
        );
        $stmt->execute([$propertyId]);
        $floors = $stmt->fetchAll();

        $this->view('locations/index', compact('buildings', 'floors'));
    }

    public function storeBuilding(): void
    {
        $user = $this->requireAuth();
        $this->post();

        $name = trim((string) ($_POST['building_name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        if ($name === '') {
            flash('error', 'Please enter a building name.');
            redirect('/locations');
        }

        try {
            $stmt = Database::connection()->prepare(
                'INSERT INTO buildings (property_id, building_name, description) VALUES (?, ?, ?)'
            );
            $stmt->execute([(int) $user['property_id'], $name, $description !== '' ? $description : null]);
            flash('success', 'Building added successfully.');
        } catch (\PDOException $e) {
            flash('error', 'Could not add building. Check whether that building name already exists.');
        }

        redirect('/locations');
    }

    public function storeFloor(): void
    {
        $user = $this->requireAuth();
        $this->post();

        $buildingId = (int) ($_POST['building_id'] ?? 0);
        $floorName = trim((string) ($_POST['floor_name'] ?? ''));
        $floorNumber = filter_var($_POST['floor_number'] ?? null, FILTER_VALIDATE_INT);

        if ($buildingId < 1 || $floorName === '' || $floorNumber === false || $floorNumber === null) {
            flash('error', 'Select a building and provide a floor name and valid floor number.');
            redirect('/locations');
        }

        $db = Database::connection();
        $check = $db->prepare('SELECT building_id FROM buildings WHERE building_id = ? AND property_id = ?');
        $check->execute([$buildingId, (int) $user['property_id']]);
        if (!$check->fetchColumn()) {
            flash('error', 'The selected building could not be found.');
            redirect('/locations');
        }

        try {
            $stmt = $db->prepare('INSERT INTO floors (building_id, floor_name, floor_number) VALUES (?, ?, ?)');
            $stmt->execute([$buildingId, $floorName, $floorNumber]);
            flash('success', 'Floor added successfully.');
        } catch (\PDOException $e) {
            flash('error', 'Could not add floor. That floor number may already exist in the selected building.');
        }

        redirect('/locations');
    }
}
