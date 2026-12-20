CREATE TABLE IF NOT EXISTS user_profiles (
    user_id INT NOT NULL PRIMARY KEY,
    allergies TEXT NULL,
    health_conditions TEXT NULL,
    goal VARCHAR(40) NULL,
    avoid_foods TEXT NULL,
    nutrition_needs TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
