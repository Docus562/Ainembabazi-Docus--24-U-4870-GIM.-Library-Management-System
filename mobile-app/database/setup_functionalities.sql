-- Apply this once in phpMyAdmin after selecting the library_system database.
-- The notifications table supports the existing in-app inbox and reservation alerts.
CREATE TABLE IF NOT EXISTS `notifications` (
  `NotificationID` int(11) NOT NULL AUTO_INCREMENT,
  `MemberID` int(11) DEFAULT NULL,
  `UserID` int(11) DEFAULT NULL,
  `RelatedBookID` int(11) DEFAULT NULL,
  `Type` enum('due_soon','overdue','reservation_ready','system') NOT NULL DEFAULT 'system',
  `Title` varchar(120) NOT NULL,
  `Message` varchar(255) NOT NULL,
  `Status` enum('unread','read') NOT NULL DEFAULT 'unread',
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `ReadAt` timestamp NULL DEFAULT NULL,
  `ExpiresAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`NotificationID`),
  KEY `idx_notifications_member_status` (`MemberID`,`Status`),
  KEY `idx_notifications_user_status` (`UserID`,`Status`),
  KEY `idx_notifications_type_created` (`Type`,`CreatedAt`),
  CONSTRAINT `fk_notifications_book` FOREIGN KEY (`RelatedBookID`) REFERENCES `books` (`BookID`) ON DELETE SET NULL,
  CONSTRAINT `fk_notifications_member` FOREIGN KEY (`MemberID`) REFERENCES `members` (`MemberID`) ON DELETE CASCADE,
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_queue` (
  `EmailID` bigint(20) NOT NULL AUTO_INCREMENT,
  `Recipient` varchar(254) NOT NULL,
  `Subject` varchar(180) NOT NULL,
  `Message` text NOT NULL,
  `Status` enum('queued','sending','sent','failed') NOT NULL DEFAULT 'queued',
  `Attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `SentAt` timestamp NULL DEFAULT NULL,
  `LastError` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`EmailID`),
  KEY `idx_email_queue_status_created` (`Status`,`CreatedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
