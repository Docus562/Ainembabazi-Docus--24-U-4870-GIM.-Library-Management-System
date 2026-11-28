-- Run once against the existing librarysystem database if books.Description is missing.
ALTER TABLE books ADD COLUMN Description TEXT DEFAULT NULL;
