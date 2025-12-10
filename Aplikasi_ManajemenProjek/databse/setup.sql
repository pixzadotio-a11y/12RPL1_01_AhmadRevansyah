-- phpMyAdmin SQL Dump
-- version 6.0.0-dev+20250718.d42db65a1e
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 13, 2025 at 06:17 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `project_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `channels`
--

CREATE TABLE `channels` (
  `id` int NOT NULL,
  `project_id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('text','voice','schedule') DEFAULT 'text',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `channels`
--

INSERT INTO `channels` (`id`, `project_id`, `name`, `type`, `created_by`, `created_at`) VALUES
(20, 26, 'bjbj', 'text', 1, '2025-11-11 21:38:49'),
(22, 29, 'ddd', 'text', 1, '2025-11-11 21:57:05'),
(26, 32, 'general', 'text', 1, '2025-11-11 23:26:58'),
(27, 29, 'kontolodon', 'text', 1, '2025-11-11 23:30:17'),
(29, 34, 'halo', 'text', 1, '2025-11-12 01:56:30'),
(30, 34, 'testo', 'text', 1, '2025-11-12 02:56:44'),
(31, 35, 'projek A', 'text', 1, '2025-11-12 03:04:21'),
(46, 45, 'ee', 'text', 1, '2025-11-13 13:29:54'),
(47, 45, 'lol', 'text', 1, '2025-11-13 13:30:12'),
(48, 46, 'ss', 'text', 1, '2025-11-13 13:40:31'),
(49, 46, 'dd', 'text', 1, '2025-11-13 13:50:10'),
(53, 45, 'tes', 'text', 1, '2025-11-13 15:36:26');

-- --------------------------------------------------------

--
-- Table structure for table `kanban_lists`
--

CREATE TABLE `kanban_lists` (
  `id` int NOT NULL,
  `project_id` int NOT NULL,
  `name` varchar(255) NOT NULL,
  `position` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `channel_id` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kanban_lists`
--

INSERT INTO `kanban_lists` (`id`, `project_id`, `name`, `position`, `created_at`, `channel_id`) VALUES
(28, 26, 'To Do', 1, '2025-11-11 21:33:31', 0),
(29, 26, 'Progress', 2, '2025-11-11 21:33:31', 0),
(30, 26, 'Done', 3, '2025-11-11 21:33:31', 0),
(37, 29, 'To Do', 1, '2025-11-11 21:50:05', 0),
(38, 29, 'Progress', 2, '2025-11-11 21:50:05', 0),
(39, 29, 'Done', 3, '2025-11-11 21:50:05', 0),
(46, 32, 'To Do', 1, '2025-11-11 23:26:58', 0),
(47, 32, 'Progress', 2, '2025-11-11 23:26:58', 0),
(48, 32, 'Done', 3, '2025-11-11 23:26:58', 0),
(52, 34, 'To Do', 1, '2025-11-12 01:56:09', 0),
(53, 34, 'Progress', 2, '2025-11-12 01:56:09', 0),
(54, 34, 'Done', 3, '2025-11-12 01:56:09', 0),
(55, 35, 'To Do', 1, '2025-11-12 03:03:35', 0),
(56, 35, 'Progress', 2, '2025-11-12 03:03:35', 0),
(57, 35, 'Done', 3, '2025-11-12 03:03:35', 0),
(58, 36, 'To Do', 1, '2025-11-12 04:18:07', 0),
(59, 36, 'Progress', 2, '2025-11-12 04:18:07', 0),
(60, 36, 'Done', 3, '2025-11-12 04:18:07', 0),
(61, 37, 'To Do', 1, '2025-11-12 07:16:49', 0),
(62, 37, 'Progress', 2, '2025-11-12 07:16:49', 0),
(63, 37, 'Done', 3, '2025-11-12 07:16:49', 0),
(128, 45, 'To Do', 1, '2025-11-13 13:29:43', 0),
(129, 45, 'Progress', 2, '2025-11-13 13:29:43', 0),
(130, 45, 'Done', 3, '2025-11-13 13:29:43', 0),
(131, 45, 'To Do', 1, '2025-11-13 13:30:16', 47),
(132, 45, 'Progres', 2, '2025-11-13 13:30:16', 47),
(133, 45, 'Done', 3, '2025-11-13 13:30:16', 47),
(137, 46, 'To Do', 1, '2025-11-13 13:40:15', 0),
(138, 46, 'Progress', 2, '2025-11-13 13:40:15', 0),
(139, 46, 'Done', 3, '2025-11-13 13:40:15', 0),
(140, 46, 'To Do', 1, '2025-11-13 13:40:36', 48),
(141, 46, 'Progres', 2, '2025-11-13 13:40:36', 48),
(142, 46, 'Done', 3, '2025-11-13 13:40:36', 48),
(143, 46, 'To Do', 1, '2025-11-13 13:50:10', 49),
(144, 46, 'Progres', 2, '2025-11-13 13:50:10', 49),
(145, 46, 'Done', 3, '2025-11-13 13:50:10', 49),
(146, 47, 'To Do', 1, '2025-11-13 15:36:45', 0),
(147, 47, 'Progress', 2, '2025-11-13 15:36:45', 0),
(148, 47, 'Done', 3, '2025-11-13 15:36:45', 0);

-- --------------------------------------------------------

--
-- Table structure for table `kanban_tasks`
--

CREATE TABLE `kanban_tasks` (
  `id` int NOT NULL,
  `list_id` int NOT NULL,
  `project_id` int NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text,
  `due_date` date DEFAULT NULL,
  `position` int NOT NULL DEFAULT '0',
  `created_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `channel_id` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int NOT NULL,
  `channel_id` int NOT NULL,
  `user_id` int NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `channel_id`, `user_id`, `content`, `created_at`) VALUES
