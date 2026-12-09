CREATE TABLE IF NOT EXISTS environment_thresholds (
    member_id INT UNSIGNED NOT NULL,
    zone_id INT UNSIGNED NOT NULL,
    metric VARCHAR(32) NOT NULL,
    minimum DECIMAL(12, 2) NULL,
    maximum DECIMAL(12, 2) NULL,
    PRIMARY KEY (member_id, zone_id, metric),
    CONSTRAINT fk_environment_thresholds_member FOREIGN KEY (member_id) REFERENCES users(ID) ON DELETE CASCADE,
    CONSTRAINT fk_environment_thresholds_zone FOREIGN KEY (zone_id) REFERENCES zones(zone_id) ON DELETE CASCADE,
    CONSTRAINT chk_environment_threshold_order CHECK (minimum <= maximum)
);
