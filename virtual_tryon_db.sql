-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 16, 2026 at 12:57 PM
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
-- Database: `virtual_tryon_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `A_id` int(11) NOT NULL,
  `username` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`A_id`, `username`, `password`) VALUES
(1, 'admin', '$2y$10$vbtO4WuA8IAWxLfPnAH0D.u96b2J5TMw9dZeCIGn1NhSiV4TL7/lW');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` int(11) NOT NULL,
  `C_id` int(11) NOT NULL,
  `P_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`cart_id`, `C_id`, `P_id`, `quantity`, `added_at`) VALUES
(2, 1, 1, 1, '2026-04-23 09:10:03'),
(15, 4, 1, 1, '2026-05-19 06:30:16');

-- --------------------------------------------------------

--
-- Table structure for table `category`
--

CREATE TABLE `category` (
  `Cat_id` int(11) NOT NULL,
  `Cat_name` varchar(50) NOT NULL,
  `Desc` varchar(150) NOT NULL,
  `thumbnail` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category`
--

INSERT INTO `category` (`Cat_id`, `Cat_name`, `Desc`, `thumbnail`) VALUES
(1, 'Tote Bags', 'Spacious tote bags', 'tote_thumb.avif'),
(2, 'Crossbody Bags', 'Trendy crossbody bags', 'crossbody_thumb.avif'),
(3, 'Shoulder Bags', 'Stylish shoulder bags', 'shoulder_thumb.avif'),
(5, 'Mini Bags', 'Compact mini bags', 'mini_thumb.avif'),
(13, 'weekender bag', '', 'cat_1777099167.jpg'),
(15, 'bucket bag', '', 'cat_1777101168.avif'),
(21, 'sling bag', '', 'cat_1779169848.jpeg');

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `C_id` int(11) NOT NULL,
  `username` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`C_id`, `username`, `email`, `password`) VALUES
(1, 'xxx', 'xxx@gmail.com', 'xxx123'),
(4, 'abc', 'abc@gmail.com', 'abc123'),
(5, 'canara', 'can@gmail.com', 'var123'),
(6, 'xyz', 'xyz@gmail.com', 'xyz@123');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `C_id` int(11) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `payment_method` varchar(20) DEFAULT 'COD',
  `status` varchar(20) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `C_id`, `full_name`, `phone`, `address`, `city`, `state`, `pincode`, `total_amount`, `payment_method`, `status`, `created_at`) VALUES
