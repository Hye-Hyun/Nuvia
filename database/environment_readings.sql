CREATE TABLE IF NOT EXISTS environment_readings (
    reading_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id INT UNSIGNED NOT NULL,
    zone_id INT UNSIGNED NOT NULL,
    air_temperature DECIMAL(5, 2) NOT NULL,
    air_humidity DECIMAL(5, 2) NOT NULL,
    soil_temperature DECIMAL(5, 2) NOT NULL,
    solar_irradiance DECIMAL(12, 2) UNSIGNED NOT NULL,
    wind_speed DECIMAL(12, 2) UNSIGNED NOT NULL,
    co2 DECIMAL(12, 2) UNSIGNED NOT NULL,
    cumulative_solar DECIMAL(12, 2) UNSIGNED NOT NULL,
    recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_environment_readings_latest (member_id, zone_id, reading_id),
    CONSTRAINT fk_environment_readings_member FOREIGN KEY (member_id) REFERENCES users(ID) ON DELETE CASCADE,
    CONSTRAINT fk_environment_readings_zone FOREIGN KEY (zone_id) REFERENCES zones(zone_id) ON DELETE CASCADE,
    CONSTRAINT chk_environment_air_humidity CHECK (air_humidity BETWEEN 0 AND 100)
);
