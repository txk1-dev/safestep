-- Clock-skew monitoring for detection devices (N-13).
--
-- Each heartbeat now carries the device's own clock. The server stores that time and the
-- difference to the server (DB) clock, so the admin screen can warn when a Raspberry Pi's
-- clock drifts (events keep the device's own time in events.occurred_at).
--
--   device_time       the device's clock at its last heartbeat (shown in the DB time zone)
--   clock_offset_sec  device clock minus server clock in seconds (positive = device is ahead)
--
-- New installations: this file runs automatically after 002 (docker-entrypoint-initdb.d).
-- Existing databases: run it once by hand (safe to repeat; it only adds missing columns):
--   docker compose exec -T db sh -c 'exec mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < database/init/003-device-clock-skew.sql
-- The web code also works before this is applied (the columns are simply not filled in).

ALTER TABLE device_status
    ADD COLUMN IF NOT EXISTS device_time DATETIME NULL,
    ADD COLUMN IF NOT EXISTS clock_offset_sec INT NULL;
