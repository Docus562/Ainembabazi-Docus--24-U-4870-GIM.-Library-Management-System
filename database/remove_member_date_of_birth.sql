-- Run once against the existing librarysystem database.
-- This permanently removes stored member dates of birth.
ALTER TABLE members DROP COLUMN DateOfBirth;
