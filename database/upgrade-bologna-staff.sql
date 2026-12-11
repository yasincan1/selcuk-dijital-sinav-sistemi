USE universite_sinav;
CREATE TABLE IF NOT EXISTS bologna_version_staff (
 version_id BIGINT UNSIGNED PRIMARY KEY,
 names_json TEXT NOT NULL,
 fetch_status ENUM('found','empty','unavailable') NOT NULL,
 fetched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(version_id) REFERENCES bologna_versions(id)
);
