CREATE TABLE IF NOT EXISTS measurements (
    measurement_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    crop_id INT UNSIGNED NOT NULL,
    temperature DECIMAL(5,2) NOT NULL,
    humidity DECIMAL(5,2) NOT NULL,
    soil_moisture DECIMAL(5,2) NOT NULL,
    measured_at DATETIME NOT NULL,
    INDEX idx_measurements_crop_date (crop_id, measured_at, measurement_id),
    CONSTRAINT fk_measurements_crop FOREIGN KEY (crop_id) REFERENCES crops(crop_id) ON DELETE CASCADE,
    CONSTRAINT chk_measurements_humidity CHECK (humidity BETWEEN 0 AND 100),
    CONSTRAINT chk_measurements_soil_moisture CHECK (soil_moisture BETWEEN 0 AND 100)
);