(23, 20, 1, 'jjiji', '2025-11-11 21:46:33'),
(25, 20, 1, 'woi kontol', '2025-11-11 23:27:08'),
(27, 29, 1, 'OI KONTOL', '2025-11-12 01:56:36'),
(28, 29, 6, 'apa mbud', '2025-11-12 01:57:05'),
(29, 31, 1, 'tes', '2025-11-12 06:35:26'),
(40, 46, 8, '', '2025-11-13 14:45:27'),
(41, 46, 8, '', '2025-11-13 14:49:29'),
(42, 46, 1, 'woi', '2025-11-13 15:35:38'),
(43, 47, 1, 'p', '2025-11-13 15:36:19'),
(44, 53, 1, 'fff', '2025-11-13 15:36:30'),
(45, 47, 1, 'woi konrotl', '2025-11-13 15:40:09');

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`id`, `name`, `description`, `created_by`, `created_at`) VALUES
(45, 'eee', '', 1, '2025-11-13 13:29:43'),
(46, 's', '', 1, '2025-11-13 13:40:15'),
(47, 'errr', '', 1, '2025-11-13 15:36:45');

-- --------------------------------------------------------

--
-- Table structure for table `project_members`
--

CREATE TABLE `project_members` (
  `id` int NOT NULL,
  `project_id` int DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `role` enum('owner','admin','member') DEFAULT 'member',
  `joined_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `project_members`
--

INSERT INTO `project_members` (`id`, `project_id`, `user_id`, `role`, `joined_at`) VALUES
(72, 45, 1, 'admin', '2025-11-13 13:29:43'),
(73, 46, 1, 'admin', '2025-11-13 13:40:15'),
(74, 45, 7, 'admin', '2025-11-13 13:50:57'),
(75, 45, 8, 'member', '2025-11-13 13:50:57'),
(76, 47, 1, 'admin', '2025-11-13 15:36:45'),
(77, 47, 7, 'member', '2025-11-13 15:36:45'),
(78, 47, 8, 'member', '2025-11-13 15:36:45');

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `id` int NOT NULL,
  `project_id` int NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text,
  `start_date` datetime NOT NULL,
  `end_date` datetime DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `schedules`
--

INSERT INTO `schedules` (`id`, `project_id`, `title`, `description`, `start_date`, `end_date`, `created_by`, `created_at`) VALUES
(10, 45, 'ke jogja', 'COLOR:::#5865f2 PIN:::1', '2025-11-28 00:00:00', NULL, 1, '2025-11-13 15:35:58');

-- --------------------------------------------------------

--
-- Table structure for table `storage_items`
--

CREATE TABLE `storage_items` (
  `id` int NOT NULL,
  `project_id` int NOT NULL,
  `parent_id` int DEFAULT NULL,
  `type` enum('folder','file') NOT NULL,
  `name` varchar(255) NOT NULL,
  `filename` varchar(255) DEFAULT NULL,
  `file_size` bigint DEFAULT NULL,
  `created_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` int NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text,
  `status` enum('todo','inprogress','done') DEFAULT 'todo',
  `position` int DEFAULT '0',
  `assignee` varchar(255) DEFAULT '',
  `due_date` date DEFAULT NULL,
  `comments` text,
  `project_id` int NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_files`
--

CREATE TABLE `task_files` (
  `id` int NOT NULL,
  `task_id` int NOT NULL,
  `filename` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int NOT NULL,
  `uploaded_by` int NOT NULL,
  `uploaded_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `avatar` varchar(255) DEFAULT 'default.png',
  `theme` varchar(10) NOT NULL DEFAULT 'dark',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `is_admin` tinyint(1) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `avatar`, `theme`, `created_at`, `is_admin`) VALUES
(1, 'epan', 'epan21@gmail.com', '$2y$10$PJmlTdft7e.cUgm/q9d.Je7EuslVHWv/gplXn90Vfv.p/0PhQlQsy', 'avatar_1_1763048219.png', 'dark', '2025-11-09 10:08:11', 1),
(6, 'tester', 'tes@gmail.com', '$2y$10$Xp9ViVVVYM8vlOkdHbd0MOoU47pf6wACksP6DobIN9QdFW0o8ZiGm', 'default.png', 'dark', '2025-11-12 01:53:46', 0),
(7, 'proto1', 'proto1@gmail.com', '$2y$10$lj8rYL3ac86kFwvyCT74IOyjwwfZHki5pQ8ef1xXxKeRfBJwONfF6', 'avatar_7_1762945372.png', 'dark', '2025-11-12 01:54:32', 0),
(8, 'proto2', 'proto2@gmail.com', '$2y$10$3O6tWNNvZnF36NHIZjwUwOOCXuLFSZF6USvoGsg9Zy0.nldl1a07G', 'avatar_8_1762941770.png', 'dark', '2025-11-12 10:01:22', 0);
INSERT INTO `users` (`id`, `username`, `email`, `password`, `avatar`, `created_at`, `is_admin`) VALUES
(1, 'epan', 'epan21@gmail.com', '$2y$10$PJmlTdft7e.cUgm/q9d.Je7EuslVHWv/gplXn90Vfv.p/0PhQlQsy', 'avatar_1_1763048219.png', '2025-11-09 10:08:11', 1),
(6, 'tester', 'tes@gmail.com', '$2y$10$Xp9ViVVVYM8vlOkdHbd0MOoU47pf6wACksP6DobIN9QdFW0o8ZiGm', 'default.png', '2025-11-12 01:53:46', 0),
(7, 'proto1', 'proto1@gmail.com', '$2y$10$lj8rYL3ac86kFwvyCT74IOyjwwfZHki5pQ8ef1xXxKeRfBJwONfF6', 'avatar_7_1762945372.png', '2025-11-12 01:54:32', 0),
(8, 'proto2', 'proto2@gmail.com', '$2y$10$3O6tWNNvZnF36NHIZjwUwOOCXuLFSZF6USvoGsg9Zy0.nldl1a07G', 'avatar_8_1762941770.png', '2025-11-12 10:01:22', 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `channels`
--
ALTER TABLE `channels`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `kanban_lists`
--
ALTER TABLE `kanban_lists`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_project_position` (`project_id`,`position`);

--
-- Indexes for table `kanban_tasks`
--
ALTER TABLE `kanban_tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_list_position` (`list_id`,`position`),
  ADD KEY `idx_project` (`project_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `channel_id` (`channel_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `project_members`
--
ALTER TABLE `project_members`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `storage_items`
--
ALTER TABLE `storage_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_proj_parent` (`project_id`,`parent_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`);

--
-- Indexes for table `task_files`
--
ALTER TABLE `task_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `uploaded_by` (`uploaded_by`),
  ADD KEY `idx_task` (`task_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `channels`
--
ALTER TABLE `channels`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `kanban_lists`
--
ALTER TABLE `kanban_lists`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=149;

--
-- AUTO_INCREMENT for table `kanban_tasks`
--
ALTER TABLE `kanban_tasks`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `project_members`
--
ALTER TABLE `project_members`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=79;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `storage_items`
--
ALTER TABLE `storage_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `task_files`
--
ALTER TABLE `task_files`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `channels`
--
ALTER TABLE `channels`
  ADD CONSTRAINT `channels_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `channels_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `kanban_lists`
--
ALTER TABLE `kanban_lists`
  ADD CONSTRAINT `kanban_lists_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `kanban_tasks`
--
ALTER TABLE `kanban_tasks`
  ADD CONSTRAINT `kanban_tasks_ibfk_1` FOREIGN KEY (`list_id`) REFERENCES `kanban_lists` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kanban_tasks_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kanban_tasks_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`channel_id`) REFERENCES `channels` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `projects`
--
ALTER TABLE `projects`
  ADD CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `project_members`
--
ALTER TABLE `project_members`
  ADD CONSTRAINT `project_members_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`),
  ADD CONSTRAINT `project_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `schedules_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `storage_items`
--
ALTER TABLE `storage_items`
  ADD CONSTRAINT `storage_items_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `storage_items_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `fk_tasks_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `task_files`
--
ALTER TABLE `task_files`
  ADD CONSTRAINT `task_files_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `kanban_tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_files_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

                    