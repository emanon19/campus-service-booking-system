-- ============================================================
-- Campus Service Booking System
-- Database Schema
-- PostgreSQL
--
-- Phase 3: Database Implementation
--
-- This file contains STRUCTURE ONLY.
-- Seed/demo data belongs in database/seeders/.
-- Migrations are intentionally not required at this stage.
-- ============================================================


-- ============================================================
-- 1. USERS
-- ============================================================

CREATE TABLE users (
    id BIGSERIAL PRIMARY KEY,

    username VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,

    password_hash VARCHAR(255) NOT NULL,

    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(30),

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_users_username
        UNIQUE (username),

    CONSTRAINT uq_users_email
        UNIQUE (email)
);


-- ============================================================
-- 2. ROLES
-- ============================================================

CREATE TABLE roles (
    id SMALLSERIAL PRIMARY KEY,

    name VARCHAR(50) NOT NULL,
    description VARCHAR(255),

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_roles_name
        UNIQUE (name),

    CONSTRAINT chk_roles_name
        CHECK (name IN ('user', 'supervisor', 'admin'))
);


-- ============================================================
-- 3. USER ROLES
-- ============================================================

CREATE TABLE user_roles (
    user_id BIGINT NOT NULL,
    role_id SMALLINT NOT NULL,

    assigned_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id, role_id),

    CONSTRAINT fk_user_roles_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE CASCADE,

    CONSTRAINT fk_user_roles_role
        FOREIGN KEY (role_id)
        REFERENCES roles (id)
        ON DELETE CASCADE
);


-- ============================================================
-- 4. PERMISSIONS
-- ============================================================

CREATE TABLE permissions (
    id SMALLSERIAL PRIMARY KEY,

    name VARCHAR(100) NOT NULL,
    description VARCHAR(255),

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_permissions_name
        UNIQUE (name)
);


-- ============================================================
-- 5. ROLE PERMISSIONS
-- ============================================================

CREATE TABLE role_permissions (
    role_id SMALLINT NOT NULL,
    permission_id SMALLINT NOT NULL,

    assigned_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (role_id, permission_id),

    CONSTRAINT fk_role_permissions_role
        FOREIGN KEY (role_id)
        REFERENCES roles (id)
        ON DELETE CASCADE,

    CONSTRAINT fk_role_permissions_permission
        FOREIGN KEY (permission_id)
        REFERENCES permissions (id)
        ON DELETE CASCADE
);


-- ============================================================
-- 6. RESOURCE TYPES
-- ============================================================

CREATE TABLE resource_types (
    id BIGSERIAL PRIMARY KEY,

    name VARCHAR(100) NOT NULL,
    description TEXT,

    requires_approval BOOLEAN NOT NULL DEFAULT FALSE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_resource_types_name
        UNIQUE (name)
);


-- ============================================================
-- 7. LOCATIONS
-- ============================================================

CREATE TABLE locations (
    id BIGSERIAL PRIMARY KEY,

    name VARCHAR(150) NOT NULL,

    building VARCHAR(150),
    floor VARCHAR(50),
    room_number VARCHAR(50),

    description TEXT,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_locations_name
        UNIQUE (name)
);


-- ============================================================
-- 8. RESOURCES
-- ============================================================

