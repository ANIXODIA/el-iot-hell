Water Usage Alert - web side (XAMPP)

1. Copy this folder to C:\xampp\htdocs\water_system\ and start Apache + MySQL.
2. In phpMyAdmin, import schema.sql (creates water_db with readings and alerts).
   Optional: import sample_data.sql for demo data.
3. Open http://localhost/water_system/  (use the PC's IP, e.g. http://192.168.1.10/water_system/, so the ESP32 can reach it).
4. Change API_KEY in config.php and in main.py so both are the same secret key.

Test without the ESP32 (replace the key if you changed it):
  curl -d "key=KUNCI_RAHASIA&device_id=esp32-01&flow=4.8&total=12.5&wet=0&valve=1&alert_id=0" http://localhost/water_system/data.php
  curl -d "key=KUNCI_RAHASIA&device_id=esp32-01&type=night&flow=1.6" http://localhost/water_system/alert.php

Files: config.php, data.php, alert.php (ESP32 sends here) / api.php, action.php (dashboard) / index.php, style.css, dashboard.js
