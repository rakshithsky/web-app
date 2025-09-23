-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 19, 2025 at 07:27 PM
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
-- Database: `pharmacy`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_credentials`
--

CREATE TABLE `admin_credentials` (
  `USERNAME` varchar(50) NOT NULL,
  `PASSWORD` varchar(50) NOT NULL,
  `is_logged_in` int(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf16 COLLATE=utf16_bin;

--
-- Dumping data for table `admin_credentials`
--

INSERT INTO `admin_credentials` (`USERNAME`, `PASSWORD`, `is_logged_in`) VALUES
('admin', 'admin123', 1),
('', '', 0);

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `ID` int(11) NOT NULL,
  `NAME` varchar(20) NOT NULL,
  `CONTACT_NUMBER` varchar(10) NOT NULL,
  `ADDRESS` varchar(100) NOT NULL,
  `DOCTOR_NAME` varchar(20) NOT NULL,
  `DOCTOR_ADDRESS` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf16 COLLATE=utf16_bin;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`ID`, `NAME`, `CONTACT_NUMBER`, `ADDRESS`, `DOCTOR_NAME`, `DOCTOR_ADDRESS`) VALUES
(4, 'Kiran Suthar', '1234567690', 'Andheri East', 'Anshari', 'Andheri East'),
(22, 'shreesha', '1234567890', 'saibrakatte', 'doctor', 'sasthan'),
(23, 'prajwal', '4563235689', 'udupi', 'hemanth', 'udupi'),
(24, 'shoshi poojary', '6578695645', 'kota', 'jaspreet', 'kundapura');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `INVOICE_ID` int(11) NOT NULL,
  `CUSTOMER_ID` int(11) NOT NULL,
  `INVOICE_DATE` date NOT NULL,
  `PAYMENT_TYPE` varchar(20) NOT NULL,
  `TOTAL_AMOUNT` decimal(10,2) NOT NULL,
  `TOTAL_DISCOUNT` decimal(10,2) NOT NULL,
  `NET_TOTAL` decimal(10,2) NOT NULL,
  `PAID_AMOUNT` decimal(10,2) NOT NULL,
  `CHANGE_AMOUNT` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`INVOICE_ID`, `CUSTOMER_ID`, `INVOICE_DATE`, `PAYMENT_TYPE`, `TOTAL_AMOUNT`, `TOTAL_DISCOUNT`, `NET_TOTAL`, `PAID_AMOUNT`, `CHANGE_AMOUNT`) VALUES
(8, 4, '2025-05-08', 'cash', 1000.00, 200.00, 800.00, 800.00, 0.00),
(10, 4, '2025-05-09', 'upi', 10000.00, 500.00, 9500.00, 9000.00, -500.00),
(11, 4, '2025-05-09', 'upi', 2000.00, 40.00, 1960.00, 500.00, -1460.00),
(12, 23, '2025-05-10', 'upi', 400.00, 0.00, 400.00, 400.00, 0.00),
(13, 24, '2025-05-15', 'upi', 10000.00, 0.00, 10000.00, 0.00, -10000.00);

-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

CREATE TABLE `invoice_items` (
  `INVOICE_ITEM_ID` int(11) NOT NULL,
  `INVOICE_ID` int(11) NOT NULL,
  `MEDICINE_NAME` varchar(255) NOT NULL,
  `BATCH_ID` varchar(100) NOT NULL,
  `EXPIRY_DATE` date NOT NULL,
  `MRP` decimal(10,2) NOT NULL,
  `QUANTITY` int(11) NOT NULL,
  `DISCOUNT_PERCENT` decimal(5,2) NOT NULL,
  `TOTAL` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoice_items`
--

INSERT INTO `invoice_items` (`INVOICE_ITEM_ID`, `INVOICE_ID`, `MEDICINE_NAME`, `BATCH_ID`, `EXPIRY_DATE`, `MRP`, `QUANTITY`, `DISCOUNT_PERCENT`, `TOTAL`) VALUES
(8, 8, 'dav', 'batch2024', '2025-05-30', 100.00, 10, 20.00, 800.00),
(10, 10, 'Crosin', 'batch2024', '2025-05-07', 100.00, 100, 5.00, 9500.00),
(11, 11, 'dolo', 'batch2024', '2025-05-28', 200.00, 10, 2.00, 1960.00),
(12, 12, 'dolo', 'batch2024', '2025-05-28', 200.00, 2, 0.00, 400.00),
(13, 13, 'Crosin', 'batch2024', '0000-00-00', 100.00, 100, 0.00, 10000.00);

-- --------------------------------------------------------

--
-- Table structure for table `medicines`
--

