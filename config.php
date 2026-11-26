<?php
// Leak monitor settings. Change DEVICE_TOKEN and copy the same value into the ESP32 sketch.
const DEVICE_TOKEN  = 'change-me-esp32-token';
const TIMEZONE      = 'Asia/Jakarta';
const DATA_DIR      = __DIR__ . '/data';
const OFFLINE_AFTER = 10; // seconds without a push before the device shows as offline

date_default_timezone_set(TIMEZONE);
