-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Хост: localhost:3306
-- Время создания: Сен 01 2025 г., 18:17
-- Версия сервера: 10.3.39-MariaDB-cll-lve
-- Версия PHP: 8.4.7

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `p-347107_fit`
--

--
-- Дамп данных таблицы `clients`
--

INSERT INTO `clients` (`id`, `email`, `password_hash`, `first_name`, `last_name`, `phone`, `created_at`, `updated_at`, `card_number`) VALUES
(1, 'test@mail.ru', '$2y$10$/aqgBY1JWDIbx7Dh3ebIWO9X7uwMssMKvf.xdoA0Ml4VBy3S0jiQi', 'Динара', 'Абдикаримова', '87770418575', '2025-07-27 17:05:21', '2025-07-27 17:05:21', '105205122110'),
(6, 'client@mail.ru', '$2y$10$BLMKXsTgAMJRfYPJPAW1UueIVyOOBCB8Tv/8IdU1KFNRSP4uIPTv2', 'Нургали', 'Оспанов', NULL, '2025-08-25 19:30:16', '2025-08-26 00:14:30', '105205122111'),
(12, 'client1@mail.ru', '$2y$10$4jgZ80iZFG/qNySt25.nyOf1LPhl5ybqHIF7glFdMLvcFSWqP95QK', 'Test', 'Test', NULL, '2025-08-26 00:16:46', '2025-08-26 00:37:30', '105205122112'),
(13, 'zhanbalad@gmail.com', '$2y$10$Me/f6uob13BYTtWgs/tdD.0amCqdueWy4m185w.egDtWpfXKZ5vd2', 'test', 'Test', NULL, '2025-08-26 03:21:00', '2025-08-26 03:21:00', '');

--
-- Дамп данных таблицы `client_subscriptions`
--

INSERT INTO `client_subscriptions` (`id`, `client_id`, `subscription_plan_id`, `price`, `purchase_date`, `start_date`, `end_date`, `status`, `days_frozen`, `days_used`, `is_installment`, `paid_amount`) VALUES
(1, 1, 1, 0.00, '2025-07-27 23:06:46', '2025-07-28', '2026-07-28', 'active', -1, 0, 0, 160900.00),
(2, 1, 1, 0.00, '2025-07-28 02:31:10', '2025-07-28', '2026-07-28', 'active', 0, 0, 0, 160900.00);

--
-- Дамп данных таблицы `clubs`
--

INSERT INTO `clubs` (`id`, `name`, `city`, `address`, `gis_url`, `phone`, `created_at`, `updated_at`) VALUES
(1, 'FB Көкшетау', 'г. Кокшетау', 'г. Кокшетау, ул. Сулейменова 23/2а, 4 этаж', 'https://google.com', '+77080851818', '2025-07-27 17:30:30', '2025-07-27 17:30:30'),
(2, 'FB Shymkent', 'г. Шымкент', 'г. Шымкент, ул. Байтерекова, 89', 'https://go.2gis.com/pjkar', '+77080851818', '2025-08-25 18:26:54', '2025-08-25 18:26:54'),
(3, 'FB Костанай', 'г. Костанай', 'г. Костанай, ул. Назарбаева, 193, ТРЦ «Kostanay Plaza», 2 этаж (напротив «Термапарка»)', 'https://go.2gis.com/W5ab7', '+77080851818', '2025-08-25 18:29:17', '2025-08-25 18:29:17');

--
-- Дамп данных таблицы `club_photos`
--

INSERT INTO `club_photos` (`id`, `club_id`, `url`, `sort_order`) VALUES
(1, 1, 'uploads/club_1_1753637430_0.png', 0),
(2, 2, 'uploads/club_2_1756146414_0.png', 0),
(3, 3, 'uploads/club_3_1756146557_0.png', 0);

--
-- Дамп данных таблицы `subscription_plans`
--

INSERT INTO `subscription_plans` (`id`, `club_id`, `title`, `price`, `duration_days`) VALUES
(1, 1, 'Unlimited', 160900.00, 365);

--
-- Дамп данных таблицы `trainers`
--

INSERT INTO `trainers` (`id`, `email`, `password_hash`, `first_name`, `last_name`, `avatar_url`, `birth_date`, `gender`, `description`, `achievements`, `instagram_url`, `phone`, `club_id`, `created_at`, `updated_at`) VALUES
(6, 'trener1@mail.ru', '$2y$10$oYwBp0eZc806f9CsqoJkkeLqjELYC1iddHlhiTL6XOLjPzTccdBOq', 'Жансая', 'Еркуанышова', 'uploads/trainer_4_1752226146.jpg', NULL, 'female', 'Набор мышечной массы, похудение, улучшение силовых показателей. Высшее спортивное образование в сфере \"Физическая культура и спорт\" КМС по борьбе дзюдо и самбо.\nИндивидуальные тренировки 60.000', 'Набор мышечной массы, похудение, улучшение силовых показателей. Высшее спортивное образование в сфере \"Физическая культура и спорт\" КМС по борьбе дзюдо и самбо.\nИндивидуальные тренировки 60.000', NULL, '87777777777', 1, '2025-08-25 19:19:13', '2025-08-25 19:22:53'),
(7, 'trener2@mail.ru', '$2y$10$ev5dFQ0H2dRbUbSkkqJbW.nV0pm8uAU5NiAk11ILkvlGhXTJWB0J2', 'Адам', 'Даев', 'uploads/trainer_9_1752226649.jpg', NULL, 'male', 'Стаж работы тренером более 15 лет. Мастер спорта по пауэрлифтингу. \nМСМК  : по жиму лёжа \nМСМКА : строгий  подъем на бицепс . \nМСМК  по живу стоя.                                                                   \n1. Высшее физкультурный \n2.  Высшее Строительный', 'Стаж работы тренером более 15 лет. Мастер спорта по пауэрлифтингу. \nМСМК  : по жиму лёжа \nМСМКА : строгий  подъем на бицепс . \nМСМК  по живу стоя.                                                                   \n1. Высшее физкультурный \n2.  Высшее Строительный', NULL, '87777777777', 2, '2025-08-25 19:21:09', '2025-08-25 19:23:29');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
