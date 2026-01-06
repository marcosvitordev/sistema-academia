-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 06/01/2026 às 20:54
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `academia_db`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `assessments`
--

CREATE TABLE `assessments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `weight` decimal(5,2) NOT NULL COMMENT 'Peso em kg',
  `height` decimal(3,2) NOT NULL COMMENT 'Altura em metros',
  `fat_percentage` decimal(5,2) DEFAULT NULL COMMENT 'Gordura %',
  `muscle_mass` decimal(5,2) DEFAULT NULL COMMENT 'Massa Magra kg',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `assessments`
--

INSERT INTO `assessments` (`id`, `student_id`, `weight`, `height`, `fat_percentage`, `muscle_mass`, `notes`, `created_at`) VALUES
(1, 16, 80.50, 1.75, 20.00, NULL, '2312', '2025-12-11 22:47:23');

-- --------------------------------------------------------

--
-- Estrutura para tabela `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `checkin_time` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `checkin_time`) VALUES
(6, 16, '2025-12-11 19:24:57'),
(7, 16, '2025-12-23 12:06:25'),
(8, 16, '2026-01-02 14:01:38'),
(9, 19, '2026-01-05 14:06:00');

-- --------------------------------------------------------

--
-- Estrutura para tabela `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `description` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `expense_date` date NOT NULL,
  `category` varchar(50) DEFAULT 'Geral',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `due_date` date NOT NULL,
  `paid_date` date DEFAULT NULL,
  `status` enum('pago','pendente','atrasado','cancelado') DEFAULT 'pendente',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `mp_payment_id` varchar(60) DEFAULT NULL,
  `mp_status` varchar(30) DEFAULT NULL,
  `mp_qr_code` text DEFAULT NULL,
  `mp_qr_base64` longtext DEFAULT NULL,
  `mp_ticket_url` text DEFAULT NULL,
  `mp_created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `payments`
--

INSERT INTO `payments` (`id`, `student_id`, `amount`, `due_date`, `paid_date`, `status`, `created_at`, `mp_payment_id`, `mp_status`, `mp_qr_code`, `mp_qr_base64`, `mp_ticket_url`, `mp_created_at`) VALUES
(45, 16, 100.00, '2025-02-03', '2025-12-03', 'pago', '2025-12-03 05:29:27', NULL, NULL, NULL, NULL, NULL, NULL),
(46, 16, 100.00, '2025-03-03', '2025-12-11', 'pago', '2025-12-03 05:29:27', NULL, NULL, NULL, NULL, NULL, NULL),
(47, 16, 100.00, '2025-04-03', '2025-12-11', 'pago', '2025-12-03 05:29:27', NULL, NULL, NULL, NULL, NULL, NULL),
(48, 16, 100.00, '2025-05-03', '2026-01-03', 'pago', '2025-12-03 05:29:27', NULL, NULL, NULL, NULL, NULL, NULL),
(49, 16, 100.00, '2025-06-03', '2026-01-03', 'pago', '2025-12-03 05:29:27', NULL, NULL, NULL, NULL, NULL, NULL),
(50, 16, 100.00, '2025-07-03', '2025-12-11', 'pago', '2025-12-03 05:29:27', NULL, NULL, NULL, NULL, NULL, NULL),
(51, 16, 100.00, '2025-08-03', '2025-12-11', 'pago', '2025-12-03 05:29:27', NULL, NULL, NULL, NULL, NULL, NULL),
(52, 16, 100.00, '2025-09-03', '2026-01-03', 'pago', '2025-12-03 05:29:27', NULL, NULL, NULL, NULL, NULL, NULL),
(53, 16, 100.00, '2025-10-03', '2026-01-03', 'pago', '2025-12-03 05:29:27', NULL, NULL, NULL, NULL, NULL, NULL),
(54, 16, 100.00, '2025-11-03', '2026-01-03', 'pago', '2025-12-03 05:29:27', NULL, NULL, NULL, NULL, NULL, NULL),
(55, 16, 100.00, '2025-12-03', '2025-12-11', 'pago', '2025-12-03 05:29:27', NULL, NULL, NULL, NULL, NULL, NULL),
(56, 16, 100.00, '2026-01-03', '2026-01-03', 'pago', '2026-01-03 06:27:52', NULL, NULL, NULL, NULL, NULL, NULL),
(57, 19, 100.00, '2025-11-03', '2026-01-03', 'pago', '2026-01-03 07:01:44', NULL, NULL, NULL, NULL, NULL, NULL),
(58, 19, 1.00, '2025-12-03', '2026-01-03', 'pago', '2026-01-03 07:01:44', NULL, NULL, NULL, NULL, NULL, NULL),
(59, 19, 0.00, '2026-01-03', NULL, 'pendente', '2026-01-03 07:01:44', '1343537425', 'pending', '00020126580014br.gov.bcb.pix0136b76aa9c2-2ec4-4110-954e-ebfe34f05b6152040000530398654041.005802BR5925VI004263282203AUckmwdnQ336009Sao Paulo62230519mpqrinter13435374256304E853', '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', 'https://www.mercadopago.com.br/sandbox/payments/1343537425/ticket?caller_id=1630866732&hash=2d224b14-7c68-4830-add7-dab3263f2dcc', '2026-01-03 02:50:23');

