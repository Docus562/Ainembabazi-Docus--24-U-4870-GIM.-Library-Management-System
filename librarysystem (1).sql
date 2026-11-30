-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 12:40 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `librarysystem`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `ActivityID` int(11) NOT NULL,
  `UserID` int(11) DEFAULT NULL,
  `MemberID` int(11) DEFAULT NULL,
  `ActorName` varchar(160) NOT NULL,
  `ActorRole` varchar(30) NOT NULL,
  `ActionName` varchar(100) NOT NULL,
  `Details` varchar(500) DEFAULT NULL,
  `IPAddress` varchar(45) DEFAULT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`ActivityID`, `UserID`, `MemberID`, `ActorName`, `ActorRole`, `ActionName`, `Details`, `IPAddress`, `CreatedAt`) VALUES
(1, NULL, 1, 'Ainembabazi Docus', 'member', 'Login', 'Member signed in', '::1', '2026-09-20 11:11:00'),
(2, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 14', '::1', '2026-09-20 11:32:24'),
(3, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 14', '::1', '2026-09-20 11:32:30'),
(4, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 10', '::1', '2026-09-20 11:35:29'),
(5, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 10', '::1', '2026-09-20 11:35:39'),
(6, NULL, 1, 'Ainembabazi Docus', 'member', 'Logout', 'User signed out', '::1', '2026-09-20 11:35:48'),
(7, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-09-20 11:37:03'),
(8, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Processed request #9', '::1', '2026-09-20 11:37:39'),
(9, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Processed request #12', '::1', '2026-09-20 11:37:49'),
(10, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Processed request #10', '::1', '2026-09-20 11:37:54'),
(11, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Processed request #11', '::1', '2026-09-20 11:38:03'),
(12, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-09-20 11:38:12'),
(13, NULL, 1, 'Ainembabazi Docus', 'member', 'Login', 'Member signed in', '::1', '2026-09-20 11:38:47'),
(14, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 10', '::1', '2026-09-20 12:03:03'),
(15, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 10', '::1', '2026-09-20 12:03:15'),
(16, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 7', '::1', '2026-09-20 12:05:39'),
(17, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 7', '::1', '2026-09-20 12:05:52'),
(18, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 7', '::1', '2026-09-20 12:10:07'),
(19, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 7', '::1', '2026-09-20 12:10:21'),
(20, NULL, 1, 'Ainembabazi Docus', 'member', 'Logout', 'User signed out', '::1', '2026-09-20 12:10:25'),
(21, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-09-20 12:11:28'),
(22, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-09-20 12:16:01'),
(23, NULL, 1, 'Ainembabazi Docus', 'member', 'Login', 'Member signed in', '::1', '2026-09-20 12:16:34'),
(24, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 10', '::1', '2026-09-20 12:16:45'),
(25, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 10', '::1', '2026-09-20 12:16:55'),
(26, NULL, 1, 'Ainembabazi Docus', 'member', 'Logout', 'User signed out', '::1', '2026-09-20 12:16:57'),
(27, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-09-20 12:17:31'),
(28, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Processed request #15', '::1', '2026-09-20 12:17:40'),
(29, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Processed request #13', '::1', '2026-09-20 12:17:50'),
(30, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Librarian approved  for Book ID 7', '::1', '2026-09-20 12:20:35'),
(31, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Librarian approved  for Book ID 10', '::1', '2026-09-20 12:20:48'),
(32, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Librarian approved  for Book ID 10', '::1', '2026-09-20 12:21:39'),
(33, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Librarian approved  for Book ID 10', '::1', '2026-09-20 12:21:46'),
(34, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Rejectd', 'Librarian rejectd  for Book ID 10', '::1', '2026-09-20 12:21:53'),
(35, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Librarian approved  for Book ID 7', '::1', '2026-09-20 12:23:26'),
(36, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Librarian approved  for Book ID 7', '::1', '2026-09-20 12:25:00'),
(37, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Librarian approved  for Book ID 7', '::1', '2026-09-20 12:25:16'),
(38, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Librarian approved  for Book ID 7', '::1', '2026-09-20 12:27:27'),
(39, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Rejectd', 'Librarian rejectd  for Book ID 7', '::1', '2026-09-20 12:27:51'),
(40, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-09-20 12:45:43'),
(41, NULL, 1, 'Ainembabazi Docus', 'member', 'Login', 'Member signed in', '::1', '2026-09-20 12:46:13'),
(42, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 10', '::1', '2026-09-20 12:47:20'),
(43, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 10', '::1', '2026-09-20 12:47:48'),
(44, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 14', '::1', '2026-09-20 12:50:51'),
(45, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 14', '::1', '2026-09-20 12:51:01'),
(46, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 14', '::1', '2026-09-20 12:55:16'),
(47, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 10', '::1', '2026-09-20 12:55:28'),
(48, NULL, 1, 'Ainembabazi Docus', 'member', 'Logout', 'User signed out', '::1', '2026-09-20 12:55:32'),
(49, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-09-20 12:56:07'),
(50, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Librarian approved  for Book ID 14', '::1', '2026-09-20 12:56:42'),
(51, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-09-20 12:58:08'),
(52, NULL, 1, 'Ainembabazi Docus', 'member', 'Login', 'Member signed in', '::1', '2026-09-20 12:58:38'),
(53, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 14', '::1', '2026-09-20 12:58:59'),
(54, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 7', '::1', '2026-09-20 13:12:37'),
(55, NULL, 1, 'Ainembabazi Docus', 'member', 'Logout', 'User signed out', '::1', '2026-09-20 13:16:24'),
(56, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-09-20 13:17:01'),
(57, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-09-20 13:22:28'),
(58, 2, NULL, 'Aine Docus', 'admin', 'Login', 'Staff user signed in', '::1', '2026-09-20 13:24:16'),
(59, 2, NULL, 'Aine Docus', 'admin', 'Request Approved', 'Librarian approved  for Book ID 14', '::1', '2026-09-20 13:25:44'),
(60, 2, NULL, 'Aine Docus', 'admin', 'Request Approved', 'Librarian approved  for Book ID 10', '::1', '2026-09-20 13:26:26'),
(61, 2, NULL, 'Aine Docus', 'admin', 'Logout', 'User signed out', '::1', '2026-09-20 13:37:06'),
(62, NULL, 1, 'Ainembabazi Docus', 'member', 'Login', 'Member signed in', '::1', '2026-09-20 13:38:09'),
(63, NULL, 1, 'Ainembabazi Docus', 'member', 'Book Renewed', 'Member ID 1 extended loan for Book ID 14. New due date: 2026-10-11.', '::1', '2026-09-20 13:38:33'),
(64, NULL, 1, 'Ainembabazi Docus', 'member', 'Login', 'Member signed in', '::1', '2026-09-29 15:13:16'),
(65, NULL, 1, 'Ainembabazi Docus', 'member', 'Logout', 'User signed out', '::1', '2026-09-29 15:50:59'),
(66, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-09-29 15:51:28'),
(67, 4, NULL, 'Alice Mbabazi', 'librarian', 'Request Approved', 'Librarian approved  for Book ID 7', '::1', '2026-09-29 17:11:16'),
(68, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-09-29 18:17:56'),
(69, NULL, NULL, 'Unverified account (adocus56@gmail.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for adocus56@gmail.com', '::1', '2026-09-29 18:18:30'),
(70, NULL, NULL, 'Unverified account (adocus56@gmail.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for adocus56@gmail.com', '::1', '2026-09-29 18:18:49'),
(71, 2, NULL, 'Aine Docus', 'admin', 'Login', 'Staff user signed in', '::1', '2026-09-29 18:22:25'),
(72, 2, NULL, 'Aine Docus', 'admin', 'Staff User Deactivated', 'Staff account #3 (Mbabazi Docus, Docusmbabazi@gmail.com) deactivated.', '::1', '2026-09-29 18:36:29'),
(73, 2, NULL, 'Aine Docus', 'admin', 'Staff User Reactivated', 'Staff account #3 (Mbabazi Docus, Docusmbabazi@gmail.com) reactivated.', '::1', '2026-09-29 18:36:39'),
(74, 2, NULL, 'Aine Docus', 'admin', 'Member Deactivated', 'Member #2 (Namanya Bless, blessnamanya12@gmail.com) deactivated.', '::1', '2026-09-29 18:51:42'),
(75, 2, NULL, 'Aine Docus', 'admin', 'Member Reactivated', 'Member #2 (Namanya Bless, blessnamanya12@gmail.com) reactivated.', '::1', '2026-09-29 18:51:55'),
(76, 2, NULL, 'Aine Docus', 'admin', 'Staff Details Updated', 'Staff account #3 (Docusmbabazi@gmail.com) updated: Email changed.', '::1', '2026-09-29 19:01:09'),
(77, 2, NULL, 'Aine Docus', 'admin', 'Staff Details Updated', 'Staff account #2 (adocus56@gmail.com) updated: Firstname changed.', '::1', '2026-09-29 19:09:20'),
(78, 2, NULL, 'Ainemu Docus', 'admin', 'Staff Details Updated', 'Staff account #2 (adocus56@gmail.com) updated: Firstname changed.', '::1', '2026-09-29 19:09:53'),
(79, NULL, 1, 'Ainembabazi Docus', 'member', 'Login', 'Member signed in', '::1', '2026-09-30 21:43:00'),
(80, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 14', '::1', '2026-09-30 21:44:14'),
(81, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 14', '::1', '2026-09-30 21:54:56'),
(82, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 14', '::1', '2026-09-30 21:59:26'),
(83, NULL, 1, 'Ainembabazi Docus', 'member', 'Logout', 'User signed out', '::1', '2026-09-30 21:59:38'),
(84, NULL, NULL, 'Unverified account (alicembabazi12@gmail.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for alicembabazi12@gmail.com', '::1', '2026-09-30 22:00:01'),
(85, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-09-30 22:00:15'),
(86, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-09-30 22:59:58'),
(87, NULL, 1, 'Ainembabazi Docus', 'member', 'Login', 'Member signed in', '::1', '2026-09-30 23:01:58'),
(88, NULL, 1, 'Ainembabazi Docus', 'member', 'Logout', 'User signed out', '::1', '2026-09-30 23:16:02'),
(89, NULL, NULL, 'System', 'system', 'Overdue Reminder Sent', 'Auto-notification sent to Member ID 1 for Database System Concepts.', NULL, '2026-10-10 17:50:26'),
(90, NULL, NULL, 'System', 'system', 'Overdue Reminder Sent', 'Auto-notification sent to Member ID 1 for Computer Networking: A Top-Down Approach.', NULL, '2026-10-10 17:50:26'),
(91, NULL, NULL, 'System', 'system', 'Due Date Reminder Sent', 'Auto-notification sent to Member ID 1 for Applied Cryptography.', NULL, '2026-10-10 17:50:26'),
(92, NULL, NULL, 'Unverified account (docus@mail.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for docus@mail.com', '::1', '2026-10-10 17:54:27'),
(93, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-10 17:55:57'),
(94, 4, 3, 'Disan Mwesigwa', 'member', 'Member Registered', 'New member account created.', '::1', '2026-10-10 19:06:10'),
(95, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-10 22:02:34'),
(96, NULL, 3, 'Disan Mwesigwa', 'member', 'Login', 'Member signed in', '::1', '2026-10-10 22:03:41'),
(97, NULL, 3, 'Disan Mwesigwa', 'member', 'Borrow Request', 'Check Out request for book: Cisco', '::1', '2026-10-10 22:06:29'),
(98, NULL, 3, 'Disan Mwesigwa', 'member', 'Logout', 'User signed out', '::1', '2026-10-10 22:06:40'),
(99, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-10 22:06:50'),
(100, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-11 19:49:27'),
(101, NULL, 3, 'Disan Mwesigwa', 'member', 'Login', 'Member signed in', '::1', '2026-10-11 19:50:01'),
(102, NULL, 3, 'Disan Mwesigwa', 'member', 'Logout', 'User signed out', '::1', '2026-10-11 19:51:08'),
(103, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-11 19:51:25'),
(104, 4, NULL, 'Alice Mbabazi', 'librarian', 'Borrow Request Approved', 'Approve borrow request #32 for Book ID 22.', '::1', '2026-10-11 19:51:48'),
(105, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-11 19:52:01'),
(106, NULL, 3, 'Disan Mwesigwa', 'member', 'Login', 'Member signed in', '::1', '2026-10-11 19:52:28'),
(107, NULL, 3, 'Disan Mwesigwa', 'member', 'Logout', 'User signed out', '::1', '2026-10-11 20:22:18'),
(108, NULL, 4, 'Shelk Sheldon', 'member', 'Member Registered', 'New member account created.', '::1', '2026-10-11 20:24:58'),
(109, NULL, 4, 'Shelk Sheldon', 'member', 'Login', 'Member signed in', '::1', '2026-10-11 20:25:50'),
(110, NULL, 4, 'Shelk Sheldon', 'member', 'Borrow Request', 'Check Out request for book: Clean Code: A Handbook of Agile Software Craftsmanship', '::1', '2026-10-11 20:26:21'),
(111, NULL, 4, 'Shelk Sheldon', 'member', 'Logout', 'User signed out', '::1', '2026-10-11 20:26:56'),
(112, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-11 20:27:08'),
(113, 4, NULL, 'Alice Mbabazi', 'librarian', 'Borrow Request Rejectd', 'Reject borrow request #33 for Book ID 1.', '::1', '2026-10-11 20:27:38'),
(114, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-11 20:28:00'),
(115, NULL, 4, 'Shelk Sheldon', 'member', 'Login', 'Member signed in', '::1', '2026-10-11 20:28:41'),
(116, NULL, 4, 'Shelk Sheldon', 'member', 'Logout', 'User signed out', '::1', '2026-10-11 20:48:34'),
(117, NULL, 3, 'Disan Mwesigwa', 'member', 'Login', 'Member signed in', '::1', '2026-10-11 20:49:05'),
(118, NULL, 3, 'Disan Mwesigwa', 'member', 'Logout', 'User signed out', '::1', '2026-10-11 20:49:58'),
(119, NULL, 5, 'Docus Aine', 'member', 'Member Registered', 'New member account created.', '::1', '2026-10-11 20:52:18'),
(120, NULL, 5, 'Docus Aine', 'member', 'Login', 'Member signed in', '::1', '2026-10-11 20:53:03'),
(121, NULL, 5, 'Docus Aine', 'member', 'Borrow Request', 'Check Out request for book: Computer Networking: A Top-Down Approach', '::1', '2026-10-11 20:53:55'),
(122, NULL, 5, 'Docus Aine', 'member', 'Library Request Cancelled', 'Member cancelled request #34.', '::1', '2026-10-11 20:54:13'),
(123, NULL, 5, 'Docus Aine', 'member', 'Borrow Request', 'Check Out request for book: Deep Learning', '::1', '2026-10-11 20:54:49'),
(124, NULL, 5, 'Docus Aine', 'member', 'Logout', 'User signed out', '::1', '2026-10-11 20:54:59'),
(125, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-11 20:55:07'),
(126, 4, NULL, 'Alice Mbabazi', 'librarian', 'Borrow Request Approved', 'Approve borrow request #35 for Book ID 16.', '::1', '2026-10-11 20:55:16'),
(127, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-11 20:55:39'),
(128, NULL, 5, 'Docus Aine', 'member', 'Login', 'Member signed in', '::1', '2026-10-11 20:56:29'),
(129, NULL, 1, 'Ainembabazi Docus', 'member', 'Login', 'Member signed in', '::1', '2026-10-05 20:29:30'),
(130, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 14', '::1', '2026-10-05 20:49:30'),
(131, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 14', '::1', '2026-10-05 20:50:46'),
(132, NULL, 1, 'Ainembabazi Docus', 'member', 'Logout', 'User signed out', '::1', '2026-10-05 20:51:22'),
(133, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-05 20:51:40'),
(134, 4, NULL, 'Alice Mbabazi', 'librarian', 'Return Approved', 'Approved return request #37 for Book ID 14.', '::1', '2026-10-05 20:54:03'),
(135, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-05 21:03:16'),
(136, 2, NULL, 'Aine Docus', 'admin', 'Login', 'Staff user signed in', '::1', '2026-10-05 21:03:43'),
(137, 2, NULL, 'Aine Docus', 'admin', 'Member Deactivated', 'Member #4 (Shelk Sheldon, sheldon@yahoo.com) deactivated.', '::1', '2026-10-05 21:21:01'),
(138, 2, NULL, 'Aine Docus', 'admin', 'Member Reactivated', 'Member #4 (Shelk Sheldon, sheldon@yahoo.com) reactivated.', '::1', '2026-10-05 21:21:08'),
(139, 2, NULL, 'Aine Docus', 'admin', 'Member Deleted', 'Deleted member #2 (Namanya Bless, blessnamanya12@gmail.com); no circulation, fine, or review records were attached.', '::1', '2026-10-05 21:21:19'),
(140, 2, 6, 'Mpamire Eunice', 'member', 'Member Registered', 'New member account created.', '::1', '2026-10-05 21:30:52'),
(141, 2, NULL, 'Aine Docus', 'admin', 'Logout', 'User signed out', '::1', '2026-10-05 21:31:09'),
(142, NULL, 6, 'Mpamire Eunice', 'member', 'Login', 'Member signed in', '::1', '2026-10-05 21:31:49'),
(143, NULL, 6, 'Mpamire Eunice', 'member', 'Borrow Request', 'Check Out request for book: Modern Operating Systems', '::1', '2026-10-05 21:32:44'),
(144, NULL, 6, 'Mpamire Eunice', 'member', 'Logout', 'User signed out', '::1', '2026-10-05 21:33:33'),
(145, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-05 21:34:09'),
(146, 4, NULL, 'Alice Mbabazi', 'librarian', 'Borrow Request Approved', 'Approve borrow request #38 for Book ID 18.', '::1', '2026-10-05 21:34:26'),
(147, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-05 21:45:57'),
(148, NULL, NULL, 'Mpamire Eunice (eunicempamire@gmail.com)', 'visitor', 'Contact Message Sent', 'Contact message #2 submitted: Books', '::1', '2026-10-05 21:48:27'),
(149, 2, NULL, 'Aine Docus', 'admin', 'Login', 'Staff user signed in', '::1', '2026-10-05 21:49:03'),
(150, 2, NULL, 'Aine Docus', 'admin', 'Inbox Viewed', '1 new contact message(s) marked as read.', '::1', '2026-10-05 21:49:05'),
(151, 2, NULL, 'Aine Docus', 'admin', 'Contact Reply Sent', 'Replied to contact message #2', '::1', '2026-10-05 21:50:28'),
(152, 2, NULL, 'Aine Docus', 'admin', 'Logout', 'User signed out', '::1', '2026-10-05 21:50:40'),
(153, 2, NULL, 'Aine Docus', 'admin', 'Login', 'Staff user signed in', '::1', '2026-10-05 21:52:02'),
(154, 2, NULL, 'Aine Docus', 'admin', 'Book Added', 'Added book: Information Systems in Business', '::1', '2026-10-05 22:01:48'),
(155, 2, NULL, 'Aine Docus', 'admin', 'Book Updated', 'Updated book: Clean Code: A Handbook of Agile Software Craftsmanship', '::1', '2026-10-05 22:08:01'),
(156, 2, NULL, 'Aine Docus', 'admin', 'Book Updated', 'Updated book: Clean Code: A Handbook of Agile Software Craftsmanship', '::1', '2026-10-05 22:09:02'),
(157, 2, NULL, 'Aine Docus', 'admin', 'Logout', 'User signed out', '::1', '2026-10-05 22:17:38'),
(158, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 22:17:38'),
(159, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 22:17:40'),
(160, NULL, 1, 'Ainembabazi Docus', 'member', 'Login', 'Member signed in', '::1', '2026-10-05 22:18:06'),
(161, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 22:18:06'),
(162, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened history.php.', '::1', '2026-10-05 22:18:15'),
(163, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 22:19:00'),
(164, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened books.php.', '::1', '2026-10-05 22:19:09'),
(165, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened book_details.php.', '::1', '2026-10-05 22:19:28'),
(166, NULL, 1, 'Ainembabazi Docus', 'member', 'Borrow Request', 'Check Out request for book: Information Systems in Business', '::1', '2026-10-05 22:19:46'),
(167, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened book_details.php.', '::1', '2026-10-05 22:19:46'),
(168, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 22:22:39'),
(169, NULL, 1, 'Ainembabazi Docus', 'member', 'Logout', 'User signed out', '::1', '2026-10-05 22:22:56'),
(170, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 22:22:56'),
(171, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened register.php.', '::1', '2026-10-05 22:22:59'),
(172, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened register.php.', '::1', '2026-10-05 22:25:31'),
(173, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened register.php.', '::1', '2026-10-05 22:26:13'),
(174, NULL, 7, 'Tumwijukye Macknon', 'member', 'Member Registered', 'New member account created.', '::1', '2026-10-05 22:28:42'),
(175, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 22:28:42'),
(176, NULL, 7, 'Tumwijukye Macknon', 'member', 'Login', 'Member signed in', '::1', '2026-10-05 22:29:10'),
(177, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 22:29:10'),
(178, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened books.php.', '::1', '2026-10-05 22:29:33'),
(179, NULL, 7, 'Tumwijukye Macknon', 'member', 'Logout', 'User signed out', '::1', '2026-10-05 22:29:44'),
(180, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 22:29:45'),
(181, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 22:29:50'),
(182, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-05 22:30:11'),
(183, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-05 22:30:11'),
(184, 4, NULL, 'Alice Mbabazi', 'librarian', 'Borrow Request Approved', 'Approve borrow request #39 for Book ID 23.', '::1', '2026-10-05 22:30:21'),
(185, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-05 22:30:21'),
(186, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-05 22:30:32'),
(187, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 22:30:33'),
(188, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 22:30:35'),
(189, NULL, NULL, 'Unverified account (macknon13@gmail.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for macknon13@gmail.com', '::1', '2026-10-05 22:30:55'),
(190, NULL, 7, 'Tumwijukye Macknon', 'member', 'Login', 'Member signed in', '::1', '2026-10-05 22:31:14'),
(191, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 22:31:18'),
(192, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened books.php.', '::1', '2026-10-05 22:31:26'),
(193, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened book_details.php.', '::1', '2026-10-05 22:31:43'),
(194, NULL, 7, 'Tumwijukye Macknon', 'member', 'Reserve Request', 'Reserve request for book: Information Systems in Business', '::1', '2026-10-05 22:32:14'),
(195, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened book_details.php.', '::1', '2026-10-05 22:32:15'),
(196, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened books.php.', '::1', '2026-10-05 22:32:34'),
(197, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened book_details.php.', '::1', '2026-10-05 22:32:45'),
(198, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened books.php.', '::1', '2026-10-05 22:33:01'),
(199, NULL, 7, 'Tumwijukye Macknon', 'member', 'Logout', 'User signed out', '::1', '2026-10-05 22:33:05'),
(200, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 22:33:06'),
(201, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 22:33:08'),
(202, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-05 22:33:38'),
(203, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-05 22:33:38'),
(204, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-10-05 22:33:55'),
(205, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-10-05 22:40:18'),
(206, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-10-05 22:42:46'),
(207, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-10-05 22:46:37'),
(208, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-10-05 22:48:53'),
(209, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-05 22:49:05'),
(210, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-05 22:52:57'),
(211, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened reservation.php.', '::1', '2026-10-05 22:53:25'),
(212, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-10-05 22:53:59'),
(213, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-05 22:54:16'),
(214, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 22:54:19'),
(215, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 22:54:29'),
(216, NULL, 6, 'Mpamire Eunice', 'member', 'Login', 'Member signed in', '::1', '2026-10-05 22:54:53'),
(217, NULL, 6, 'Mpamire Eunice', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 22:54:54'),
(218, NULL, 6, 'Mpamire Eunice', 'member', 'Page Viewed', 'Opened notifications.php.', '::1', '2026-10-05 22:55:01'),
(219, NULL, 6, 'Mpamire Eunice', 'member', 'Page Viewed', 'Opened history.php.', '::1', '2026-10-05 22:55:17'),
(220, NULL, 6, 'Mpamire Eunice', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 22:55:27'),
(221, NULL, 6, 'Mpamire Eunice', 'member', 'Page Viewed', 'Opened book_details.php.', '::1', '2026-10-05 22:55:52'),
(222, NULL, 6, 'Mpamire Eunice', 'member', 'Book Review Submitted', 'Member submitted a 3-star review for Modern Operating Systems.', '::1', '2026-10-05 22:56:16'),
(223, NULL, 6, 'Mpamire Eunice', 'member', 'Page Viewed', 'Opened book_details.php.', '::1', '2026-10-05 22:56:16'),
(224, NULL, 6, 'Mpamire Eunice', 'member', 'Page Viewed', 'Opened books.php.', '::1', '2026-10-05 22:56:31'),
(225, NULL, 6, 'Mpamire Eunice', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 22:56:40'),
(226, NULL, 6, 'Mpamire Eunice', 'member', 'Return Requested', 'Return request for book ID 18', '::1', '2026-10-05 22:56:59'),
(227, NULL, 6, 'Mpamire Eunice', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 22:57:00'),
(228, NULL, 6, 'Mpamire Eunice', 'member', 'Return Requested', 'Return request for book ID 18', '::1', '2026-10-05 22:57:14'),
(229, NULL, 6, 'Mpamire Eunice', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 22:57:14'),
(230, NULL, 6, 'Mpamire Eunice', 'member', 'Logout', 'User signed out', '::1', '2026-10-05 22:57:17'),
(231, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 22:57:18'),
(232, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 22:57:22'),
(233, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-05 22:57:40'),
(234, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-05 22:57:40'),
(235, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened manage_returns.php.', '::1', '2026-10-05 22:58:06'),
(236, 4, NULL, 'Alice Mbabazi', 'librarian', 'Return Approved', 'Approved return request #42 for Book ID 18.', '::1', '2026-10-05 22:58:39'),
(237, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened manage_returns.php.', '::1', '2026-10-05 22:58:40'),
(238, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened manage_returns.php.', '::1', '2026-10-05 23:01:55'),
(239, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-05 23:02:19'),
(240, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened reservation.php.', '::1', '2026-10-05 23:02:31'),
(241, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened books.php.', '::1', '2026-10-05 23:02:40'),
(242, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-05 23:03:03'),
(243, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 23:03:03'),
(244, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 23:03:10'),
(245, NULL, 7, 'Tumwijukye Macknon', 'member', 'Login', 'Member signed in', '::1', '2026-10-05 23:03:32'),
(246, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 23:03:33'),
(247, NULL, 7, 'Tumwijukye Macknon', 'member', 'Logout', 'User signed out', '::1', '2026-10-05 23:03:46'),
(248, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 23:03:46'),
(249, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 23:03:48'),
(250, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 23:03:53'),
(251, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-05 23:04:17'),
(252, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-05 23:04:17'),
(253, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-10-05 23:04:25'),
(254, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-05 23:04:51'),
(255, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 23:04:52'),
(256, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 23:04:54'),
(257, NULL, 1, 'Ainembabazi Docus', 'member', 'Login', 'Member signed in', '::1', '2026-10-05 23:05:20'),
(258, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 23:05:20'),
(259, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened notifications.php.', '::1', '2026-10-05 23:05:29'),
(260, NULL, 1, 'Ainembabazi Docus', 'member', 'Notifications Marked Read', '1 notification(s) marked as read.', '::1', '2026-10-05 23:05:37'),
(261, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened notifications.php.', '::1', '2026-10-05 23:05:37'),
(262, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened notifications.php.', '::1', '2026-10-05 23:05:50'),
(263, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 23:05:59'),
(264, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened book_details.php.', '::1', '2026-10-05 23:06:13'),
(265, NULL, 1, 'Ainembabazi Docus', 'member', 'Book Review Submitted', 'Member submitted a 3-star review for Information Systems in Business.', '::1', '2026-10-05 23:06:34'),
(266, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened book_details.php.', '::1', '2026-10-05 23:06:34'),
(267, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened books.php.', '::1', '2026-10-05 23:06:55'),
(268, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 23:07:00'),
(269, NULL, 1, 'Ainembabazi Docus', 'member', 'Return Requested', 'Return request for book ID 23', '::1', '2026-10-05 23:07:15'),
(270, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 23:07:16'),
(271, NULL, 1, 'Ainembabazi Docus', 'member', 'Logout', 'User signed out', '::1', '2026-10-05 23:07:21'),
(272, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 23:07:21'),
(273, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 23:07:24'),
(274, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-05 23:07:43'),
(275, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-05 23:07:43'),
(276, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened manage_returns.php.', '::1', '2026-10-05 23:07:58'),
(277, 4, NULL, 'Alice Mbabazi', 'librarian', 'Hold Activated', 'Book ID 23 held for Member ID 7 until 2026-10-08.', '::1', '2026-10-05 23:08:10'),
(278, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened manage_returns.php.', '::1', '2026-10-05 23:08:10'),
(279, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-05 23:08:36'),
(280, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened books.php.', '::1', '2026-10-05 23:08:42'),
(281, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-05 23:08:54'),
(282, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 23:08:55'),
(283, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened books.php.', '::1', '2026-10-05 23:09:07'),
(284, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 23:09:17'),
(285, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 23:09:22'),
(286, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-05 23:09:43'),
(287, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-05 23:09:44'),
(288, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened reservation.php.', '::1', '2026-10-05 23:09:58'),
(289, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-10-05 23:10:10'),
(290, 4, NULL, 'Alice Mbabazi', 'librarian', 'Reservation Fulfilled', 'Checked out Information Systems in Business to Member ID 7 from hold #40.', '::1', '2026-10-05 23:10:27'),
(291, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-05 23:10:45'),
(292, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 23:10:47'),
(293, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 23:10:51'),
(294, NULL, 6, 'Mpamire Eunice', 'member', 'Login', 'Member signed in', '::1', '2026-10-05 23:11:18'),
(295, NULL, 6, 'Mpamire Eunice', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 23:11:20'),
(296, NULL, 6, 'Mpamire Eunice', 'member', 'Page Viewed', 'Opened notifications.php.', '::1', '2026-10-05 23:11:33'),
(297, NULL, 6, 'Mpamire Eunice', 'member', 'Notifications Marked Read', '1 notification(s) marked as read.', '::1', '2026-10-05 23:11:45'),
(298, NULL, 6, 'Mpamire Eunice', 'member', 'Page Viewed', 'Opened notifications.php.', '::1', '2026-10-05 23:11:45'),
(299, NULL, 6, 'Mpamire Eunice', 'member', 'Logout', 'User signed out', '::1', '2026-10-05 23:11:48'),
(300, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 23:11:49'),
(301, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 23:11:51'),
(302, NULL, 7, 'Tumwijukye Macknon', 'member', 'Login', 'Member signed in', '::1', '2026-10-05 23:12:11'),
(303, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 23:12:12'),
(304, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened notifications.php.', '::1', '2026-10-05 23:12:24'),
(305, NULL, 7, 'Tumwijukye Macknon', 'member', 'Notifications Marked Read', '2 notification(s) marked as read.', '::1', '2026-10-05 23:12:43'),
(306, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened notifications.php.', '::1', '2026-10-05 23:12:43'),
(307, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened notifications.php.', '::1', '2026-10-05 23:16:11'),
(308, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened notifications.php.', '::1', '2026-10-05 23:18:21'),
(309, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-05 23:18:47'),
(310, NULL, 7, 'Tumwijukye Macknon', 'member', 'Logout', 'User signed out', '::1', '2026-10-05 23:19:31'),
(311, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-05 23:19:32'),
(312, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-05 23:27:04'),
(313, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-05 23:27:22'),
(314, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-05 23:27:22'),
(315, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened reservation.php.', '::1', '2026-10-05 23:27:36'),
(316, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-10-05 23:27:49'),
(317, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-10-05 23:34:43'),
(318, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-10-05 23:38:01'),
(319, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted  transaction #41 for Book ID 18.', '::1', '2026-10-05 23:38:25'),
(320, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Reserve transaction #4 for Book ID 10.', '::1', '2026-10-05 23:38:58'),
(321, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #8 for Book ID 14.', '::1', '2026-10-05 23:39:29'),
(322, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #31 for Book ID 14.', '::1', '2026-10-05 23:40:00'),
(323, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #29 for Book ID 14.', '::1', '2026-10-05 23:40:29'),
(324, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #28 for Book ID 7.', '::1', '2026-10-05 23:40:48'),
(325, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #6 for Book ID 14.', '::1', '2026-10-05 23:41:10'),
(326, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check Out transaction #34 for Book ID 10.', '::1', '2026-10-05 23:41:32'),
(327, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check Out transaction #33 for Book ID 1.', '::1', '2026-10-05 23:41:45'),
(328, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted  transaction #36 for Book ID 14.', '::1', '2026-10-05 23:42:21'),
(329, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #27 for Book ID 14.', '::1', '2026-10-05 23:42:51'),
(330, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #11 for Book ID 10.', '::1', '2026-10-05 23:43:10'),
(331, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #30 for Book ID 14.', '::1', '2026-10-05 23:43:29'),
(332, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #26 for Book ID 10.', '::1', '2026-10-05 23:43:42'),
(333, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #10 for Book ID 14.', '::1', '2026-10-05 23:43:58'),
(334, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #12 for Book ID 10.', '::1', '2026-10-05 23:44:11'),
(335, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #9 for Book ID 14.', '::1', '2026-10-05 23:44:28'),
(336, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #7 for Book ID 14.', '::1', '2026-10-05 23:44:46'),
(337, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check In transaction #5 for Book ID 14.', '::1', '2026-10-05 23:45:06'),
(338, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Reserve transaction #40 for Book ID 23.', '::1', '2026-10-05 23:52:57'),
(339, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check Out transaction #2 for Book ID 14.', '::1', '2026-10-05 23:53:21'),
(340, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted  transaction #42 for Book ID 18.', '::1', '2026-10-05 23:53:35'),
(341, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted  transaction #43 for Book ID 23.', '::1', '2026-10-05 23:54:07'),
(342, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check Out transaction #39 for Book ID 23.', '::1', '2026-10-05 23:54:19'),
(343, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted Check Out transaction #38 for Book ID 18.', '::1', '2026-10-05 23:54:31'),
(344, 4, NULL, 'Alice Mbabazi', 'librarian', 'Transaction Deleted', 'Deleted  transaction #37 for Book ID 14.', '::1', '2026-10-05 23:54:45'),
(345, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-05 23:55:55'),
(346, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-06 00:02:56'),
(347, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-06 00:03:16'),
(348, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-10-06 00:03:37'),
(349, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-06 00:04:20'),
(350, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-06 00:04:20'),
(351, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-06 00:04:27'),
(352, NULL, 7, 'Tumwijukye Macknon', 'member', 'Login', 'Member signed in', '::1', '2026-10-06 00:04:42'),
(353, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-06 00:04:42'),
(354, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened my_requests.php.', '::1', '2026-10-06 00:04:56'),
(355, NULL, 7, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-10-06 00:05:14'),
(356, NULL, 7, 'Tumwijukye Macknon', 'member', 'Logout', 'User signed out', '::1', '2026-10-06 00:13:43'),
(357, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-06 00:13:43'),
(358, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-10-06 00:13:48'),
(359, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-10-06 00:14:05'),
(360, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-06 00:14:06'),
(361, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-10-06 00:15:34'),
(362, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened reports.php.', '::1', '2026-10-06 00:16:06'),
(363, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened reports.php.', '::1', '2026-10-06 00:24:15'),
(364, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened reports.php.', '::1', '2026-10-06 00:27:57'),
(365, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened reports.php.', '::1', '2026-10-06 00:37:12'),
(366, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-10-06 00:37:15'),
(367, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-10-06 00:37:15'),
(368, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened about.php.', '::1', '2026-10-06 00:37:18'),
(369, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened books.php.', '::1', '2026-10-06 00:38:18'),
(370, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-11-17 08:40:19'),
(371, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-17 10:44:01'),
(372, NULL, 1, 'Ainembabazi Docus', 'member', 'Login', 'Member signed in', '::1', '2026-11-17 10:44:12'),
(373, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-11-17 10:44:13'),
(374, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened books.php.', '::1', '2026-11-17 10:44:26'),
(375, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-11-17 10:44:41'),
(376, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened notifications.php.', '::1', '2026-11-17 10:44:44'),
(377, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-11-17 10:45:00'),
(378, NULL, 1, 'Ainembabazi Docus', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-11-17 13:53:17'),
(379, NULL, 1, 'Ainembabazi Docus', 'member', 'Logout', 'User signed out', '::1', '2026-11-17 13:53:29'),
(380, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-11-17 13:53:29'),
(381, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-11-19 12:57:31'),
(382, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-19 12:57:55'),
(383, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-19 12:57:57'),
(384, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened register.php.', '::1', '2026-11-19 12:57:59'),
(385, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened contact.php.', '::1', '2026-11-19 12:58:23'),
(386, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened about.php.', '::1', '2026-11-19 12:58:40'),
(387, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened books.php.', '::1', '2026-11-19 12:59:01'),
(388, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-11-28 10:18:45'),
(389, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened register.php.', '::1', '2026-11-28 10:19:16'),
(390, NULL, 8, 'Tumwijukye Macknon', 'member', 'Member Registered', 'New member account created.', '::1', '2026-11-28 10:21:02'),
(391, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-28 10:21:02'),
(392, NULL, 8, 'Tumwijukye Macknon', 'member', 'Login', 'Member signed in', '::1', '2026-11-28 10:21:24'),
(393, NULL, 8, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-11-28 10:21:24'),
(394, NULL, 8, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened books.php.', '::1', '2026-11-28 10:21:36'),
(395, NULL, 8, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened book_details.php.', '::1', '2026-11-28 10:21:49'),
(396, NULL, 8, 'Tumwijukye Macknon', 'member', 'Borrow Request', 'Check Out request for book: HTML and CSS: Design and Build Websites', '::1', '2026-11-28 10:22:00'),
(397, NULL, 8, 'Tumwijukye Macknon', 'member', 'Page Viewed', 'Opened book_details.php.', '::1', '2026-11-28 10:22:00'),
(398, NULL, 8, 'Tumwijukye Macknon', 'member', 'Logout', 'User signed out', '::1', '2026-11-28 10:22:20'),
(399, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-11-28 10:22:20'),
(400, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-28 10:22:22'),
(401, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-11-28 10:22:37'),
(402, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-11-28 10:22:38'),
(403, 4, NULL, 'Alice Mbabazi', 'librarian', 'Borrow Request Approved', 'Approve borrow request #45 for Book ID 5.', '::1', '2026-11-28 10:22:55'),
(404, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-11-28 10:22:55'),
(405, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened manage_fines.php.', '::1', '2026-11-28 10:23:48'),
(406, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened members.php.', '::1', '2026-11-28 10:23:54'),
(407, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-11-28 10:24:17'),
(408, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-11-28 10:24:17'),
(409, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-28 10:24:22'),
(410, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened forgot_password.php.', '::1', '2026-11-28 10:24:26'),
(411, NULL, 4, 'Shelk Sheldon', 'member', 'Password Reset Requested', 'Member requested an account recovery link.', '::1', '2026-11-28 10:24:48'),
(412, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-28 10:25:12'),
(413, NULL, NULL, 'Unverified account (sheldon@gmail.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for sheldon@gmail.com', '::1', '2026-11-28 10:28:45'),
(414, NULL, NULL, 'Unverified account (sheldon@gmail.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for sheldon@gmail.com', '::1', '2026-11-28 10:29:02'),
(415, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened register.php.', '::1', '2026-11-28 10:29:46'),
(416, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-28 10:30:58'),
(417, NULL, NULL, 'Unverified account (sheldon@yahoo.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for sheldon@yahoo.com', '::1', '2026-11-28 10:31:14'),
(418, NULL, 4, 'Shelk Sheldon', 'member', 'Login', 'Member signed in', '::1', '2026-11-28 10:32:18'),
(419, NULL, 4, 'Shelk Sheldon', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-11-28 10:32:18'),
(420, NULL, 4, 'Shelk Sheldon', 'member', 'Page Viewed', 'Opened notifications.php.', '::1', '2026-11-28 10:32:29');
INSERT INTO `activity_logs` (`ActivityID`, `UserID`, `MemberID`, `ActorName`, `ActorRole`, `ActionName`, `Details`, `IPAddress`, `CreatedAt`) VALUES
(421, NULL, 4, 'Shelk Sheldon', 'member', 'Page Viewed', 'Opened dashboard.php.', '::1', '2026-11-28 10:32:49'),
(422, NULL, 4, 'Shelk Sheldon', 'member', 'Page Viewed', 'Opened books.php.', '::1', '2026-11-28 10:32:55'),
(423, NULL, 4, 'Shelk Sheldon', 'member', 'Page Viewed', 'Opened book_details.php.', '::1', '2026-11-28 10:33:09'),
(424, NULL, 4, 'Shelk Sheldon', 'member', 'Borrow Request', 'Check Out request for book: Computer Networks: A Systems Approach', '::1', '2026-11-28 10:33:17'),
(425, NULL, 4, 'Shelk Sheldon', 'member', 'Page Viewed', 'Opened book_details.php.', '::1', '2026-11-28 10:33:17'),
(426, NULL, 4, 'Shelk Sheldon', 'member', 'Logout', 'User signed out', '::1', '2026-11-28 10:33:19'),
(427, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-11-28 10:33:19'),
(428, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-28 10:33:21'),
(429, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-11-28 10:33:35'),
(430, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-11-28 10:33:35'),
(431, 4, NULL, 'Alice Mbabazi', 'librarian', 'Borrow Request Approved', 'Approve borrow request #46 for Book ID 12.', '::1', '2026-11-28 10:33:41'),
(432, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-11-28 10:33:41'),
(433, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-11-28 10:33:51'),
(434, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-11-28 10:34:31'),
(435, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-11-28 10:34:31'),
(436, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-28 10:34:35'),
(437, NULL, NULL, 'Unverified account (tumwijukyemacknon13@gmail.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for tumwijukyemacknon13@gmail.com', '::1', '2026-11-28 10:34:54'),
(438, NULL, NULL, 'Unverified account (tumwijukyemacknon13@gmail.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for tumwijukyemacknon13@gmail.com', '::1', '2026-11-28 10:35:04'),
(439, NULL, NULL, 'Unverified account (tumwijukyemacknon13@gmail.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for tumwijukyemacknon13@gmail.com', '::1', '2026-11-28 10:35:17'),
(440, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-28 10:35:28'),
(441, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-28 10:35:30'),
(442, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-28 10:35:33'),
(443, NULL, NULL, 'Unverified account (adocu56@gmail.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for adocu56@gmail.com', '::1', '2026-11-28 10:35:54'),
(444, NULL, NULL, 'Unverified account (adocu562@gmail.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for adocu562@gmail.com', '::1', '2026-11-28 10:36:10'),
(445, NULL, NULL, 'Unverified account (adocu562@gmail.com)', 'unknown', 'Login Failed', 'Failed sign-in attempt for adocu562@gmail.com', '::1', '2026-11-28 10:36:25'),
(446, 2, NULL, 'Aine Docus', 'admin', 'Login', 'Staff user signed in', '::1', '2026-11-28 10:37:19'),
(447, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened admin_dashboard.php.', '::1', '2026-11-28 10:37:19'),
(448, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened manage_users.php.', '::1', '2026-11-28 10:37:46'),
(449, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened admin_dashboard.php.', '::1', '2026-11-28 10:38:03'),
(450, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened reports.php.', '::1', '2026-11-28 10:38:10'),
(451, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened admin_dashboard.php.', '::1', '2026-11-28 10:38:38'),
(452, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened activity_log.php.', '::1', '2026-11-28 10:38:44'),
(453, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened activity_log.php.', '::1', '2026-11-28 01:47:13'),
(454, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened admin_dashboard.php.', '::1', '2026-11-28 01:47:20'),
(455, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened reports.php.', '::1', '2026-11-28 01:47:27'),
(456, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened reports.php.', '::1', '2026-11-28 01:48:27'),
(457, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened reports.php.', '::1', '2026-11-28 01:48:55'),
(458, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened reports.php.', '::1', '2026-11-28 02:24:50'),
(459, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened reports.php.', '::1', '2026-11-28 02:32:00'),
(460, 2, NULL, 'Aine Docus', 'admin', 'Page Viewed', 'Opened admin_dashboard.php.', '::1', '2026-11-28 02:32:05'),
(461, 2, NULL, 'Aine Docus', 'admin', 'Logout', 'User signed out', '::1', '2026-11-28 02:32:22'),
(462, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-11-28 02:32:22'),
(463, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened login.php.', '::1', '2026-11-28 02:32:24'),
(464, 4, NULL, 'Alice Mbabazi', 'librarian', 'Login', 'Staff user signed in', '::1', '2026-11-28 02:32:34'),
(465, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-11-28 02:32:34'),
(466, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened manage_fines.php.', '::1', '2026-11-28 02:32:45'),
(467, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened manage_returns.php.', '::1', '2026-11-28 02:33:13'),
(468, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened manage_returns.php.', '::1', '2026-11-28 02:45:32'),
(469, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened manage_returns.php.', '::1', '2026-11-28 02:50:43'),
(470, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-11-28 02:50:55'),
(471, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened transactions.php.', '::1', '2026-11-28 02:55:48'),
(472, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened librarian_dashboard.php.', '::1', '2026-11-28 02:55:52'),
(473, 4, NULL, 'Alice Mbabazi', 'librarian', 'Page Viewed', 'Opened manage_returns.php.', '::1', '2026-11-28 02:56:02'),
(474, 4, NULL, 'Alice Mbabazi', 'librarian', 'Logout', 'User signed out', '::1', '2026-11-28 02:57:36'),
(475, NULL, NULL, 'Guest', 'guest', 'Page Viewed', 'Opened index.php.', '::1', '2026-11-28 02:57:36');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `AuditID` bigint(20) NOT NULL,
  `ActorID` varchar(64) DEFAULT NULL,
  `ActorEmail` varchar(255) NOT NULL,
  `ActorRole` varchar(32) NOT NULL,
  `Action` varchar(80) NOT NULL,
  `EntityType` varchar(80) NOT NULL,
  `EntityID` varchar(64) DEFAULT NULL,
  `EntityName` varchar(255) NOT NULL,
  `Details` text NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`AuditID`, `ActorID`, `ActorEmail`, `ActorRole`, `Action`, `EntityType`, `EntityID`, `EntityName`, `Details`, `CreatedAt`) VALUES
(1, '1', 'adocus562@gmail.com', 'member', 'Requested borrow', 'Loan', '2', 'Computer Networks', 'Ainembabazi Docus submitted a borrow request.', '2026-10-04 23:35:24'),
(2, '4', 'alicembabazi12@gmail.com', 'librarian', 'Approved borrow request', 'Loan', '2', 'Computer Networks', 'Ainembabazi Docus\'s borrow request was approved.', '2026-10-04 23:39:04');

-- --------------------------------------------------------

--
-- Table structure for table `authors`
--

CREATE TABLE `authors` (
  `AuthorID` int(11) NOT NULL,
  `AuthorName` varchar(150) NOT NULL,
  `Biography` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `authors`
--

INSERT INTO `authors` (`AuthorID`, `AuthorName`, `Biography`) VALUES
(1, 'Robert C. Martin', 'American software engineer known as Uncle Bob, author of Clean Code and Clean Architecture.'),
(2, 'Andrew S. Tanenbaum', 'Professor of Computer Science at VU Amsterdam, author of classic OS and networking textbooks.'),
(3, 'Abraham Silberschatz', 'Computer scientist at Yale University, author of Database System Concepts textbook.'),
(4, 'James F. Kurose', 'Professor of Computer Science at UMass Amherst, co-author of Computer Networking: A Top-Down Approach.'),
(5, 'Keith Ross', 'Professor at NYU, co-author of Computer Networking and expert in peer-to-peer systems.'),
(6, 'Jon Duckett', 'British web designer and author of best-selling HTML & CSS and JavaScript & jQuery books.'),
(7, 'David Flanagan', 'American computer programmer and author of JavaScript: The Definitive Guide.'),
(8, 'Bruce Schneier', 'American cryptographer, security technologist and author on cybersecurity.'),
(9, 'Ian Goodfellow', 'AI researcher, pioneer of generative adversarial networks, co-author of Deep Learning.'),
(10, 'Aurélien Géron', 'Machine learning consultant and author of Hands-On Machine Learning.'),
(11, 'Thomas H. Cormen', 'Professor at Dartmouth College, lead author of Introduction to Algorithms.'),
(12, 'Erich Gamma', 'Swiss computer scientist, one of the Gang of Four, co-author of Design Patterns.'),
(13, 'Brian W. Kernighan', 'Canadian computer scientist, co-author of The C Programming Language.'),
(14, 'Dennis M. Ritchie', 'American computer scientist, creator of the C language and UNIX.'),
(15, 'Larry L. Peterson', 'Professor at Princeton, author of Computer Networks: A Systems Approach.'),
(16, 'Martin Kleppmann', 'Cambridge researcher and author of Designing Data-Intensive Applications.'),
(17, 'Gene Kim', 'Author of The Phoenix Project and DevOps Handbook.'),
(18, 'William Stallings', 'Author of many textbooks on computer security, networking and OS.'),
(19, 'Charles P. Pfleeger', 'Security researcher and author of Security in Computing.'),
(20, 'W. Richard Stevens', 'Legendary author of UNIX Network Programming and TCP/IP Illustrated.'),
(21, 'Docus', NULL),
(22, 'Faizah Kabanza', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `BookID` int(11) NOT NULL,
  `Title` varchar(255) NOT NULL,
  `ISBN` varchar(20) DEFAULT NULL,
  `PublicationYear` int(11) DEFAULT NULL,
  `Genre` varchar(80) DEFAULT NULL,
  `TotalCopies` int(11) NOT NULL DEFAULT 0,
  `AvailableCopies` int(11) NOT NULL DEFAULT 0,
  `CategoryID` int(11) DEFAULT NULL,
  `AuthorID` int(11) DEFAULT NULL,
  `PublisherID` int(11) DEFAULT NULL,
  `Description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`BookID`, `Title`, `ISBN`, `PublicationYear`, `Genre`, `TotalCopies`, `AvailableCopies`, `CategoryID`, `AuthorID`, `PublisherID`, `Description`) VALUES
(1, 'Clean Code: A Handbook of Agile Software Craftsmanship', '3480132350884', 2020, 'Programming', 3, 3, 1, 1, 2, NULL),
(2, 'The C Programming Language', NULL, 2003, 'Programming', 3, 3, 1, 13, 5, NULL),
(3, 'Introduction to Algorithms', '9780262033848', 2009, 'Programming', 3, 3, 1, 11, 10, NULL),
(4, 'Design Patterns: Elements of Reusable Object-Oriented Software', '9780201633610', 1994, 'Programming', 3, 3, 1, 12, 5, NULL),
(5, 'HTML and CSS: Design and Build Websites', '9781118008188', 2011, 'Web Development', 6, 5, 2, 6, 4, NULL),
(6, 'JavaScript: The Definitive Guide', '9781491952023', 2020, 'Web Development', 4, 4, 2, 7, 1, NULL),
(7, 'Database System Concepts', '9780078022159', 2010, 'Databases', 5, 4, 3, 3, 3, NULL),
(8, 'Designing Data-Intensive Applications', '9781449373320', 2017, 'Databases', 3, 3, 3, 16, 1, NULL),
(9, 'Computer Networks', '9780132126953', 2010, 'Networking', 4, 3, 4, 2, 2, NULL),
(10, 'Computer Networking: A Top-Down Approach', '9780133594140', 2016, 'Networking', 5, 4, 4, 4, 2, NULL),
(12, 'Computer Networks: A Systems Approach', '9780123850591', 2011, 'Networking', 3, 2, 4, 15, 10, NULL),
(13, 'Security in Computing', '9780134085043', 2015, 'Cybersecurity', 3, 3, 5, 19, 2, NULL),
(14, 'Applied Cryptography', '9781119096726', 2015, 'Cybersecurity', 3, 4, 5, 8, 4, NULL),
(16, 'Deep Learning', '9780262035613', 2016, 'Data Science', 3, 2, 6, 9, 10, NULL),
(17, 'Hands-On Machine Learning with Scikit-Learn, Keras and TensorFlow', '9781492032649', 2019, 'Data Science', 4, 4, 6, 10, 1, NULL),
(18, 'Modern Operating Systems', '9780133591620', 2014, 'Operating Systems', 4, 4, 7, 2, 2, NULL),
(19, 'Operating System Concepts', '9781118063330', 2012, 'Operating Systems', 5, 5, 7, 3, 4, NULL),
(22, 'Cisco', NULL, 2008, NULL, 5, 3, 4, 21, NULL, NULL),
(23, 'Information Systems in Business', '9876443', 2026, NULL, 1, 0, 12, 22, 11, '');

-- --------------------------------------------------------

--
-- Table structure for table `booktags`
--

CREATE TABLE `booktags` (
  `BookTagID` int(11) NOT NULL,
  `BookID` int(11) NOT NULL,
  `TagID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booktags`
--

INSERT INTO `booktags` (`BookTagID`, `BookID`, `TagID`) VALUES
(1, 1, 1),
(2, 1, 5),
(3, 1, 6),
(4, 2, 2),
(5, 2, 4),
(6, 2, 8),
(7, 3, 3),
(8, 3, 5),
(9, 3, 8),
(10, 4, 2),
(11, 4, 5),
(12, 4, 6),
(13, 5, 1),
(14, 5, 4),
(15, 5, 6),
(16, 6, 3),
(17, 6, 5),
(18, 7, 3),
(19, 7, 8),
(20, 8, 1),
(21, 8, 5),
(22, 8, 6),
(23, 9, 3),
(24, 9, 5),
(25, 9, 8),
(26, 10, 4),
(27, 10, 8),
(30, 12, 5),
(31, 12, 6),
(32, 13, 3),
(33, 13, 8),
(35, 14, 3),
(34, 14, 5),
(38, 16, 5),
(39, 16, 6),
(40, 17, 1),
(41, 17, 5),
(42, 17, 6),
(43, 18, 3),
(44, 18, 8),
(45, 19, 3),
(46, 19, 8);

-- --------------------------------------------------------

--
-- Table structure for table `booktransactions`
--

CREATE TABLE `booktransactions` (
  `TransactionID` int(11) NOT NULL,
  `TransactionType` enum('Check Out','Check In','Reserve','Cancel','Renew') NOT NULL,
  `TransactionDate` datetime NOT NULL DEFAULT current_timestamp(),
  `BookID` int(11) NOT NULL,
  `MemberID` int(11) NOT NULL,
  `Status` enum('Active','Completed','Cancelled','Expired','Pending') NOT NULL DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booktransactions`
--

INSERT INTO `booktransactions` (`TransactionID`, `TransactionType`, `TransactionDate`, `BookID`, `MemberID`, `Status`) VALUES
(32, 'Check Out', '2026-10-10 22:06:29', 22, 3, ''),
(35, 'Check Out', '2026-10-11 20:54:49', 16, 5, ''),
(44, 'Check Out', '2026-10-05 23:10:27', 23, 7, ''),
(45, 'Check Out', '2026-11-28 10:22:00', 5, 8, 'Active'),
(46, 'Check Out', '2026-11-28 10:33:17', 12, 4, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `borrow_requests`
--

CREATE TABLE `borrow_requests` (
  `RequestID` int(11) NOT NULL,
  `MemberID` int(11) NOT NULL,
  `BookID` int(11) NOT NULL,
  `RequestType` enum('Borrow','Reserve') NOT NULL,
  `Status` enum('Pending','Approved','Rejected','ReturnPending','ExtensionPending','Returned') NOT NULL DEFAULT 'Pending',
  `RequestedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `ReviewedAt` timestamp NULL DEFAULT NULL,
  `DueAt` datetime DEFAULT NULL,
  `RequestedDays` int(11) DEFAULT NULL,
  `FineAmount` int(11) NOT NULL DEFAULT 0,
  `ReturnRequestedAt` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `borrow_requests`
--

INSERT INTO `borrow_requests` (`RequestID`, `MemberID`, `BookID`, `RequestType`, `Status`, `RequestedAt`, `ReviewedAt`, `DueAt`, `RequestedDays`, `FineAmount`, `ReturnRequestedAt`) VALUES
(1, 1, 14, 'Borrow', 'Returned', '2026-10-04 21:15:30', '2026-10-04 22:27:57', NULL, NULL, 0, '2026-10-05 04:26:41'),
(2, 1, 9, 'Borrow', 'Approved', '2026-10-04 23:35:23', '2026-10-04 23:39:03', '2026-10-12 05:39:03', NULL, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `CategoryID` int(11) NOT NULL,
  `CategoryName` varchar(100) NOT NULL,
  `Description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`CategoryID`, `CategoryName`, `Description`) VALUES
(1, 'Programming', 'Programming languages, coding practices and software development'),
(2, 'Web Development', 'HTML, CSS, JavaScript, PHP and full-stack web technologies'),
(3, 'Databases', 'Database design, SQL, NoSQL and data modelling'),
(4, 'Networking', 'Computer networks, protocols, routers and communication'),
(5, 'Cybersecurity', 'Information security, ethical hacking and cryptography'),
(6, 'Data Science', 'Data analysis, statistics, machine learning and AI'),
(7, 'Operating Systems', 'Windows, Linux, macOS and system administration'),
(8, 'Hardware', 'Computer hardware, electronics and embedded systems'),
(9, 'Software Engineering', 'Software design, architecture, testing and project management'),
(10, 'ICT Fundamentals', 'Introduction to computing, digital literacy and IT basics'),
(11, 'run', 'Added from admin page'),
(12, 'Information Business', 'Added from admin page');

-- --------------------------------------------------------

--
-- Table structure for table `contactmessages`
--

CREATE TABLE `contactmessages` (
  `MessageID` int(11) NOT NULL,
  `Name` varchar(120) NOT NULL,
  `Email` varchar(120) NOT NULL,
  `Subject` varchar(180) NOT NULL,
  `Message` text NOT NULL,
  `ReplyMessage` text DEFAULT NULL,
  `RepliedAt` timestamp NULL DEFAULT NULL,
  `Status` enum('new','read','replied','archived') NOT NULL DEFAULT 'new',
  `IPAddress` varchar(45) DEFAULT NULL,
  `UserAgent` varchar(255) DEFAULT NULL,
  `SentAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contactmessages`
--

INSERT INTO `contactmessages` (`MessageID`, `Name`, `Email`, `Subject`, `Message`, `ReplyMessage`, `RepliedAt`, `Status`, `IPAddress`, `UserAgent`, `SentAt`) VALUES
(1, 'Agaba Praise', 'agabapraise12@gmail.com', 'Need some books', 'wanted some help on how to borrow books', 'please create an account on our home page and you access the books, choose what you want then inform me', '2026-09-13 00:26:09', 'replied', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36 Edg/122.0.0.0', '2026-09-13 00:15:18'),
(2, 'Mpamire Eunice', 'eunicempamire@gmail.com', 'Books', 'how do i get to know if books are availbale', 'create account and see available books', '2026-10-05 18:50:28', 'replied', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-05 18:48:27');

-- --------------------------------------------------------

--
-- Table structure for table `email_queue`
--

CREATE TABLE `email_queue` (
  `EmailID` bigint(20) NOT NULL,
  `Recipient` varchar(254) NOT NULL,
  `Subject` varchar(180) NOT NULL,
  `Message` text NOT NULL,
  `Status` enum('queued','sending','sent','failed') NOT NULL DEFAULT 'queued',
  `Attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `SentAt` timestamp NULL DEFAULT NULL,
  `LastError` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `email_queue`
--

INSERT INTO `email_queue` (`EmailID`, `Recipient`, `Subject`, `Message`, `Status`, `Attempts`, `CreatedAt`, `SentAt`, `LastError`) VALUES
(1, 'disanmwesigwa19@gmail.com', 'Borrow Request Approved', 'Your request for Cisco was approved. It is due Oct 25, 2026.', 'queued', 0, '2026-10-11 16:51:49', NULL, NULL),
(2, 'sheldon@yahoo.com', 'Borrow Request Declined', 'Your borrow request for Clean Code: A Handbook of Agile Software Craftsmanship was declined. Please contact the library if you need help.', 'queued', 0, '2026-10-11 17:27:39', NULL, NULL),
(3, 'docus@yahoo.com', 'Borrow Request Approved', 'Your request for Deep Learning was approved. It is due Oct 25, 2026.', 'queued', 0, '2026-10-11 17:55:16', NULL, NULL),
(4, 'eunicempamire@gmail.com', 'Borrow Request Approved', 'Your request for Modern Operating Systems was approved. It is due Oct 19, 2026.', 'queued', 0, '2026-10-05 18:34:26', NULL, NULL),
(5, 'adocus562@gmail.com', 'Borrow Request Approved', 'Your request for Information Systems in Business was approved. It is due Oct 19, 2026.', 'queued', 0, '2026-10-05 19:30:21', NULL, NULL),
(6, 'macknon13@gmail.com', 'Reservation Ready for Pickup', 'A copy is now held for you. Please collect it by Oct 08, 2026.', 'queued', 0, '2026-10-05 20:08:10', NULL, NULL),
(7, 'macknon13@gmail.com', 'Reservation Checked Out', 'Your held copy of Information Systems in Business was checked out. It is due on Oct 19, 2026.', 'queued', 0, '2026-10-05 20:10:28', NULL, NULL),
(8, 'tumwijukyemacknon24@gmail.com', 'Borrow Request Approved', 'Your request for HTML and CSS: Design and Build Websites was approved. It is due Dec 05, 2026.', 'queued', 0, '2026-11-28 07:22:55', NULL, NULL),
(9, 'sheldon@yahoo.com', 'LibraTrack password reset', 'Hello Shelk,\n\nUse the following link to reset your password within one hour:\nhttp://localhost/Library_system/reset_password.php?token=9cb8ac53935b1a488b68224184a53b6edb402d480b348798ef6c971e2822c9cb\n\nIf you did not request this, you can ignore this message.', 'queued', 0, '2026-11-28 07:24:48', NULL, NULL),
(10, 'sheldon@yahoo.com', 'Borrow Request Approved', 'Your request for Computer Networks: A Systems Approach was approved. It is due Dec 05, 2026.', 'queued', 0, '2026-11-28 07:33:41', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `fines`
--

CREATE TABLE `fines` (
  `FineID` int(11) NOT NULL,
  `TransactionID` int(11) NOT NULL,
  `MemberID` int(11) NOT NULL,
  `Amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `Status` enum('Unpaid','Paid','Waived') NOT NULL DEFAULT 'Unpaid',
  `PaidAt` datetime DEFAULT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fines`
--

INSERT INTO `fines` (`FineID`, `TransactionID`, `MemberID`, `Amount`, `Status`, `PaidAt`, `CreatedAt`) VALUES
(1, 32, 4, 5000.00, 'Paid', NULL, '2026-11-28 01:46:43'),
(2, 35, 3, 5000.00, 'Paid', NULL, '2026-11-28 01:48:18');

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `MemberID` int(11) NOT NULL,
  `Firstname` varchar(80) NOT NULL,
  `Lastname` varchar(80) NOT NULL,
  `Gender` enum('Male','Female','Other') DEFAULT NULL,
  `Address` varchar(255) DEFAULT NULL,
  `ContactNumber` varchar(30) DEFAULT NULL,
  `Email` varchar(120) DEFAULT NULL,
  `PasswordHash` varchar(255) NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `IsActive` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`MemberID`, `Firstname`, `Lastname`, `Gender`, `Address`, `ContactNumber`, `Email`, `PasswordHash`, `CreatedAt`, `IsActive`) VALUES
(1, 'Ainembabazi', 'Docus', 'Female', 'Rukungiri', NULL, 'adocus562@gmail.com', '$2b$10$/B0IbKdvZ9SdJtRiNWf1Xu2EawoHztHf/zL5K/zHy1YWd0Mrs6Mtu', '2026-09-12 20:49:52', 1),
(3, 'Disan', 'Mwesigwa', 'Male', 'Ibanda', '0775225115', 'disanmwesigwa19@gmail.com', '$2y$10$X6p2OlOW2xnlTenlXdF9hOSrBDCAussuknZ5wptyXIE9mvGZx3pPS', '2026-10-10 16:06:10', 1),
(4, 'Shelk', 'Sheldon', 'Male', 'Mbarara', '0775225115', 'sheldon@yahoo.com', '$2y$12$aP.i6/0iBtoT.S2sUwgqmuN.3xQInI9ey2oASmAg0S03lcuE8OGEK', '2026-10-11 17:24:58', 1),
(5, 'Docus', 'Aine', 'Female', 'Gulu', '0766812345', 'docus@yahoo.com', '$2y$10$QIpL7NZwS6Bagp8ZbY/0L.odbWiD/V4dTUV5m7eOkgY/9UARB7bDW', '2026-10-11 17:52:18', 1),
(6, 'Mpamire', 'Eunice', 'Female', 'Kanungu', '0773730342', 'eunicempamire@gmail.com', '$2y$12$svxauFXibA.vLn6gPFsE3uWf9DbK7tr0Ez013IYvtZrNbt2H5pm2W', '2026-10-05 18:30:52', 1),
(7, 'Tumwijukye', 'Macknon', 'Male', 'Rukungiri', '0773730342', 'macknon13@gmail.com', '$2y$12$KcrWWvlM3j7N/UzzIf08iuAM5phyKwQ4oWdjJDTw6DRuY0zR4vj.y', '2026-10-05 19:28:42', 1),
(8, 'Tumwijukye', 'Macknon', 'Male', 'Masaka', '0773730342', 'tumwijukyemacknon24@gmail.com', '$2y$12$iuyhP497OCIPV.UkrvDlA.zEWW3XU7GLNYnXub1QtjI4n6g22DOwm', '2026-11-28 07:21:02', 1);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `NotificationID` int(11) NOT NULL,
  `MemberID` int(11) DEFAULT NULL,
  `UserID` int(11) DEFAULT NULL,
  `RelatedBookID` int(11) DEFAULT NULL,
  `Type` enum('due_soon','overdue','reservation_ready','system') NOT NULL DEFAULT 'system',
  `Title` varchar(120) NOT NULL,
  `Message` varchar(255) NOT NULL,
  `Status` enum('unread','read') NOT NULL DEFAULT 'unread',
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `ReadAt` timestamp NULL DEFAULT NULL,
  `ExpiresAt` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`NotificationID`, `MemberID`, `UserID`, `RelatedBookID`, `Type`, `Title`, `Message`, `Status`, `CreatedAt`, `ReadAt`, `ExpiresAt`) VALUES
(1, 1, NULL, 14, 'due_soon', 'Due Soon Reminder', 'Your copy of Applied Cryptography is due in 2 day(s). Please plan your return in time.', 'read', '2026-10-05 03:00:00', '2026-10-05 20:05:50', NULL),
(2, NULL, 2, NULL, 'system', 'System Update', 'The library reminder system has been activated for staff monitoring.', 'read', '2026-10-05 03:05:00', '2026-10-05 18:04:02', NULL),
(3, 1, NULL, 7, 'overdue', 'Overdue Book Notice', 'Your copy of Database System Concepts is overdue by 13 day(s). Please return it or contact the library desk immediately.', 'read', '2026-10-10 14:50:26', '2026-10-05 20:05:50', NULL),
(4, 1, NULL, 10, 'overdue', 'Overdue Book Notice', 'Your copy of Computer Networking: A Top-Down Approach is overdue by 13 day(s). Please return it or contact the library desk immediately.', 'read', '2026-10-10 14:50:26', '2026-10-05 20:05:50', NULL),
(5, 1, NULL, 14, 'due_soon', 'Due Soon Reminder', 'Your copy of Applied Cryptography is due in 1 day(s). Please plan your return in time.', 'read', '2026-10-10 14:50:26', '2026-10-05 20:05:50', NULL),
(6, 3, NULL, 22, 'system', 'Borrow Request Approved', 'Your request for Cisco was approved. It is due Oct 25, 2026.', 'unread', '2026-10-11 16:51:48', NULL, NULL),
(7, 4, NULL, 1, 'system', 'Borrow Request Declined', 'Your borrow request for Clean Code: A Handbook of Agile Software Craftsmanship was declined. Please contact the library if you need help.', 'unread', '2026-10-11 17:27:38', NULL, NULL),
(8, 5, NULL, 16, 'system', 'Borrow Request Approved', 'Your request for Deep Learning was approved. It is due Oct 25, 2026.', 'unread', '2026-10-11 17:55:16', NULL, NULL),
(9, 6, NULL, 18, 'system', 'Borrow Request Approved', 'Your request for Modern Operating Systems was approved. It is due Oct 19, 2026.', 'read', '2026-10-05 18:34:26', '2026-10-05 20:11:44', NULL),
(10, 1, NULL, 23, 'system', 'Borrow Request Approved', 'Your request for Information Systems in Business was approved. It is due Oct 19, 2026.', 'read', '2026-10-05 19:30:21', '2026-10-05 20:05:50', NULL),
(11, 7, NULL, 23, 'reservation_ready', 'Reservation Ready for Pickup', 'A copy is now held for you. Please collect it by Oct 08, 2026.', 'read', '2026-10-05 20:08:10', '2026-10-05 20:12:43', '2026-10-07 21:00:00'),
(12, 7, NULL, 23, 'system', 'Reservation Checked Out', 'Your held copy of Information Systems in Business was checked out. It is due on Oct 19, 2026.', 'read', '2026-10-05 20:10:28', '2026-10-05 20:12:43', NULL),
(13, 8, NULL, 5, 'system', 'Borrow Request Approved', 'Your request for HTML and CSS: Design and Build Websites was approved. It is due Dec 05, 2026.', 'unread', '2026-11-28 07:22:55', NULL, NULL),
(14, 4, NULL, 12, 'system', 'Borrow Request Approved', 'Your request for Computer Networks: A Systems Approach was approved. It is due Dec 05, 2026.', 'unread', '2026-11-28 07:33:41', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `ResetID` int(11) NOT NULL,
  `MemberID` int(11) DEFAULT NULL,
  `UserID` int(11) DEFAULT NULL,
  `Token` varchar(128) NOT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT current_timestamp(),
  `ExpiresAt` datetime NOT NULL,
  `UsedAt` datetime DEFAULT NULL,
  `Status` enum('active','used','expired') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`ResetID`, `MemberID`, `UserID`, `Token`, `CreatedAt`, `ExpiresAt`, `UsedAt`, `Status`) VALUES
(1, 1, NULL, 'bec6886273b674f7ec27e9b336405ce6a53bd73e4b1737309edbc0f81aac8762', '2026-09-13 04:09:03', '2026-09-13 14:09:03', NULL, 'expired'),
(2, 1, NULL, '8c7fbf0c8ae38405593710714f1289fc186d274046bea47b035fc046a72afec3', '2026-09-13 04:22:34', '2026-09-13 14:22:34', NULL, 'expired'),
(3, 1, NULL, 'e6c344acba3053dc4dab70dc1bc3d7a0d40d5f5a640aef3499c2607b80521eb4', '2026-09-13 04:24:45', '2026-09-13 14:24:45', NULL, 'expired'),
(4, 1, NULL, 'f4b6d1d6dcc1f40ee53710264f1e119c44fc50642640565df9a29debc423d10b', '2026-09-13 04:25:26', '2026-09-13 14:25:26', NULL, 'expired'),
(5, 1, NULL, 'a0d47cf8304e44cbf7b4b06dd2c295ae2c6384c337afcf164ad02e2540a94e39', '2026-09-13 04:26:02', '2026-09-13 14:26:02', NULL, 'expired'),
(6, 1, NULL, '000591c2b32f89ce5975ba64619d400519ccf972ceebc5da640a589126710806', '2026-09-13 04:29:02', '2026-09-13 14:29:02', NULL, 'expired'),
(7, 1, NULL, 'ead170c17f3ecbe59ab6614dcc671c5f6d60947f5b23843f6e385162aecdba2f', '2026-09-13 04:29:32', '2026-09-13 14:29:32', NULL, 'expired'),
(8, 1, NULL, 'a6cdf704cb3be68beda6c3df8fc0cf51920d417b5dc3d372b7107914ecfa799c', '2026-09-13 04:29:36', '2026-09-13 14:29:36', NULL, 'expired'),
(9, 1, NULL, 'da300c54e08317c6738b7cce15cb9e02bce3a4e41f3cd8dab04a5a317c9512a3', '2026-09-13 04:33:07', '2026-09-13 14:33:07', NULL, 'expired'),
(10, 1, NULL, 'ce981bc44f06869836529eb878cd9776734318ea3a2ae482e3a7a3163b17e458', '2026-09-13 04:33:57', '2026-09-13 14:33:57', NULL, 'expired'),
(11, 1, NULL, '02944a51d2e2d33a178d9b9a0eceba6f200c326ea0d8d336f73cc5b20d34a75f', '2026-09-13 04:35:37', '2026-09-13 14:35:37', NULL, 'expired'),
(12, 1, NULL, 'ba46152e462e2fc90fb1ea585b0dafba764b1f79bb33b987c2ee123013821eb0', '2026-09-13 05:00:25', '2026-09-13 15:00:25', '2026-09-13 05:00:44', 'used'),
(13, 1, NULL, '034d7313a5266e85e540dabd7328dee9449f5526a2d551a302625c106c35eac2', '2026-09-13 05:03:39', '2026-09-13 15:03:39', '2026-09-13 05:03:59', 'used'),
(14, 1, NULL, '07d1646bd43904ba9af8f3e5813ad2cdd176340f68f77a726f1713e10fe419fa', '2026-09-13 05:42:58', '2026-09-13 15:42:58', '2026-09-13 05:43:18', 'used'),
(15, 1, NULL, 'fb098d284a94ef481a7bbf4e95aaba640f3eda09fd5c07f024ac254b0f1e0fd0', '2026-09-23 03:55:29', '2026-09-23 04:55:29', '2026-09-23 03:56:26', 'used'),
(16, 1, NULL, 'd6415b833b54ce940fbf2db0da39f89d38bdf600ec537c806306078d47be96e2', '2026-09-23 04:06:13', '2026-09-23 05:06:13', '2026-09-23 04:06:50', 'used'),
(17, NULL, 2, '306f859443dced74d793cc2c710a04b7a298f0ab57f091c785dfc51bbe91837d', '2026-09-23 04:18:20', '2026-09-23 05:18:20', NULL, 'expired'),
(18, NULL, 4, 'c7572eac521b4808a4b4626fec63cb8cd1825bf7bece20707a9ed3b3e25a4138', '2026-09-23 04:19:03', '2026-09-23 05:19:03', '2026-09-23 04:19:34', 'used'),
(19, NULL, 2, 'f9880d686b27c1fefa9e28822a057241d8486941ed2edd230c9e47f92e0687b5', '2026-09-23 04:41:06', '2026-09-23 05:41:06', NULL, 'expired'),
(20, NULL, 2, 'd79c84666b1207c64763aaccef365ae111a35f4e6d6ae7c57546358a46c1d18c', '2026-09-23 04:43:35', '2026-09-23 05:43:35', '2026-09-23 04:44:00', 'used'),
(21, NULL, 4, 'bd8f1e722b2f43e44750fb29bd70c46ce870a18eaa4ae646297eef6b827723c8', '2026-10-05 05:37:44', '2026-10-05 06:37:44', '2026-10-05 05:38:16', 'used'),
(22, 4, NULL, '9cb8ac53935b1a488b68224184a53b6edb402d480b348798ef6c971e2822c9cb', '2026-11-28 10:24:48', '2026-11-28 09:24:48', NULL, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `publishers`
--

CREATE TABLE `publishers` (
  `PublisherID` int(11) NOT NULL,
  `PublisherName` varchar(150) NOT NULL,
  `Address` varchar(255) DEFAULT NULL,
  `ContactNumber` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `publishers`
--

INSERT INTO `publishers` (`PublisherID`, `PublisherName`, `Address`, `ContactNumber`) VALUES
(1, 'O\'Reilly Media', 'Sebastopol, California, USA', '+1 707 827 7000'),
(2, 'Pearson Education', 'London, UK', '+44 20 7010 2000'),
(3, 'McGraw-Hill Education', 'New York, USA', '+1 212 512 2000'),
(4, 'Wiley & Sons', 'Hoboken, New Jersey, USA', '+1 201 748 6000'),
(5, 'Addison-Wesley', 'Boston, Massachusetts, USA', '+1 617 848 6000'),
(6, 'Packt Publishing', 'Birmingham, UK', '+44 121 265 6000'),
(7, 'Apress / Springer', 'New York, USA', '+1 212 460 1500'),
(8, 'Cambridge University Press', 'Cambridge, UK', '+44 1223 358331'),
(9, 'No Starch Press', 'San Francisco, California, USA', '+1 415 863 9900'),
(10, 'MIT Press', 'Cambridge, Massachusetts, USA', '+1 617 253 5646'),
(11, 'LibraTrack Press', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `ReviewID` int(11) NOT NULL,
  `BookID` int(11) NOT NULL,
  `MemberID` int(11) NOT NULL,
  `Rating` int(11) DEFAULT NULL,
  `ReviewText` text DEFAULT NULL,
  `ReviewDate` date NOT NULL DEFAULT curdate()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`ReviewID`, `BookID`, `MemberID`, `Rating`, `ReviewText`, `ReviewDate`) VALUES
(1, 14, 1, 5, 'its so interesting', '2026-09-30'),
(2, 18, 6, 3, 'its nice', '2026-10-05'),
(3, 23, 1, 3, 'good', '2026-10-05');

-- --------------------------------------------------------

--
-- Table structure for table `tags`
--

CREATE TABLE `tags` (
  `TagID` int(11) NOT NULL,
  `TagName` varchar(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tags`
--

INSERT INTO `tags` (`TagID`, `TagName`) VALUES
(5, 'Advanced'),
(4, 'Beginner Friendly'),
(1, 'Bestseller'),
(2, 'Classic'),
(7, 'Exam Prep'),
(6, 'Recommended'),
(3, 'Reference'),
(8, 'University Textbook');

-- --------------------------------------------------------

--
-- Table structure for table `transactiondetails`
--

CREATE TABLE `transactiondetails` (
  `DetailID` int(11) NOT NULL,
  `TransactionID` int(11) NOT NULL,
  `DueDate` date DEFAULT NULL,
  `ReturnDate` date DEFAULT NULL,
  `ExpiryDate` date DEFAULT NULL,
  `RenewCount` int(11) DEFAULT 0,
  `Remarks` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transactiondetails`
--

INSERT INTO `transactiondetails` (`DetailID`, `TransactionID`, `DueDate`, `ReturnDate`, `ExpiryDate`, `RenewCount`, `Remarks`) VALUES
(32, 32, '2026-10-25', NULL, NULL, 0, 'Borrow request approved by staff'),
(35, 35, '2026-10-25', NULL, NULL, 0, 'Borrow request approved by staff'),
(45, 44, '2026-10-19', NULL, NULL, 0, 'Checkout from reservation hold'),
(46, 45, '2026-12-05', NULL, NULL, 0, 'Borrow request approved by staff'),
(47, 46, '2026-12-05', NULL, NULL, 0, 'Borrow request approved by staff');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `UserID` int(11) NOT NULL,
  `Email` varchar(120) NOT NULL,
  `PasswordHash` varchar(255) NOT NULL,
  `Role` enum('admin','librarian') NOT NULL DEFAULT 'librarian',
  `Firstname` varchar(80) NOT NULL,
  `Lastname` varchar(80) NOT NULL,
  `IsActive` tinyint(1) NOT NULL DEFAULT 1,
  `LastLoginAt` datetime DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`UserID`, `Email`, `PasswordHash`, `Role`, `Firstname`, `Lastname`, `IsActive`, `LastLoginAt`, `CreatedAt`) VALUES
(2, 'adocus56@gmail.com', '$2y$10$ZYnz4fpnQIKrPDFUuF1ynuQDCi/9CUUVa.79nEYvu7YH0IAEx64ni', 'admin', 'Aine', 'Docus', 1, '2026-11-28 10:37:19', '2026-09-13 00:02:18'),
(3, 'adocusmbabazi@gmail.com', '$2y$10$FotqzT6YpjBkUzAKK7Kj3.XGpIEvcNCiPb4cF8P4gRv0nGjjYdzSa', 'librarian', 'Mbabazi', 'Docus', 1, '2026-09-12 20:09:15', '2026-09-13 00:07:57'),
(4, 'alicembabazi12@gmail.com', '$2b$10$Cxl/ITZ2mJrZtIzvqrI9z.nkwvHU0X4YhXtvtXHfWPiS5TLTjwy.u', 'librarian', 'Alice', 'Mbabazi', 1, '2026-11-28 02:32:34', '2026-09-13 08:14:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`ActivityID`),
  ADD KEY `idx_activity_created` (`CreatedAt`),
  ADD KEY `idx_activity_actor` (`UserID`,`MemberID`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`AuditID`),
  ADD KEY `idx_audit_logs_created` (`CreatedAt`,`AuditID`);

--
-- Indexes for table `authors`
--
ALTER TABLE `authors`
  ADD PRIMARY KEY (`AuthorID`);

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`BookID`),
  ADD UNIQUE KEY `ISBN` (`ISBN`),
  ADD KEY `fk_books_category` (`CategoryID`),
  ADD KEY `fk_books_author` (`AuthorID`),
  ADD KEY `fk_books_publisher` (`PublisherID`);

--
-- Indexes for table `booktags`
--
ALTER TABLE `booktags`
  ADD PRIMARY KEY (`BookTagID`),
  ADD UNIQUE KEY `uq_book_tag` (`BookID`,`TagID`),
  ADD KEY `fk_bt_tag` (`TagID`);

--
-- Indexes for table `booktransactions`
--
ALTER TABLE `booktransactions`
  ADD PRIMARY KEY (`TransactionID`),
  ADD KEY `fk_tx_book` (`BookID`),
  ADD KEY `fk_tx_member` (`MemberID`);

--
-- Indexes for table `borrow_requests`
--
ALTER TABLE `borrow_requests`
  ADD PRIMARY KEY (`RequestID`),
  ADD KEY `idx_borrow_requests_status_requested` (`Status`,`RequestedAt`),
  ADD KEY `idx_borrow_requests_member_status` (`MemberID`,`Status`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`CategoryID`),
  ADD UNIQUE KEY `CategoryName` (`CategoryName`);

--
-- Indexes for table `contactmessages`
--
ALTER TABLE `contactmessages`
  ADD PRIMARY KEY (`MessageID`),
  ADD KEY `idx_status` (`Status`),
  ADD KEY `idx_sent_at` (`SentAt`);

--
-- Indexes for table `email_queue`
--
ALTER TABLE `email_queue`
  ADD PRIMARY KEY (`EmailID`),
  ADD KEY `idx_email_queue_status_created` (`Status`,`CreatedAt`);

--
-- Indexes for table `fines`
--
ALTER TABLE `fines`
  ADD PRIMARY KEY (`FineID`),
  ADD KEY `TransactionID` (`TransactionID`),
  ADD KEY `MemberID` (`MemberID`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`MemberID`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`NotificationID`),
  ADD KEY `idx_notifications_member_status` (`MemberID`,`Status`),
  ADD KEY `idx_notifications_user_status` (`UserID`,`Status`),
  ADD KEY `idx_notifications_type_created` (`Type`,`CreatedAt`),
  ADD KEY `fk_notifications_book` (`RelatedBookID`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`ResetID`),
  ADD UNIQUE KEY `Token` (`Token`),
  ADD KEY `fk_password_resets_member` (`MemberID`),
  ADD KEY `fk_password_resets_user` (`UserID`);

--
-- Indexes for table `publishers`
--
ALTER TABLE `publishers`
  ADD PRIMARY KEY (`PublisherID`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`ReviewID`),
  ADD UNIQUE KEY `uq_book_member` (`BookID`,`MemberID`),
  ADD KEY `fk_rev_member` (`MemberID`);

--
-- Indexes for table `tags`
--
ALTER TABLE `tags`
  ADD PRIMARY KEY (`TagID`),
  ADD UNIQUE KEY `TagName` (`TagName`);

--
-- Indexes for table `transactiondetails`
--
ALTER TABLE `transactiondetails`
  ADD PRIMARY KEY (`DetailID`),
  ADD UNIQUE KEY `TransactionID` (`TransactionID`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `ActivityID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=476;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `AuditID` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `authors`
--
ALTER TABLE `authors`
  MODIFY `AuthorID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `BookID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `booktags`
--
ALTER TABLE `booktags`
  MODIFY `BookTagID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `booktransactions`
--
ALTER TABLE `booktransactions`
  MODIFY `TransactionID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `borrow_requests`
--
ALTER TABLE `borrow_requests`
  MODIFY `RequestID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `CategoryID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `contactmessages`
--
ALTER TABLE `contactmessages`
  MODIFY `MessageID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `email_queue`
--
ALTER TABLE `email_queue`
  MODIFY `EmailID` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `fines`
--
ALTER TABLE `fines`
  MODIFY `FineID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `MemberID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `NotificationID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `ResetID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `publishers`
--
ALTER TABLE `publishers`
  MODIFY `PublisherID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `ReviewID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tags`
--
ALTER TABLE `tags`
  MODIFY `TagID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `transactiondetails`
--
ALTER TABLE `transactiondetails`
  MODIFY `DetailID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `books`
--
ALTER TABLE `books`
  ADD CONSTRAINT `fk_books_author` FOREIGN KEY (`AuthorID`) REFERENCES `authors` (`AuthorID`),
  ADD CONSTRAINT `fk_books_category` FOREIGN KEY (`CategoryID`) REFERENCES `categories` (`CategoryID`),
  ADD CONSTRAINT `fk_books_publisher` FOREIGN KEY (`PublisherID`) REFERENCES `publishers` (`PublisherID`);

--
-- Constraints for table `booktags`
--
ALTER TABLE `booktags`
  ADD CONSTRAINT `fk_bt_book` FOREIGN KEY (`BookID`) REFERENCES `books` (`BookID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bt_tag` FOREIGN KEY (`TagID`) REFERENCES `tags` (`TagID`) ON DELETE CASCADE;

--
-- Constraints for table `booktransactions`
--
ALTER TABLE `booktransactions`
  ADD CONSTRAINT `fk_tx_book` FOREIGN KEY (`BookID`) REFERENCES `books` (`BookID`),
  ADD CONSTRAINT `fk_tx_member` FOREIGN KEY (`MemberID`) REFERENCES `members` (`MemberID`);

--
-- Constraints for table `fines`
--
ALTER TABLE `fines`
  ADD CONSTRAINT `fines_ibfk_1` FOREIGN KEY (`TransactionID`) REFERENCES `booktransactions` (`TransactionID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fines_ibfk_2` FOREIGN KEY (`MemberID`) REFERENCES `members` (`MemberID`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_book` FOREIGN KEY (`RelatedBookID`) REFERENCES `books` (`BookID`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_notifications_member` FOREIGN KEY (`MemberID`) REFERENCES `members` (`MemberID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`) ON DELETE CASCADE;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_rev_book` FOREIGN KEY (`BookID`) REFERENCES `books` (`BookID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rev_member` FOREIGN KEY (`MemberID`) REFERENCES `members` (`MemberID`) ON DELETE CASCADE;

--
-- Constraints for table `transactiondetails`
--
ALTER TABLE `transactiondetails`
  ADD CONSTRAINT `chk_renew_count` FOREIGN KEY (`TransactionID`) REFERENCES `booktransactions` (`TransactionID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
