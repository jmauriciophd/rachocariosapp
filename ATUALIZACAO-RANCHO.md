-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 15, 2026 at 08:10 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `hotel_manutencao`
--
IF NOT EXISTS CREATE DATABASE `hotel_manutencao` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; 
-- --------------------------------------------------------

--
-- Table structure for table `access_profiles`
--

CREATE TABLE `access_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(40) NOT NULL,
  `name` varchar(100) NOT NULL,
  `base_role` varchar(20) NOT NULL,
  `permissions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`permissions`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `access_profiles`
--

INSERT INTO `access_profiles` (`id`, `code`, `name`, `base_role`, `permissions`, `created_at`, `updated_at`) VALUES
(1, 'gestor', 'Administrador', 'gestor', '[\"tickets.create\",\"tickets.edit\",\"tickets.delete\",\"tickets.close\",\"tickets.reopen\",\"tickets.all\",\"tickets.priority\",\"tickets.assign\",\"tickets.deadline\",\"tickets.status\",\"reports.read\",\"reports.export\",\"reports.dashboard\",\"backup.manage\",\"users.create\",\"users.edit\",\"users.disable\",\"settings.categories\",\"settings.status\",\"settings.sla\",\"settings.notifications\",\"knowledge.manage\",\"users.roles\"]', '2026-12-04 16:14:51', '2026-12-09 18:04:13'),
(2, 'recepcao', 'Recepção', 'recepcao', '[\"tickets.create\",\"tickets.edit\"]', '2026-12-04 16:14:51', '2026-12-04 16:14:51'),
(3, 'tecnico', 'Funcionario Manutencao', 'tecnico', '[\"tickets.create\",\"tickets.edit\"]', '2026-12-04 16:14:51', '2026-12-09 16:05:08'),
(4, 'chefe', 'Chefe de setor', 'chefe', '[\"tickets.create\",\"tickets.edit\",\"tickets.close\",\"tickets.reopen\",\"tickets.priority\",\"tickets.assign\",\"tickets.deadline\",\"tickets.status\",\"reports.read\",\"reports.export\"]', '2026-12-04 16:14:51', '2026-12-04 16:14:51');

-- --------------------------------------------------------

--
-- Table structure for table `assistant_settings`
--

CREATE TABLE `assistant_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider` varchar(24) NOT NULL,
  `model` varchar(100) NOT NULL,
  `secret` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assistant_turns`
--

CREATE TABLE `assistant_turns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` char(36) NOT NULL,
  `question` text NOT NULL,
  `answer` text NOT NULL,
  `tool` varchar(40) DEFAULT NULL,
  `pending_action` text DEFAULT NULL,
  `results` longtext DEFAULT NULL,
  `outcome` varchar(30) DEFAULT NULL,
  `ticket_id` bigint(20) UNSIGNED DEFAULT NULL,
  `rating` tinyint(3) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assistant_turns`
--

