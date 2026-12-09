CREATE TABLE IF NOT EXISTS crop_records (
    record_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    crop_id INT UNSIGNED NOT NULL,
    measurement_id INT UNSIGNED NULL UNIQUE,
    title VARCHAR(100) NOT NULL,
    description VARCHAR(1000) NULL,
    recorded_on DATE NOT NULL,
    INDEX idx_crop_records_date (crop_id, recorded_on, record_id),
    CONSTRAINT fk_crop_records_crop FOREIGN KEY (crop_id) REFERENCES crops(crop_id) ON DELETE CASCADE,
    CONSTRAINT fk_crop_records_measurement FOREIGN KEY (measurement_id) REFERENCES measurements(measurement_id) ON DELETE CASCADE
);