-- --------------------------------------------------------

--
-- Estrutura para tabela `plans`
--

CREATE TABLE `plans` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `status` enum('ativo','inativo') DEFAULT 'ativo',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `plans`
--

INSERT INTO `plans` (`id`, `name`, `price`, `status`, `created_at`, `amount`) VALUES
(3, 'cirene', 100.00, 'ativo', '2025-12-03 03:43:24', 0.00);

-- --------------------------------------------------------

--
-- Estrutura para tabela `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `cpf` varchar(14) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `goal` varchar(100) DEFAULT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `status` enum('ativo','inativo','pendente') DEFAULT 'ativo',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `account_email` varchar(120) DEFAULT NULL,
  `account_password` varchar(255) DEFAULT NULL,
  `account_status` enum('ativo','bloqueado') DEFAULT 'ativo',
  `photo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `students`
--

INSERT INTO `students` (`id`, `name`, `cpf`, `phone`, `email`, `goal`, `plan_id`, `start_date`, `due_date`, `status`, `created_at`, `account_email`, `account_password`, `account_status`, `photo`) VALUES
(16, 'Marcos Vitor Lima da Costa', '089.637.472-63', '68999981509', 'marcosvitorlima531@gmail.com', NULL, 3, '2025-01-03', '2026-02-03', 'ativo', '2025-12-03 05:29:25', 'admin@academia.com', '$2y$10$gHIrp94Ts.i0Clzk7RaR8OJhfbZpEvtdzTsMRBzvIzthQwOU.cIJ2', 'ativo', 'uploads/students/693b4f7c9b707.png'),
(19, 'Rayssa', '699.001.520-93', '689999999999', 'rayssa@gmail.com', NULL, 3, '2025-10-03', '2026-01-03', 'ativo', '2026-01-03 07:00:58', 'rayssa@gmail.com', '$2y$10$9D1RJdq2Vrddl8ZhnxiRrOowCnSrtUBJv8Txz7jWt3fl/p8MOZR02', 'ativo', 'uploads/students/6958beaa956b3.jpg');

-- --------------------------------------------------------

--
-- Estrutura para tabela `teachers`
--

CREATE TABLE `teachers` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `specialty` varchar(120) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `status` enum('ativo','inativo') DEFAULT 'ativo',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `trainings`
--

CREATE TABLE `trainings` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `title` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `trainings`
--

INSERT INTO `trainings` (`id`, `student_id`, `title`, `description`, `created_at`) VALUES
(3, 16, 'ds', 'dsds', '2025-12-11 22:40:25');

-- --------------------------------------------------------

--
-- Estrutura para tabela `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','recepcao','professor') NOT NULL DEFAULT 'admin',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Administrador', 'admin@academia.com', '$2b$12$xfquVTcuvZOuqJQTRxZOMODqzh0x/1GzIt7EdxDK8R5itjnWDmzSW', 'admin', '2025-12-03 02:45:14'),
(2, 'recepcao', 'recepcao@academia.com', '$2b$12$xfquVTcuvZOuqJQTRxZOMODqzh0x/1GzIt7EdxDK8R5itjnWDmzSW', 'admin', '2025-12-03 03:03:08');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `assessments`
--
ALTER TABLE `assessments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_assessments_student` (`student_id`);

--
-- Índices de tabela `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_attendance_student` (`student_id`);

--
-- Índices de tabela `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_payments_student` (`student_id`);

--
-- Índices de tabela `plans`
--
ALTER TABLE `plans`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cpf` (`cpf`),
  ADD UNIQUE KEY `account_email` (`account_email`);

--
-- Índices de tabela `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `trainings`
--
ALTER TABLE `trainings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_trainings_student` (`student_id`);

--
-- Índices de tabela `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `assessments`
--
ALTER TABLE `assessments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de tabela `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT de tabela `plans`
--
ALTER TABLE `plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de tabela `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `trainings`
--
ALTER TABLE `trainings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `assessments`
--
ALTER TABLE `assessments`
  ADD CONSTRAINT `fk_assessments_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `fk_attendance_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `trainings`
--
ALTER TABLE `trainings`
  ADD CONSTRAINT `fk_trainings_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