CREATE TABLE resources (
    id BIGSERIAL PRIMARY KEY,

    resource_type_id BIGINT NOT NULL,
    location_id BIGINT NOT NULL,

    name VARCHAR(150) NOT NULL,
    code VARCHAR(50) NOT NULL,
    description TEXT,

    capacity INTEGER,

    status VARCHAR(30) NOT NULL DEFAULT 'available',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_resources_capacity
        CHECK (capacity IS NULL OR capacity > 0),

    CONSTRAINT chk_resources_status
        CHECK (
            status IN (
                'available',
                'maintenance',
                'inactive'
            )
        ),

    CONSTRAINT uq_resources_code
        UNIQUE (code),

    CONSTRAINT uq_resources_location_name
        UNIQUE (location_id, name),

    CONSTRAINT fk_resources_resource_type
        FOREIGN KEY (resource_type_id)
        REFERENCES resource_types (id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_resources_location
        FOREIGN KEY (location_id)
        REFERENCES locations (id)
        ON DELETE RESTRICT
);


-- ============================================================
-- 9. RESOURCE SUPERVISORS
-- ============================================================

CREATE TABLE resource_supervisors (
    resource_id BIGINT NOT NULL,
    supervisor_id BIGINT NOT NULL,

    assigned_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (resource_id, supervisor_id),

    CONSTRAINT fk_resource_supervisors_resource
        FOREIGN KEY (resource_id)
        REFERENCES resources (id)
        ON DELETE CASCADE,

    CONSTRAINT fk_resource_supervisors_supervisor
        FOREIGN KEY (supervisor_id)
        REFERENCES users (id)
        ON DELETE RESTRICT
);


-- ============================================================
-- 10. TIME SLOTS
-- ============================================================

CREATE TABLE time_slots (
    id BIGSERIAL PRIMARY KEY,

    slot_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,

    is_peak BOOLEAN NOT NULL DEFAULT FALSE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_time_slots_time_range
        CHECK (start_time < end_time),

    CONSTRAINT uq_time_slots_range
        UNIQUE (slot_date, start_time, end_time)
);


-- ============================================================
-- 11. POLICIES
-- ============================================================

CREATE TABLE policies (
    id BIGSERIAL PRIMARY KEY,

    policy_key VARCHAR(100) NOT NULL,
    policy_value VARCHAR(255) NOT NULL,

    description TEXT,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_policies_key
        UNIQUE (policy_key)
);


-- ============================================================
-- 12. BOOKINGS
-- ============================================================

CREATE TABLE bookings (
    id BIGSERIAL PRIMARY KEY,

    user_id BIGINT NOT NULL,
    resource_id BIGINT NOT NULL,
    time_slot_id BIGINT NOT NULL,

    purpose TEXT,

    status VARCHAR(30) NOT NULL DEFAULT 'pending',

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    cancelled_at TIMESTAMPTZ,

    CONSTRAINT chk_bookings_status
        CHECK (
            status IN (
                'pending',
                'approved',
                'rejected',
                'cancelled',
                'completed'
            )
        ),

    CONSTRAINT fk_bookings_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_bookings_resource
        FOREIGN KEY (resource_id)
        REFERENCES resources (id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_bookings_time_slot
        FOREIGN KEY (time_slot_id)
        REFERENCES time_slots (id)
        ON DELETE RESTRICT
);


-- ============================================================
-- 13. BOOKING APPROVALS
-- ============================================================

CREATE TABLE booking_approvals (
    id BIGSERIAL PRIMARY KEY,

    booking_id BIGINT NOT NULL,
    supervisor_id BIGINT NOT NULL,

    status VARCHAR(30) NOT NULL DEFAULT 'pending',

    comment TEXT,
    decided_at TIMESTAMPTZ,

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_booking_approvals_status
        CHECK (
            status IN (
                'pending',
                'approved',
                'rejected'
            )
        ),

    CONSTRAINT fk_booking_approvals_booking
        FOREIGN KEY (booking_id)
        REFERENCES bookings (id)
        ON DELETE CASCADE,

    CONSTRAINT fk_booking_approvals_supervisor
        FOREIGN KEY (supervisor_id)
        REFERENCES users (id)
        ON DELETE RESTRICT,

    CONSTRAINT uq_booking_approvals_booking
        UNIQUE (booking_id)
);


-- ============================================================
-- 14. BOOKING STATUS HISTORY
-- ============================================================

CREATE TABLE booking_status_history (
    id BIGSERIAL PRIMARY KEY,

    booking_id BIGINT NOT NULL,

    old_status VARCHAR(30),
    new_status VARCHAR(30) NOT NULL,

    changed_by BIGINT,

    reason TEXT,

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_booking_history_old_status
        CHECK (
            old_status IS NULL
            OR old_status IN (
                'pending',
                'approved',
                'rejected',
                'cancelled',
                'completed'
            )
        ),

    CONSTRAINT chk_booking_history_new_status
        CHECK (
            new_status IN (
                'pending',
                'approved',
                'rejected',
                'cancelled',
                'completed'
            )
        ),

    CONSTRAINT fk_booking_status_history_booking
        FOREIGN KEY (booking_id)
        REFERENCES bookings (id)
        ON DELETE CASCADE,

    CONSTRAINT fk_booking_status_history_changed_by
        FOREIGN KEY (changed_by)
        REFERENCES users (id)
        ON DELETE SET NULL
);


-- ============================================================
-- 15. NOTIFICATIONS
-- ============================================================

CREATE TABLE notifications (
    id BIGSERIAL PRIMARY KEY,

    user_id BIGINT NOT NULL,

    type VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,

    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    read_at TIMESTAMPTZ,

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE CASCADE,

    CONSTRAINT chk_notifications_read_state
        CHECK (
            (is_read = FALSE AND read_at IS NULL)
            OR
            (is_read = TRUE AND read_at IS NOT NULL)
        )
);


-- ============================================================
-- 16. AUDIT LOGS
-- ============================================================

CREATE TABLE audit_logs (
    id BIGSERIAL PRIMARY KEY,

    user_id BIGINT,

    action VARCHAR(100) NOT NULL,

    entity_type VARCHAR(100),
    entity_id BIGINT,

    old_data JSONB,
    new_data JSONB,

    ip_address INET,
    user_agent TEXT,

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_audit_logs_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
);


-- ============================================================
-- 17. SYSTEM SETTINGS
-- ============================================================

CREATE TABLE system_settings (
    id BIGSERIAL PRIMARY KEY,

    setting_key VARCHAR(100) NOT NULL,
    setting_value TEXT NOT NULL,

    description TEXT,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    updated_by BIGINT,

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_system_settings_key
        UNIQUE (setting_key),

    CONSTRAINT fk_system_settings_updated_by
        FOREIGN KEY (updated_by)
        REFERENCES users (id)
        ON DELETE SET NULL
);


-- ============================================================
-- 18. EMAIL LOGS
-- ============================================================

CREATE TABLE email_logs (
    id BIGSERIAL PRIMARY KEY,

    user_id BIGINT,

    recipient_email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,

    email_type VARCHAR(100) NOT NULL,

    status VARCHAR(30) NOT NULL DEFAULT 'pending',

    error_message TEXT,
    sent_at TIMESTAMPTZ,

    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_email_logs_status
        CHECK (
            status IN (
                'pending',
                'sent',
                'failed'
            )
        ),

    CONSTRAINT fk_email_logs_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
);


-- ============================================================
-- INDEXES
-- ============================================================

-- USERS
CREATE INDEX idx_users_is_active
    ON users (is_active);


-- USER ROLES
CREATE INDEX idx_user_roles_role_id
    ON user_roles (role_id);


-- ROLE PERMISSIONS
CREATE INDEX idx_role_permissions_permission_id
    ON role_permissions (permission_id);


-- RESOURCE TYPES
CREATE INDEX idx_resource_types_is_active
    ON resource_types (is_active);


-- LOCATIONS
CREATE INDEX idx_locations_is_active
    ON locations (is_active);


-- RESOURCES
CREATE INDEX idx_resources_resource_type_id
    ON resources (resource_type_id);

CREATE INDEX idx_resources_location_id
    ON resources (location_id);

CREATE INDEX idx_resources_status
    ON resources (status);

CREATE INDEX idx_resources_is_active
    ON resources (is_active);


-- RESOURCE SUPERVISORS
CREATE INDEX idx_resource_supervisors_supervisor_id
    ON resource_supervisors (supervisor_id);


-- TIME SLOTS
CREATE INDEX idx_time_slots_slot_date
    ON time_slots (slot_date);

CREATE INDEX idx_time_slots_peak
    ON time_slots (is_peak);


-- BOOKINGS
CREATE INDEX idx_bookings_user_id
    ON bookings (user_id);

CREATE INDEX idx_bookings_resource_id
    ON bookings (resource_id);

CREATE INDEX idx_bookings_time_slot_id
    ON bookings (time_slot_id);

CREATE INDEX idx_bookings_status
    ON bookings (status);

CREATE INDEX idx_bookings_user_status
    ON bookings (user_id, status);

CREATE INDEX idx_bookings_resource_slot
    ON bookings (resource_id, time_slot_id);


-- CRITICAL CONCURRENCY / DOUBLE-BOOKING PROTECTION
--
-- Only pending and approved bookings occupy a resource/time slot.
-- Rejected, cancelled, and completed historical records do not
-- block future bookings.
CREATE UNIQUE INDEX uq_bookings_active_resource_slot
    ON bookings (resource_id, time_slot_id)
    WHERE status IN ('pending', 'approved');


-- BOOKING APPROVALS
CREATE INDEX idx_booking_approvals_supervisor_id
    ON booking_approvals (supervisor_id);

CREATE INDEX idx_booking_approvals_status
    ON booking_approvals (status);


-- BOOKING STATUS HISTORY
CREATE INDEX idx_booking_status_history_booking_id
    ON booking_status_history (booking_id);

CREATE INDEX idx_booking_status_history_created_at
    ON booking_status_history (created_at);


-- NOTIFICATIONS
CREATE INDEX idx_notifications_user_id
    ON notifications (user_id);

CREATE INDEX idx_notifications_user_unread
    ON notifications (user_id, is_read);

CREATE INDEX idx_notifications_created_at
    ON notifications (created_at);


-- AUDIT LOGS
CREATE INDEX idx_audit_logs_user_id
    ON audit_logs (user_id);

CREATE INDEX idx_audit_logs_entity
    ON audit_logs (entity_type, entity_id);

CREATE INDEX idx_audit_logs_created_at
    ON audit_logs (created_at);


-- EMAIL LOGS
CREATE INDEX idx_email_logs_user_id
    ON email_logs (user_id);

CREATE INDEX idx_email_logs_status
    ON email_logs (status);

CREATE INDEX idx_email_logs_created_at
    ON email_logs (created_at);


-- ============================================================
-- UPDATED_AT TRIGGER FUNCTION
-- ============================================================

CREATE OR REPLACE FUNCTION set_updated_at()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$;


-- ============================================================
-- UPDATED_AT TRIGGERS
-- ============================================================

CREATE TRIGGER trg_users_updated_at
BEFORE UPDATE ON users
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();


CREATE TRIGGER trg_resource_types_updated_at
BEFORE UPDATE ON resource_types
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();


CREATE TRIGGER trg_locations_updated_at
BEFORE UPDATE ON locations
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();


CREATE TRIGGER trg_resources_updated_at
BEFORE UPDATE ON resources
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();


CREATE TRIGGER trg_policies_updated_at
BEFORE UPDATE ON policies
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();


CREATE TRIGGER trg_bookings_updated_at
BEFORE UPDATE ON bookings
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();


CREATE TRIGGER trg_booking_approvals_updated_at
BEFORE UPDATE ON booking_approvals
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();


CREATE TRIGGER trg_system_settings_updated_at
BEFORE UPDATE ON system_settings
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();