INSERT INTO `assistant_turns` (`id`, `user_id`, `conversation_id`, `question`, `answer`, `tool`, `pending_action`, `results`, `outcome`, `ticket_id`, `rating`, `created_at`, `updated_at`) VALUES
(1, 1, 'e3177d21-40b5-48a7-96b9-59dcbd015a0e', 'eyJpdiI6InJ5a1I0VWVWN2FmdVJVYUxvT1RHeHc9PSIsInZhbHVlIjoiNlBKbDY2eTRQNnJ1aDVKVlAwVFpvdz09IiwibWFjIjoiNjlhNTcxOGFmM2MyNWQ3OWUzMTljYzJjZmY5OTIyZGU3ODk4ZTg4YWE4YTQ0MzAyNzk1MGIxNDcwZmFmNDdiMiIsInRhZyI6IiJ9', 'eyJpdiI6IjF0RU1PemFscTNkbzlpeWQwc1lyNlE9PSIsInZhbHVlIjoieisrQjQ3RmNPeG1EbzZVZzlqV1B0QjJoUytZYktVTlQ3QnBYUFlzS0t5cUZubU5jNnd6NkgvT0Q2b3owRnlQWndXV2NxMngrY1g0QmdHblFBVlB1Qnc9PSIsIm1hYyI6IjZjM2I1NjYzMTRjNTAxNDRlZDkxZTk0ZTkxZmM0ZmM0ZTE2YTU5MDgxZmUzZDlhYTk3MzZiOGY3YWM4Y2U3NzMiLCJ0YWciOiIifQ==', 'open_ticket', NULL, 'eyJpdiI6IkFQY3FNQlVIaUFMR203NVI0LzJDN3c9PSIsInZhbHVlIjoiMUpTN1dJajJjODVSZVMxd2dUY1pnZz09IiwibWFjIjoiMzA5OTk0YTUxOTZkYWRjMzVjODJlYWFlNWEyZTI2MTI1NGZjNjRlMjNmYTk0MGE4NWY4MTdkMDJhZjEyNzk3OCIsInRhZyI6IiJ9', 'executed', 6, 5, '2026-12-03 17:53:22', '2026-12-03 17:53:50'),
(2, 1, '1793091f-0567-444c-bfae-28d8646299bc', 'eyJpdiI6Imp2bmQwMEIvWGR0R3JQN1lOQnRFNGc9PSIsInZhbHVlIjoib3BEV3QwbXYyZmQyMEFSRlFlQTFKTTJnTlkxcjVqdHJJT2F6QkhqL01lVT0iLCJtYWMiOiJiZjQ3Mjc4NDFmZGFjNjEyMDIxMWRjZjQxYTIwNTkwYjU3NjFiNzAyNzg4ZjE1NWViMTdkOWJiZTdhNDcyNTcwIiwidGFnIjoiIn0=', 'eyJpdiI6IlBvaFZ4N3BodDV2VzNDZEZxRFJCVEE9PSIsInZhbHVlIjoiMWl5MDU1NDZySWcvK0l6Zy9ycEFPN1E3RDh5T2ZkalB4R2dhWUNRRzFBQ3FuSHR6ZmM2MktmUnJNN3ZYVld6U21zWHBHZUFtNzlDcTBwcXdoL3Fkc3c9PSIsIm1hYyI6IjBmYjE2ZDQyYjFlNmI0NzljNTYwMmM1OTM5ZDgzYzYwN2U1OWZiNjI4ZTg4ZTE4NjZmYzE4YjkyNWY1ZTU3OWUiLCJ0YWciOiIifQ==', 'knowledge_search', NULL, 'eyJpdiI6IkhYeG9ZWHpacWdybnE2RC90Ukx6cWc9PSIsInZhbHVlIjoiR0VKTHVCWWdVVWJITndZVG5CODE2dz09IiwibWFjIjoiNmE2MTY5ZmJmODk3OGUxODE0MmMzOTYwYzE0NDNlODA3Nzk3M2NjZWFjMTk4NzQ0NjkxMjE2MjE2ZDI1ZTBjNiIsInRhZyI6IiJ9', 'read', NULL, NULL, '2026-12-03 17:58:57', '2026-12-03 17:58:57'),
(3, 1, 'cbbd4885-301c-4d74-a26d-d19fc67cd932', 'eyJpdiI6IlQ3TW9UcVNrTVlqV1lBN1JvbU5STlE9PSIsInZhbHVlIjoiU2xIcXF4WWIvclNmcUUxcVR2SmZrdDRPRFBseDlQc1RGYk5LSTFCbTJwRT0iLCJtYWMiOiI4NzQ3ZGUxODkxZGMzMzM2ODE1MjI5Nzc2N2Q3NGFmZTRiMzZlNWZiNjYzZjUyZDBiNzAyNTBiZGMxZDk4MDQ5IiwidGFnIjoiIn0=', 'eyJpdiI6IjFaMWJORk9EOVVHdmowU1pRL3VpRGc9PSIsInZhbHVlIjoicjg5ZTVvRkhPZHRzYldMZVFlZW1nVEpXNGRDUnRVZkF6Y2hmZ3dNbUoyemlBdmdETUNMV0VkeDhBM0l6WlhicyIsIm1hYyI6IjYzYTNhODcyZmYyNDI4NjhjN2I5YTRiY2E5NDQwZGU0NTQ0OWM3ZjhkZDI3ZGFlNDM2YTBjNTFhNGE4Y2FlZDQiLCJ0YWciOiIifQ==', 'get_ticket', NULL, 'eyJpdiI6Imp4KzVvWHJleWFxM1NtaUd3a1lhVnc9PSIsInZhbHVlIjoiUENyTGxFY0tTY1hDR0huL1FMVkZoVHZTaVNEY1JqUVlpYVNCWVlDYXVqQ2NUaHdTa2Z2V2xnWGQxSFJzQ2lzdjN6RWtIWTFDMzhWSksybEM1TWtUSnFBeGdVTGt6LzZwdTRFbHMvbm9ybEdHVHNFN2lPSHRhbmU0cThtbnhaWDlDWndaSVJUVUFpRzRvMXppR1VKdEV2dDZ4Ukt3K1B6UU9XMTJoTndrNnF0RnlqQVBlYzRobk5tWFJacG9yQUpoekUxeW5qV2YrTnBCV2tLcmR4T0gzVkNCdEl1VEk3YTErSU54NE02emFudTM1ZnBUTDZiT0hRYm9Nc0JCRVp5ak52VjkzWUVWVGhJdWw0d3B6RGNxK2hyeWxmRXJjL1RjYW1MckhKSWo0MDQzek1UelhLM21mTnZQQkVCb1M1VWdvckU3ZUdwR2RuRFdTbEdrL3dYR2p1d1NtSm1SWEFTSnA2ZVROMytJVHE4PSIsIm1hYyI6ImRjYWNmNzliYjEyNzdkNjE4NzJmOTQ0MzU5ODhkZjk0Nzg5ZTU3ZjgyODJmN2VhNmVkODlkNTdjMmY2NzcyZjUiLCJ0YWciOiIifQ==', 'read', NULL, NULL, '2026-12-03 18:20:39', '2026-12-03 18:20:39'),
(4, 1, '56bad0b0-f9aa-4b91-961a-1d5d8f1adbd4', 'eyJpdiI6InRsS2pSTWpkV0llKys1djEzOVRRTFE9PSIsInZhbHVlIjoibVZWVCtoaC9LZGtIeWRXSnhuZXBxS0ZQNmE1bktmWXlOWi9YcUtxaGl6Y2U3aDFpRlNmS0hqRmZGalhRTWsveSIsIm1hYyI6IjVkNTIwYzIwMjZlOGY5OTAzYWU5YWYyMDZlODc3NzNmMGJkNTBiYWRjMTI4MWY5NWU2NDE5Y2JiNDA1ZTIzZjUiLCJ0YWciOiIifQ==', 'eyJpdiI6IldwSHdDWlJCRTZyMHRTQU4yajdUbXc9PSIsInZhbHVlIjoiK3R4bm9ld05RVGpTcmVTd0VlbXNHVTZuYVFudkQzQm85SDNSUDRLSkhhRzVHbk5tbnRwa2NjcGdydjBNOEtUYiIsIm1hYyI6IjdlMjE0ODk3NDI4YTM1NjhjN2JjYTA1NTlhNWI3OWRmOTMxMDM2Mzg0MjFlYTNjMjAxNjdiZDEzMmFiNWFkYTkiLCJ0YWciOiIifQ==', 'get_ticket', NULL, 'eyJpdiI6InNSTEEwQytmRTNLUFRPa0UxcXdMN2c9PSIsInZhbHVlIjoiOTI3azJzTjc0OWRwbVNVYzR2Y00xVnR3NERTOFpTc1ZFSnNGdDVUbnVidzVUcTB4S0V2ajdnWDBDb2l4UGVrUjlLdlg0QVRXVjI2T1dMUjFPclZRc0l6ckJ4SnRHbEhLT09sSVl0dklMOHZ2Zmh5S2RXa0t3RkJtcU9Fc09NVEZQZkpzOC8wMnBBSFg3WTJ6RklvUWt0ZU10dk5IOStvbHE1SW1KTzRSMDF4TnhCOWVCTGRtZU1RcllIbVRoS3B2VDFXTjE1L2lkMm5ZZjhjZ3E0dXJNZkJMNk5maTQ4MnZGYWNOZUJXMDZHajhNekJFRkNrdTVSRjEyajVHWEZXZ0VYSFRKU0lCS1NVNTlFZnZoUk53dGdPSHk5c0liUzRzd25SVStDaUZzZzk3RWRKRUpBMHB4dUlmMHhHSjJNYTQ5aXlXMTh3UUFyRXdTd3BlSGQvQVo5QkQ3Wm8zWkhWT1pnZ2MyN284Sk5rPSIsIm1hYyI6ImEyMTdhMzIzMTUyOTQ4NDgyN2NmNmIzNGNjNDAwNWM0ZmYwMzY5ZmJmOWFlMzRhMTY2ODZmMDc1YmRmM2I2YTkiLCJ0YWciOiIifQ==', 'read', NULL, NULL, '2026-12-03 18:27:34', '2026-12-03 18:27:34'),
(5, 1, '56bad0b0-f9aa-4b91-961a-1d5d8f1adbd4', 'eyJpdiI6ImtQYVZmYmxqMUozSnlwQnJiZFpiZkE9PSIsInZhbHVlIjoieGRyRXNacC9RZnhsV0FFVU5ETHNIbjh0cU9NdlQ0M0NvSmk5WHJ0ZkM2UT0iLCJtYWMiOiJiZmM4ZDJlMjgyNzJmNjcyNjRhMDgyZjZlNDQ4OTZiYjNlYzY1MGQzNGZlNjhlNDllNjU2OTk2NDE5YWUyNGUxIiwidGFnIjoiIn0=', 'eyJpdiI6IkJNMlJ1SzNla3FCRGkzSUJkQlk5R3c9PSIsInZhbHVlIjoieGE3Vmdxb3IxWkkrUkdmcXdJOXp6S1doY05DdTRSN2FTQXdkOFVrcUx0Sk5uVHlKOWEzOThjb1M3Q3NKWmtTMFdldy9pNFdQNEtmeW5DTnBxbjZNVXc9PSIsIm1hYyI6ImVjNjcyOGU5Y2VmZDg2N2JlOGJmZjcyZGU2ZmJlZmQ2ZGNmYWM1YTNmOGFjMzY0N2ExYTlmNzM5OWJiNjQwODkiLCJ0YWciOiIifQ==', 'open_ticket', 'eyJpdiI6IkFwTXZwTVIrSDJNMGpHWTJ4RVVkQ3c9PSIsInZhbHVlIjoiRGp5YmJHZG9tMHVDckxnVzhLWExCcmlkNnFMRXRXejBJbU04WTNqWVVKNURvL0NzZENTMGhrejUzN2hzV1pKVXR6UzVkNmNsYXMvajBPdUNiTTNyR0dMRmhtcGVOYXBwbFg0eXJsRXVVYk09IiwibWFjIjoiOGYzNmE4YzRiODZkYTk3MzQ2MjE3NDAzMzViNWRjNDZhZmU0MTMzMzQ4OTA4YTRjNGY4OTVkYmU1NGFhMjM2MiIsInRhZyI6IiJ9', 'eyJpdiI6IjhJTzdYbER2TzZ3UmtVRXZyK1NNMWc9PSIsInZhbHVlIjoiNkhNSGMrc1BnTW9xQkJUYzFITUlsZz09IiwibWFjIjoiZTkwYjAzM2E4MGEzYjNkOGQxMGE0MDVjNzk2NjE1ZjU5NjkwNGI3YWE0NTgzZWQ4YTIyZDYwMTU3ODAyMzA5OCIsInRhZyI6IiJ9', 'pending', NULL, NULL, '2026-12-03 18:27:44', '2026-12-03 18:27:44'),
(6, 1, '56bad0b0-f9aa-4b91-961a-1d5d8f1adbd4', 'eyJpdiI6IlBkY1psempDY3VpVTZoR1lSWjdHV1E9PSIsInZhbHVlIjoibEdKNFdPMEczRTMvZkxYNE9DcSt5cjBjUndwYVcrNnR3OVFJK2dvSFBGVT0iLCJtYWMiOiI4ZTU2NmU3ZTQ0YWQ0OWI3MzdkMTgyNjllNjczNzM3OTYxZjc0YzA3N2Y3Y2Q4Y2JlNmRlODY4YmE3NjU0NzAzIiwidGFnIjoiIn0=', 'eyJpdiI6Ill0WmxNL01Gdzc1enREYWFBWnFFYUE9PSIsInZhbHVlIjoiY3BIRVhnbElic2VYTC9GMmJuWXRwVkxtNkdmeW5DMTZ2NkJtY1M1Q3FHaXlLYWE2R1ZkWkx2MGxtaHZhdW43OHlXWnhkWGp4Z3haL2MwUXROeTJSeXc9PSIsIm1hYyI6IjNlNzNlNGU4NjQ0OTBlMGJmOGRjNWYwNjVlMDUwZWZlZWU2M2UzMTQ0MzY3YjBmNjM4NTYzOWU1YWM4NDhhOWYiLCJ0YWciOiIifQ==', 'knowledge_search', NULL, 'eyJpdiI6ImpIVWdQVVhrYS96d05BTi9CV1FBYWc9PSIsInZhbHVlIjoiUmFkeWZweExCbGJ4YVQ4TzdJdGM5dz09IiwibWFjIjoiZTJkZjI3OTFjYzVlNzY4MjY1OGNkZDQ5Yzk0Zjg5ZTA4Y2ZiNjljMzA0NjQxY2IzZTI3MjY5ZjZhZDVhYjg3NSIsInRhZyI6IiJ9', 'read', NULL, NULL, '2026-12-03 18:27:53', '2026-12-03 18:27:53'),
(7, 1, '8f7589ff-9aa4-42de-841f-29a4f0e41434', 'eyJpdiI6IlpHSExzbjh0aVg5K2dyODAvRmpXSkE9PSIsInZhbHVlIjoiaWJzaXR5ZlU5c1FzdENNVHVnZjI3Tkttbjk4bUFRVUhsL2V5MTRYUHlQdz0iLCJtYWMiOiJjMWFkOTA4MmE3M2Y5OGE2OTJhZWU3YmE0NDJmNjhkYjA5ZmU0ZGM0ZjU2OTllZWRmOTczNzg5MmJkNGFlMDA3IiwidGFnIjoiIn0=', 'eyJpdiI6ImZIQWNUYUpXalJSYThDZnJmQkhtR0E9PSIsInZhbHVlIjoiNTZEdUVvVnp1bGZ6QSt5K0w3eVNmd3h4U1p3MW9EV3dOZXFPaSthNk1hK2djTHZkc2F0RVhZSHYwdU5KS2syUTNxSWtpWlBsaUc1Z0hRLy9OR3VvRlE9PSIsIm1hYyI6IjEyNzc1OWI0NGU2NzRlODQxMGVjMjM2NzdlOGE0MDRkYjc4YmM5M2QwMzcwYmVkNmRmZGVlMzlhYTRhNGJhOGYiLCJ0YWciOiIifQ==', 'knowledge_search', NULL, 'eyJpdiI6Im9jWWl1V2Npb3Vqa2JOL0lTSkNEVUE9PSIsInZhbHVlIjoiL2hUNUpzaGphSVpqdFBLVHcvZTYrZz09IiwibWFjIjoiZDllYmQ3MjhmYzNlOTZmODgyOWNmN2ZlMzg5NzRhOWRkZmQ3ZTUxN2FhNjA4ZTY0YzU0NDQxMDYwMjY2MDYxOCIsInRhZyI6IiJ9', 'read', NULL, 5, '2026-12-03 19:02:05', '2026-12-03 19:02:13'),
(8, 1, '8f7589ff-9aa4-42de-841f-29a4f0e41434', 'eyJpdiI6InV5aVBFb1IreXRPZkxkOUd0L0xQbkE9PSIsInZhbHVlIjoidi9PVUt0b09LdG1pMmI0V1hqeElqRG5GZGVSVTZZSEdLK0o5MFJ5RURGUT0iLCJtYWMiOiIwMzcwMzZkMDY0ODY2NmJhZDA5OTE0NTJjZjk3ZjRjYzE1YmZmMmMxNGRiNmI2MzAyZGRmY2YzNDJjNzg1YzMzIiwidGFnIjoiIn0=', 'eyJpdiI6InFvRXhCZS9wWmhoNi9HMlRIN05TSWc9PSIsInZhbHVlIjoia2ZJa0xPNnZsSG8rL21TR0lzU0NVSHJSRFFZUzArTG93ZWZMdTR5blRNQzAxQURWMXhhV1FzK2VTV0Y2MHZ2TkxWRjFENzBkTG43VnpHWEptaHY0NEE9PSIsIm1hYyI6IjMxMzg2NjlkNzkwZjMzYjYyODgzNDFlNzQzY2IzNjg0NTQzNjY4ZDI4NWRhYzFkNmNiMTc3OWEyMTE0OGMxMTUiLCJ0YWciOiIifQ==', 'knowledge_search', NULL, 'eyJpdiI6IlE5ajdWSzN3OFFhb2lIYXdmU1BMTXc9PSIsInZhbHVlIjoiR0dyKzFENjlORHk2TXJmOGN2bmxCUT09IiwibWFjIjoiNTVhNmEzMTg2ZGFjM2ZkMTJlY2VlMzdkYjRiZDc2NjE4MDBhMDIxMmNkOWFmZmZjMDQ1MWU3MDJhOGQyNTQ1ZiIsInRhZyI6IiJ9', 'read', NULL, NULL, '2026-12-03 19:02:20', '2026-12-03 19:02:20'),
(9, 1, '8f7589ff-9aa4-42de-841f-29a4f0e41434', 'eyJpdiI6IlRZQVllTDZLT3Vmd1RZU2dtU0F0R3c9PSIsInZhbHVlIjoiQVJkVVNOOC9yVnU3WWNSd05wVkV1SWUwOUNxT2EvZVhpTzZwT1FFbTZHMD0iLCJtYWMiOiI0ODE0MmY3YjUzM2VkOWE0NTU5NjRkNDQyNThiMWJhMmFhNTU1OWFmYjdjOTY1MjZkMGMwNzI3MzhlYmQwNGE5IiwidGFnIjoiIn0=', 'eyJpdiI6ImptUWs4VjI1V09zSm93ZHVFUkszTEE9PSIsInZhbHVlIjoidHFDT1JmVlFXR1FaMi96bFFnV0RBRFhQanovYXNGb3ZWZ3VZNXlCdmtGSTFFdHYza2VyY2pCL1VjdVpXZ2hCTGFLUFl0cjNtMGtVb3J4VGs0dnlHaUE9PSIsIm1hYyI6IjBjZjZmNGQyN2UyODBiNmYyZGMyMWU0ZTNlMGQzZmM2ZmY0YWI1ZmZmNWE3YWZhNGIwN2MxNTJiMzI0NDIwMDciLCJ0YWciOiIifQ==', 'open_ticket', 'eyJpdiI6ImRLQklSYnYrQU1odmRjVURFUlYwSVE9PSIsInZhbHVlIjoiYUtaVTUvUXJ6RFRnU2kyMERkRU9zM1lGN2RMVW0vTWdnTWJNVUZ4UGlIN01wWXB4eWYxTXlySTcxSmNmU3BHWGl6S3k2SWRmWUFCejJmMDRZclNsVWVsWXdERU1tTW00cVNQRk5aR05CNlE9IiwibWFjIjoiMWE5ZWY2ZTRkM2RmNTI3NDMxN2FkN2E4OGFkOTEwNWY5ZWVlYzVjNjIzZmZhZGZmZjM5YTcyN2JiNWNiMTdiNCIsInRhZyI6IiJ9', 'eyJpdiI6IlNGQnNHWXNvY0FxbWJGYUdGc0dHQ3c9PSIsInZhbHVlIjoid0RuaE42RE1GSlA5Z2hkWUFkbUdrZz09IiwibWFjIjoiZDk0NDhjNjYxYzRmMzk5YWU0ODBlZDYzN2FiNjE0ODVmN2JiMThhOWNmMzExMmY0MjdmYmU1NDFmZDAxNjYzNyIsInRhZyI6IiJ9', 'pending', NULL, NULL, '2026-12-03 19:02:29', '2026-12-03 19:02:29'),
(10, 2, '4693a0dc-e2d0-47d1-8718-45a3ad9e4485', 'eyJpdiI6IkZzYjY0OFRsR2ZSSExXVHhLRnk2Z3c9PSIsInZhbHVlIjoib3B6dllMcFNMQy9DWHo2Tk53cDlYZmZXdHBaSmJaemx6MWtaYitqekd6UT0iLCJtYWMiOiI1N2U3ZWFiNzA3MmVlMThiNTU0Nzk0NDgxNzdjNjg2NGI4NTQzM2ViN2NjY2JjNjgyOGQ4ZDA5Mzk2YjE2NmExIiwidGFnIjoiIn0=', 'eyJpdiI6ImpZWkQ2YVk5V3pRUW9zK3RsMkdNYlE9PSIsInZhbHVlIjoiZXFFalYyYlVvS0RrRlNXWXRMNlRSQUVoZmJPWXhvOE9zMmNXelJ3ZzNWVG5MdUNVWkwzYm5mV2VSblVYaGNmWjFnQmxEbmJaT084eVhTL0JEeG4vanc9PSIsIm1hYyI6ImMwNDVhMTExNjY2OTE5NzhiNmVlODIwZTA1ODhmOWQ1ZWFkNWMwOTcwYmJkYTkwN2NjZWZjZDkzYWUwZThkYWUiLCJ0YWciOiIifQ==', 'open_ticket', 'eyJpdiI6Imtaek94cFJ0eGh2L3liKzNqUUF6ZXc9PSIsInZhbHVlIjoiUzdEU25OSENlYk5aSjM2WkZuM0NSQnVIR242K2Z2ck1zLzYxVmtJZ2JjU3NJbmFKTFQwRjRjZlpTbFh2QnN1VVRIVGYrdHc3eFNmNk5yM0NjTmlkWjAvcmVsRWxZUTFpeFJxWHVhbVNyb1k9IiwibWFjIjoiMTAzMzdlZjNkZDg5NzdiZTQ1NWZjMDM5NWE2ZjdhYzY1NmU2ZTExMDJhNzY0NmM3MDk0YWMyNmExNThhOWQ5YyIsInRhZyI6IiJ9', 'eyJpdiI6InUwY09jNmVqTlZ3a28zTE12cC9wdGc9PSIsInZhbHVlIjoiRVVEb1BzUmF4eVJmQ3RvZHo5aldBdz09IiwibWFjIjoiMmZmYmE5ZDEzMmM4YTc5YzA4ZDA0Y2VhMGZkNjU0MjZkYjgxMjY4NjFiOTU3NTdiMzY3Y2Y1MGMwZDQ1ZmZkMiIsInRhZyI6IiJ9', 'pending', NULL, NULL, '2026-12-03 19:09:39', '2026-12-03 19:09:39'),
(11, 1, '158cf91c-7b61-4ce4-b89b-13d27853c253', 'eyJpdiI6IkxkVnhocmVMOWRwcEFEa2pWd2EvQmc9PSIsInZhbHVlIjoib1krcVFSRFFuTjVoUEN3eHpMa01HRlBkZHV3aVNGbjVIdWx0RDZwN0Qyaz0iLCJtYWMiOiJiYTliOGJiNjFmYmQ2MGEyYThmMTY5NTFmMDdiNWM3OWRmY2JlNmQzNDJhMWYzOWQ1MTM1MjBkYTgzYjUwNGZkIiwidGFnIjoiIn0=', 'eyJpdiI6ImJ1bFZyRG5YdTMrVkVyMEV6aXdJNXc9PSIsInZhbHVlIjoiUERrNVJHQ3BQNTRTc2ZRd3l5b1RWNkZBRWdqelZNN21zSDBBUFhVY1RqbnJTK2szLzBxM0xJUDVJbzVnUUNIQiIsIm1hYyI6ImIzNjI0Yjk3MDdmYTM3YzA5NDIzMDkxMTU4NGI2MmUwODk1MjUwZGZlNjAzOWZiNWFhOTE4NWZmYWI1Y2U0YWMiLCJ0YWciOiIifQ==', 'get_ticket', NULL, 'eyJpdiI6InRGanQ1WGJ0Z3ZpbndsZElocFVyWXc9PSIsInZhbHVlIjoidmtlMnUvNHBnOWEzNjJRelZra0s3RDBJOWJpdUNsbnNjWUMvdmV6M2ZqdUxJb21nRWJuZG8zMitqU2V2RllTWWRlVU1XV3R6dkNQRGVHaVBRU3hHVE9JbEJCZGx6aEpvK1hJaDVTOEpFcG5iMkFuSmdWdFZDNWJIdXlwSFhVQld3VVhDU1U5eFB4SU5YeGdUWGNKYld4ZlV3WW92N3I0Um5mTkhjL01EQjYvSkdFTTVPZVRSUHNJVnMyeXhpQUxnN3FCUjFWcm1LRmJQczdtc2VRRUREOVJEOE1ob3NKMEhXblpOZkVBYkgvenRwcGN4SldjYzlsQXg3d0c2OHIzQXAyRzJPNXlldlNPekVoZmp3SitQNmYxTGU0Q09USnBKTlR3MjNZSlBKRi9UcXF3UzJIR2JPelJ5akNnbWZUQVNVWGFXeHE5ZWZnZzcvSytWVi9LMmVwZ1lwNmxmV0NqZktpaitPclFsQ2hVPSIsIm1hYyI6IjI4YThkNjQ0NzA5ZDJmNGE3M2ZkNmYwNTgyZDNjNmM4NDI4MWVmOGZiOGY2MWFkMmY2OGZjYzMwOWRkMTIyODMiLCJ0YWciOiIifQ==', 'read', NULL, NULL, '2026-12-03 19:47:41', '2026-12-03 19:47:41'),
(12, 1, '158cf91c-7b61-4ce4-b89b-13d27853c253', 'eyJpdiI6ImZkZHpuancvWU1iYlBURFN0dVZrVWc9PSIsInZhbHVlIjoibVdXVlVFVndvZEpRdUUzR1l2VU9nQXU2cGxrSjc5azlXMWFCZnovVllDcz0iLCJtYWMiOiIzMDU0M2U3YzUxOTMyMzExZmE4YTI3Njc4ZDU5Mzc5NWI3YzY2ZDE3NmMwZDY4MzM4NTU1MmU2NTY5NjMyNmZiIiwidGFnIjoiIn0=', 'eyJpdiI6Ikh2UWNzeWtaZzFTZHNPNDh6YURxUmc9PSIsInZhbHVlIjoiWXpRT1JFY29MZGZYdkRFa3M5MXg2L254WUN1aktrclNEdnZGTHdkTEcyZ2J1MmJBL2lWZkFDT3VhandFZllOZFIyRTZ0TnkxZno5L0VlM2YydERhcXc9PSIsIm1hYyI6IjkyNzk4YTVkM2Y2MGVhN2I2Y2E1OTBkNzkwMDRjYjFkZjBmMWNkZGY0ODg5NTNjMmIyYWZkYWVkN2IxOTBkNWQiLCJ0YWciOiIifQ==', 'knowledge_search', NULL, 'eyJpdiI6ImxIR0kvZGk4RGhqckNzSGNvaFMrQXc9PSIsInZhbHVlIjoiRjdVVWV5ZXRZNVo4eFNqcEMvSFVCdz09IiwibWFjIjoiY2RmY2UzMjUwMDVlMTNlZTIzYWE3YTRkZDYyMTgzYmJjMjYyYWFlYzJhZTY0Y2E5ODU3OTEwZjhlNzk3NWI1NiIsInRhZyI6IiJ9', 'read', NULL, NULL, '2026-12-03 19:47:49', '2026-12-03 19:47:49');

