-- Cloudflare D1 (SQLite) Schema & Seed Data for Client Management System
-- Converted from MySQL clientmsdb.sql

CREATE TABLE IF NOT EXISTS `tbladmin` (
  `ID` INTEGER PRIMARY KEY AUTOINCREMENT,
  `AdminName` TEXT DEFAULT NULL,
  `UserName` TEXT DEFAULT NULL,
  `MobileNumber` INTEGER DEFAULT NULL,
  `Email` TEXT DEFAULT NULL,
  `Password` TEXT DEFAULT NULL,
  `AdminRegdate` TEXT DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO `tbladmin` (`ID`, `AdminName`, `UserName`, `MobileNumber`, `Email`, `Password`, `AdminRegdate`) VALUES
(1, 'Admin', 'admin', 8979555562, 'admin@gmail.com', '21232f297a57a5a743894a0e4a801fc3', '2019-10-21 07:01:36');

CREATE TABLE IF NOT EXISTS `tblclient` (
  `ID` INTEGER PRIMARY KEY AUTOINCREMENT,
  `AccountID` INTEGER DEFAULT NULL,
  `AccountType` TEXT DEFAULT NULL,
  `ContactName` TEXT DEFAULT NULL,
  `CompanyName` TEXT DEFAULT NULL,
  `Address` TEXT DEFAULT NULL,
  `City` TEXT DEFAULT NULL,
  `State` TEXT DEFAULT NULL,
  `ZipCode` INTEGER DEFAULT NULL,
  `Workphnumber` INTEGER DEFAULT NULL,
  `Cellphnumber` INTEGER DEFAULT NULL,
  `Otherphnumber` INTEGER DEFAULT NULL,
  `Email` TEXT DEFAULT NULL,
  `WebsiteAddress` TEXT DEFAULT NULL,
  `Notes` TEXT,
  `Password` TEXT NOT NULL,
  `CreationDate` TEXT DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO `tblclient` (`ID`, `AccountID`, `AccountType`, `ContactName`, `CompanyName`, `Address`, `City`, `State`, `ZipCode`, `Workphnumber`, `Cellphnumber`, `Otherphnumber`, `Email`, `WebsiteAddress`, `Notes`, `Password`, `CreationDate`) VALUES
(7, 699145729, 'Active Account', 'Poging Bata', 'Samsung', 'manila', 'Zamboange', 'Pagadian', 102, 8993399393, 999393939, 994949388, 'BatangPogi@gmail.com', 'Tigbao Zamboanga Del Sur', 'Batang Pogi', '21232f297a57a5a743894a0e4a801fc3', '2020-05-02 05:50:42');

CREATE TABLE IF NOT EXISTS `tblinvoice` (
  `ID` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Userid` INTEGER DEFAULT NULL,
  `ServiceId` INTEGER DEFAULT NULL,
  `BillingId` TEXT DEFAULT NULL,
  `PostingDate` TEXT DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO `tblinvoice` (`ID`, `Userid`, `ServiceId`, `BillingId`, `PostingDate`) VALUES
(1, 2, 2, '135792633', '2019-10-22 11:51:43'),
(2, 2, 3, '135792633', '2019-10-22 11:51:43'),
(3, 1, 4, '899898097', '2019-10-23 04:20:40'),
(4, 1, 6, '899898097', '2019-10-23 04:20:40'),
(5, 4, 1, '159659268', '2019-10-23 07:16:45'),
(6, 4, 2, '159659268', '2019-10-23 07:16:45'),
(7, 4, 3, '159659268', '2019-10-23 07:16:45'),
(8, 1, 1, '729070812', '2019-10-24 06:56:11'),
(9, 1, 2, '729070812', '2019-10-24 06:56:12'),
(10, 1, 4, '369333569', '2019-10-24 06:56:36'),
(11, 1, 5, '369333569', '2019-10-24 06:56:36'),
(12, 1, 1, '248174650', '2019-10-24 07:09:12'),
(13, 1, 2, '248174650', '2019-10-24 07:09:12'),
(14, 1, 1, '818388032', '2019-11-18 03:46:54'),
(15, 1, 2, '818388032', '2019-11-18 03:46:54'),
(16, 1, 2, '385373479', '2019-11-26 05:04:51'),
(17, 1, 3, '385373479', '2019-11-26 05:04:51'),
(18, 1, 9, '467109949', '2019-11-26 17:53:27'),
(19, 1, 10, '467109949', '2019-11-26 17:53:27'),
(20, 6, 1, '847895377', '2019-11-27 16:00:56'),
(21, 6, 3, '847895377', '2019-11-27 16:00:56'),
(22, 6, 8, '847895377', '2019-11-27 16:00:56'),
(23, 6, 9, '847895377', '2019-11-27 16:00:56');

CREATE TABLE IF NOT EXISTS `tblpage` (
  `ID` INTEGER PRIMARY KEY AUTOINCREMENT,
  `PageType` TEXT DEFAULT NULL,
  `PageTitle` TEXT DEFAULT NULL,
  `PageDescription` TEXT,
  `Email` TEXT DEFAULT NULL,
  `MobileNumber` INTEGER DEFAULT NULL,
  `UpdationDate` TEXT DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO `tblpage` (`ID`, `PageType`, `PageTitle`, `PageDescription`, `Email`, `MobileNumber`, `UpdationDate`) VALUES
(1, 'aboutus', 'About Us', 'bghjgjhg', NULL, NULL, '2019-10-24 07:54:52'),
(2, 'contactus', 'Contact Us', 'D-204, Hole Town South West,Delhi-110096,India', 'info@gmail.com', 8529631237, '2019-10-24 07:56:56');

CREATE TABLE IF NOT EXISTS `tblservices` (
  `ID` INTEGER PRIMARY KEY AUTOINCREMENT,
  `ServiceName` TEXT DEFAULT NULL,
  `ServicePrice` REAL DEFAULT NULL,
  `CreationDate` TEXT DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO `tblservices` (`ID`, `ServiceName`, `ServicePrice`, `CreationDate`) VALUES
(1, 'Website Developments', 121, '2019-10-22 13:42:29'),
(10, 'Web Development', 356, '2019-11-26 05:02:54'),
(12, 'Samsung', 1000, '2020-05-02 05:43:34');
