-- OPTIONAL demo data so the dashboard is not empty (about 24 hours, one reading every 5 s).
-- Needs MariaDB 10.2+ / MySQL 8+. Run after schema.sql. Delete it later with:
--   TRUNCATE readings; TRUNCATE alerts;
USE water_db;
SET @@cte_max_recursion_depth = 20000;
SET time_zone = '+07:00';

INSERT INTO readings (device_id, flow_lpm, total_l, wet, valve, created_at)
WITH RECURSIVE n(i) AS (SELECT 0 UNION ALL SELECT i + 1 FROM n WHERE i < 17279),
t AS (SELECT i, NOW() - INTERVAL (17279 - i) * 5 SECOND AS ts FROM n)
SELECT 'esp32-01',
       IF(MINUTE(ts) * 60 + SECOND(ts) <
          LEAST(3600, ELT(HOUR(ts) + 1, 0,0,0,0,0,0,10,42,36,14,4,6,22,24,9,3,6,16,34,46,28,6,0,0) * 12.5), 4.8, 0),
       0, 0, 1, ts
FROM t;

INSERT INTO alerts (device_id, type, flow_lpm, status, created_at, updated_at) VALUES
('esp32-01', 'night',      1.6, 'resolved', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY),
('esp32-01', 'continuous', 4.2, 'resolved', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY);
