-- Device management tables (added for remote settings / heartbeat).
-- Idempotent: safe to run on an existing database. The `events` table is NOT touched.
-- Existing DB:  docker compose exec -T db sh -c 'exec mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < database/init/002-device-management.sql

-- Registered detection devices. Only the SHA-256 hash of the device token is stored.
CREATE TABLE IF NOT EXISTS devices (
    device_name VARCHAR(64) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (device_name),
    UNIQUE KEY uq_devices_token_hash (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Desired settings (written by the administrator). version increases on every real change.
CREATE TABLE IF NOT EXISTS device_settings (
    device_name VARCHAR(64) NOT NULL,
    announce_enabled TINYINT(1) NOT NULL DEFAULT 1,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by VARCHAR(64) NULL,
    PRIMARY KEY (device_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- What each device last reported (written by the heartbeat API). last_seen_at uses the DB clock.
CREATE TABLE IF NOT EXISTS device_status (
    device_name VARCHAR(64) NOT NULL,
    last_seen_at DATETIME NOT NULL,
    detection_running TINYINT(1) NOT NULL DEFAULT 0,
    player_running TINYINT(1) NOT NULL DEFAULT 0,
    applied_announce TINYINT(1) NOT NULL DEFAULT 1,
    applied_version INT UNSIGNED NOT NULL DEFAULT 0,
    agent_version VARCHAR(32) NULL,
    PRIMARY KEY (device_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
