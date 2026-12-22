-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 22, 2026 at 07:28 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `helpdesk`
--

-- --------------------------------------------------------

--
-- Table structure for table `attachments`
--

CREATE TABLE `attachments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `entry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `form_field_id` bigint(20) UNSIGNED DEFAULT NULL,
  `original_name` varchar(255) NOT NULL,
  `path` varchar(255) NOT NULL,
  `mime` varchar(255) DEFAULT NULL,
  `size` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `business_hours`
--

CREATE TABLE `business_hours` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `day_of_week` tinyint(3) UNSIGNED NOT NULL,
  `is_open` tinyint(1) NOT NULL DEFAULT 0,
  `opens_at` time DEFAULT NULL,
  `closes_at` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `business_hours`
--

INSERT INTO `business_hours` (`id`, `day_of_week`, `is_open`, `opens_at`, `closes_at`) VALUES
(1, 0, 0, NULL, NULL),
(2, 1, 1, '08:00:00', '17:00:00'),
(3, 2, 1, '08:00:00', '17:00:00'),
(4, 3, 1, '08:00:00', '17:00:00'),
(5, 4, 1, '08:00:00', '17:00:00'),
(6, 5, 1, '08:00:00', '17:00:00'),
(7, 6, 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('telcofix-cache-356a192b7913b04c54574d18c28d46e6395428ab', 'i:1;', 1797558970),
('telcofix-cache-356a192b7913b04c54574d18c28d46e6395428ab:timer', 'i:1797558970;', 1797558970),
('telcofix-cache-424f74a6a7ed4d4ed4761507ebcd209a6ef0937b', 'i:8;', 1797824738),
('telcofix-cache-424f74a6a7ed4d4ed4761507ebcd209a6ef0937b:timer', 'i:1797824738;', 1797824738),
('telcofix-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1797576250),
('telcofix-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1797576250;', 1797576250);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `canned_responses`
--

CREATE TABLE `canned_responses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `canned_responses`
--

INSERT INTO `canned_responses` (`id`, `title`, `body`, `created_at`, `updated_at`) VALUES
(1, 'Greeting and thanks', 'Hello {client_name},\n\nThank you for contacting us about \"{subject}\" (ticket #{ticket_id}). We are looking into it.\n\nKind regards,\n{agent_name}', '2026-12-16 18:04:27', '2026-12-16 18:04:27'),
(2, 'Need more information', 'Hello {client_name},\r\n\r\nTo help with ticket #{ticket_id} / \"{subject}\" we need a little more information. Could you please send us:\r\n\r\n- what you were doing when the problem happened\r\n- any error message you saw\r\n\r\nKind regards,\r\n{agent_name}\r\n{department} team', '2026-12-16 18:04:27', '2026-12-17 18:57:40'),
(3, 'Resolved, closing soon', 'Hello {client_name},\r\n\r\nWe believe ticket #{ticket_id} is now resolved. If you still have a problem, just reply and we will reopen it. Otherwise it will be closed.\r\n\r\nKind regards,\r\n{agent_name}', '2026-12-16 18:04:27', '2026-12-17 18:57:54');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `sla_plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `sla_plan_id`, `created_at`, `updated_at`) VALUES
(8, 'General', 4, '2026-12-20 21:01:13', '2026-12-20 21:01:13'),
(9, 'Technical', 4, '2026-12-20 21:03:50', '2026-12-20 21:03:50'),
(10, 'Logistic', 2, '2026-12-20 21:34:49', '2026-12-20 21:34:49');

-- --------------------------------------------------------

--
-- Table structure for table `department_user`
--

CREATE TABLE `department_user` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `department_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `entries`
--

CREATE TABLE `entries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `form_fields`
--

CREATE TABLE `form_fields` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `topic_id` bigint(20) UNSIGNED DEFAULT NULL,
  `label` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL,
  `options` text DEFAULT NULL,
  `required` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `department_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `form_fields`
--

INSERT INTO `form_fields` (`id`, `topic_id`, `label`, `type`, `options`, `required`, `sort_order`, `created_at`, `updated_at`, `department_id`) VALUES
(12, 6, 'Issue', 'list', 'Out of ink\r\nOut of paper\r\nBroke down', 1, 1, '2026-12-20 21:02:30', '2026-12-20 21:17:38', NULL),
(13, 8, 'Website name', 'list', 'ims.koptel.co.id\r\nsurat.koptel.co.id\r\nsppd.koptel.co.id\r\ninternal.koptel.co.id\r\ncctv.koptel.co.id\r\nhrms.koptel.co.id \r\nlembur.koptel.co.id\r\nkeuangan-telco.koptel.co.id\r\ntelco.koptel.co.id', 1, 0, '2026-12-20 21:07:10', '2026-12-20 21:07:10', NULL),
(14, 8, 'Issue', 'list', 'Down\r\nError\r\nOther', 1, 0, '2026-12-20 21:08:15', '2026-12-20 21:08:15', NULL),
(15, 8, 'Information', 'textarea', NULL, 0, 0, '2026-12-20 21:08:43', '2026-12-20 21:08:43', NULL),
(16, 7, 'Wifi name', 'list', 'Koptel\r\nKoptel-deco\r\npantry\r\nwellbeing\r\nmeetingroom\r\nbackup\r\nbackup5g', 1, 0, '2026-12-20 21:10:36', '2026-12-20 21:10:36', NULL),
(17, 7, 'Issue', 'list', 'Down\r\nSlow Wifi\r\nCannot connect\r\nOther', 1, 0, '2026-12-20 21:11:18', '2026-12-20 21:11:18', NULL),
(18, 7, 'Information', 'textarea', NULL, 0, 0, '2026-12-20 21:11:31', '2026-12-20 21:11:31', NULL),
(19, 6, 'Printer name', 'list', 'L3250\r\nL6490', 1, 0, '2026-12-20 21:17:29', '2026-12-20 21:17:29', NULL),
(21, 6, 'Information', 'textarea', NULL, 0, 2, '2026-12-20 21:18:24', '2026-12-20 21:18:34', NULL),
(22, 9, 'Device used', 'text', NULL, 1, 0, '2026-12-20 21:23:13', '2026-12-20 21:23:13', NULL),
(23, 9, 'Issue', 'list', 'Slow\r\nVirus\r\nBroke\r\nNeed download Something\r\nOther', 1, 0, '2026-12-20 21:24:16', '2026-12-20 21:24:16', NULL),
(24, 9, 'Information', 'textarea', NULL, 0, 0, '2026-12-20 21:24:24', '2026-12-20 21:24:24', NULL),
(25, 10, 'Issue', 'list', 'Missing Equipment\r\nBroken Equipment\r\nSetting up the Equipment\r\nOther', 1, 1, '2026-12-20 21:42:02', '2026-12-20 21:42:16', NULL),
(26, 10, 'Equipment name', 'text', NULL, 1, 0, '2026-12-20 21:42:12', '2026-12-20 21:42:12', NULL),
(27, 10, 'Information', 'textarea', NULL, 0, 2, '2026-12-20 21:42:25', '2026-12-20 21:42:29', NULL),
(28, 11, 'Stock Name', 'text', NULL, 1, 0, '2026-12-20 21:42:51', '2026-12-20 21:42:51', NULL),
(29, 11, 'Issue', 'list', 'Out of stock\r\nDamaged Stock\r\nDefective Stock\r\nMislabeled Stock\r\nOther', 1, 0, '2026-12-20 21:47:14', '2026-12-20 21:47:14', NULL),
(30, 11, 'Information', 'textarea', NULL, 0, 0, '2026-12-20 21:47:23', '2026-12-20 21:47:23', NULL),
(31, 12, 'Problem', 'list', 'AC\r\nPower\r\nPlumbing\r\nElectrical\r\nOther', 1, 0, '2026-12-20 23:01:52', '2026-12-20 23:01:52', NULL),
(32, 12, 'Issue', 'textarea', NULL, 1, 0, '2026-12-20 23:02:06', '2026-12-20 23:02:06', NULL),
(33, 12, 'Proof', 'file', NULL, 0, 0, '2026-12-20 23:02:24', '2026-12-20 23:02:24', NULL),
(34, 13, 'Account Problem', 'text', NULL, 1, 1, '2026-12-20 23:49:04', '2026-12-21 00:20:41', NULL),
(35, 13, 'Issue', 'text', NULL, 1, 2, '2026-12-20 23:49:22', '2026-12-21 00:20:47', NULL),
(36, 13, 'Name / NIK', 'text', NULL, 1, 0, '2026-12-21 00:20:25', '2026-12-21 00:21:35', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `holidays`
--

CREATE TABLE `holidays` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `holidays`
--

INSERT INTO `holidays` (`id`, `date`, `name`, `created_at`, `updated_at`) VALUES
(1, '2027-01-01', 'New year', '2026-12-17 18:51:51', '2026-12-17 18:51:51');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kb_articles`
--

CREATE TABLE `kb_articles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kb_category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `body` longtext NOT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `views` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `author_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kb_articles`
--

INSERT INTO `kb_articles` (`id`, `kb_category_id`, `title`, `body`, `is_published`, `views`, `author_id`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Resetting your password', '## Reset your password\n\n1. Ask your support contact for a password reset.\n2. Sign in with the temporary password.\n3. Open your name at the top right and choose a new password (8 or more characters).\n\nIf you cannot sign in at all, **open a ticket** under the topic *Account access*.', 1, 2, 1, '2026-12-16 18:04:27', '2026-12-16 18:04:27'),
(2, NULL, 'Updating billing details', '## Change the billing contact\n\nOpen a ticket under *Billing question* and tell us:\n\n- the new contact name and email\n- your invoice number\n\nWe will confirm by reply once it is done.', 1, 2, 1, '2026-12-16 18:04:27', '2026-12-16 18:04:27'),
(3, NULL, 'Getting API access', 'Request access through a *Sales inquiry* ticket. Tell us what you plan to build and we will send the API form.', 1, 1, 1, '2026-12-16 18:04:27', '2026-12-16 18:04:27'),
(4, NULL, 'Two-step sign-in (draft)', 'Draft article. Only staff can see this until it is published.', 0, 2, 1, '2026-12-16 18:04:27', '2026-12-16 18:04:27'),
(5, 3, 'Wifi Password', '## Pantry, backup, backup5g, koptel\r\ntelco2018\r\n## koptel-deco\r\ntelco2026\r\n## wellbeing\r\ntelco2016 / telco2018', 1, 8, 1, '2026-12-16 18:39:52', '2026-12-20 20:35:14');

-- --------------------------------------------------------

--
-- Table structure for table `kb_attachments`
--

CREATE TABLE `kb_attachments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kb_article_id` bigint(20) UNSIGNED NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `path` varchar(255) NOT NULL,
  `mime` varchar(255) DEFAULT NULL,
  `size` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kb_categories`
--

CREATE TABLE `kb_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kb_categories`
--

INSERT INTO `kb_categories` (`id`, `name`, `description`, `sort_order`, `created_at`, `updated_at`) VALUES
(3, 'Technical', 'Electronic Device', 3, '2026-12-16 18:39:01', '2026-12-20 21:19:28');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2025_01_01_000001_add_role_and_client_number_to_users_table', 1),
(5, '2025_01_01_000002_create_helpdesk_tables', 1),
(6, '2025_01_02_000001_add_business_hours_and_overdue_tracking', 2),
(7, '2025_01_03_000001_add_department_to_form_fields_table', 3),
(8, '2025_02_01_000001_add_knowledgebase_and_helpdesk_extras', 4),
(9, '2025_03_01_000001_add_organizations_kb_attachments_and_merging', 5),
(10, '2025_04_01_000001_forms_are_per_topic', 6),
(11, '2025_05_01_000001_topic_forms_and_optional_subject_message', 7),
(12, '2025_06_01_000001_topic_default_priority', 8);

-- --------------------------------------------------------

--
-- Table structure for table `organizations`
--

CREATE TABLE `organizations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organizations`
--

INSERT INTO `organizations` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'IT', 'Electronic Device', '2026-12-17 18:43:29', '2026-12-17 18:43:29');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('FmKqw4gZJ7g8vxzYbNoSSjugnLOnNCdM8zor1jEs', 7, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJTNFpDMFY3Q3FyYnlSOXpDeXp3dEFSbXFBUG83bFJwTWpQaXVuOWl4IiwidXJsIjpbXSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdFwvdGVzdFwvaGVscGRlc2tcL3B1YmxpY1wvbXlcL3RpY2tldHNcL2NyZWF0ZSIsInJvdXRlIjoibXkudGlja2V0cy5jcmVhdGUifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6NywicGFzc3dvcmRfaGFzaF93ZWIiOiIyMzQyZjFiMDExMjFlYTZlNGM2MTBjYmY3ZjIyODdhMTBhZjJiZDJiNWJlNDgyNzM0ZTE2ODY4NWYzOWJlOWEzIn0=', 1797833055),
('PQ6qDSeJHvncWyuYSx4qrdwQVWNCQ9PTQsOQTo4o', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.151.0 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36', 'eyJfdG9rZW4iOiJVMWdiOW9tSlhqbHRndFFuczlnT1Q3Q1RlTzY3Wk5hT3ZtSFNXWFpKIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdFwvdGVzdFwvaGVscGRlc2tcL3B1YmxpY1wvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=', 1797823814),
('RBI7IAv9BMNobVArmYt0gAh1Kaw2u59uXHX8rs9V', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', 'eyJfdG9rZW4iOiIxVm0yc25kclBsaHBCQXJGMHFERWNlVkdKUldxekl5a25kMUFWOHIxIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdFwvdGVzdFwvaGVscGRlc2tcL3B1YmxpY1wvc2V0dGluZ3NcL3RvcGljcz90b3BpYz0xMCIsInJvdXRlIjoic2V0dGluZ3MudG9waWNzLmluZGV4In0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjEsInBhc3N3b3JkX2hhc2hfd2ViIjoiMzdhYmQxZGJlNDBlNDQ0Y2M3MTg3OTAwZjU5YmRkOTdkZjE0NmMyMTc1NThkNjE0ZTI2ZjhjOGZmOTQzNzIwZiJ9', 1797838248),
('SxN9Q4IWe4omDjJaQmX14H2jm6g7I3pBndFrg7AB', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', 'eyJfdG9rZW4iOiI1TUJNNTJHbGw1SlJNYjZRVzBXN0lBZGVsSmJpaU9EbVBtS25RcTBnIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdFwvdGVzdFwvaGVscGRlc2tcL3B1YmxpY1wvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjEsInBhc3N3b3JkX2hhc2hfd2ViIjoiMzdhYmQxZGJlNDBlNDQ0Y2M3MTg3OTAwZjU5YmRkOTdkZjE0NmMyMTc1NThkNjE0ZTI2ZjhjOGZmOTQzNzIwZiJ9', 1797823842);

-- --------------------------------------------------------

--
-- Table structure for table `sla_plans`
--

CREATE TABLE `sla_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `grace_hours` int(10) UNSIGNED NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `use_business_hours` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sla_plans`
--

INSERT INTO `sla_plans` (`id`, `name`, `grace_hours`, `is_default`, `created_at`, `updated_at`, `use_business_hours`) VALUES
(1, 'Standard', 24, 1, '2026-12-14 00:25:00', '2026-12-18 00:15:15', 1),
(2, 'Priority', 8, 0, '2026-12-14 00:25:00', '2026-12-18 00:15:17', 1),
(4, 'Quick fix', 3, 0, '2026-12-20 20:36:14', '2026-12-20 20:36:14', 0);

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subject` varchar(255) NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `department_id` bigint(20) UNSIGNED NOT NULL,
  `topic_id` bigint(20) UNSIGNED NOT NULL,
  `sla_plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'open',
  `assignee_id` bigint(20) UNSIGNED DEFAULT NULL,
  `due_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `overdue_notified_at` datetime DEFAULT NULL,
  `priority` varchar(255) NOT NULL DEFAULT 'normal',
  `first_response_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `rating` tinyint(3) UNSIGNED DEFAULT NULL,
  `rating_comment` text DEFAULT NULL,
  `rated_at` datetime DEFAULT NULL,
  `merged_into_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ticket_events`
--

CREATE TABLE `ticket_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` varchar(255) NOT NULL,
  `detail` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ticket_values`
--

CREATE TABLE `ticket_values` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `form_field_id` bigint(20) UNSIGNED DEFAULT NULL,
  `label` varchar(255) NOT NULL,
  `value` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `topics`
--

CREATE TABLE `topics` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `department_id` bigint(20) UNSIGNED NOT NULL,
  `sla_plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `show_subject` tinyint(1) NOT NULL DEFAULT 1,
  `show_message` tinyint(1) NOT NULL DEFAULT 1,
  `priority` varchar(255) NOT NULL DEFAULT 'normal'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `topics`
--

INSERT INTO `topics` (`id`, `name`, `department_id`, `sla_plan_id`, `created_at`, `updated_at`, `show_subject`, `show_message`, `priority`) VALUES
(6, 'Printer Problem', 8, 4, '2026-12-20 21:01:43', '2026-12-20 21:03:18', 0, 0, 'normal'),
(7, 'Wifi Problem', 9, 4, '2026-12-20 21:04:38', '2026-12-20 21:05:29', 0, 0, 'normal'),
(8, 'Website Problem', 9, 4, '2026-12-20 21:05:15', '2026-12-20 21:05:25', 0, 0, 'normal'),
(9, 'Device Problem', 9, 2, '2026-12-20 21:22:40', '2026-12-20 21:22:48', 0, 0, 'normal'),
(10, 'Equipment problem', 10, 2, '2026-12-20 21:35:37', '2026-12-20 21:40:42', 0, 0, 'normal'),
(11, 'Stock Problem', 10, 2, '2026-12-20 21:36:01', '2026-12-20 21:40:45', 0, 0, 'normal'),
(12, 'Office Maintenance', 8, 2, '2026-12-20 22:51:22', '2026-12-20 23:02:38', 0, 0, 'normal'),
(13, 'Account Problem', 9, 4, '2026-12-20 23:21:14', '2026-12-20 23:21:20', 0, 0, 'normal');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'client',
  `client_number` varchar(255) DEFAULT NULL,
  `organization_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `role`, `client_number`, `organization_id`) VALUES
(1, 'Admin', 'admin@example.com', NULL, '$2y$12$ULS1LomUHIgUkrDj4U/NUO77zd4ABY5JnzmDZshnrNPtZ0bD6I.yC', NULL, '2026-12-14 00:25:00', '2026-12-14 00:25:00', 'admin', NULL, NULL),
(2, 'Dewi Lestari', 'dewi@example.com', NULL, '$2y$12$nTtekVpvROyz6bW6q0jIA.XiyGxykSubilHtThdycmTF83NJxZbtW', NULL, '2026-12-14 00:25:00', '2026-12-14 00:25:00', 'agent', NULL, NULL),
(3, 'Agus Kurniawan', 'agus@example.com', NULL, '$2y$12$9M/cnpbsAV5q27JZWyr2jeqynYf.LYcK1F3NXWsEfe0vdqcf4VtSy', NULL, '2026-12-14 00:25:00', '2026-12-14 00:25:00', 'agent', NULL, NULL),
(4, 'Budi Santoso', 'budi@example.com', NULL, '$2y$12$k6D5I3Dz0uZ45uJjJUHB1eRbAc4NxLHEg3.W5qeifHq7JuLjY92MS', NULL, '2026-12-14 00:25:01', '2026-12-14 00:25:01', 'client', 'CL-00004', NULL),
(5, 'Sari Wijaya', 'sari@example.com', NULL, '$2y$12$eqrXGZj7HcGWoZo.g3X/veKEPb38rNtfAJ8SRAkz9ZGqT8lk7KWWO', NULL, '2026-12-14 00:25:01', '2026-12-14 00:25:01', 'client', 'CL-00005', NULL),
(6, 'Rizky Pratama', 'rizky@example.com', NULL, '$2y$12$68XBJf7wyYdHJ.pQnaDvbu/s/Zqz.I2L2zvr2mCMhBC5tTBDaKyn6', NULL, '2026-12-14 00:25:01', '2026-12-14 00:25:01', 'client', 'CL-00006', NULL),
(7, 'test', 'test@example.com', NULL, '$2y$12$bPuVfGgkZ0SNl58RTfYok.4yeul8mdAlyGKGWO.28UCYlr8LJw5qq', NULL, '2026-12-17 18:44:13', '2026-12-20 20:38:47', 'client', 'CL-00007', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attachments`
--
ALTER TABLE `attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `attachments_ticket_id_foreign` (`ticket_id`),
  ADD KEY `attachments_entry_id_foreign` (`entry_id`),
  ADD KEY `attachments_form_field_id_foreign` (`form_field_id`);

--
-- Indexes for table `business_hours`
--
ALTER TABLE `business_hours`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `business_hours_day_of_week_unique` (`day_of_week`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `canned_responses`
--
ALTER TABLE `canned_responses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `departments_name_unique` (`name`),
  ADD KEY `departments_sla_plan_id_foreign` (`sla_plan_id`);

--
-- Indexes for table `department_user`
--
ALTER TABLE `department_user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `department_user_department_id_user_id_unique` (`department_id`,`user_id`),
  ADD KEY `department_user_user_id_foreign` (`user_id`);

--
-- Indexes for table `entries`
--
ALTER TABLE `entries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `entries_ticket_id_foreign` (`ticket_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indexes for table `form_fields`
--
ALTER TABLE `form_fields`
  ADD PRIMARY KEY (`id`),
  ADD KEY `form_fields_topic_id_foreign` (`topic_id`),
  ADD KEY `form_fields_department_id_foreign` (`department_id`);

--
-- Indexes for table `holidays`
--
ALTER TABLE `holidays`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `holidays_date_unique` (`date`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kb_articles`
--
ALTER TABLE `kb_articles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kb_articles_kb_category_id_foreign` (`kb_category_id`),
  ADD KEY `kb_articles_author_id_foreign` (`author_id`);

--
-- Indexes for table `kb_attachments`
--
ALTER TABLE `kb_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kb_attachments_kb_article_id_foreign` (`kb_article_id`);

--
-- Indexes for table `kb_categories`
--
ALTER TABLE `kb_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kb_categories_name_unique` (`name`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `organizations`
--
ALTER TABLE `organizations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `organizations_name_unique` (`name`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `sla_plans`
--
ALTER TABLE `sla_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sla_plans_name_unique` (`name`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tickets_client_id_foreign` (`client_id`),
  ADD KEY `tickets_department_id_foreign` (`department_id`),
  ADD KEY `tickets_topic_id_foreign` (`topic_id`),
  ADD KEY `tickets_sla_plan_id_foreign` (`sla_plan_id`),
  ADD KEY `tickets_assignee_id_foreign` (`assignee_id`),
  ADD KEY `tickets_status_index` (`status`),
  ADD KEY `tickets_due_at_index` (`due_at`),
  ADD KEY `tickets_priority_index` (`priority`),
  ADD KEY `tickets_merged_into_id_foreign` (`merged_into_id`);

--
-- Indexes for table `ticket_events`
--
ALTER TABLE `ticket_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ticket_events_ticket_id_foreign` (`ticket_id`),
  ADD KEY `ticket_events_user_id_foreign` (`user_id`);

--
-- Indexes for table `ticket_values`
--
ALTER TABLE `ticket_values`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ticket_values_ticket_id_foreign` (`ticket_id`),
  ADD KEY `ticket_values_form_field_id_foreign` (`form_field_id`);

--
-- Indexes for table `topics`
--
ALTER TABLE `topics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `topics_name_unique` (`name`),
  ADD KEY `topics_department_id_foreign` (`department_id`),
  ADD KEY `topics_sla_plan_id_foreign` (`sla_plan_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_client_number_unique` (`client_number`),
  ADD KEY `users_organization_id_foreign` (`organization_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attachments`
--
ALTER TABLE `attachments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `business_hours`
--
ALTER TABLE `business_hours`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `canned_responses`
--
ALTER TABLE `canned_responses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `department_user`
--
ALTER TABLE `department_user`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `entries`
--
ALTER TABLE `entries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `form_fields`
--
ALTER TABLE `form_fields`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `holidays`
--
ALTER TABLE `holidays`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kb_articles`
--
ALTER TABLE `kb_articles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `kb_attachments`
--
ALTER TABLE `kb_attachments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kb_categories`
--
ALTER TABLE `kb_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `organizations`
--
ALTER TABLE `organizations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `sla_plans`
--
ALTER TABLE `sla_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=830204;

--
-- AUTO_INCREMENT for table `ticket_events`
--
ALTER TABLE `ticket_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `ticket_values`
--
ALTER TABLE `ticket_values`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `topics`
--
ALTER TABLE `topics`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attachments`
--
ALTER TABLE `attachments`
  ADD CONSTRAINT `attachments_entry_id_foreign` FOREIGN KEY (`entry_id`) REFERENCES `entries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attachments_form_field_id_foreign` FOREIGN KEY (`form_field_id`) REFERENCES `form_fields` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `attachments_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `departments`
--
ALTER TABLE `departments`
  ADD CONSTRAINT `departments_sla_plan_id_foreign` FOREIGN KEY (`sla_plan_id`) REFERENCES `sla_plans` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `department_user`
--
ALTER TABLE `department_user`
  ADD CONSTRAINT `department_user_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `department_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `entries`
--
ALTER TABLE `entries`
  ADD CONSTRAINT `entries_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `form_fields`
--
ALTER TABLE `form_fields`
  ADD CONSTRAINT `form_fields_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `form_fields_topic_id_foreign` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `kb_articles`
--
ALTER TABLE `kb_articles`
  ADD CONSTRAINT `kb_articles_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `kb_articles_kb_category_id_foreign` FOREIGN KEY (`kb_category_id`) REFERENCES `kb_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `kb_attachments`
--
ALTER TABLE `kb_attachments`
  ADD CONSTRAINT `kb_attachments_kb_article_id_foreign` FOREIGN KEY (`kb_article_id`) REFERENCES `kb_articles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `tickets_assignee_id_foreign` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tickets_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `tickets_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `tickets_merged_into_id_foreign` FOREIGN KEY (`merged_into_id`) REFERENCES `tickets` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tickets_sla_plan_id_foreign` FOREIGN KEY (`sla_plan_id`) REFERENCES `sla_plans` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tickets_topic_id_foreign` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`id`);

--
-- Constraints for table `ticket_events`
--
ALTER TABLE `ticket_events`
  ADD CONSTRAINT `ticket_events_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ticket_events_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ticket_values`
--
ALTER TABLE `ticket_values`
  ADD CONSTRAINT `ticket_values_form_field_id_foreign` FOREIGN KEY (`form_field_id`) REFERENCES `form_fields` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ticket_values_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `topics`
--
ALTER TABLE `topics`
  ADD CONSTRAINT `topics_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `topics_sla_plan_id_foreign` FOREIGN KEY (`sla_plan_id`) REFERENCES `sla_plans` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
