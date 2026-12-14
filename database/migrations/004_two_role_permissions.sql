-- iManage two-role authorization model.
-- Run once against an existing hotel_room_manager database after taking a backup.

START TRANSACTION;

INSERT IGNORE INTO roles (role_name, description) VALUES
('ADMIN', 'Full property administration access'),
('MAINTENANCE', 'Assigned housekeeping and maintenance work');

-- Preserve existing accounts while consolidating the former role assignments.
-- Unassign operational tasks held by former office roles so they can be
-- reassigned to a MAINTENANCE account. Existing housekeeping/maintenance
-- assignees remain assigned.
UPDATE housekeeping_tasks h
JOIN users u ON u.user_id = h.assigned_to
JOIN roles old_role ON old_role.role_id = u.role_id
SET h.assigned_to = NULL
WHERE old_role.role_name IN ('MANAGER', 'RECEPTIONIST', 'ACCOUNTANT');

UPDATE maintenance_requests m
JOIN users u ON u.user_id = m.assigned_to
JOIN roles old_role ON old_role.role_id = u.role_id
SET m.assigned_to = NULL
WHERE old_role.role_name IN ('MANAGER', 'RECEPTIONIST', 'ACCOUNTANT');

UPDATE users u
JOIN roles old_role ON old_role.role_id = u.role_id
JOIN roles admin_role ON admin_role.role_name = 'ADMIN'
JOIN roles maintenance_role ON maintenance_role.role_name = 'MAINTENANCE'
SET u.role_id = CASE
    WHEN old_role.role_name IN ('MANAGER', 'RECEPTIONIST', 'ACCOUNTANT', 'ADMIN')
        THEN admin_role.role_id
    ELSE maintenance_role.role_id
END;

-- Remove old role grants before removing the obsolete role records.
DELETE FROM role_permissions;

DELETE FROM roles
WHERE role_name NOT IN ('ADMIN', 'MAINTENANCE');

INSERT IGNORE INTO permissions (permission_name, description) VALUES
('dashboard.view', 'View the dashboard'),
('rooms.view', 'View room information'),
('rooms.manage', 'Create, update and delete rooms'),
('room_types.view', 'View room types'),
('room_types.manage', 'Manage room types'),
('units.view', 'View rentable units and beds'),
('units.manage', 'Manage rentable units and beds'),
('property_structure.view', 'View buildings and floors'),
('property_structure.manage', 'Manage buildings and floors'),
('guests.manage', 'Manage guests and tenants'),
('reservations.manage', 'Manage reservations and check-in/check-out'),
('housekeeping.view', 'View housekeeping tasks'),
('housekeeping.manage', 'Create, assign and delete housekeeping tasks'),
('housekeeping.update_assigned', 'Update status and notes on assigned housekeeping tasks'),
('maintenance.view', 'View maintenance requests'),
('maintenance.manage', 'Create, assign and delete maintenance requests'),
('maintenance.update_assigned', 'Update status on assigned maintenance requests'),
('staff.manage', 'View and manage staff accounts'),
('settings.manage', 'Manage property settings'),
('finance.view', 'View financial records and reports'),
('finance.manage', 'Manage invoices, payments and expenses');

-- ADMIN receives every permission.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'ADMIN';

-- MAINTENANCE receives only the tools needed for assigned operational work.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.permission_name IN (
    'dashboard.view',
    'rooms.view',
    'housekeeping.view',
    'housekeeping.update_assigned',
    'maintenance.view',
    'maintenance.update_assigned'
)
WHERE r.role_name = 'MAINTENANCE';

COMMIT;
