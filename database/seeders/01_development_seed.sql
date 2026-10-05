-- ============================================================
-- Campus Service Booking System
-- Development Seed Data
-- ============================================================
--
-- Purpose:
--   Development/demo data for local testing.
--
-- IMPORTANT:
--   This file is NOT part of schema.sql.
--   Do not use these accounts/passwords in production.
--
-- Demo password for all demo users:
--   Password123!
--
-- Password hashes below are bcrypt hashes generated for the
-- development password above.
-- ============================================================


BEGIN;


-- ============================================================
-- 1. ROLES
-- ============================================================

INSERT INTO roles (name, description)
VALUES
    ('user', 'Standard system user'),
    ('supervisor', 'Supervisor responsible for reviewing assigned resource bookings'),
    ('admin', 'System administrator')
ON CONFLICT (name) DO NOTHING;


-- ============================================================
-- 2. USERS
-- ============================================================

INSERT INTO users (
    username,
    email,
    password_hash,
    full_name,
    phone,
    is_active
)
VALUES
    (
        'admin',
        'admin@campus.local',
        '$2y$10$8j5kI0diLu0KT3okljs5me4PspjYfqhQGQpEsLN8LS.QwE.Z5u8tq',
        'System Administrator',
        '0900000001',
        TRUE
    ),
    (
        'supervisor1',
        'supervisor1@campus.local',
        '$2y$10$8j5kI0diLu0KT3okljs5me4PspjYfqhQGQpEsLN8LS.QwE.Z5u8tq',
        'Supervisor One',
        '0900000002',
        TRUE
    ),
    (
        'supervisor2',
        'supervisor2@campus.local',
        '$2y$10$8j5kI0diLu0KT3okljs5me4PspjYfqhQGQpEsLN8LS.QwE.Z5u8tq',
        'Supervisor Two',
        '0900000003',
        TRUE
    ),
    (
        'user1',
        'user1@campus.local',
        '$2y$10$8j5kI0diLu0KT3okljs5me4PspjYfqhQGQpEsLN8LS.QwE.Z5u8tq',
        'Test User One',
        '0900000004',
        TRUE
    ),
    (
        'user2',
        'user2@campus.local',
        '$2y$10$8j5kI0diLu0KT3okljs5me4PspjYfqhQGQpEsLN8LS.QwE.Z5u8tq',
        'Test User Two',
        '0900000005',
        TRUE
    )
ON CONFLICT (username) DO NOTHING;


-- ============================================================
-- 3. USER ROLES
-- ============================================================

INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
JOIN roles r ON r.name = 'admin'
WHERE u.username = 'admin'
ON CONFLICT (user_id, role_id) DO NOTHING;


INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
JOIN roles r ON r.name = 'supervisor'
WHERE u.username IN ('supervisor1', 'supervisor2')
ON CONFLICT (user_id, role_id) DO NOTHING;


INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
JOIN roles r ON r.name = 'user'
WHERE u.username IN ('user1', 'user2')
ON CONFLICT (user_id, role_id) DO NOTHING;


-- ============================================================
-- 4. RESOURCE TYPES
-- ============================================================

INSERT INTO resource_types (
    name,
    description,
    requires_approval,
    is_active
)
VALUES
    (
        'Study Room',
        'General-purpose study room',
        FALSE,
        TRUE
    ),
    (
        'Computer Lab',
        'Computer laboratory requiring supervisor approval',
        TRUE,
        TRUE
    ),
    (
        'Meeting Room',
        'Meeting and discussion room',
        TRUE,
        TRUE
    ),
    (
        'Sports Court',
        'Indoor sports court',
        FALSE,
        TRUE
    )
ON CONFLICT (name) DO NOTHING;


-- ============================================================
-- 5. LOCATIONS
-- ============================================================

INSERT INTO locations (
    name,
    building,
    floor,
    room_number,
    description,
    is_active
)
VALUES
    (
        'Building A - Room A101',
        'Building A',
        '1',
        'A101',
        'General study room area',
        TRUE
    ),
    (
        'Building A - Lab A201',
        'Building A',
        '2',
        'A201',
        'Computer laboratory',
        TRUE
    ),
    (
        'Building B - Room B301',
        'Building B',
        '3',
        'B301',
        'Meeting room',
        TRUE
    ),
    (
        'Sports Center - Court 1',
        'Sports Center',
        '1',
        'C01',
        'Indoor sports court',
        TRUE
    )
ON CONFLICT (name) DO NOTHING;


-- ============================================================
-- 6. RESOURCES
-- ============================================================

INSERT INTO resources (
    resource_type_id,
    location_id,
    name,
    description,
    capacity,
    status,
    is_active
)
SELECT
    rt.id,
    l.id,
    'Study Room A101',
    'Quiet study room for individual or group study.',
    8,
    'available',
    TRUE
FROM resource_types rt
JOIN locations l
    ON l.name = 'Building A - Room A101'
