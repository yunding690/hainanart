-- ============================================================
-- 海南三亚文化艺术品交易中心 - 数据库初始化脚本
-- 数据库名：hnart
-- 字符集：utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS `hnart`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hnart`;

-- 管理员表
CREATE TABLE IF NOT EXISTS `admin` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 站点配置表
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `cfg_key` VARCHAR(100) NOT NULL UNIQUE,
  `cfg_value` TEXT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 轮播图表
CREATE TABLE IF NOT EXISTS `banners` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `subtitle` VARCHAR(300) DEFAULT NULL,
  `image` VARCHAR(500) NOT NULL,
  `link` VARCHAR(500) DEFAULT NULL,
  `sort_order` INT UNSIGNED DEFAULT 0,
  `status` TINYINT UNSIGNED DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 公告表
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `type` VARCHAR(50) DEFAULT 'notice',
  `type_label` VARCHAR(50) DEFAULT '通知',
  `date` VARCHAR(50) DEFAULT NULL,
  `summary` TEXT,
  `cover` VARCHAR(500) DEFAULT NULL,
  `detail_image` VARCHAR(500) DEFAULT NULL,
  `link` VARCHAR(500) DEFAULT NULL,
  `status` TINYINT UNSIGNED DEFAULT 1,
  `sort_order` INT UNSIGNED DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 首页统计数字表
CREATE TABLE IF NOT EXISTS `stats` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `label` VARCHAR(100) NOT NULL,
  `value` VARCHAR(100) NOT NULL,
  `icon` VARCHAR(100) DEFAULT NULL,
  `sort_order` INT UNSIGNED DEFAULT 0,
  `status` TINYINT UNSIGNED DEFAULT 1,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 展览表
CREATE TABLE IF NOT EXISTS `exhibitions` (
  `id` VARCHAR(50) NOT NULL PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `cover` VARCHAR(500) NOT NULL,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `location` VARCHAR(300) DEFAULT NULL,
  `status` VARCHAR(50) DEFAULT 'upcoming',
  `status_label` VARCHAR(100) DEFAULT '火热筹备中',
  `description` TEXT,
  `estimated_revenue` VARCHAR(200) DEFAULT NULL,
  `sort_order` INT UNSIGNED DEFAULT 0,
  `status_flag` TINYINT UNSIGNED DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 馆藏品表
CREATE TABLE IF NOT EXISTS `collections` (
  `id` VARCHAR(50) NOT NULL PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL,
  `exhibition_id` VARCHAR(50) DEFAULT NULL,
  `category` VARCHAR(100) NOT NULL,
  `image` VARCHAR(500) NOT NULL,
  `dimensions` VARCHAR(200) DEFAULT NULL,
  `entry_time` DATE DEFAULT NULL,
  `entry_hash` VARCHAR(128) DEFAULT NULL,
  `estimated_price` VARCHAR(100) DEFAULT NULL,
  `price` VARCHAR(100) DEFAULT NULL,
  `appraisal_status` VARCHAR(50) DEFAULT 'none',
  `exhibition_status` VARCHAR(50) DEFAULT 'stored',
  `auction_status` VARCHAR(50) DEFAULT 'not',
  `description` TEXT,
  `owner_user_id` INT UNSIGNED DEFAULT NULL,
  `sort_order` INT UNSIGNED DEFAULT 0,
  `status` TINYINT UNSIGNED DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_exhibition_id` (`exhibition_id`),
  INDEX `idx_category` (`category`),
  INDEX `idx_appraisal_status` (`appraisal_status`),
  INDEX `idx_owner_user_id` (`owner_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 合作拍卖行表
CREATE TABLE IF NOT EXISTS `auction_houses` (
  `id` VARCHAR(50) NOT NULL PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL,
  `logo` VARCHAR(500) DEFAULT NULL,
  `description` VARCHAR(500) DEFAULT NULL,
  `specialty` VARCHAR(500) DEFAULT NULL,
  `sort_order` INT UNSIGNED DEFAULT 0,
  `status` TINYINT UNSIGNED DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 合作伙伴表
CREATE TABLE IF NOT EXISTS `partners` (
  `id` VARCHAR(50) NOT NULL PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL,
  `logo` VARCHAR(500) DEFAULT NULL,
  `type` VARCHAR(100) DEFAULT NULL,
  `sort_order` INT UNSIGNED DEFAULT 0,
  `status` TINYINT UNSIGNED DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 前端用户表
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mobile` VARCHAR(20) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `name` VARCHAR(50) DEFAULT NULL,
  `avatar` VARCHAR(500) DEFAULT NULL,
  `balance` DECIMAL(12,2) DEFAULT 0.00,
  `status` TINYINT UNSIGNED DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 鉴定申请表
CREATE TABLE IF NOT EXISTS `appraisal_applications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `applicant_name` VARCHAR(50) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `id_card` VARCHAR(50) DEFAULT NULL,
  `item_name` VARCHAR(200) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `images` TEXT,
  `status` VARCHAR(50) DEFAULT 'pending_review',
  `admin_note` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 上拍申请表
CREATE TABLE IF NOT EXISTS `auction_applications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `applicant_name` VARCHAR(50) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `auction_house` VARCHAR(200) NOT NULL,
  `item_name` VARCHAR(200) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `reserve_price` VARCHAR(100) DEFAULT NULL,
  `cert_no` VARCHAR(100) DEFAULT NULL,
  `description` TEXT,
  `images` TEXT,
  `status` VARCHAR(50) DEFAULT 'pending_review',
  `admin_note` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 参展申请表
CREATE TABLE IF NOT EXISTS `exhibition_applications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `applicant_name` VARCHAR(50) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `exhibition_id` VARCHAR(50) NOT NULL,
  `exhibition_title` VARCHAR(200) DEFAULT NULL,
  `item_name` VARCHAR(200) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `cert_no` VARCHAR(100) DEFAULT NULL,
  `description` TEXT,
  `images` TEXT,
  `status` VARCHAR(50) DEFAULT 'pending_review',
  `admin_note` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_exhibition_id` (`exhibition_id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 在线留言/联系客服表
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(50) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `content` TEXT NOT NULL,
  `status` VARCHAR(50) DEFAULT 'unread',
  `admin_reply` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 客服会话消息表（实时咨询）

-- 客服分类表
CREATE TABLE IF NOT EXISTS `chat_categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL COMMENT '分类名称',
  `sort_order` INT UNSIGNED DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chat_sessions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `collection_id` VARCHAR(50) DEFAULT NULL,
  `category_id` INT UNSIGNED DEFAULT NULL COMMENT '所属分类ID',
  `pinned` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '是否置顶 1=置顶',
  `remark` VARCHAR(100) DEFAULT NULL COMMENT '客服备注，仅后台可见',
  `status` VARCHAR(50) DEFAULT 'open',
  `last_message_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `session_id` INT UNSIGNED NOT NULL,
  `sender_type` VARCHAR(20) NOT NULL,
  `msg_type` VARCHAR(20) DEFAULT 'text' COMMENT '消息类型：text 文字/image 图片/card 藏品卡片',
  `message` TEXT NOT NULL COMMENT '文本内容或图片/卡片的描述文本',
  `extra` TEXT DEFAULT NULL COMMENT '扩展信息 JSON：图片 URL、藏品卡片字段等',
  `is_read` TINYINT UNSIGNED DEFAULT 0,
  `is_recalled` TINYINT UNSIGNED DEFAULT 0 COMMENT '是否已撤回',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_session_id` (`session_id`),
  INDEX `idx_is_read` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 用户提现申请表
CREATE TABLE IF NOT EXISTS `withdrawals` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `real_name` VARCHAR(50) DEFAULT NULL,
  `bank_name` VARCHAR(100) DEFAULT NULL,
  `bank_account` VARCHAR(100) DEFAULT NULL,
  `status` VARCHAR(50) DEFAULT 'pending',
  `admin_note` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 总藏品表（与用户藏品库分离，可同步至馆藏品）
CREATE TABLE IF NOT EXISTS `all_collections` (
  `id` VARCHAR(50) NOT NULL PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL,
  `exhibition_id` VARCHAR(50) DEFAULT NULL,
  `category` VARCHAR(100) DEFAULT NULL,
  `image` VARCHAR(500) DEFAULT NULL,
  `dimensions` VARCHAR(200) DEFAULT NULL,
  `entry_time` DATE DEFAULT NULL,
  `entry_hash` VARCHAR(128) DEFAULT NULL,
  `estimated_price` VARCHAR(100) DEFAULT NULL,
  `price` VARCHAR(100) DEFAULT NULL,
  `appraisal_status` VARCHAR(50) DEFAULT 'none',
  `exhibition_status` VARCHAR(50) DEFAULT 'stored',
  `auction_status` VARCHAR(50) DEFAULT 'not',
  `global_appraisal_status` VARCHAR(50) DEFAULT 'none' COMMENT '总藏品全局鉴定状态，用于总编号查询展示',
  `global_exhibition_status` VARCHAR(50) DEFAULT 'stored' COMMENT '总藏品全局参展状态，用于总编号查询展示',
  `global_auction_status` VARCHAR(50) DEFAULT 'not' COMMENT '总藏品全局上拍状态，用于总编号查询展示',
  `description` TEXT,
  `owner_user_id` INT UNSIGNED DEFAULT NULL,
  `sync_to_collections` TINYINT UNSIGNED DEFAULT 0,
  `status` TINYINT UNSIGNED DEFAULT 1,
  `sort_order` INT UNSIGNED DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_category` (`category`),
  INDEX `idx_exhibition_id` (`exhibition_id`),
  INDEX `idx_appraisal_status` (`appraisal_status`),
  INDEX `idx_owner_user_id` (`owner_user_id`),
  INDEX `idx_sync_to_collections` (`sync_to_collections`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 藏品与用户多对多关联表
CREATE TABLE IF NOT EXISTS `user_collection_relations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `collection_id` VARCHAR(50) NOT NULL,
  `unique_no` VARCHAR(20) DEFAULT NULL UNIQUE,
  `appraisal_status` VARCHAR(50) DEFAULT NULL COMMENT '管理员设置的该用户持有鉴定状态，优先于申请记录',
  `auction_status` VARCHAR(50) DEFAULT NULL COMMENT '管理员设置的该用户持有上拍状态，优先于申请记录',
  `exhibition_status` VARCHAR(50) DEFAULT NULL COMMENT '管理员设置的该用户持有参展状态，优先于申请记录',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `idx_user_collection` (`user_id`, `collection_id`),
  UNIQUE KEY `idx_unique_no` (`unique_no`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_collection_id` (`collection_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 迁移：若已部署数据库缺少以下字段，请手动执行以下语句
-- ALTER TABLE `user_collection_relations`
--   ADD COLUMN `unique_no` VARCHAR(20) DEFAULT NULL UNIQUE AFTER `collection_id`,
--   ADD COLUMN `appraisal_status` VARCHAR(50) DEFAULT NULL COMMENT '管理员设置的该用户持有鉴定状态，优先于申请记录' AFTER `unique_no`,
--   ADD COLUMN `auction_status` VARCHAR(50) DEFAULT NULL COMMENT '管理员设置的该用户持有上拍状态，优先于申请记录' AFTER `appraisal_status`,
--   ADD COLUMN `exhibition_status` VARCHAR(50) DEFAULT NULL COMMENT '管理员设置的该用户持有参展状态，优先于申请记录' AFTER `auction_status`;

-- 文件/上传记录表
CREATE TABLE IF NOT EXISTS `uploads` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `table_name` VARCHAR(50) DEFAULT NULL,
  `record_id` VARCHAR(100) DEFAULT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_name` VARCHAR(500) DEFAULT NULL,
  `file_type` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 默认管理员：admin / admin123
-- 生产环境请登录后立即修改密码
INSERT INTO `admin` (`username`, `password`) VALUES
('admin', '$2y$10$7JjzJQPm3xGz.eL5zX9Q.eGz5fX3X3X3X3X3X3X3X3X3X3X3X3X');
-- 注意：上面的密码为占位符，请在首次登录前运行以下 UPDATE 语句生成真实密码哈希（或参考 PHP password_hash 生成）：
-- UPDATE admin SET password = '$2y$10$...' WHERE username = 'admin';

-- 默认站点配置
INSERT INTO `settings` (`cfg_key`, `cfg_value`) VALUES
('site_name', '三亚文化艺术品交易中心'),
('site_title', '海南三亚文化艺术品交易中心'),
('site_subtitle', 'Hainan Sanya Art Center'),
('service_phone', '0898-8888-8888'),
('service_address', '海南省三亚市吉阳区三亚中央商务区 太平金融产业港2号楼'),
('service_email', 'contact@hainanartcenter.com'),
('wechat', '三亚文化艺术品交易中心'),
('icp', '琼ICP备XXXXXXXX号'),
('copyright', '海南三亚文化艺术品交易中心 版权所有'),
('appraisal_daily_limit', '3'),
('appraisal_weekly_limit', '10');

-- 默认首页统计
INSERT INTO `stats` (`label`, `value`, `icon`, `sort_order`) VALUES
('馆藏藏品', '1280', 'archive', 1),
('累计展览', '360', 'calendar', 2),
('成功举办拍卖', '48', 'hammer', 3),
('合作机构', '12', 'users', 4);

-- ============================================================
-- 以下数据来自原静态 data.js，可在后台继续维护
-- ============================================================

INSERT INTO `banners` (`title`, `subtitle`, `image`, `link`, `sort_order`) VALUES
('传承千年文化', '汇聚天下珍宝，品鉴艺术之美', 'images/lbt1.jpg', 'pages/exhibition.html', 1),
('海南自贸港', '打造国际一流文物艺术品交易中心', 'images/lbt2.jpg', 'index.html', 2),
('专业鉴定', '权威专家团队，为您藏品保驾护航', 'images/lbt3.jpg', 'pages/appraisal.html', 3);

INSERT INTO `announcements` (`title`, `type`, `type_label`, `date`, `summary`, `cover`, `detail_image`, `link`, `sort_order`) VALUES
('海文交2026年新春寄语', 'notice', '通知', '02-06/2026', '律回春晖渐，万象始更新。值此新春佳节，海文交向各级政府部门、全体交易商、合作机构致以诚挚问候与美好祝。', 'images/ggfm.png', 'images/ggnr.png', 'pages/announcement.html', 1);

INSERT INTO `exhibitions` (`id`, `title`, `cover`, `start_date`, `end_date`, `location`, `status`, `status_label`, `description`, `estimated_revenue`, `sort_order`) VALUES
('e1', '2026海南自贸港国际艺术展', 'https://images.unsplash.com/photo-1518998053901-5348d3961a04?w=600&auto=format&fit=crop', '2026-06-01', '2026-08-31', '三亚CBD艺术中心 A馆', 'ongoing', '正在展览', '汇集国内外名家书画、现代雕塑、装置艺术等精品。', '', 1),
('e2', '中国古代瓷器精品展', 'https://images.unsplash.com/photo-1610128115497-6f42890c6049?w=600&auto=format&fit=crop', '2026-09-15', '2026-11-30', '三亚CBD艺术中心 B馆', 'upcoming', '火热筹备中', '展出宋元明清各时期官窑瓷器，包括汝窑、官窑、哥窑、定窑等。', '预估收益：50万-200万元/件', 2),
('e3', '海南沉香文化特展', 'https://images.unsplash.com/photo-1582793988951-9aed5509eb97?w=600&auto=format&fit=crop', '2026-05-01', '2026-06-30', '三亚山海砗磲博物馆', 'ongoing', '正在展览', '展示海南沉香文化，从香料到艺术的千年传承。', '', 3),
('e4', '近现代名家书画回顾展', 'https://images.unsplash.com/photo-1541963463532-d68292c34b19?w=600&auto=format&fit=crop', '2026-04-01', '2026-05-31', '三亚CBD艺术中心 A馆', 'ended', '已结束', '齐白石、徐悲鸿、张大千等近现代名家真迹回顾。', '', 4),
('e5', '黎苗文化非遗艺术展', 'https://images.unsplash.com/photo-1601058268499-e5269a50a92a?w=600&auto=format&fit=crop', '2026-10-01', '2026-12-15', '三亚CBD艺术中心 C馆', 'upcoming', '火热筹备中', '黎锦、藤编、黎陶等海南非遗艺术精品展示。', '预估收益：30万-150万元/件', 5),
('e6', '2025迎新春文物艺术品展', 'https://images.unsplash.com/photo-1578321272176-b7bbc0679853?w=600&auto=format&fit=crop', '2025-01-18', '2025-02-16', '三亚太平金融产业港', 'ended', '已结束', '展出名家书画244幅、玉器273件、瓷器70余件。', '', 6),
('e7', '丝绸之路文物交流展', 'https://images.unsplash.com/photo-1544531586-fde5298cdd40?w=600&auto=format&fit=crop', '2026-11-01', '2027-01-15', '三亚CBD艺术中心 D馆', 'upcoming', '火热筹备中', '汇集丝绸之路沿线国家珍贵文物，见证东西方文明交融。', '预估收益：80万-300万元/件', 7),
('e8', '明清宫廷御用品特展', 'https://images.unsplash.com/photo-1578662996442-48f60103c96f?w=600&auto=format&fit=crop', '2026-03-01', '2026-04-30', '三亚CBD艺术中心 A馆', 'ended', '已结束', '展出明清宫廷御用瓷器、玉器、金银器等宫廷珍品。', '', 8);

INSERT INTO `collections` (`id`, `name`, `exhibition_id`, `category`, `image`, `dimensions`, `entry_time`, `entry_hash`, `estimated_price`, `price`, `appraisal_status`, `exhibition_status`, `auction_status`, `description`, `sort_order`) VALUES
('HN-2026-001', '清代青花缠枝莲纹瓶', 'e2', '瓷器', 'https://images.unsplash.com/photo-1610128115497-6f42890c6049?w=400&auto=format&fit=crop', '高 42cm · 口径 12cm', '2025-11-06', 'NOQ6aDBeNOf0YVo5imQ8RHXupDXrYxOcgYxfLB1jHwn7gQwIQ0E2qeZFscD7CeaV', '¥ 200,000', '¥ 166,644', 'passed', 'stored', 'not', '清代乾隆年间官窑作品，胎质细腻，釉色莹润。', 1),
('HN-2026-002', '齐白石《虾趣图》', 'e4', '书画', 'https://images.unsplash.com/photo-1541963463532-d68292c34b19?w=400&auto=format&fit=crop', '纵 68cm · 横 136cm', '2026-06-10', 'IZBd7S0bf45rjU6fzEBSja44nENA6rS847h4UpTZGEWojcgnJDvqHv7SptRj02v2', '¥ 600,000', '¥ 490,019', 'passed', 'displayed', 'auctioned', '齐白石晚年精品，笔墨苍劲，虾趣盎然。', 2),
('HN-2026-003', '明代和田玉龙纹佩', 'e8', '玉器', 'https://images.unsplash.com/photo-1612817288484-6f916006741a?w=400&auto=format&fit=crop', '直径 4.5cm', '2025-12-26', 'i7mbc0biXV59ECQOXU43Xbi4rrbG62oLVlcHD7mebwrbeKac92LE5D2CTpR3ju8x', '¥ 250,000', '¥ 196,820', 'passed', 'stored', 'not', '明代宫廷玉器，雕工精湛，玉质温润如脂。', 3),
('HN-2026-004', '海南黄花梨圈椅', 'e6', '杂项', 'https://images.unsplash.com/photo-1503602642458-232111445657?w=400&auto=format&fit=crop', '高 95cm · 宽 60cm · 深 45cm', '2026-04-18', 'C2voXvyatuplmsruPfp3feYrT5Gb4BxWZ1xgRLRRAZS4fzYooFoxQMX6RCTuw5m2', '¥ 220,000', '¥ 197,824', 'pending', 'stored', 'not', '清代海南黄花梨家具，纹理细腻，包浆自然。', 4),
('HN-2026-005', '宋代汝窑天青釉盘', 'e2', '瓷器', 'https://images.unsplash.com/photo-1578662996442-48f60103c96f?w=400&auto=format&fit=crop', '高 35cm · 底径 15cm', '2025-11-29', 'OpqA3URd1RVMcRyVoxvUZmZ2CU1HGPXdWz931jyq98bcD3kx8f8lNBrlBf9WCZ8a', '¥ 550,000', '¥ 443,657', 'passed', 'displayed', 'auctioned', '传世汝窑精品，雨过天青，釉色绝美。', 5),
('HN-2026-006', '张大千《泼彩山水》', 'e4', '书画', 'https://images.unsplash.com/photo-1579783902614-a3fb3927b6a5?w=400&auto=format&fit=crop', '纵 85cm · 横 40cm', '2026-06-04', 'Im3W3kQgOJ34k9qwQNNen5vpgc5Xkf6vWOqHBHobX2nxaZLGnlKupmn6RQ88YDcW', '¥ 900,000', '¥ 761,577', 'passed', 'stored', 'not', '张大千晚期泼彩代表作，色彩绚烂，意境深远。', 6),
('HN-2026-007', '清代翡翠观音像', 'e8', '玉器', 'https://images.unsplash.com/photo-1605000797499-95a51c5269ae?w=400&auto=format&fit=crop', '长 8cm · 宽 5cm · 厚 1.2cm', '2026-06-12', 'mxJvBOjMg0btPLF1u99EM1S26gk30Y8IN5Fd6rMElIWwhaphLRj4pPt3pY7Jlh0f', '¥ 350,000', '¥ 286,736', 'none', 'stored', 'not', '冰种翡翠雕刻，工艺精湛，开脸慈祥。', 7),
('HN-2026-008', '元代钧窑玫瑰紫斑碗', 'e2', '瓷器', 'https://images.unsplash.com/photo-1610128115497-6f42890c6049?w=400&auto=format&fit=crop', '高 35cm · 底径 15cm', '2026-06-07', 'gGHlds5DoEWYy13oPBx3JAQgSk28ZZjPZ0oEuM2X3l62hcjbx36OlXMvL3Bt9bOT', '¥ 580,000', '¥ 455,055', 'passed', 'displayed', 'not', '钧窑天青釉配玫瑰紫斑，入窑一色出窑万彩。', 8),
('HN-2026-009', '当代抽象油画《海之韵》', 'e1', '油画', 'https://images.unsplash.com/photo-1549887534-1541e9326642?w=400&auto=format&fit=crop', '60cm × 60cm', '2026-04-08', 'iVnnXIbHe966LbiN3PJcw6RZsMt9AFyxJVmsffwK735OIkWluMQtR8kSpV2U2YCX', '¥ 240,000', '¥ 184,804', 'passed', 'displayed', 'not', '以海南海洋文化为灵感的当代抽象油画，色彩明快。', 9),
('HN-2026-010', '海南沉香木雕观音', 'e3', '沉香', 'https://images.unsplash.com/photo-1582793988951-9aed5509eb97?w=400&auto=format&fit=crop', '高 25cm · 宽 12cm · 厚 8cm', '2025-11-09', 'qMQgemYzbjcLb3ZF9Fegouacwk6h6B8cjQJtENC773PFcQE4VToPbSAw6f7Sth8X', '¥ 130,000', '¥ 105,001', 'passed', 'displayed', 'not', '海南天然沉香雕刻，香气醇厚，雕工细腻。', 10),
('HN-2026-011', '黎族龙被织锦', 'e5', '织绣', 'https://images.unsplash.com/photo-1601058268499-e5269a50a92a?w=400&auto=format&fit=crop', '长 150cm · 宽 90cm', '2026-06-08', '0JTuBL8L081bNjK1WkvAVqWKCFhKL0JMn4dcifwjmDhkjZkDxb15gyNHrJ0C3IlY', '¥ 70,000', '¥ 58,480', 'passed', 'stored', 'not', '黎族传统龙被织锦，图案精美，工艺独特。', 11),
('HN-2026-012', '波斯萨珊王朝银币', 'e7', '钱币', 'https://images.unsplash.com/photo-1544531586-fde5298cdd40?w=400&auto=format&fit=crop', '直径 2.5cm · 厚 0.15cm', '2026-01-06', 'ryG73YYCrt34laRplJsSPCmmZ5nR6ZaTiQ4XkU20V0dXwGSI49ECNWeQJ68LcyeP', '¥ 45,000', '¥ 34,258', 'passed', 'stored', 'not', '丝绸之路沿线流通的波斯银币，保存完好。', 12);

INSERT INTO `auction_houses` (`id`, `name`, `logo`, `description`, `specialty`, `sort_order`) VALUES
('ah1', '中国嘉德', 'images/jiade.jpg', '国内顶级艺术品拍卖平台', '书画,古董,珠宝', 1),
('ah2', '北京保利', 'https://images.unsplash.com/photo-1544531586-fde5298cdd40?w=400&auto=format&fit=crop', '中国领先的综合性拍卖公司', '书画,瓷器,玉器', 2),
('ah3', '西泠印社', 'images/xiling.jpg', '江南文化艺术品拍卖龙头', '书画,篆刻,古籍', 3),
('ah4', '北京荣宝', 'images/rongbao.jpg', '荣宝斋控股的百年品牌拍卖', '书画,文房,古籍', 4),
('ah5', '上海匡时', 'images/kuangshi.png', '匡时国际旗下专业拍卖行', '瓷器,玉器,钱币', 5),
('ah6', '华艺国际', 'images/huayiguoji.png', '华南地区拍卖行业龙头', '书画,油画,古董', 6),
('ah7', '北京翰海', 'images/hanhai.jpg', '国内最早成立的拍卖企业之一', '瓷器,玉器,杂项', 7);

INSERT INTO `partners` (`id`, `name`, `logo`, `type`, `sort_order`) VALUES
('p1', '中国文物交流中心', 'images/zgwwjlzx.jpg', '文化机构', 1),
('p2', '中国博物馆协会', 'images/zgbwgxh.jpg', '行业协会', 2),
('p3', '中国博协非国有博物馆专业委员会', 'images/zgbxfgybwgzywyh.jpg', '行业协会', 3),
('p4', '中国收藏家协会', 'images/zgscjxh.jpg', '行业协会', 4),
('p5', '中国民营文化产业商会', 'images/zgmywhcysh.jpg', '文化企业', 5),
('p6', '大唐西市文化产业集团', 'images/dtxswhcyjt.jpg', '文化企业', 6),
('p7', '丝绸之路国际总商会', 'images/sczlgjzsh.jpg', '国际商会', 7),
('p8', '中国拍卖行业协会', 'images/zgpmhyxh.jpg', '行业协会', 8),
('p9', '圣轩艺术服务', 'images/sxysfw.jpg', '艺术服务', 9);
