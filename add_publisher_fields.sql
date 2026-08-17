ALTER TABLE teaching_records ADD COLUMN publisher_name VARCHAR(255) NOT NULL DEFAULT '' AFTER notes;
ALTER TABLE teaching_records ADD COLUMN publisher_role VARCHAR(100) NOT NULL DEFAULT '' AFTER publisher_name;
