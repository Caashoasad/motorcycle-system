-- =========================================================
-- MDMS — Step 1: create the empty database (run once).
--
-- Tables are NOT created here. Laravel migrations
-- (database/migrations) are the source of truth for the schema
-- and build every table, foreign key, index and CHECK constraint
-- defined in motorcycle.sql:
--
--     php artisan migrate --seed
--
-- Run this file in phpMyAdmin (SQL tab) or from a terminal:
--     C:\xampp\mysql\bin\mysql.exe -u root < database\sql\00_create_database.sql
-- =========================================================

CREATE DATABASE IF NOT EXISTS motorcycle_delivery_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