(6, 4, 'abc', '1234567890', 'muger', 'mangalore', 'karnataka', '525212', 134000.00, 'COD', 'Pending', '2026-05-19 03:38:15'),
(7, 5, 'abc', '1234567890', 'muger', 'mangalore', 'karnataka', '525212', 88500.00, 'COD', 'Pending', '2026-05-19 06:08:15');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `item_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `P_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`item_id`, `order_id`, `P_id`, `quantity`, `price`) VALUES
(8, 6, 4, 1, 134000.00),
(9, 7, 19, 1, 88500.00);

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `P_id` int(11) NOT NULL,
  `Cat_id` int(11) NOT NULL,
  `A_id` int(11) NOT NULL,
  `P_name` varchar(50) NOT NULL,
  `Thumbnail` varchar(100) NOT NULL,
  `Desc` varchar(150) NOT NULL,
  `Height_cm` decimal(6,2) NOT NULL,
  `Width_cm` decimal(6,2) NOT NULL,
  `Price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `SpinPrefix` varchar(50) DEFAULT NULL,
  `SpinFrames` int(11) DEFAULT NULL,
  `TryOnImage` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`P_id`, `Cat_id`, `A_id`, `P_name`, `Thumbnail`, `Desc`, `Height_cm`, `Width_cm`, `Price`, `SpinPrefix`, `SpinFrames`, `TryOnImage`) VALUES
(1, 3, 1, 'Baggy', 'img1_thumb.jpeg\r\n', 'Stylish baggy handbag', 35.00, 30.00, 345000.00, 'bag360', 37, 'bag360_1.jpeg'),
(2, 3, 1, 'Baggy', 'img2_thumb.jpeg', 'Elegant baggy handbag', 35.00, 30.00, 335000.00, 'bag2', 34, 'bag2_1.jpeg'),
(4, 2, 1, 'Lineup', 'img4_thumb.jpeg', 'Classic lineup bag', 25.00, 22.00, 134000.00, 'bag4', 34, 'bag4_1.jpeg'),
(5, 3, 1, 'Handbag', 'img5_thumb.jpeg', 'Premium leather handbag', 28.00, 32.00, 60000.00, 'bag5', 35, 'bag5_1.jpeg'),
(10, 2, 1, 'Baggy', 'img10_thumb.webp', 'classic crossbody bag', 35.00, 30.00, 300000.00, 'bag10', 35, 'bag10_1.png'),
(19, 1, 1, 'classic tote bag', 'prod_1777040834.webp', 'compact tote bag', 34.00, 23.00, 88500.00, 'bag3', 36, 'bag3_1.jpeg'),
(21, 13, 1, 'travelling bag', 'prod_1777099246.jpeg', 'travel bag', 25.00, 45.00, 67999.00, 'bag1', 36, 'bag1_1.jpeg'),
(22, 15, 1, 'bucket bag', 'prod_1777110633.jpeg', 'bleecker bucket bag', 29.00, 26.00, 88500.00, 'bag6', 35, 'bag6_1.jpeg'),
(23, 15, 1, 'bucket bag', 'prod_1777110746.jpeg', 'Bleecker bucket bag', 29.00, 26.00, 75899.00, 'bag11', 33, 'bag11_1.jpeg'),
(24, 13, 1, 'travelling bag', 'prod_1777110936.jpeg', 'travel bag', 30.00, 45.00, 90999.00, 'bag8', 36, 'bag8_1.jpeg'),
(25, 5, 1, 'classic mini bag', 'prod_1777111093.jpeg', 'mini bag', 20.00, 25.00, 125999.00, 'bag9', 36, 'bag9_1.jpeg'),
(26, 1, 1, 'baggy tote bag', 'prod_1777111915.webp', 'tote bag', 30.00, 25.00, 55000.00, 'bag12', 36, 'bag12_1.jpeg'),
(27, 5, 1, 'classic mini bag', 'prod_1777112019.png', 'mini bag', 20.00, 25.00, 175999.00, 'bag7', 35, 'bag7_1.png'),
(34, 21, 1, 'travelling bag', 'prod_1779169946.jpeg', 'sling bag', 25.00, 23.00, 4444.00, 'bag7', 37, 'tryon_1779169946.png');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `wishlist_id` int(11) NOT NULL,
  `C_id` int(11) NOT NULL,
  `P_id` int(11) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wishlist`
--

INSERT INTO `wishlist` (`wishlist_id`, `C_id`, `P_id`, `added_at`) VALUES
(10, 1, 1, '2026-04-23 09:10:00'),
(20, 4, 27, '2026-05-18 08:12:03'),
(21, 4, 4, '2026-05-19 03:37:49'),
(22, 5, 19, '2026-05-19 06:07:11');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`A_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `C_id` (`C_id`),
  ADD KEY `P_id` (`P_id`);

--
-- Indexes for table `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`Cat_id`),
  ADD UNIQUE KEY `Cat_name` (`Cat_name`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`C_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`P_id`),
  ADD KEY `Cat_id` (`Cat_id`),
  ADD KEY `A_id` (`A_id`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`wishlist_id`),
  ADD UNIQUE KEY `unique_wishlist` (`C_id`,`P_id`),
  ADD KEY `P_id` (`P_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `A_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `category`
--
ALTER TABLE `category`
  MODIFY `Cat_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `C_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `product`
--
ALTER TABLE `product`
  MODIFY `P_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `wishlist_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`C_id`) REFERENCES `customer` (`C_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`P_id`) REFERENCES `product` (`P_id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`);

--
-- Constraints for table `product`
--
ALTER TABLE `product`
  ADD CONSTRAINT `product_ibfk_1` FOREIGN KEY (`Cat_id`) REFERENCES `category` (`Cat_id`),
  ADD CONSTRAINT `product_ibfk_2` FOREIGN KEY (`A_id`) REFERENCES `admin` (`A_id`);

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`C_id`) REFERENCES `customer` (`C_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`P_id`) REFERENCES `product` (`P_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