-- --------------------------------------------------------

--
-- Table structure for table `hotel_locations`
--

CREATE TABLE `hotel_locations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `area` varchar(20) NOT NULL,
  `type` varchar(20) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hotel_locations`
--

INSERT INTO `hotel_locations` (`id`, `name`, `area`, `type`, `created_at`, `updated_at`) VALUES
(1, 'Suite 25', 'suites', 'quarto', '2026-11-23 15:02:16', '2026-11-23 15:02:16');

-- --------------------------------------------------------

--
-- Table structure for table `knowledge_articles`
--

CREATE TABLE `knowledge_articles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `kind` varchar(20) NOT NULL,
  `body` longtext NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `licencas`
--

CREATE TABLE `licencas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `codigo` text DEFAULT NULL,
  `data_ativacao` date DEFAULT NULL,
  `data_expiracao` date DEFAULT NULL,
  `ativa` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `licencas`
--

INSERT INTO `licencas` (`id`, `codigo`, `data_ativacao`, `data_expiracao`, `ativa`, `created_at`, `updated_at`) VALUES
(1, '7b2276657273696f6e223a312c22696e7374616c6c6174696f6e223a2272616e63686f2d646576222c22657870697265735f6174223a313833303330383430302c2273657269616c223a223461643534653235623538343333646133646438303137386533386138633866227d.3acb24a6cee905b8319f0b1765152cb65127560c084926444db152dfb9622f5e542614e94b6c5b755e47aab22e92ce9b4f43f787ba0a4752c05d019523e3490c28d772a53f22f176d262a905f19cf17e52614a26adba09d29b9aae55e888e47912d4d0aeb15901d2d9382806464c771598fba9ddf4059d0d9cce28cfdbee20f024c07d485e2b6045c5e7744990b0dceadcfa62f026a92f2253a2332f7050c626d18ae1daafee30039c755af71cea32daea16b64fcff9cce91cb57b284acd1cc91d38ef7095a22fd678c87a944d96968df49bf5fdb510f2125d21ccc99ac310fe038b42dc2ad7a662d4ad3a8dd41d865649f7dba836e846d8ff3c8c4a5a881e768a10146a72a631a016e9153d12f447e0c41231fecc66b742b566e22213cde4a225190b06cf964b8d30936343501d57efc575a4cc3a47c337021b8626de914deed7596c1da999c5fdff71f9641720fa3163bb57ed1a6e85e9644ae5a58bf2e09ff4079eeda75aa84cdb0bda454b8b849faf1fee199dba4dd2862c0c0406f5df56', '2026-12-02', '2027-12-31', 1, '2026-12-02 13:41:25', '2026-12-02 16:16:20');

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
(1, '2026_01_01_000000_create_hotel_tables', 1),
(2, '2026_01_02_000000_add_hotel_registries', 2),
(3, '2026_01_03_000000_extend_hotel_workflow', 3),
(4, '2026_01_04_000000_priorizar_pedidos_de_hospedes', 4),
(5, '2026_01_05_000000_proteger_dados_rancho', 5),
(6, '2026_01_06_000000_create_licencas_table', 6),
(7, '2026_01_06_000001_create_personal_access_tokens_table', 6),
(8, '2026_01_07_000000_expand_operations', 7),
(9, '2026_01_08_000000_create_access_profiles', 8),
(10, '2026_01_09_000000_add_offline_device_to_ticket_events', 9),
(11, '2026_01_10_000000_add_additional_photos_to_tickets', 10),
(12, '2026_01_11_000000_add_login_identity_to_users', 10),
(13, '2026_01_12_000000_index_ticket_opening_indicators', 11);

-- --------------------------------------------------------

--
-- Table structure for table `operational_notifications`
--

CREATE TABLE `operational_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `message` varchar(120) NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `operational_notifications`
--

INSERT INTO `operational_notifications` (`id`, `user_id`, `ticket_id`, `message`, `read_at`, `created_at`, `updated_at`) VALUES
(1, 1, 6, 'Novo chamado para triagem', '2026-12-03 18:28:06', '2026-12-03 17:53:50', '2026-12-03 17:53:50'),
(2, 1, 6, 'Chamado atribuído a você', '2026-12-03 18:28:06', '2026-12-03 17:54:26', '2026-12-03 17:54:26'),
(3, 1, 7, 'Novo chamado para triagem', '2026-12-03 18:28:06', '2026-12-03 18:12:59', '2026-12-03 18:12:59'),
(4, 1, 8, 'Novo chamado para triagem', '2026-12-03 18:28:06', '2026-12-03 18:19:01', '2026-12-03 18:19:01'),
(5, 3, 9, 'Novo chamado para triagem', NULL, '2026-12-09 13:30:02', '2026-12-09 13:30:02'),
(6, 3, 10, 'Novo chamado para triagem', NULL, '2026-12-09 15:00:10', '2026-12-09 15:00:10'),
(7, 3, 11, 'Novo chamado para triagem', NULL, '2026-12-09 15:24:59', '2026-12-09 15:24:59'),
(8, 2, 11, 'Chamado atribuído a você', NULL, '2026-12-09 15:30:53', '2026-12-09 15:30:53'),
(9, 2, 11, 'Chamado atribuído a você', NULL, '2026-12-09 15:34:15', '2026-12-09 15:34:15'),
(10, 3, 12, 'Novo chamado para triagem', NULL, '2026-12-09 15:49:57', '2026-12-09 15:49:57'),
(11, 3, 12, 'Chamado atribuído a você', NULL, '2026-12-09 15:50:51', '2026-12-09 15:50:51'),
(12, 3, 4, 'Chamado atribuído a você', NULL, '2026-12-09 18:12:51', '2026-12-09 18:12:51'),
(13, 3, 13, 'Novo chamado para triagem', NULL, '2026-12-09 19:09:26', '2026-12-09 19:09:26');

-- --------------------------------------------------------

--
-- Table structure for table `operations_audit`
--

CREATE TABLE `operations_audit` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(80) NOT NULL,
  `subject_id` bigint(20) UNSIGNED DEFAULT NULL,
  `changes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`changes`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `operations_audit`
--

INSERT INTO `operations_audit` (`id`, `user_id`, `action`, `subject_id`, `changes`, `created_at`) VALUES
(1, 1, 'assistant.open_ticket', NULL, '{\"turn\":1,\"outcome\":\"pending\",\"results\":0,\"article_ids\":[]}', '2026-12-03 17:53:22'),
(2, 1, 'assistant.executed', 6, '{\"tool\":\"open_ticket\",\"turn\":1}', '2026-12-03 17:53:50'),
(3, 1, 'ticket.triagem', 6, '{\"before\":{\"due_at\":null,\"assignee_id\":null,\"category\":\"outros\",\"complexity\":null,\"triage_required\":true},\"after\":{\"due_at\":\"2026-12-07T17:54:00.000000Z\",\"assignee_id\":1,\"category\":\"climatizacao\",\"complexity\":\"baixa\",\"triage_required\":false},\"event\":18}', '2026-12-03 17:54:27'),
(4, 1, 'ticket.iniciar', 6, '{\"before\":{\"status\":\"aguardando\"},\"after\":{\"status\":\"andamento\"},\"event\":19}', '2026-12-03 17:54:40'),
(5, 1, 'assistant.knowledge_search', NULL, '{\"turn\":2,\"outcome\":\"read\",\"results\":0,\"article_ids\":[]}', '2026-12-03 17:58:57'),
(6, 1, 'ticket.anotar', 6, '{\"before\":[],\"after\":[],\"event\":20}', '2026-12-03 18:02:47'),
(7, 1, 'assistant.get_ticket', NULL, '{\"turn\":3,\"outcome\":\"read\",\"results\":1,\"article_ids\":[]}', '2026-12-03 18:20:39'),
(8, 1, 'assistant.get_ticket', NULL, '{\"turn\":4,\"outcome\":\"read\",\"results\":1,\"article_ids\":[]}', '2026-12-03 18:27:34'),
(9, 1, 'assistant.open_ticket', NULL, '{\"turn\":5,\"outcome\":\"pending\",\"results\":0,\"article_ids\":[]}', '2026-12-03 18:27:44'),
(10, 1, 'assistant.knowledge_search', NULL, '{\"turn\":6,\"outcome\":\"read\",\"results\":0,\"article_ids\":[]}', '2026-12-03 18:27:53'),
(11, 1, 'ticket.anotar', 6, '{\"before\":[],\"after\":[],\"event\":23}', '2026-12-03 18:29:21'),
(12, 1, 'ticket.prioridade', 5, '{\"before\":{\"priority\":\"alta\"},\"after\":{\"priority\":\"baixa\"},\"event\":24}', '2026-12-03 18:30:40'),
(13, 1, 'assistant.knowledge_search', NULL, '{\"turn\":7,\"outcome\":\"read\",\"results\":0,\"article_ids\":[]}', '2026-12-03 19:02:05'),
(14, 1, 'assistant.knowledge_search', NULL, '{\"turn\":8,\"outcome\":\"read\",\"results\":0,\"article_ids\":[]}', '2026-12-03 19:02:20'),
(15, 1, 'assistant.open_ticket', NULL, '{\"turn\":9,\"outcome\":\"pending\",\"results\":0,\"article_ids\":[]}', '2026-12-03 19:02:29'),
(16, 2, 'assistant.open_ticket', NULL, '{\"turn\":10,\"outcome\":\"pending\",\"results\":0,\"article_ids\":[]}', '2026-12-03 19:09:39'),
(17, 1, 'assistant.get_ticket', NULL, '{\"turn\":11,\"outcome\":\"read\",\"results\":1,\"article_ids\":[]}', '2026-12-03 19:47:41'),
(18, 1, 'assistant.knowledge_search', NULL, '{\"turn\":12,\"outcome\":\"read\",\"results\":0,\"article_ids\":[]}', '2026-12-03 19:47:49'),
(19, 1, 'user.sector', 1, '{\"before\":2,\"after\":\"1\"}', '2026-12-04 15:40:01'),
(20, 1, 'user.created', 3, '{\"role\":\"gestor\",\"profile\":\"gestor\",\"sector_id\":\"2\"}', '2026-12-04 16:27:13'),
(21, 3, 'ticket.triagem', 11, '{\"before\":{\"due_at\":null,\"assignee_id\":null,\"sector_id\":2,\"complexity\":null,\"triage_required\":true},\"after\":{\"due_at\":\"2026-12-09T15:29:00.000000Z\",\"assignee_id\":2,\"sector_id\":\"1\",\"complexity\":\"baixa\",\"triage_required\":false},\"event\":28}', '2026-12-09 15:30:53'),
(22, 3, 'ticket.atribuir', 11, '{\"before\":[],\"after\":[],\"event\":29}', '2026-12-09 15:34:15'),
(23, 3, 'user.permissions', 2, '{\"before\":{\"role\":\"tecnico\",\"access_profile_key\":null,\"active\":true,\"permission_overrides\":null},\"after\":{\"role\":\"tecnico\",\"access_profile_key\":null,\"active\":true,\"permission_overrides\":{\"tickets.delete\":true}}}', '2026-12-09 15:37:32'),
(24, 3, 'ticket.assumir', 4, '{\"before\":{\"assignee_id\":null},\"after\":{\"assignee_id\":3},\"event\":30}', '2026-12-09 15:48:05'),
(25, 3, 'ticket.triagem', 12, '{\"before\":{\"due_at\":null,\"assignee_id\":null,\"complexity\":null,\"triage_required\":true},\"after\":{\"due_at\":\"2026-12-09T15:50:00.000000Z\",\"assignee_id\":3,\"complexity\":\"baixa\",\"triage_required\":false},\"event\":32}', '2026-12-09 15:50:51'),
(26, 3, 'user.edited', 3, '{\"before\":{\"name\":\"Maria de Fatima do Nascimento Silva\"},\"after\":{\"name\":\"Maria de Fatima do Nascimento Silva\"},\"phone_changed\":true}', '2026-12-09 16:03:52'),
(27, 3, 'user.edited', 3, '{\"before\":{\"name\":\"Maria de Fatima do Nascimento Silva\"},\"after\":{\"name\":\"Maria de Fatima do Nascimento Silva\"},\"phone_changed\":false}', '2026-12-09 16:03:55'),
(28, 3, 'user.edited', 3, '{\"before\":{\"name\":\"Maria de Fatima do Nascimento Silva\"},\"after\":{\"name\":\"Maria de Fatima do Nascimento Silva\"},\"phone_changed\":false}', '2026-12-09 16:04:08'),
(29, 3, 'profile.updated', 3, '{\"before\":{\"name\":\"Executor\",\"permissions\":[\"tickets.create\",\"tickets.edit\"]},\"after\":{\"name\":\"Funcionario Manutencao\",\"permissions\":[\"tickets.create\",\"tickets.edit\"]}}', '2026-12-09 16:05:08'),
(30, 3, 'ticket.prioridade', 5, '{\"before\":{\"priority\":\"baixa\"},\"after\":{\"priority\":\"alta\"},\"event\":33}', '2026-12-09 17:47:57'),
(31, 3, 'profile.updated', 1, '{\"before\":{\"name\":\"Administrador\",\"permissions\":[\"tickets.create\",\"tickets.edit\",\"tickets.delete\",\"tickets.close\",\"tickets.reopen\",\"tickets.all\",\"tickets.priority\",\"tickets.assign\",\"tickets.deadline\",\"tickets.status\",\"reports.read\",\"reports.export\",\"reports.dashboard\",\"users.create\",\"users.edit\",\"users.disable\",\"users.roles\",\"settings.categories\",\"settings.status\",\"settings.sla\",\"settings.notifications\",\"knowledge.manage\"]},\"after\":{\"name\":\"Administrador\",\"permissions\":[\"tickets.create\",\"tickets.edit\",\"tickets.delete\",\"tickets.close\",\"tickets.reopen\",\"tickets.all\",\"tickets.priority\",\"tickets.assign\",\"tickets.deadline\",\"tickets.status\",\"reports.read\",\"reports.export\",\"reports.dashboard\",\"backup.manage\",\"users.create\",\"users.edit\",\"users.disable\",\"settings.categories\",\"settings.status\",\"settings.sla\",\"settings.notifications\",\"knowledge.manage\",\"users.roles\"]}}', '2026-12-09 18:04:13'),
(32, 3, 'backup.settings', NULL, '{\"automatic\":false,\"time\":\"02:00\",\"folder\":\"\"}', '2026-12-09 18:04:34'),
(33, 3, 'backup.settings', NULL, '{\"automatic\":true,\"time\":\"02:00\",\"folder\":\"\"}', '2026-12-09 18:04:37'),
(34, 3, 'backup.settings', NULL, '{\"automatic\":true,\"time\":\"02:00\",\"folder\":\"\"}', '2026-12-09 18:04:57'),
(35, 3, 'user.created', 4, '{\"role\":\"gestor\",\"profile\":\"gestor\",\"sector_id\":\"1\"}', '2026-12-09 18:07:10'),
(36, 3, 'user.edited', 2, '{\"before\":{\"name\":\"José Mauricio Gomes da Silva\"},\"after\":{\"name\":\"José Mauricio Gomes da Silva\"},\"phone_changed\":true}', '2026-12-09 18:09:52'),
(37, 3, 'profile.updated', 4, '{\"before\":{\"name\":\"Chefe de setor\",\"permissions\":[\"tickets.create\",\"tickets.edit\",\"tickets.close\",\"tickets.reopen\",\"tickets.priority\",\"tickets.assign\",\"tickets.deadline\",\"tickets.status\",\"reports.read\",\"reports.export\"]},\"after\":{\"name\":\"Chefe de setor\",\"permissions\":[\"tickets.create\",\"tickets.edit\",\"tickets.close\",\"tickets.reopen\",\"tickets.priority\",\"tickets.assign\",\"tickets.deadline\",\"tickets.status\",\"reports.read\",\"reports.export\"]}}', '2026-12-09 18:12:33'),
(38, 3, 'ticket.atribuir', 4, '{\"before\":[],\"after\":[],\"event\":34}', '2026-12-09 18:12:51'),
(39, 3, 'ticket.iniciar', 4, '{\"before\":{\"status\":\"aguardando\"},\"after\":{\"status\":\"andamento\"},\"event\":35}', '2026-12-09 18:13:03'),
(40, 3, 'ticket.anotar', 4, '{\"before\":[],\"after\":[],\"event\":36}', '2026-12-09 18:14:46'),
(41, 3, 'ticket.importance', 12, '{\"before\":{\"important\":false,\"priority\":\"media\"},\"after\":{\"important\":true,\"priority\":\"alta\"},\"event\":37}', '2026-12-09 18:17:35'),
(42, 3, 'ticket.importance', 6, '{\"before\":{\"important\":false,\"priority\":\"media\"},\"after\":{\"important\":true,\"priority\":\"alta\"},\"event\":38}', '2026-12-09 18:19:17'),
(43, 3, 'ticket.editar_detalhes', 13, '{\"before\":{\"location\":\"A definir\"},\"after\":{\"location\":\"Quarto 25\"},\"event\":40}', '2026-12-09 19:09:54'),
(44, 3, 'ticket.prioridade', 13, '{\"before\":{\"priority\":\"media\",\"important\":false},\"after\":{\"priority\":\"alta\",\"important\":true},\"event\":41}', '2026-12-09 19:10:12'),
(45, 3, 'ticket.prioridade', 13, '{\"before\":{\"priority\":\"alta\",\"important\":true},\"after\":{\"priority\":\"media\",\"important\":false},\"event\":42}', '2026-12-09 19:10:22'),
(46, 3, 'ticket.prioridade', 13, '{\"before\":{\"priority\":\"media\",\"important\":false},\"after\":{\"priority\":\"alta\",\"important\":true},\"event\":43}', '2026-12-09 19:10:30'),
(47, 3, 'ticket.fechar', 13, '{\"before\":{\"status\":\"aguardando\",\"completed_at\":null},\"after\":{\"status\":\"concluida\",\"completed_at\":\"2026-12-09T19:10:55.000000Z\"},\"event\":44}', '2026-12-09 19:10:55'),
(48, 3, 'ticket.fechar', 4, '{\"before\":{\"status\":\"andamento\",\"completed_at\":null},\"after\":{\"status\":\"concluida\",\"completed_at\":\"2026-12-14T20:10:38.000000Z\"},\"event\":45}', '2026-12-14 20:10:38');

