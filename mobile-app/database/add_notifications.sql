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

INSERT INTO `notifications` (`NotificationID`, `MemberID`, `UserID`, `RelatedBookID`, `Type`, `Title`, `Message`, `Status`, `CreatedAt`, `ReadAt`, `ExpiresAt`) VALUES
(1, 1, NULL, 14, 'due_soon', 'Due Soon Reminder', 'Your copy of Applied Cryptography is due in 2 day(s). Please plan your return in time.', 'unread', '2026-10-05 06:00:00', NULL, NULL),
(2, NULL, 2, NULL, 'system', 'System Update', 'The library reminder system has been activated for staff monitoring.', 'unread', '2026-10-05 06:05:00', NULL, NULL);

ALTER TABLE `notifications` AUTO_INCREMENT = 3;
