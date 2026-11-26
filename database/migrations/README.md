# Migrations

`schema.sql` is the baseline (`000_initial_schema`). Future schema changes go in numbered files here
(e.g. `001_add_photo_caption.sql`) that use `ALTER TABLE` / `CREATE TABLE IF NOT EXISTS`, and end with:

    INSERT IGNORE INTO schema_migrations (version) VALUES ('001_add_photo_caption');

Run new files in order against the existing database (phpMyAdmin → Import). Never drop/re-create the
database on a system that already holds visitors or photos.