-- --------------------------------------------------------

--
-- Table structure for table `operations_rules`
--

CREATE TABLE `operations_rules` (
  `name` varchar(30) NOT NULL,
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`settings`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `personal_access_tokens`
--

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 'App\\Models\\User', 1, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '04a49c985df5c17e881822bd40c074aca58f5c4eba7504ec6233015682f63411', '[\"offline:chamados\"]', NULL, '2026-12-10 19:04:41', '2026-12-03 19:04:41', '2026-12-03 19:04:41'),
(2, 'App\\Models\\User', 1, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'cde1c39ba4fd8018e3320988078e2f295c9fd15dc26d882bdc12b407f0dff920', '[\"offline:chamados\"]', NULL, '2026-12-10 19:05:06', '2026-12-03 19:05:06', '2026-12-03 19:05:06'),
(4, 'App\\Models\\User', 3, 'Dispositivo Rancho · 7D718AE3', '65a2ff07e91785b23df83fb89553583f576585781f767d83653cec0607fd9942', '[\"offline:chamados\"]', '2026-12-09 13:33:15', '2026-12-16 13:06:45', '2026-12-09 13:06:45', '2026-12-09 13:33:15'),
(5, 'App\\Models\\User', 3, 'Dispositivo Rancho · 7D718AE3', 'cf26e12bb34b0893bad605de417054d20c4ca288361a64c58a66eabb0d221f6f', '[\"offline:chamados\"]', '2026-12-09 15:08:41', '2026-12-16 14:59:59', '2026-12-09 15:00:00', '2026-12-09 15:08:41'),
(7, 'App\\Models\\User', 3, 'Dispositivo Rancho · 7D718AE3', '6aa6518b6af2646867928658b8d5c8809bddd2eb477bd02738ebccf761c9955b', '[\"offline:chamados\"]', '2026-12-09 15:49:23', '2026-12-16 15:49:21', '2026-12-09 15:49:21', '2026-12-09 15:49:23'),
(10, 'App\\Models\\User', 3, 'Dispositivo Rancho · 7D718AE3', 'fcb5593c123c6476883626d4a8d5593b5609a307cc269545d6876aa632bf6a63', '[\"offline:chamados\"]', '2026-12-09 17:31:27', '2026-12-16 16:08:27', '2026-12-09 16:08:27', '2026-12-09 17:31:27'),
(13, 'App\\Models\\User', 3, 'Dispositivo Rancho · 7D718AE3', '3a05b2f996fcd29c42a49e859109dc119829e260abc178bb8e4cc936b0264890', '[\"offline:chamados\"]', '2026-12-09 18:44:18', '2026-12-16 18:08:27', '2026-12-09 18:08:27', '2026-12-09 18:44:18'),
(19, 'App\\Models\\User', 3, 'Dispositivo Rancho · 7D718AE3', '090a04b77fc2135e20515cebd5bd9201ea876751701b318facb1736d41ee6874', '[\"offline:chamados\"]', '2026-12-09 19:25:27', '2026-12-16 19:08:43', '2026-12-09 19:08:43', '2026-12-09 19:25:27'),
(20, 'App\\Models\\User', 3, 'Dispositivo Rancho · 7D718AE3', '2fe66965b73945d422f32679ac5d6718d052c908d7d2c2d25569a2fdc7a70bd3', '[\"offline:chamados\"]', NULL, '2026-12-16 20:13:44', '2026-12-09 20:13:44', '2026-12-09 20:13:44'),
(21, 'App\\Models\\User', 2, 'Dispositivo Rancho · E9B242FB', '045ea6c4491eb0afbb7b0191ed55f9668952ffee2ddd970f89020a2df1243aa8', '[\"offline:chamados\"]', NULL, '2026-12-21 15:56:31', '2026-12-14 15:56:31', '2026-12-14 15:56:31'),
(22, 'App\\Models\\User', 2, 'Dispositivo Rancho · E9B242FB', 'dc880a143af981eeb605ab96847e51a04a645b11f6cbebb780763644f267e8d4', '[\"offline:chamados\"]', NULL, '2026-12-21 15:56:40', '2026-12-14 15:56:40', '2026-12-14 15:56:40'),
(23, 'App\\Models\\User', 2, 'Dispositivo Rancho · E9B242FB', '03cbb4a3f0cadf5cdec7ccf55caf91d4f246659a7379e031bd2572709e5ddc0a', '[\"offline:chamados\"]', NULL, '2026-12-21 16:03:47', '2026-12-14 16:03:47', '2026-12-14 16:03:47'),
(24, 'App\\Models\\User', 2, 'Dispositivo Rancho · E9B242FB', '8fab8e5f4aa1b98b25612dc6677f7e8bf71f07cfb59fd63179def026ad8e536e', '[\"offline:chamados\"]', NULL, '2026-12-21 16:04:09', '2026-12-14 16:04:09', '2026-12-14 16:04:09'),
(25, 'App\\Models\\User', 2, 'Dispositivo Rancho · E9B242FB', '54f18f2b4aa8b3e17286ace75109b30a73a4dd931f6195946db25ca5cf76ca00', '[\"offline:chamados\"]', NULL, '2026-12-21 16:04:39', '2026-12-14 16:04:39', '2026-12-14 16:04:39'),
(27, 'App\\Models\\User', 3, 'Dispositivo Rancho · E9B242FB', '252fd1cfbb1c123ea63ccb106b029b97b33feb7748b25562ddb511451fd0a9d2', '[\"offline:chamados\"]', NULL, '2026-12-21 20:04:48', '2026-12-14 20:04:48', '2026-12-14 20:04:48'),
(28, 'App\\Models\\User', 3, 'Dispositivo Rancho · E9B242FB', '3792c804d3dc8498cfa6887938af00d9aeab679679bc33c42e451a5fc4d3490d', '[\"offline:chamados\"]', NULL, '2026-12-22 12:47:26', '2026-12-15 12:47:26', '2026-12-15 12:47:26'),
(29, 'App\\Models\\User', 3, 'Dispositivo Rancho · E9B242FB', 'fb7b38c73458f2e29391cf3e53d2114b7d1fc7463ecc4c8ff3a7f25ba8cb9442', '[\"offline:chamados\"]', NULL, '2026-12-22 12:50:35', '2026-12-15 12:50:36', '2026-12-15 12:50:36'),
(30, 'App\\Models\\User', 3, 'Dispositivo Rancho · E9B242FB', 'c0f8f8df3b1135a6aa058f437945d9a45b050f4c96275cc4164430f4b5ed6cd8', '[\"offline:chamados\"]', NULL, '2026-12-22 12:50:43', '2026-12-15 12:50:43', '2026-12-15 12:50:43'),
(31, 'App\\Models\\User', 3, 'Dispositivo Rancho · E9B242FB', '82e7a4cc4033be99a416c0a0ee385096f9bc920b7e60326878c51934b6ce6e11', '[\"offline:chamados\"]', NULL, '2026-12-22 12:50:56', '2026-12-15 12:50:56', '2026-12-15 12:50:56'),
(32, 'App\\Models\\User', 3, 'Dispositivo Rancho · E9B242FB', '64f4cd388f7098b8418fdb698c756667bfb526a3822a3afa5fbd5f7d288b3037', '[\"offline:chamados\"]', NULL, '2026-12-22 14:17:35', '2026-12-15 14:17:35', '2026-12-15 14:17:35');

-- --------------------------------------------------------

--
-- Table structure for table `request_types`
--

CREATE TABLE `request_types` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sector_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `guest_priority` varchar(10) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `request_types`
--

INSERT INTO `request_types` (`id`, `sector_id`, `name`, `guest_priority`, `created_at`, `updated_at`) VALUES
(1, 1, 'Manutenção', 'alta', '2026-11-19 19:26:53', '2026-11-19 19:26:53'),
(2, 2, 'Arrumação', 'alta', '2026-11-19 19:26:53', '2026-11-19 19:26:53'),
(3, 2, 'Toalhas', 'alta', '2026-11-19 19:26:53', '2026-11-19 19:26:53'),
(4, 2, 'Roupa de cama', 'alta', '2026-11-19 19:26:53', '2026-11-19 19:26:53'),
(5, 1, 'Outro serviço', NULL, '2026-11-19 19:26:53', '2026-11-19 19:26:53');

-- --------------------------------------------------------

--
-- Table structure for table `sectors`
--

CREATE TABLE `sectors` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `notification_topic` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sectors`
--

INSERT INTO `sectors` (`id`, `name`, `notification_topic`, `created_at`, `updated_at`) VALUES
(1, 'Manutenção', 'CanalManut', '2026-11-19 19:26:53', '2026-11-23 19:00:18'),
(2, 'Governança', 'canalGover', '2026-11-19 19:26:53', '2026-11-23 19:00:12');

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `assignee_id` bigint(20) UNSIGNED DEFAULT NULL,
  `area` varchar(20) NOT NULL,
  `location` varchar(100) NOT NULL,
  `category` varchar(30) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `priority` varchar(10) NOT NULL,
  `occupancy` varchar(10) NOT NULL,
  `important` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'aguardando',
  `due_at` datetime DEFAULT NULL,
  `claimed_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `hotel_location_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sector_id` bigint(20) UNSIGNED DEFAULT NULL,
  `request_type_id` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `duplicate_of_id` bigint(20) UNSIGNED DEFAULT NULL,
  `origin` varchar(15) NOT NULL DEFAULT 'funcionario',
  `guest_name` text DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `submission_key` char(36) DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `alerted_at` datetime DEFAULT NULL,
  `triage_required` tinyint(1) NOT NULL DEFAULT 0,
  `complexity` varchar(15) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `additional_photo_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`additional_photo_paths`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tickets`
--