WHERE rt.name = 'Study Room'
  AND NOT EXISTS (
      SELECT 1
      FROM resources r
      WHERE r.location_id = l.id
        AND r.name = 'Study Room A101'
  );


INSERT INTO resources (
    resource_type_id,
    location_id,
    name,
    description,
    capacity,
    status,
    is_active
)
SELECT
    rt.id,
    l.id,
    'Computer Lab A201',
    'Computer laboratory requiring supervisor approval.',
    40,
    'available',
    TRUE
FROM resource_types rt
JOIN locations l
    ON l.name = 'Building A - Lab A201'
WHERE rt.name = 'Computer Lab'
  AND NOT EXISTS (
      SELECT 1
      FROM resources r
      WHERE r.location_id = l.id
        AND r.name = 'Computer Lab A201'
  );


INSERT INTO resources (
    resource_type_id,
    location_id,
    name,
    description,
    capacity,
    status,
    is_active
)
SELECT
    rt.id,
    l.id,
    'Meeting Room B301',
    'Meeting room for academic and student activities.',
    12,
    'available',
    TRUE
FROM resource_types rt
JOIN locations l
    ON l.name = 'Building B - Room B301'
WHERE rt.name = 'Meeting Room'
  AND NOT EXISTS (
      SELECT 1
      FROM resources r
      WHERE r.location_id = l.id
        AND r.name = 'Meeting Room B301'
  );


INSERT INTO resources (
    resource_type_id,
    location_id,
    name,
    description,
    capacity,
    status,
    is_active
)
SELECT
    rt.id,
    l.id,
    'Sports Court 1',
    'Indoor court for student sports activities.',
    20,
    'available',
    TRUE
FROM resource_types rt
JOIN locations l
    ON l.name = 'Sports Center - Court 1'
WHERE rt.name = 'Sports Court'
  AND NOT EXISTS (
      SELECT 1
      FROM resources r
      WHERE r.location_id = l.id
        AND r.name = 'Sports Court 1'
  );


-- ============================================================
-- 7. RESOURCE SUPERVISORS
-- ============================================================

INSERT INTO resource_supervisors (
    resource_id,
    supervisor_id
)
SELECT
    r.id,
    u.id
FROM resources r
JOIN users u
    ON u.username = 'supervisor1'
WHERE r.name = 'Computer Lab A201'
ON CONFLICT (resource_id, supervisor_id) DO NOTHING;


INSERT INTO resource_supervisors (
    resource_id,
    supervisor_id
)
SELECT
    r.id,
    u.id
FROM resources r
JOIN users u
    ON u.username = 'supervisor2'
WHERE r.name = 'Meeting Room B301'
ON CONFLICT (resource_id, supervisor_id) DO NOTHING;


-- ============================================================
-- 8. TIME SLOTS
-- ============================================================

INSERT INTO time_slots (
    slot_date,
    start_time,
    end_time,
    is_peak,
    is_active
)
VALUES
    (CURRENT_DATE + INTERVAL '1 day', '08:00', '10:00', FALSE, TRUE),
    (CURRENT_DATE + INTERVAL '1 day', '10:00', '12:00', TRUE, TRUE),
    (CURRENT_DATE + INTERVAL '1 day', '13:00', '15:00', TRUE, TRUE),
    (CURRENT_DATE + INTERVAL '1 day', '15:00', '17:00', FALSE, TRUE),
    (CURRENT_DATE + INTERVAL '2 days', '08:00', '10:00', FALSE, TRUE),
    (CURRENT_DATE + INTERVAL '2 days', '10:00', '12:00', TRUE, TRUE),
    (CURRENT_DATE + INTERVAL '2 days', '13:00', '15:00', TRUE, TRUE),
    (CURRENT_DATE + INTERVAL '2 days', '15:00', '17:00', FALSE, TRUE)
ON CONFLICT (slot_date, start_time, end_time) DO NOTHING;


-- ============================================================
-- 9. POLICIES
-- ============================================================

INSERT INTO policies (
    policy_key,
    policy_value,
    description,
    is_active
)
VALUES
    (
        'max_peak_bookings_per_user_per_week',
        '2',
        'Maximum number of peak-hour bookings a user may have per week.',
        TRUE
    ),
    (
        'max_booking_duration_hours',
        '2',
        'Maximum duration of a single booking.',
        TRUE
    ),
    (
        'minimum_booking_notice_hours',
        '1',
        'Minimum number of hours before a booking can start.',
        TRUE
    )
ON CONFLICT (policy_key) DO NOTHING;


-- ============================================================
-- 10. SYSTEM SETTINGS
-- ============================================================

INSERT INTO system_settings (
    setting_key,
    setting_value,
    description,
    is_active
)
VALUES
    (
        'app_name',
        'Campus Service Booking System',
        'Application display name.',
        TRUE
    ),
    (
        'default_page_size',
        '10',
        'Default number of records displayed per page.',
        TRUE
    ),
    (
        'notification_retention_days',
        '90',
        'Number of days notifications should be retained.',
        TRUE
    )
ON CONFLICT (setting_key) DO NOTHING;


COMMIT;