CREATE TABLE `medicines` (
  `ID` int(11) NOT NULL,
  `NAME` varchar(100) NOT NULL,
  `PACKING` varchar(20) NOT NULL,
  `GENERIC_NAME` varchar(100) NOT NULL,
  `SUPPLIER_ID` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf16 COLLATE=utf16_bin;

--
-- Dumping data for table `medicines`
--

INSERT INTO `medicines` (`ID`, `NAME`, `PACKING`, `GENERIC_NAME`, `SUPPLIER_ID`) VALUES
(8, 'eh', 'eh', 'he', 1),
(9, 'dolo', '10', 'dolo', 1),
(13, 'Crosin', '10', 'qgre', 1),
(14, 'dav', '20', 'dss', 1),
(15, 'dav', '20', 'dss', 1),
(16, 'dav', '20', 'dss', 1),
(17, 'Dolo', '100', 'paracetamol', 2),
(18, 'dolo', '20', 'paracetamol', 12);

-- --------------------------------------------------------

--
-- Table structure for table `medicines_stock`
--

CREATE TABLE `medicines_stock` (
  `ID` int(11) NOT NULL,
  `NAME` varchar(100) NOT NULL,
  `BATCH_ID` varchar(20) NOT NULL,
  `EXPIRY_DATE` date DEFAULT NULL,
  `QUANTITY` int(11) NOT NULL,
  `MRP` double NOT NULL,
  `RATE` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf16 COLLATE=utf16_bin;

--
-- Dumping data for table `medicines_stock`
--

INSERT INTO `medicines_stock` (`ID`, `NAME`, `BATCH_ID`, `EXPIRY_DATE`, `QUANTITY`, `MRP`, `RATE`) VALUES
(13, 'Crosin', 'batch2024', '0000-00-00', 10, 100, 95),
(8, 'eh', 'batch2024', '2025-05-15', 0, 100, 90),
(18, 'dolo', 'batch2024', '2025-05-28', 188, 200, 190),
(9, 'dolo', 'batch2024', '0000-00-00', -2, 100, 95);

-- --------------------------------------------------------

--
-- Table structure for table `purchases`
--

CREATE TABLE `purchases` (
  `SUPPLIER_NAME` varchar(100) NOT NULL,
  `INVOICE_NUMBER` int(11) NOT NULL,
  `VOUCHER_NUMBER` int(11) NOT NULL,
  `PURCHASE_DATE` varchar(10) NOT NULL,
  `TOTAL_AMOUNT` double NOT NULL,
  `PAYMENT_STATUS` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf16 COLLATE=utf16_bin;

--
-- Dumping data for table `purchases`
--

INSERT INTO `purchases` (`SUPPLIER_NAME`, `INVOICE_NUMBER`, `VOUCHER_NUMBER`, `PURCHASE_DATE`, `TOTAL_AMOUNT`, `PAYMENT_STATUS`) VALUES
('Power', 1015, 9, '2025-05-04', 135, 'paid'),
('power', 140, 14, '2025-05-04', 100, 'paid'),
('power', 1025, 20, '2025-05-06', 104, 'paid'),
('fda', 4500, 21, '2025-05-07', 107, 'paid'),
('power', 1111, 22, '2025-05-08', 1000, 'paid'),
('power', 1452, 23, '2025-05-09', 9500, 'due'),
('rakshith', 1234, 24, '2025-05-09', 95, 'paid'),
('Radha', 1015, 25, '2025-05-09', 950, 'paid');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `ID` int(11) NOT NULL,
  `NAME` varchar(100) NOT NULL,
  `EMAIL` varchar(100) NOT NULL,
  `CONTACT_NUMBER` varchar(10) NOT NULL,
  `ADDRESS` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf16 COLLATE=utf16_bin;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`ID`, `NAME`, `EMAIL`, `CONTACT_NUMBER`, `ADDRESS`) VALUES
(4, 'fda', 'shreesha.kalkur123@gmail.com', '0789456132', 'asvsa'),
(5, 'fda', 'shreesha.kalkur123@gmail.com', '0789456132', 'asvsa'),
(6, 'fda', 'shreesha.kalkur123@gmail.com', '0789456132', 'asvsa'),
(7, 'fda', 'shreesha.kalkur123@gmail.com', '0789456132', 'asvsa'),
(8, 'fda', 'shreesha.kalkur123@gmail.com', '0789456132', 'asvsa'),
(9, 'fda', 'shreesha.kalkur123@gmail.com', '0789456132', 'dqv'),
(11, 'rakshith', 'rakshith@gmail.com', '1234567890', 'sasthana'),
(12, 'Radha', 'radhamedical@gamil.com', '0123456789', 'udupi');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`ID`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`INVOICE_ID`),
  ADD KEY `CUSTOMER_ID` (`CUSTOMER_ID`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`INVOICE_ITEM_ID`),
  ADD KEY `INVOICE_ID` (`INVOICE_ID`);

--
-- Indexes for table `medicines`
--
ALTER TABLE `medicines`
  ADD PRIMARY KEY (`ID`);

--
-- Indexes for table `medicines_stock`
--
ALTER TABLE `medicines_stock`
  ADD KEY `ID` (`ID`);

--
-- Indexes for table `purchases`
--
ALTER TABLE `purchases`
  ADD PRIMARY KEY (`VOUCHER_NUMBER`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`ID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `INVOICE_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `INVOICE_ITEM_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `medicines`
--
ALTER TABLE `medicines`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `purchases`
--
ALTER TABLE `purchases`
  MODIFY `VOUCHER_NUMBER` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`CUSTOMER_ID`) REFERENCES `customer` (`ID`) ON DELETE CASCADE;

--
-- Constraints for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD CONSTRAINT `invoice_items_ibfk_1` FOREIGN KEY (`INVOICE_ID`) REFERENCES `invoices` (`INVOICE_ID`) ON DELETE CASCADE;

--
-- Constraints for table `medicines_stock`
--
ALTER TABLE `medicines_stock`
  ADD CONSTRAINT `medicines_stock_ibfk_1` FOREIGN KEY (`ID`) REFERENCES `medicines` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