INSERT INTO `tickets` (`id`, `user_id`, `assignee_id`, `area`, `location`, `category`, `title`, `description`, `priority`, `occupancy`, `important`, `status`, `due_at`, `claimed_at`, `completed_at`, `created_at`, `updated_at`, `hotel_location_id`, `sector_id`, `request_type_id`, `approved_by`, `duplicate_of_id`, `origin`, `guest_name`, `photo_path`, `submission_key`, `started_at`, `resolved_at`, `approved_at`, `alerted_at`, `triage_required`, `complexity`, `deleted_at`, `additional_photo_paths`) VALUES
(1, 1, 1, 'lazer', 'suites 25', 'eletrica', 'ss', NULL, 'baixa', 'na', 1, 'concluida', '2026-11-19 13:09:00', '2026-11-19 13:11:54', '2026-11-19 13:12:31', '2026-11-19 16:10:00', '2026-11-19 16:12:31', NULL, 1, NULL, NULL, NULL, 'funcionario', NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-19 16:26:53', 0, NULL, NULL, NULL),
(2, 1, NULL, 'lazer', 'suites 25', 'climatizacao', 'trocar roupa de cama', 'teste', 'alta', 'na', 0, 'aguardando', '2026-11-23 11:58:00', NULL, NULL, '2026-11-23 14:59:05', '2026-11-23 14:59:05', NULL, 2, 4, NULL, NULL, 'funcionario', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(3, NULL, 1, 'suites', 'Suite 25', 'outros', 'Arrumação', 'Arurmar o quarto', 'alta', 'ocupado', 0, 'concluida', NULL, '2026-11-23 17:03:45', '2026-11-23 17:04:26', '2026-11-23 15:03:12', '2026-11-23 20:04:26', 1, 2, 2, 1, NULL, 'hospede', 'eyJpdiI6InRCU3hRVjVNenl3UXVxZEtLd1dkNWc9PSIsInZhbHVlIjoiRWt0ckxtTDV6Ulh6WjJUdkpuMy9zUlRmdG0vUzh6NkpLUHNEWFdvUEIydz0iLCJtYWMiOiI0YzYzOTBiY2Q3YjhhYjcwYmFmZDVjN2NlYzcyODBjNGM0ODcwNjE4NDJmMjY5NDdmZDZkOWI5NDcwODc5MTExIiwidGFnIjoiIn0=', NULL, 'f547a2c2-e4a0-4557-b255-df006d207329', '2026-11-23 17:03:49', '2026-11-23 17:04:16', '2026-11-23 17:04:26', NULL, 0, NULL, NULL, NULL),
(4, NULL, 3, 'suites', 'Suite 25', 'outros', 'Roupa de cama', 'teste', 'alta', 'ocupado', 0, 'concluida', NULL, '2026-12-09 15:12:51', '2026-12-14 17:10:38', '2026-11-23 15:39:46', '2026-12-14 20:10:38', 1, 2, 4, NULL, NULL, 'hospede', 'eyJpdiI6IlV4WElGUHJwd0NZbWR2K2RsNGphQnc9PSIsInZhbHVlIjoiM2I4YVQyMWVnK0lDNGE5OGZrUE1aZz09IiwibWFjIjoiZGJlMjUzNGM0ODg2NDNmMTY0OWE1MjFmNDQyMDc5ZDkzOWYzYzAwMWY1ZGZjZmI4ZGEyNDBmZTIzODIxZWI0MSIsInRhZyI6IiJ9', NULL, '89f0e22e-29aa-4148-bf10-e7a14771780e', '2026-12-09 15:13:03', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(5, 1, 2, 'suites', 'Suite 25', 'hidraulica', 'Trocar torneira', 'Trocar torneira', 'alta', 'livre', 1, 'andamento', '2026-11-23 12:50:00', '2026-11-23 17:06:28', NULL, '2026-11-23 15:50:52', '2026-12-09 17:47:57', 1, 1, 1, NULL, NULL, 'funcionario', NULL, NULL, NULL, '2026-11-23 17:06:47', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(6, 1, 1, 'comum', 'A definir', 'climatizacao', 'abrir chamado', 'abrir chamado', 'alta', 'na', 1, 'andamento', '2026-12-07 14:54:00', '2026-12-03 14:54:26', NULL, '2026-12-03 17:53:50', '2026-12-09 18:19:17', NULL, 2, NULL, NULL, NULL, 'funcionario', NULL, NULL, NULL, '2026-12-03 14:54:40', NULL, NULL, NULL, 0, 'baixa', NULL, NULL),
(7, 1, NULL, 'comum', 'A definir', 'outros', 'teste', 'teste', 'media', 'na', 0, 'aguardando', NULL, NULL, NULL, '2026-12-03 18:12:59', '2026-12-03 18:12:59', NULL, 2, NULL, NULL, NULL, 'funcionario', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL),
(8, 1, NULL, 'comum', 'A definir', 'outros', 'Vazamento de água', 'aí aí por aí por favor aqui', 'media', 'na', 0, 'aguardando', NULL, NULL, NULL, '2026-12-03 18:19:01', '2026-12-03 18:19:01', NULL, 2, NULL, NULL, NULL, 'funcionario', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL),
(9, 3, NULL, 'comum', 'A definir', 'outros', 'teste', 'steste', 'media', 'na', 0, 'aguardando', NULL, NULL, NULL, '2026-12-09 13:30:02', '2026-12-09 13:30:02', NULL, 2, NULL, NULL, NULL, 'funcionario', NULL, 'chamados/fUeWrbZDMomlvQ3kNJkFXsnfmDaqAlskq61VIl4g.png', 'defe215d-8897-497a-b952-6352001af636', NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL),
(10, 3, NULL, 'comum', 'A definir', 'outros', 'teste', 'teste', 'media', 'na', 0, 'aguardando', NULL, NULL, NULL, '2026-12-09 15:00:10', '2026-12-09 15:00:10', NULL, 2, NULL, NULL, NULL, 'funcionario', NULL, NULL, '9e5123bd-bc3c-43e6-abe7-43476c5f9dba', NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL),
(11, 3, 2, 'comum', 'A definir', 'outros', 'Porta com dificuldade para fechar', 'Porta nao esta abrindo', 'media', 'na', 0, 'aguardando', '2026-12-09 12:29:00', '2026-12-09 12:34:15', NULL, '2026-12-09 15:24:59', '2026-12-09 15:34:15', NULL, 1, NULL, NULL, NULL, 'funcionario', NULL, 'chamados/rbirl6DucekJ9KbDjGwEqzzletctwrYRvQBVhkJc.png', NULL, NULL, NULL, NULL, NULL, 0, 'baixa', NULL, NULL),
(12, 3, 3, 'comum', 'A definir', 'outros', 'Vazamento de água', 'teste', 'alta', 'na', 1, 'aguardando', '2026-12-09 12:50:00', '2026-12-09 12:50:51', NULL, '2026-12-09 15:49:57', '2026-12-09 18:17:35', NULL, 2, NULL, NULL, NULL, 'funcionario', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 'baixa', NULL, NULL),
(13, 3, NULL, 'comum', 'Quarto 25', 'outros', 'Porta com dificuldade para fechar', 'Não fechou no local 25', 'alta', 'na', 1, 'concluida', NULL, NULL, '2026-12-09 16:10:55', '2026-12-09 19:09:26', '2026-12-09 19:10:55', NULL, 2, NULL, NULL, NULL, 'funcionario', NULL, 'chamados/0tHSvXJvu7Iwbsf8XoaoyJ74NLmAH1spcvKkbWkt.png', NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ticket_events`
--

CREATE TABLE `ticket_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `note` text DEFAULT NULL,
  `minutes` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `submission_key` char(36) DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `offline_device` varchar(80) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ticket_events`
--

INSERT INTO `ticket_events` (`id`, `ticket_id`, `user_id`, `action`, `note`, `minutes`, `created_at`, `updated_at`, `submission_key`, `attachment_path`, `offline_device`) VALUES
(1, 1, 1, 'Chamado aberto', NULL, 0, '2026-11-19 16:10:00', '2026-11-19 16:10:00', NULL, NULL, NULL),
(2, 1, 1, 'Chamado assumido', NULL, 0, '2026-11-19 16:11:54', '2026-11-19 16:11:54', NULL, NULL, NULL),
(3, 1, 1, 'Chamado concluído', 'teste', 0, '2026-11-19 16:12:31', '2026-11-19 16:12:31', NULL, NULL, NULL),
(4, 2, 1, 'Chamado aberto', NULL, 0, '2026-11-23 14:59:05', '2026-11-23 14:59:05', NULL, NULL, NULL),
(5, 3, NULL, 'Chamado aberto', NULL, 0, '2026-11-23 15:03:12', '2026-11-23 15:03:12', NULL, NULL, NULL),
(6, 4, NULL, 'Chamado aberto', NULL, 0, '2026-11-23 15:39:47', '2026-11-23 15:39:47', NULL, NULL, NULL),
(7, 5, 1, 'Chamado aberto', NULL, 0, '2026-11-23 15:50:53', '2026-11-23 15:50:53', NULL, NULL, NULL),
(8, 3, 1, 'Chamado assumido', NULL, 0, '2026-11-23 20:03:45', '2026-11-23 20:03:45', NULL, NULL, NULL),
(9, 3, 1, 'Atendimento iniciado', NULL, 0, '2026-11-23 20:03:49', '2026-11-23 20:03:49', NULL, NULL, NULL),
(10, 3, 1, 'Resolução informada', 'NAO DEU PARA IR CLIENTE PEDIU OUTRO HORARIO', 0, '2026-11-23 20:04:16', '2026-11-23 20:04:16', NULL, NULL, NULL),
(11, 3, 1, 'Conclusão aprovada', NULL, 0, '2026-11-23 20:04:26', '2026-11-23 20:04:26', NULL, NULL, NULL),
(12, 5, 2, 'Chamado assumido', NULL, 0, '2026-11-23 20:06:28', '2026-11-23 20:06:28', NULL, NULL, NULL),
(13, 5, 2, 'Atendimento iniciado', NULL, 0, '2026-11-23 20:06:47', '2026-11-23 20:06:47', NULL, NULL, NULL),
(14, 5, 2, 'Atualização registrada', 'Servicos em andamento', 10, '2026-11-23 20:07:22', '2026-11-23 20:07:22', NULL, NULL, NULL),
(15, 5, 2, 'Resolução informada', 'Serviço realizado', 0, '2026-11-23 20:08:41', '2026-11-23 20:08:41', NULL, NULL, NULL),
(16, 5, 1, 'Devolvido para correção', 'A torneira ainda está vazando', 0, '2026-11-23 20:09:46', '2026-11-23 20:09:46', NULL, NULL, NULL),
(17, 6, 1, 'Chamado aberto', NULL, 0, '2026-12-03 17:53:50', '2026-12-03 17:53:50', NULL, NULL, NULL),
(18, 6, 1, 'Triagem concluída e responsável definido', 'Sem responsável → administrador', 0, '2026-12-03 17:54:27', '2026-12-03 17:54:27', NULL, NULL, NULL),
(19, 6, 1, 'Atendimento iniciado', NULL, 0, '2026-12-03 17:54:40', '2026-12-03 17:54:40', NULL, NULL, NULL),
(20, 6, 1, 'Atualização registrada', 'AL AL alô alô alô', 0, '2026-12-03 18:02:47', '2026-12-03 18:02:47', NULL, NULL, NULL),
(21, 7, 1, 'Chamado aberto', NULL, 0, '2026-12-03 18:12:59', '2026-12-03 18:12:59', NULL, NULL, NULL),
(22, 8, 1, 'Chamado aberto', NULL, 0, '2026-12-03 18:19:01', '2026-12-03 18:19:01', NULL, NULL, NULL),
(23, 6, 1, 'Atualização registrada', 'e e e regist e regist e Jesus e Jesus', 0, '2026-12-03 18:29:21', '2026-12-03 18:29:21', NULL, NULL, NULL),
(24, 5, 1, 'Prioridade alterada', 'Alta → Baixa', 0, '2026-12-03 18:30:40', '2026-12-03 18:30:40', NULL, NULL, NULL),
(25, 9, 3, 'Chamado aberto', NULL, 0, '2026-12-09 13:30:02', '2026-12-09 13:30:02', NULL, NULL, 'Dispositivo Rancho · 7D718AE3'),
(26, 10, 3, 'Chamado aberto', NULL, 0, '2026-12-09 15:00:10', '2026-12-09 15:00:10', NULL, NULL, 'Dispositivo Rancho · 7D718AE3'),
(27, 11, 3, 'Chamado aberto', NULL, 0, '2026-12-09 15:24:59', '2026-12-09 15:24:59', NULL, NULL, NULL),
(28, 11, 3, 'Triagem concluída e responsável definido', 'Sem responsável → José Mauricio Gomes da Silva', 0, '2026-12-09 15:30:53', '2026-12-09 15:30:53', NULL, NULL, NULL),
(29, 11, 3, 'Responsável atualizado', 'José Mauricio Gomes da Silva → José Mauricio Gomes da Silva', 0, '2026-12-09 15:34:15', '2026-12-09 15:34:15', NULL, NULL, NULL),
(30, 4, 3, 'Chamado assumido', NULL, 0, '2026-12-09 15:48:05', '2026-12-09 15:48:05', NULL, NULL, NULL),
(31, 12, 3, 'Chamado aberto', NULL, 0, '2026-12-09 15:49:57', '2026-12-09 15:49:57', NULL, NULL, NULL),
(32, 12, 3, 'Triagem concluída e responsável definido', 'Sem responsável → Maria de Fatima do Nascimento Silva', 0, '2026-12-09 15:50:51', '2026-12-09 15:50:51', NULL, NULL, NULL),
(33, 5, 3, 'Prioridade alterada', 'Baixa → Alta', 0, '2026-12-09 17:47:57', '2026-12-09 17:47:57', NULL, NULL, NULL),
(34, 4, 3, 'Responsável atualizado', 'Maria de Fatima do Nascimento Silva → Maria de Fatima do Nascimento Silva', 0, '2026-12-09 18:12:51', '2026-12-09 18:12:51', NULL, NULL, NULL),
(35, 4, 3, 'Atendimento iniciado', NULL, 0, '2026-12-09 18:13:03', '2026-12-09 18:13:03', NULL, NULL, NULL),
(36, 4, 3, 'Atualização registrada', 'O chamado foi atendido conforme solicitado.', 0, '2026-12-09 18:14:46', '2026-12-09 18:14:46', NULL, NULL, NULL),
(37, 12, 3, 'Marcado como prioridade', 'Nível: Média → Alta. Marcação: não → sim.', 0, '2026-12-09 18:17:35', '2026-12-09 18:17:35', NULL, NULL, NULL),
(38, 6, 3, 'Marcado como prioridade', 'Nível: Média → Alta. Marcação: não → sim.', 0, '2026-12-09 18:19:17', '2026-12-09 18:19:17', NULL, NULL, NULL),
(39, 13, 3, 'Chamado aberto', NULL, 0, '2026-12-09 19:09:26', '2026-12-09 19:09:26', NULL, NULL, NULL),
(40, 13, 3, 'Detalhes do chamado editados', NULL, 0, '2026-12-09 19:09:54', '2026-12-09 19:09:54', NULL, NULL, NULL),
(41, 13, 3, 'Prioridade alterada', 'Média → Alta · Marcado como importante', 0, '2026-12-09 19:10:12', '2026-12-09 19:10:12', NULL, NULL, NULL),
(42, 13, 3, 'Prioridade alterada', 'Alta → Média · Marcação de importante removida', 0, '2026-12-09 19:10:22', '2026-12-09 19:10:22', NULL, NULL, NULL),
(43, 13, 3, 'Prioridade alterada', 'Média → Alta · Marcado como importante', 0, '2026-12-09 19:10:30', '2026-12-09 19:10:30', NULL, NULL, NULL),
(44, 13, 3, 'Chamado encerrado', NULL, 0, '2026-12-09 19:10:55', '2026-12-09 19:10:55', NULL, NULL, NULL),
(45, 4, 3, 'Chamado encerrado', NULL, 0, '2026-12-14 20:10:38', '2026-12-14 20:10:38', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `phone` text DEFAULT NULL,
  `sector_id` bigint(20) UNSIGNED DEFAULT NULL,
  `totp_secret` text DEFAULT NULL,
  `totp_step` bigint(20) UNSIGNED DEFAULT NULL,
  `permission_overrides` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`permission_overrides`)),
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `access_profile_key` varchar(40) DEFAULT NULL,
  `nickname` varchar(96) DEFAULT NULL,
  `phone_login_key` char(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `remember_token`, `created_at`, `updated_at`, `phone`, `sector_id`, `totp_secret`, `totp_step`, `permission_overrides`, `active`, `access_profile_key`, `nickname`, `phone_login_key`) VALUES
(1, 'administrador', 'jmauriciophd@gmail.com', '$2y$12$01xhm4goMZAPtKyMxAf6rOVfWPpalAj7lth1s6JM3jaEMagxUccOW', 'gestor', NULL, '2026-11-19 16:06:59', '2026-12-04 15:40:01', '61991398579', 1, NULL, NULL, NULL, 1, NULL, NULL, NULL),
(2, 'José Mauricio Gomes da Silva', 'webservicesbsb@gmail.com', '$2y$12$birPaZHL7L5xkAx8dD6CxOZ0U9PAuvsWbr27U1yvuzImDCjS/t.8W', 'tecnico', NULL, '2026-11-23 15:46:58', '2026-12-09 18:09:52', 'eyJpdiI6IkFyR3ZqUTZjcXpPclZ2WjU0SVBYNWc9PSIsInZhbHVlIjoibEVmNFAxNGtjd1huS1pReXQ3TzRqZz09IiwibWFjIjoiMzk2NWQ3NzJhNGE0NDBmMzBlYWFjZDVmNWRhN2NkODM2MGVhNTQwNmYyNzBmOGYyZWQ4ODJmNDA0ZGNhY2I2NSIsInRhZyI6IiJ9', 1, NULL, NULL, '{\"tickets.delete\":true}', 1, NULL, 'jose.silva', '9d6cf8a72976b082fa2ecc617234bf7096b947a6f33fd78b8de4c55e419fd581'),
(3, 'Maria de Fatima do Nascimento Silva', 'msfatynha@gmail.com', '$2y$12$WGZztsAtTouDEn6jvkVSLuXLd/wqx9wKvf00NkmvmBDt9qZIvZkQ6', 'gestor', NULL, '2026-12-04 16:27:13', '2026-12-09 16:03:52', 'eyJpdiI6InNJN09qbGFsVjdXSy9xNkVsMzMzUVE9PSIsInZhbHVlIjoiNFpCMXZrMzRoMnIzUUJUQXYzL0E4Zz09IiwibWFjIjoiMjM3Nzc1YTA1NTNlYWM1MjJlZDEzN2UzZDcxZTc5ZjM3NGRmMTEwODExNDkzMDgxOWYzN2MxYTUwOGJhNDNhZiIsInRhZyI6IiJ9', 2, NULL, NULL, NULL, 1, NULL, 'maria.fatima', '388369852c22d157b5aeaf769d5d28262d4d7a447cf9cd1c4477d70b89727dcd'),
(4, 'webservicesbsb', 'c6904a4f-e6bd-4a53-a401-bc6bd6ec8282@conta.rancho.invalid', '$2y$12$l3t5vEY7wCoPoe2Y6N.iYe4M9TKeNN2tmWxCJhMW.QyB2T/IzexRC', 'gestor', NULL, '2026-12-09 18:07:10', '2026-12-09 18:07:10', 'eyJpdiI6IlpoRmczOXBDOE1qOUR4VktsTkpoZXc9PSIsInZhbHVlIjoiU2Jzclhsd1REL2RyUUxiS2JIdkVlUT09IiwibWFjIjoiODI3MzVlYmVlY2MwYzA3OGUyOTg3MDRhNTZhZmJmOWJiMGYzYjhiNTIzNDE0NmY0ZWZjYzYyZGU3Yjg1MjlhMSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'webservicesbsb', 'a46c4a006ac85df0504d129f25812b32554a0b776b2c52b0b99de1f0c750ff2a'),
(5, 'Ana Carolina Souza dos Santos', 'ana.santos@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IkdQaWhGR3F5b2dsUm9MZjJNbWh2clE9PSIsInZhbHVlIjoic1JCYWxlYnVlbGVqVGRDbHNJbWpNQT09IiwibWFjIjoiODE1NDhhYjE0NDIxMWJkN2NkODZiMGM3ZDk2NDJhMTU1MzZlYjcwZDczMDdjYWU1MmU0ZmM1NjhlMzgyZjYwYiIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'ana.santos', 'dcb175ef44a415d11eb932d86ce2ada422ea373c4580234ccd930de68b6e4b4e'),
(6, 'Ana Karine Santos e Silva', 'ana.silva@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IldudnZxdFpnQkhxOTFUS3JEVFdaZmc9PSIsInZhbHVlIjoiaC81enB4QWxGaTFIVDdrU1UyYzArdz09IiwibWFjIjoiYjZjN2I1MGUyNDhmNDliODliZmI3NWYyNTc4MGRmMDRlMzgzNGIwZGEzMDZjY2ZiN2I3YzNhMzFkMWYwNWZlNSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'ana.silva', '5537508529806c8974f2ea92e1fe1820ec3863a2fab8f2ef6412b4a1262a9967'),
(7, 'Ana Paula Miguel dos Santos', 'ana.santos2@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IjJGWERYbnZwc2xNMEpreUh5RWRTQnc9PSIsInZhbHVlIjoiRDZ5eXp3S2VTaHdmTjJUeU1nSnFaUT09IiwibWFjIjoiNDE5NjFkZTY2NmYzNTI0YWE5NzVmOWE5ZjExM2VhYTdkMWRjMTc0MmM4YmY0ODNmOThhYmZlMDAwODQ0YzlmMCIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'ana.santos2', '4611889308332c1a775b1983685a348cdd3f5adeca15e6f85f83147856d3a542'),
(8, 'Bertulino Gomes da Silva', 'bertulino.silva@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6InZRUkxwSHJMUmhVck5oVlVOMlAxRXc9PSIsInZhbHVlIjoiQitJSHFsUmgzQUQ4d0szRUFHcW1WQT09IiwibWFjIjoiNTdiNTcyNjAzODNjYTNhOWE2MmNmOWVhMjI2NDRhY2JjNTU5NGVmZTY4Zjk2ZDcyN2MxZTdlOTM4ZWNiYWJhNyIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'bertulino.silva', 'd3fd32bb38fe48d5eb260a685bffd30409f0985c00a773c4294da8177fc9b1dc'),
(9, 'Bhogles Fialho da Silva', 'bhogles.silva@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IjhaMEhLWHJFbDlmN1VzL2xNUE1lb1E9PSIsInZhbHVlIjoibkRuMEpkMVd5dW5OTjZNLzdNY3hwQT09IiwibWFjIjoiNjBmYWU4MjViMzkwYjJiMzY1OTRjYTNiN2VkNzY0MDY1YzAxZjc0Y2Q4MjFjMjZlZDg4MDRkNmIxNWRlNDk2NCIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'bhogles.silva', 'f76d5801d9ff0e6c6a872e567a428fc488f09321c7d6e1d1414d2e548c68224c'),
(10, 'Brenda Lira de Oliveira', 'brenda.oliveira@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6Inh6dC9ZYmRrVThHZk5sZlNYNmFIVFE9PSIsInZhbHVlIjoiSEFpOHpjVjRiOFN0WUltVG9ZR3d2dz09IiwibWFjIjoiMDJlM2MzYzgwZThhNDhmOWVlMzQ4NTAwNzkxMTk5YzhkM2NiZmI3YzE5MjU5ZjkxZmQ2OGRjNzM4MDZmY2Q5MiIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'brenda.oliveira', 'a2339987e2414ccd3cc1a9c1fe81718478327b81bf38ff830282d2dd8e82bd20'),
(11, 'Bruna Cândida da Silva', 'bruna.silva@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IjJlY3BjRXFvU1p5aldVKzNPTzdMa3c9PSIsInZhbHVlIjoiODFUNkJnSjFYMXVPd3pNcC9TeGJaZz09IiwibWFjIjoiYmIxZWZlNGFkODk1NjdhMDNlMzJmMGFiNTg5YmRjYjdhZDZjMmZhNGM0MGE0YTg4MGY0MjU1YzM2Y2Q4OGNhNSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'bruna.silva', '0614f3817d0aab07c212d2bfafa592b4156d9dc22230d3898821d20f9c660128'),
(12, 'Cristiane Grogorio da Silva', 'cristiane.silva@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6ImdRcGpEUGlRUnA5SDZVMG80eFlkaFE9PSIsInZhbHVlIjoiVFh5UHRHUlcxWTU2MGZWMWNjM3pFZz09IiwibWFjIjoiZjAyYjlmN2E4MGNkN2E0ZTJmMDI5NTFmN2M4NWRkNjkwZDNkNzNmYWVkNWY2NmM5OGFkYjIzYzRlZmU5YTMzOCIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'cristiane.silva', '04a22892d28e74aa3e6c0efa9b1c6b701f8e3c818547b571f7056e5065ad5463'),
(13, 'Devany Gonçalves de Lesboa', 'devany.lesboa@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6Ilg5K25sdU1YaUVma1lhaGs1RWFSREE9PSIsInZhbHVlIjoiZG5wOERMUUZ0UGVVU3Q0TnFnZjVmUT09IiwibWFjIjoiMmQ4NGU5N2JlZmY1NzcyMTVmNjMwZGQ2NjNlMWY5NTJiZDkyMmEyNmFmNDdkMWM0OGY0ZGI0NzYyMjA1OTIyMiIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'devany.lesboa', 'f38421053a4a4eee6cefbe8255e797b86faefc2fbceb6b0b729ec475aefe1283'),
(14, 'Eduardo Pereira Severino', 'eduardo.severino@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6InpCV1NsQ20ySHVLaE9OenRxMjNJaHc9PSIsInZhbHVlIjoiNDl6d3dFRXBGaDYzVHVoTWNEeWRKQT09IiwibWFjIjoiMWI4OTBlMWEwYjM2NjBiY2UwNjg5YzE1OWY3M2UyYzkzZDYyYjJlZDI1ZDkyNzI3NjAzMDkwZDk5N2FhYWU3OCIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'eduardo.severino', '442a13fc6e1908a01351d106a1b4e84eebd2d410ba2994b1e3328fc5f8fb14b3'),
(15, 'Francisca Ieda Xavier Maciel', 'francisca.maciel@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6ImJ0VDJ2ZnZJVllybllrL29tQlM0dUE9PSIsInZhbHVlIjoiSGwwcEJyRHUrT1UvVmR3VmFNVHg4Zz09IiwibWFjIjoiMWJmYWJlM2QyODhiOGNiYzY4OTI1ZTc3YTdmNWJmYTVkY2M3OWI3OGY1MDg4NTY5Yjk2MWEwNzI1N2FkZDE5NSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'francisca.maciel', '464c731df035cf2f3b895ce4b1f1f84e8ed3a3794fc55b07713d1c2420062c99'),
(16, 'Francisca Rodrigues da Cruz', 'francisca.cruz@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IjRNVWJoWXB1Ry9VV0xtQ3ZrUFNlK0E9PSIsInZhbHVlIjoidlk0MG1TRkFCYW13MXdGMzBiODJYUT09IiwibWFjIjoiZDdhYWJjNDVkYjU4MTg0ZDEyZTMzODY4OTJkYmY4ZWEyZDdhNTc4NGIyZGZiYjZmYzE4NzZiMDljYTk2MTQ2YiIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'francisca.cruz', 'e5f53cd12800bedd00ff00fd5a61b2d05468e2388d97a6b12145f51bba5f9ef2'),
(17, 'Gabriel Beltrão de Souza', 'gabriel.souza@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IkxWZ251dHkxUGpTODNHc1BkcnJuS3c9PSIsInZhbHVlIjoiT2c2QUEySEF3Qnc2RDNydnBNalQzUT09IiwibWFjIjoiOWNlMzM2MmZjZjg2MjEyMTM3OWM2NzkxNzMzMzJiYzAzOGZjMTJiNjY2MmViZmRiMzczNTJhOTdjY2MwYzdhMiIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'gabriel.souza', '039a4513e7afef3c3cca93f34fca73335d5a2bb9b13b6d487277cbd79d3e421e'),
(18, 'Geraldo Lopes', 'geraldo.lopes@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IkQzNzlCRXhYMDFpaTlxQmE2MGJHakE9PSIsInZhbHVlIjoibEFyMXc2NFM3SVpiQkFqWllOTXZiUT09IiwibWFjIjoiNGY2ZTZhZjc2MmU4ZDQ0Y2I5YTE0N2Y3OTA3ZDEwNGYwZDIwYzJiYTc2YWNjOGI2Y2M2NWEwYjFkODgzYThlOCIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'geraldo.lopes', '8e7598183b685653729aee641c1ba5e5275597d67eaf6d5d8ad75eb13d510867'),
(19, 'Guilherme Ayres da Fonseca', 'guilherme.fonseca@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6Ik5va0M0dzRTOFY1VFRRRHdaNHlEVFE9PSIsInZhbHVlIjoiT1hvWnFXY3VqZkVEZGVveURGakd0Zz09IiwibWFjIjoiYjIxYTg4OWI0ZWY1YzU1MTk5OTkxOWJlNzAxNzgzYzBhMjI4ZjIzMTc3OTczYzA3YjNhZDE5YWEyYTBiZjBhNCIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'guilherme.fonseca', '0d8187c8693e633473d980c74ad326b6adb7c2a2659440c7b71433f51e7bf53d'),
(20, 'Jessica Barbara Caroline Garcia', 'jessica.garcia@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6Ik1ieFp4WjZGTG9VRml6MHF5UlZ6Z2c9PSIsInZhbHVlIjoidndvRFYycnFXR1hLUjVrSkNMSFhYQT09IiwibWFjIjoiNDg1OWFjNzMwZmNiYjIzOWQyYTE1Y2Q1NjE4OWY0MDU0NTAzYjkxMjExN2VhMzY2YzVjNTI0NGIwNGJmN2EzMCIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'jessica.garcia', 'ea919c7770966a7f3372a665ff4ef9f6a627629269210622e0a9bc29846fbe9f'),
(21, 'João Batista Luz Tomaz', 'joao.tomaz@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IkE4QmFsZmdYNnBodXNYNnNrc1N4SXc9PSIsInZhbHVlIjoiSlBaOVRXOEVTc2RiK1ZrTU1BblExdz09IiwibWFjIjoiOTA0MmYzNjA5MzUzYzM4OTc3YjM5YmY5ZDAwYzE5NWI5YjAyNTc1YTRmOWM1MmU5ZTY2ZDJmMTg3OTdiOTQxNCIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'joao.tomaz', '677d39bb46f3d5e7fadeccfd0b90dfe5d9e7b5db5686aa17001c61439444c569'),
(22, 'João de Sousa Silva', 'joao.silva@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6Iklnd3hKVTFPSk5Zc0gvN0tFTERkRFE9PSIsInZhbHVlIjoicTBRN1JUcUg2SFNSK3c4M2F5RHdFUT09IiwibWFjIjoiZDQ3ZTNjNDlmMThkMmViYmU4OTE0YWYyOWNjYTFiM2Q4ZWU3NmEzOTRiYmEwODc0NWFjZjJlMDliZmQ0NTQ4NyIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'joao.silva', 'b40357e88ae015ea4b846fc75860ea0758f3b4569a212bbdb2cca8f4dcba6d15'),
(23, 'Johnny Barbosa dos Santos', 'johnny.santos@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IkxCS3pOcTRudFVSZ3BvQXZWb0docXc9PSIsInZhbHVlIjoiRXkvUnkrcDZFWkFOYlNXSWlJekU0Zz09IiwibWFjIjoiNDVjZmY1ZGM3YTZmZmZlZTMyZjcxZjQ1ZmRiYmUyOTFiZTQxY2FiZDJmNTIwMTNmNTg4NGUzMzJhYjZmODNhNyIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'johnny.santos', '7c244b689ce81137519498e1125901fa10789dc9864488f841eb1a3b3b926716'),
(24, 'Jose Wagner Gomes Lustosa', 'jose.lustosa@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6InBKUDdyandhcEVOa0dOaWpOaDBDckE9PSIsInZhbHVlIjoiWUowN3RxVnlYUW8yOHU5dHpqbTRqdz09IiwibWFjIjoiNGNlZWIyMTBkYmYzZWQwYjY5ZDA4Njk3ZjBlYWQ1YWEwMzY2NTRlNjVjNzY5OWYxYWEzOTg1ZGIzMDNlMGVhNiIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'jose.lustosa', 'b276ec9dbb5241a21aafaf738cdde3147021761b215e2ac4f8ee0f89cf7d65b8'),
(25, 'Josemar Pereira Ventura', 'josemar.ventura@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6ImNwdU9mTEVOUXdoV05DcndPTjlEd3c9PSIsInZhbHVlIjoiRkIzeEtSU0JZL1BudURoVEFLd1Q3QT09IiwibWFjIjoiOWNhNjc5OTVjNjAyMTA4M2YyYTY3YWYzOTEwNWViNjdmYTQ1NWQxYWIzZGQyZTJjMzQyODQwZjVjNWYwYzc4NiIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'josemar.ventura', '9938b33ca2b7174eb369bbbc0aab19c36e45bc59606705ab0503b22998dc2a65'),
(26, 'Josenilton Amancio Braga', 'josenilton.braga@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IjM4anVZOVI3eFJJb0dLUXltcDVUUVE9PSIsInZhbHVlIjoiU085NmJTT2NmVGJVdTlOUkZ2bnM2QT09IiwibWFjIjoiYzk5MWE1NGU0MDNjYWM0NWNjNWE0YjhhODY1ZGQ3NTE4NTg4MzM3YWM5MmE2YzkyNGJmMmYyYWI5ZTg0MGRhMSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'josenilton.braga', 'd5305dc9dc7f91e6f58af93cd5e6f575ec713c175fabca5ef5aa1831fd00f365'),
(27, 'Josiane Vidal da Silva', 'josiane.silva@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6Ink4eGJpZmg2dXNVYlVjdDFsU2FRUEE9PSIsInZhbHVlIjoiZzNRSm1vbnczSWFMMGwyQ2NPTjEzUT09IiwibWFjIjoiNGQzOWIxZjY0MzcyMzBkMTc4YTI3ZjFjYjM3MDZhNjRiZWMwN2E3YTFmOTE2ODVkYjZhNjcxNmE0Y2M4OTYzNyIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'josiane.silva', 'd6fb9896f85c8bcf6ff26b4e3b67aab91ca43b35b5d5370049bcc1bf41f2ffd3'),
(28, 'Lorran Pereira da Silva', 'lorran.silva@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IisyNTd0S1p4dmNyRG1JbzY3SGFLbHc9PSIsInZhbHVlIjoiOEtxa0cwSFc4akVWT3FRTjA4VTdGUT09IiwibWFjIjoiNTgzNjQwZjM3Y2RkNDYzNDdjN2JmNjExNjVlYTU1MjRiMDZmY2M0NGQ4YzQwNDQzMTdkMTA3MGVkNWEzODk5ZiIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'lorran.silva', '69f20b134a1d024751eb6aa07b17af2edd34709973535ebbd2dea74998f584c7'),
(29, 'Lucinda Beatriz Xavier Ribeiro', 'lucinda.ribeiro@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IjNKV3Y1RmNhMEI5VjIrRHltMjZrSFE9PSIsInZhbHVlIjoiZXAxZ2tQUWFjU1F3UnM2M0dqa3lQUT09IiwibWFjIjoiYjI2MDZjZDlmZTMxZGUyZDdiZDJmNjQxMjA1NGQ4MmU3ODZkZTgwNDAxYjNiZWM1ZDcwZGM5MzViMTQwOTFiZSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'lucinda.ribeiro', '95fa15ac6019c4ad8e476b9a9c486dbe507cd9f42e23c0793f1c99ddcf8ff4aa'),
(30, 'Luenderson Gomes Amado', 'luenderson.amado@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6Impxb1hiM0s4VHE0dUtwaGpqSnYrMUE9PSIsInZhbHVlIjoiY3RtNmlTMmFKU2ozWk9ybHIrb3BNUT09IiwibWFjIjoiMTA4NzZiMjkyMDBmM2QyMGFmNzkzYTlmY2M2NzczZmI0YmEyZWRiN2JjZDExZTk4YmE4YmFiNjRjYTQxNzQ5NSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'luenderson.amado', 'd1095871ad563c8b49480365181154a4827b1c1518c8a8342d42d6f9451a2cc8'),
(31, 'Luiz Carlos Ferreira de Sousa', 'luiz.sousa@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IlBwU0xWZjQyL0hXMTd5a2w0Q00rRnc9PSIsInZhbHVlIjoiQkN6MkpPY0Zsa0pSTmZKbi9EN1A5UT09IiwibWFjIjoiODY2ZTZlMmIxZTRiNWQ4ZjE1YTkwYzgzMjgzZTIzMzg0MjhjZTEwZTk4NWRmY2JkN2VhOWMwYWFlYzUxZGNmOSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'luiz.sousa', '4d28aa42008acd9e5d13c7b4a950e0a36e0f8ff22d703bfac2494adcf019fe62'),
(32, 'Maria Celia Oliveira Lima', 'maria.lima@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6ImV0MmsxK0d3ajR3a2NpUS9DSENHY0E9PSIsInZhbHVlIjoiU2VjRHNiQVZZYUtza1I2SHBSR1R5Zz09IiwibWFjIjoiNDU0NmFkZGExYzhiZGIxMjA3MDk0MWI1NDBkZmE1NWQ3N2VmMmU1MzliNGI3NzY2Njk3MmFmZDJhZTRlYjkxOSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'maria.lima', '6257e3bc1b45f92c68e42aa131648988920700f441cdc419f4cd567ee7284878'),
(33, 'Maria Linda Gaspar', 'maria.gaspar@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6InNiano2TS9CMm93ODJmMk44elNaTnc9PSIsInZhbHVlIjoiMDdiWFo2c2FTYkpYZmxib1BMOXlrQT09IiwibWFjIjoiMGRlZGUwMGMwOGVkMmNlOWM5YzY1MTBlM2IwZTU2ZmZmNzU0N2ZkYWI1MzY0ZDkwNjM3M2RlYzhkNDE5N2I5MCIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'maria.gaspar', '234d18cc0eb42b27577c7669f742af10af96a23c2eda84fa53d07a532cd1f835'),
(34, 'Natan Mariano Santos Nogueira', 'natan.nogueira@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IjVrdVZnSFBPSjBsMlJVQ1hvemxyOHc9PSIsInZhbHVlIjoia05SeDlLWXFhNjRiaFl1cWwxdzFEZz09IiwibWFjIjoiMzE3ODYwZTIwNTRhYmI0YjQzMjIzZTU3MmEyNTQ3MDViM2JmZjhiNjU4YjNhMTI3ZGExZTYxNWVmNzEwZjE3ZSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'natan.nogueira', '387eefe2e67f014bfd2e4476596ae522baaad92276e937d247012e8948e0b0e4'),
(35, 'Nathalia dos Carmo Paixao', 'nathalia.paixao@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IkdUVysxQlpyMkVQK1IzMGNUY3hPY2c9PSIsInZhbHVlIjoiVU9GOU9MUkRiTUNhaElJSktLeG1mZz09IiwibWFjIjoiMTk5MjM3YmVlOGE2NWYzZWNkMzAzNjA3ZjQ1MzJjMjAxNWQ4ZTAyZjdiNTQ5YTU0ZWYyMzVkOTJiZTdlYWM2ZiIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'nathalia.paixao', 'ee068ecfaa2554f4c12e3300630c95c56a79fcf75be9e972463e5863cb0e1dfa'),
(36, 'Pedro Abreu Tavares', 'pedro.tavares@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6InBOeFpVQTlYcE5LUEZaOFZNaW1mVlE9PSIsInZhbHVlIjoiVDNuTWVmYjhzSTV2SXhaRWhKT3lCUT09IiwibWFjIjoiZTk0ZTU5YjQ4MGNlMDE0YTQxZWJkMTY2Njk0OGVhZTIxODIxYmFiMjRmNzQzNTMzNDI3YWQzM2I3Yjk2MTE4ZSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'pedro.tavares', '1a1fa6af8dfcf56214b918fcdf45908e266a93892b65b27e40e05c0a10943af7'),
(37, 'Pedro Lucas Marques de Jesus', 'pedro.jesus@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IlhLSmJ3THp3MVZvZ1VVcFRGN1FUZ3c9PSIsInZhbHVlIjoiTTJSY2V5L1UzNXBGeUl0M0EvV2tKQT09IiwibWFjIjoiNjNjY2U4Y2I4OGJlNzM1YjY4Yzk0ZTRlOGVhODk2MzVkODA0YWEwMWQzMWFjMzhlOTEyNzI5ZjgzYzMwYjkxNiIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'pedro.jesus', '50b62aadea8ee9a445874599fa900d441dec4f8aae33e83204afc999654b352d'),
(38, 'Rafael Rodrigues do Santos', 'rafael.santos@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IkQzTXhIVjRKU2lyZ0VvR3VSdWVjalE9PSIsInZhbHVlIjoic3g3eEhIRi9OL3pGamV3QlNvbHBLUT09IiwibWFjIjoiNjE3N2Y3ZjU2NWZjMjYxMDlkYzljNWUwNDExZmU1NzU1NjQ3OTE4NzM3MWZlNGZiY2U3Mzg3YzRhZGQyNzVmOSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'rafael.santos', '99270eb8bc7bd31fda9c47ef801b9d821b21aec2f520cf1e75c1659e8474aa39'),
(39, 'Ricardo Souza Dan', 'ricardo.dan@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IjVSUlhGR0dpRkJEcFdGa0ZyVnhjc2c9PSIsInZhbHVlIjoiSmR5NzVXT2FBd1Bjbks4VlBWZW9CZz09IiwibWFjIjoiM2RlMGEzMTAyNGE0MzI0NGJhMjUwYjMyNzI5YzAzM2IxZjIyNmRlN2M4NWJhM2Y1ZjJhYjIyZWI3NDA2MDA0MyIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'ricardo.dan', 'c75ef27d3d9c4cc5b703a16f9ea559268d6ba17b3deb69ef9f3b27baa42cbc25'),
(40, 'Romulo Alves de Oliveira', 'romulo.oliveira@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IlN5RXF1Y1l1Zm54YThaT0RpN01Ic1E9PSIsInZhbHVlIjoiOFNaa1MrNnVDTHVxcnBOQ082SS9KQT09IiwibWFjIjoiZWE1ZjhjZDkwMzU5OGNhNGIwNThiODAzYTllNTA0YjhjZWRjMTk1YTBjMmM4OGZmZmNmMWMyZTUyNzg1OTg5MSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'romulo.oliveira', '31041eff4c7ade3f995ca5ee84501f07a378b98794fde8282bdc94663909a42a'),
(41, 'Sivoneide de Sousa Matos Ribeiro', 'sivoneide.ribeiro@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6InUxZWN5K0VUT1RqcUlYNUVlWjFwb2c9PSIsInZhbHVlIjoib00yb1ltVVdFN1BndHNzNXUwYVZXQT09IiwibWFjIjoiN2UyMTRmZTVhNWUwNGIwYzhhNmU3NjNjZjZlMGNlNjE4NzhhMDFhMGZlOGYyMjk1OTE4NWMyZGY3N2YzN2U5NiIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'sivoneide.ribeiro', 'db981cb4fb0454e3ad781436f5629c8873487a40c67a065dff2617748a1bd978'),
(42, 'Ueberson Santos da Cunha', 'ueberson.cunha@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IkFPbEZDWEFHUWsyMzlhWjhGelY3eEE9PSIsInZhbHVlIjoiR2JNaU1GcDNjaUZsVWdrVllDLzJjUT09IiwibWFjIjoiMjkyZWZmNTRkNjI3MTViYmQ4NjEyZmUyYTk3ZGZjOWY3ZjM5MmJmMDE0YTZmZjgxMGM3YWI2MDdkY2NjZTNkNCIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'ueberson.cunha', '640b4ca59d4256564a10512761c35d55455a8d3659b64adcf2fa5c02b9b053d0'),
(43, 'Veronica Morão de Souza', 'veronica.souza@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6ImpPYXY4ZzFkeDhjQTZJZGFubFlMa0E9PSIsInZhbHVlIjoiVlBWZzIvSVI4dXJyRXlUQ1V2RjFhdz09IiwibWFjIjoiODMwYjdjYTk5YjhjYjUyNmQ5OWRlM2UxYzI4ZTEwN2YzNjEyMGQ5YjgwMDIyYzM0NzQ5MjM4NTg2NzBjYTBhMSIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'veronica.souza', '8e27645279cc3a26ff104aff746c9fba996809c334db74d0eeea9a01fce47073'),
(44, 'Vinicius Alves Ramos', 'vinicius.ramos@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6Ilg4VVZxcFFjWTdIaHIrRWtqSU40emc9PSIsInZhbHVlIjoibnorNzQvUW5TR3loWUdaNlNxckNnUT09IiwibWFjIjoiNGY3OTAyOWE0OGIzZjJkYWFiMzBlMjdhNjI0ZTQ2OGI5M2JlY2YyYTg4OTgzZTVlOTVmODlhMGZlZWExODljYyIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'vinicius.ramos', '62a95a78270f7abc54a17ab9a2d8a259154b69b421d2a522610571277ec8d862'),
(45, 'Viviane Gregorio da Silva', 'viviane.silva@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IkQrWHpicytwQURmT1dWM1pTblhBRXc9PSIsInZhbHVlIjoiZ3B2L2ZGZXdncFRnazFwcnpDczRkdz09IiwibWFjIjoiODQyMWUwNDBjNjU5YzM0MWZjMzRiOWNmMDVjZWY2NTg4NWEzZGY4ZjY4NWMxMjM0YmUwZmQ5MGRjNmI3ZmQ3NCIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'viviane.silva', '11678541717194c978045fab21eb1286b4e4447f5aaf8957640c1b58e7344534'),
(46, 'Wagson Guimarães de Jesus', 'wagson.jesus@ranchocanarios.com.br', '$2y$12$HASH_RanC26', 'team', NULL, '2026-12-09 19:25:00', '2026-12-09 19:34:59', 'eyJpdiI6IndwU0wyaXJvd0hCUGM1NjJURmU3YkE9PSIsInZhbHVlIjoib3JheDQ4VjhOeU9vNDMxZTQxdTArQT09IiwibWFjIjoiODNkZjExMDQ3MzZmZmU0ZGFkZTViYjZmMWNjM2JlMmU4NTBiZDhiYjRhNDg0OWRmMGRlNTQ4YTRlODE3NDlkNCIsInRhZyI6IiJ9', 1, NULL, NULL, NULL, 1, NULL, 'wagson.jesus', '1a0328f7ec8dd3a27461b525d36f6406372a551c587f662de8defd7593a77d93');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `access_profiles`
--
ALTER TABLE `access_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `access_profiles_code_unique` (`code`),
  ADD UNIQUE KEY `access_profiles_name_unique` (`name`);

--
-- Indexes for table `assistant_settings`
--
ALTER TABLE `assistant_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `assistant_turns`
--
ALTER TABLE `assistant_turns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assistant_turns_user_id_foreign` (`user_id`),
  ADD KEY `assistant_turns_conversation_id_index` (`conversation_id`),
  ADD KEY `assistant_ticket_opening_index` (`ticket_id`,`tool`,`outcome`);

--
-- Indexes for table `hotel_locations`
--
ALTER TABLE `hotel_locations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `hotel_locations_area_name_unique` (`area`,`name`);

--
-- Indexes for table `knowledge_articles`
--
ALTER TABLE `knowledge_articles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `licencas`
--
ALTER TABLE `licencas`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `operational_notifications`
--
ALTER TABLE `operational_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `operational_notifications_user_id_foreign` (`user_id`),
  ADD KEY `operational_notifications_ticket_id_foreign` (`ticket_id`);

--
-- Indexes for table `operations_audit`
--
ALTER TABLE `operations_audit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `operations_audit_user_id_foreign` (`user_id`);

--
-- Indexes for table `operations_rules`
--
ALTER TABLE `operations_rules`
  ADD PRIMARY KEY (`name`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  ADD KEY `personal_access_tokens_expires_at_index` (`expires_at`);

--
-- Indexes for table `request_types`
--
ALTER TABLE `request_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_types_name_unique` (`name`),
  ADD KEY `request_types_sector_id_foreign` (`sector_id`);

--
-- Indexes for table `sectors`
--
ALTER TABLE `sectors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sectors_name_unique` (`name`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tickets_submission_key_unique` (`submission_key`),
  ADD KEY `tickets_assignee_id_foreign` (`assignee_id`),
  ADD KEY `tickets_created_at_index` (`created_at`),
  ADD KEY `tickets_status_index` (`status`),
  ADD KEY `tickets_hotel_location_id_foreign` (`hotel_location_id`),
  ADD KEY `tickets_user_id_foreign` (`user_id`),
  ADD KEY `tickets_sector_id_foreign` (`sector_id`),
  ADD KEY `tickets_request_type_id_foreign` (`request_type_id`),
  ADD KEY `tickets_approved_by_foreign` (`approved_by`),
  ADD KEY `tickets_duplicate_of_id_foreign` (`duplicate_of_id`),
  ADD KEY `tickets_triage_required_index` (`triage_required`);

--
-- Indexes for table `ticket_events`
--
ALTER TABLE `ticket_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ticket_events_submission_key_unique` (`submission_key`),
  ADD KEY `ticket_events_user_id_foreign` (`user_id`),
  ADD KEY `ticket_offline_opening_index` (`ticket_id`,`action`,`offline_device`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_nickname_unique` (`nickname`),
  ADD UNIQUE KEY `users_phone_login_key_unique` (`phone_login_key`),
  ADD KEY `users_sector_id_foreign` (`sector_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `access_profiles`
--
ALTER TABLE `access_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `assistant_settings`
--
ALTER TABLE `assistant_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assistant_turns`
--
ALTER TABLE `assistant_turns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `hotel_locations`
--
ALTER TABLE `hotel_locations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `knowledge_articles`
--
ALTER TABLE `knowledge_articles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `licencas`
--
ALTER TABLE `licencas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `operational_notifications`
--
ALTER TABLE `operational_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `operations_audit`
--
ALTER TABLE `operations_audit`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `request_types`
--
ALTER TABLE `request_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `sectors`
--
ALTER TABLE `sectors`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `ticket_events`
--
ALTER TABLE `ticket_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assistant_turns`
--
ALTER TABLE `assistant_turns`
  ADD CONSTRAINT `assistant_turns_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `operational_notifications`
--
ALTER TABLE `operational_notifications`
  ADD CONSTRAINT `operational_notifications_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`),
  ADD CONSTRAINT `operational_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `operations_audit`
--
ALTER TABLE `operations_audit`
  ADD CONSTRAINT `operations_audit_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `request_types`
--
ALTER TABLE `request_types`
  ADD CONSTRAINT `request_types_sector_id_foreign` FOREIGN KEY (`sector_id`) REFERENCES `sectors` (`id`);

--
-- Constraints for table `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `tickets_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `tickets_assignee_id_foreign` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `tickets_duplicate_of_id_foreign` FOREIGN KEY (`duplicate_of_id`) REFERENCES `tickets` (`id`),
  ADD CONSTRAINT `tickets_hotel_location_id_foreign` FOREIGN KEY (`hotel_location_id`) REFERENCES `hotel_locations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tickets_request_type_id_foreign` FOREIGN KEY (`request_type_id`) REFERENCES `request_types` (`id`),
  ADD CONSTRAINT `tickets_sector_id_foreign` FOREIGN KEY (`sector_id`) REFERENCES `sectors` (`id`),
  ADD CONSTRAINT `tickets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `ticket_events`
--
ALTER TABLE `ticket_events`
  ADD CONSTRAINT `ticket_events_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`),
  ADD CONSTRAINT `ticket_events_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_sector_id_foreign` FOREIGN KEY (`sector_id`) REFERENCES `sectors` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

# Atualização do Rancho dos Canários

Aplique os arquivos deste pacote sobre a instalação que já recebeu as atualizações do MVP, identidade, PWA, dashboard, prioridade de hóspedes e correção desktop.

## Instalação

1. Faça backup do banco e da chave atual `APP_KEY`. Preserve a chave para manter links assinados e permitir a leitura dos dados criptografados.
2. Configure HTTPS com certificado confiável no computador e no celular. Use o endereço HTTPS no `APP_URL`. Configure o Apache para redirecionar navegação HTTP para HTTPS e mantenha o site atendido pelo diretório `public`. Com proxy reverso, a instalação deve configurar o proxy confiável e os cabeçalhos de protocolo antes do uso. Valide o endereço HTTPS antes de substituir os arquivos.
3. Extraia o pacote sobre a raiz do Laravel e execute:

   ```powershell
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan optimize:clear
   ```

   O pacote inclui `composer.lock` e as dependências. Se necessário, habilite as extensões PHP exigidas pelo Composer no PHP do terminal e do Apache. Mantenha `APP_DEBUG=false`.
4. Entre novamente. No primeiro acesso administrativo, adicione a chave ao aplicativo autenticador como código baseado em tempo e confirme o primeiro código. O código é exigido a cada novo login administrativo. Guarde a chave de recuperação fora do dispositivo. Para recuperar acesso perdido, um responsável com acesso autorizado ao banco deve limpar `totp_secret` e `totp_step` da conta afetada, revogar suas sessões e orientar o novo cadastramento.
5. Para IA, instale o Ollama no servidor e carregue um modelo local disponível. Configure, por exemplo, `RANCHO_OLLAMA_MODEL=qwen2.5:3b` no `.env` e limpe o cache de configuração. O Laravel consulta exclusivamente `127.0.0.1:11434`. O modo manual continua disponível. No navegador com reconhecimento local, habilite o microfone e instale o pacote de voz pt-BR quando solicitado.

## Escopo e validação

- A pesquisa rápida busca pelo protocolo, título, local ou descrição. Os filtros avançados começam recolhidos. O PDF usa o mesmo recorte da tela de relatório.
- O modal mantém as ações e o histórico começa recolhido. O detalhe também tem URL direta.
- A fila offline cobre a criação interna sem foto quando a tela Novo chamado já está aberta. O formulário armazena dados cifrados no IndexedDB, vinculados à conta, e envia ao servidor quando a conexão volta enquanto uma página autenticada do sistema estiver aberta. A fila permanece após fechar a página e retoma na próxima abertura autenticada. Fotos, formulário público e alterações de chamados existentes exigem conexão. Com a sessão vencida, a fila espera novo login na mesma conta. Teste interrupção após confirmação do servidor para observar a proteção contra protocolos duplicados.
- Sessões expiram após 20 minutos sem atividade de navegação e são vinculadas ao cookie do navegador e ao agente de usuário. Chamadas de atualização automática dos alertas e verificação de sincronização não renovam o prazo. O bloqueio de login aplica 15 minutos após cinco erros no mesmo e-mail e IP, além do limite de tentativas da rota. O acesso usa as permissões de administrador e dos setores existentes.
- O banco cifra chaves do autenticador, telefone e nome do hóspede. A migração converte os dados legados desses campos. Para reverter, use o backup. Logs de auditoria registram autenticação e requisições autenticadas concluídas em `storage/logs/rancho-audit-*.log`. Consulte o histórico do chamado para detalhes das alterações. Defina as permissões dos arquivos de log e backups no servidor.
- A transcrição em tempo real depende de suporte local do navegador e do idioma pt-BR. A IA gera uma proposta editável com pelo menos 20 caracteres no relato. O registro exige confirmação.

## Setup de desenvolvimento no WampServer

1. Preserve o `.env` e a `APP_KEY` usados pelo projeto. Em uma instalação nova, copie `.env.example`, configure o banco de desenvolvimento e rode `php artisan key:generate`.
2. Configure `APP_ENV=local` no `.env`. Opcionalmente, defina `RANCHO_LICENSE_INSTALLATION=rancho-dev`. Deixe `RANCHO_LICENSE_PUBLIC_KEY` ausente para usar o caminho de desenvolvimento.
3. Na raiz do projeto, execute:

   ```powershell
   composer install --no-dev --optimize-autoloader
   php artisan optimize:clear
   php artisan hotel:setup
   php artisan hotel:usuario
   ```

   O setup executa as migrações, gera uma chave local e ativa uma licença até o último dia do mês correspondente 12 meses após a ativação. Para trocar a validade, rode `php artisan hotel:setup --validade=AAAA-MM-DD`, substituindo pela data desejada. O comando está disponível apenas com `APP_ENV=local`. As chaves de desenvolvimento ficam em `storage/app` e devem ficar fora da produção.
4. Abra `/entrar` para o painel existente ou `/login` para habilitar o cadastro offline no aparelho. O PHP do terminal e do Apache precisa da extensão OpenSSL. Utilize HTTPS com certificado confiável para testar em celulares na rede.

## Licença de produção e renovação

1. Configure `APP_ENV=production`, `APP_DEBUG=false`, o endereço HTTPS em `APP_URL`, e `RANCHO_LICENSE_INSTALLATION` com o identificador acordado, por exemplo `rancho-dos-canarios`.
2. No computador de emissão da WebServicesBSB, gere as chaves de produção:

   ```powershell
   openssl genpkey -algorithm RSA -aes-256-cbc -pkeyopt rsa_keygen_bits:3072 -out rancho-privada.pem
   openssl pkey -in rancho-privada.pem -pubout -out rancho-license-public.pem
   ```

   Guarde a chave privada com o fornecedor. Coloque a chave pública no servidor em `storage/app/rancho-license-public.pem` ou informe um caminho absoluto fora de `public` em `RANCHO_LICENSE_PUBLIC_KEY`. Habilite OpenSSL e execute `php artisan migrate --force` e `php artisan optimize:clear`.
3. No computador de emissão, disponibilize a senha da chave privada na variável de ambiente `RANCHO_SIGNING_PASSPHRASE` para o processo de emissão. Informe o identificador e a data acordada para a ativação inicial. O emissor calcula o último dia do mês correspondente 12 meses depois:

   ```powershell
   php scripts/emitir-licenca.php rancho-dos-canarios --ativacao=AAAA-MM-DD rancho-privada.pem
   ```

4. Abra `/licenca/renovar` no endereço HTTPS do Rancho e cole o código. O sistema registra a ativação e usa a validade assinada pelo fornecedor. Repita com o novo código quando houver renovação. Códigos prévios configurados no `.env` continuam válidos como configuração inicial até a primeira ativação pelo formulário, quando passam a prevalecer as informações do banco.

Durante os 30 dias anteriores ao vencimento, o aviso aparece nas segundas-feiras. A licença expira à meia-noite de Brasília após o último dia de validade. O painel e as rotas operacionais ficam bloqueados, com acesso à renovação e à saída. A ativação de um novo código preserva os dados e permite sincronizar novamente.

## Uso no celular

- O primeiro login em `/login` exige conexão com o servidor e emite um token Sanctum para o aparelho, válido por sete dias. Administradores usam o autenticador já cadastrado. Para cadastrar o autenticador, faça primeiro o login pelo painel em `/entrar`.
- O cadastro em `/cadastro` pode ser reaberto sem rede após o primeiro login e o carregamento do aplicativo. Use-o por até 72 horas desde a última validação online, limitado pelo vencimento do token e da licença. O navegador verifica a assinatura da licença e detecta atrasos do relógio em relação ao último horário registrado.
- Rascunhos de chamados internos sem foto ficam cifrados no IndexedDB e associados à conta. A sincronização retoma quando a conexão volta com o aplicativo aberto. O protocolo só é emitido pelo servidor. Alterações de chamados existentes, fotos e pedidos públicos por QR exigem rede. A fila da tela interna tradicional continua disponível para quem já estava no formulário da equipe.
- Sair remove o acesso local. Com conexão, também revoga o token usado pelo aparelho. Sem conexão, a remoção local funciona imediatamente e o token anterior expira no servidor em até sete dias. O servidor aplica suas próprias regras de autenticação e de licença em cada sincronização.

## Homologação desta versão

| Item | Situação nesta entrega | Validação no ambiente do Rancho |
| --- | --- | --- |
| Chamados, perfis, protocolo e histórico | Presentes no ZIP de origem | Executar o fluxo completo de cada perfil, incluindo devolução, aprovação, encerramento e concorrência ao assumir. |
| QR codes, filtros, PDF e avisos | Presentes no ZIP de origem | Testar QR em suítes distintas, conferir recorte do PDF e entrega de avisos por setor com ntfy. |
| IA, segurança e recuperação | Código já presente | Testar Ollama, 2FA, expiração de sessão, permissões, HTTPS e restauração em cópia do banco e das fotos. |
| Cadastro offline | Login dedicado, token Sanctum e cache do formulário estático. | Instalar no Android e no iPhone. Reabrir o cadastro sem rede, registrar um chamado sem foto, reconectar e conferir o protocolo. Simular 72 horas sem validação. |
| Licença | Bloqueio, emissão e renovação implementados | Homologar com chave de teste, código válido, expirado, adulterado, de outra instalação e renovado. Cobrir login, QR de hóspede, sincronização, PDF e `hotel:avisos`. Conferir que a renovação mantém os dados. |

O aceite em produção depende da execução de um chamado completo no ambiente definitivo.
