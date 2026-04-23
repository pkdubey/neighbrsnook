# Near By Module - Technical Documentation (Updated)

## Database Schema - Normalized Design

```sql
-- Categories table
CREATE TABLE nearby_business_categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    icon VARCHAR(255) NULL,
    synonyms TEXT NULL, -- JSON array of synonyms/search terms
    description TEXT NULL,
    status BOOLEAN DEFAULT TRUE,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL,
    FOREIGN KEY (updated_by) REFERENCES admins(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_name (name)
);

-- Subcategories table
CREATE TABLE nearby_business_subcategories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    icon VARCHAR(255) NULL,
    synonyms TEXT NULL,
    description TEXT NULL,
    status BOOLEAN DEFAULT TRUE,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (category_id) REFERENCES nearby_business_categories(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL,
    FOREIGN KEY (updated_by) REFERENCES admins(id) ON DELETE SET NULL,
    INDEX idx_category_id (category_id),
    INDEX idx_status (status)
);

-- Nearby Businesses table (separate from existing businesses table)
CREATE TABLE nearby_businesses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    subcategory_id BIGINT UNSIGNED NULL,
    neighborhood_id BIGINT UNSIGNED NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT NULL,
    address TEXT NULL,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    phone VARCHAR(20) NULL,
    email VARCHAR(255) NULL,
    website VARCHAR(255) NULL,
    timing TEXT NULL,
    featured_image VARCHAR(255) NULL,
    status TINYINT DEFAULT 0 COMMENT '0=pending, 1=approved, 2=rejected',
    rejected TINYINT DEFAULT 0,
    active_status TINYINT DEFAULT 1,
    created_by_type ENUM('admin', 'user') DEFAULT 'user',
    approved_at TIMESTAMP NULL,
    approved_by BIGINT UNSIGNED NULL,
    rejection_reason TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES nearby_business_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (subcategory_id) REFERENCES nearby_business_subcategories(id) ON DELETE SET NULL,
    FOREIGN KEY (neighborhood_id) REFERENCES neighborhoods(id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES admins(id) ON DELETE SET NULL,
    INDEX idx_status (status, rejected),
    INDEX idx_category_id (category_id),
    INDEX idx_subcategory_id (subcategory_id),
    INDEX idx_neighborhood_id (neighborhood_id),
    INDEX idx_location (latitude, longitude),
    INDEX idx_created_by_type (created_by_type)
);

-- Business gallery images (normalized - separate table)
CREATE TABLE nearby_business_gallery_images (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (business_id) REFERENCES nearby_businesses(id) ON DELETE CASCADE,
    INDEX idx_business_id (business_id)
);

-- Business documents for verification (normalized)
CREATE TABLE nearby_business_documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    document_type ENUM('gst', 'pan', 'registration', 'license', 'other') NOT NULL,
    document_number VARCHAR(255) NULL,
    document_file VARCHAR(255) NOT NULL,
    verified BOOLEAN DEFAULT FALSE,
    verified_at TIMESTAMP NULL,
    verified_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (business_id) REFERENCES nearby_businesses(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES admins(id) ON DELETE SET NULL,
    INDEX idx_business_id (business_id),
    INDEX idx_verified (verified)
);

-- Business offers table
CREATE TABLE nearby_business_offers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    discount_type ENUM('percentage', 'fixed', 'bogo') DEFAULT 'percentage',
    discount_value DECIMAL(10,2) NULL,
    valid_from DATE NULL,
    valid_to DATE NULL,
    terms_conditions TEXT NULL,
    offer_image VARCHAR(255) NULL,
    status BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (business_id) REFERENCES nearby_businesses(id) ON DELETE CASCADE,
    INDEX idx_business_id (business_id),
    INDEX idx_validity (valid_from, valid_to),
    INDEX idx_status (status)
);

-- Business ratings table
CREATE TABLE nearby_business_ratings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    rating_value TINYINT NOT NULL CHECK (rating_value BETWEEN 1 AND 5),
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (business_id) REFERENCES nearby_businesses(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_business_rating (user_id, business_id),
    INDEX idx_business_id (business_id)
);

-- Business reviews table
CREATE TABLE nearby_business_reviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    review TEXT NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (business_id) REFERENCES nearby_businesses(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_business_review (user_id, business_id),
    INDEX idx_business_id (business_id)
);

-- 1. Modify nearby_business_documents table to support multiple document types
ALTER TABLE nearby_business_documents 
ADD COLUMN IF NOT EXISTS document_name VARCHAR(255) NULL AFTER business_id,
ADD COLUMN IF NOT EXISTS document_description TEXT NULL AFTER document_name,
ADD COLUMN IF NOT EXISTS expiry_date DATE NULL AFTER document_number,
ADD COLUMN IF NOT EXISTS is_mandatory BOOLEAN DEFAULT FALSE AFTER document_file,
ADD COLUMN IF NOT EXISTS upload_order INT DEFAULT 0 AFTER is_mandatory,
ADD COLUMN IF NOT EXISTS document_size INT NULL AFTER upload_order,
ADD COLUMN IF NOT EXISTS document_mime_type VARCHAR(100) NULL AFTER document_size,
ADD COLUMN IF NOT EXISTS uploaded_by_type ENUM('admin', 'user') DEFAULT 'user' AFTER document_mime_type,
ADD COLUMN IF NOT EXISTS uploaded_by_id BIGINT(20) UNSIGNED NULL AFTER uploaded_by_type,
ADD COLUMN IF NOT EXISTS notes TEXT NULL AFTER uploaded_by_id,
MODIFY COLUMN document_type VARCHAR(100) NOT NULL,
MODIFY COLUMN business_id BIGINT(20) UNSIGNED NOT NULL,
MODIFY COLUMN verified_by BIGINT(20) UNSIGNED NULL;

-- Create indexes
CREATE INDEX IF NOT EXISTS idx_documents_business_type ON nearby_business_documents(business_id, document_type);
CREATE INDEX IF NOT EXISTS idx_documents_uploaded_by ON nearby_business_documents(uploaded_by_type, uploaded_by_id);

-- 2. Create nearby_document_types master table
CREATE TABLE IF NOT EXISTS nearby_document_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    is_mandatory BOOLEAN DEFAULT FALSE,
    max_files INT DEFAULT 1,
    allowed_file_types VARCHAR(255) DEFAULT 'pdf,jpg,jpeg,png',
    max_file_size INT DEFAULT 5120,
    sort_order INT DEFAULT 0,
    status BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_document_types_status (status),
    INDEX idx_document_types_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Create nearby_business_menus table with correct BIGINT UNSIGNED for foreign keys
CREATE TABLE IF NOT EXISTS nearby_business_menus (
    id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT(20) UNSIGNED NOT NULL,
    category_id BIGINT(20) UNSIGNED NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10,2) NOT NULL,
    discount_price DECIMAL(10,2) NULL,
    currency VARCHAR(10) DEFAULT 'INR',
    is_vegetarian BOOLEAN DEFAULT FALSE,
    is_spicy BOOLEAN DEFAULT FALSE,
    is_popular BOOLEAN DEFAULT FALSE,
    preparation_time INT NULL,
    calories INT NULL,
    serving_size VARCHAR(50) NULL,
    menu_image VARCHAR(255) NULL,
    sort_order INT DEFAULT 0,
    status BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (business_id) REFERENCES nearby_businesses(id) ON DELETE CASCADE,
    INDEX idx_menu_business (business_id),
    INDEX idx_menu_category (category_id),
    INDEX idx_menu_status (status),
    INDEX idx_menu_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Create nearby_business_menu_categories table
CREATE TABLE IF NOT EXISTS nearby_business_menu_categories (
    id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT(20) UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    icon VARCHAR(255) NULL,
    sort_order INT DEFAULT 0,
    status BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (business_id) REFERENCES nearby_businesses(id) ON DELETE CASCADE,
    INDEX idx_menu_cat_business (business_id),
    INDEX idx_menu_cat_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Create nearby_business_rates table
CREATE TABLE IF NOT EXISTS nearby_business_rates (
    id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT(20) UNSIGNED NOT NULL,
    rate_type ENUM('hourly', 'daily', 'weekly', 'monthly', 'fixed', 'custom') NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'INR',
    min_duration INT NULL,
    max_duration INT NULL,
    is_negotiable BOOLEAN DEFAULT FALSE,
    tax_percentage DECIMAL(5,2) DEFAULT 0.00,
    service_fee DECIMAL(10,2) DEFAULT 0.00,
    additional_terms TEXT NULL,
    status BOOLEAN DEFAULT TRUE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (business_id) REFERENCES nearby_businesses(id) ON DELETE CASCADE,
    INDEX idx_rates_business (business_id),
    INDEX idx_rates_type (rate_type),
    INDEX idx_rates_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Create nearby_business_tariffs table
CREATE TABLE IF NOT EXISTS nearby_business_tariffs (
    id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT(20) UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    tariff_type ENUM('slab', 'tiered', 'dynamic', 'package') NOT NULL,
    applies_to ENUM('all', 'menu', 'service', 'product') DEFAULT 'all',
    applies_to_id BIGINT(20) UNSIGNED NULL,
    valid_from DATE NULL,
    valid_to DATE NULL,
    days_of_week VARCHAR(50) NULL,
    time_from TIME NULL,
    time_to TIME NULL,
    conditions TEXT NULL,
    status BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (business_id) REFERENCES nearby_businesses(id) ON DELETE CASCADE,
    INDEX idx_tariffs_business (business_id),
    INDEX idx_tariffs_validity (valid_from, valid_to),
    INDEX idx_tariffs_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Create nearby_business_tariff_slabs table
CREATE TABLE IF NOT EXISTS nearby_business_tariff_slabs (
    id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tariff_id BIGINT(20) UNSIGNED NOT NULL,
    min_value INT NOT NULL,
    max_value INT NOT NULL,
    rate DECIMAL(10,2) NOT NULL,
    rate_type ENUM('fixed', 'percentage', 'per_unit') DEFAULT 'fixed',
    description VARCHAR(255) NULL,
    sort_order INT DEFAULT 0,
    FOREIGN KEY (tariff_id) REFERENCES nearby_business_tariffs(id) ON DELETE CASCADE,
    INDEX idx_tariff_slabs_tariff (tariff_id),
    INDEX idx_tariff_slabs_range (min_value, max_value)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Modify nearby_business_offers table
ALTER TABLE nearby_business_offers 
ADD COLUMN IF NOT EXISTS offer_type ENUM('discount', 'bogo', 'combo', 'seasonal', 'membership', 'referral') DEFAULT 'discount' AFTER business_id,
ADD COLUMN IF NOT EXISTS offer_code VARCHAR(50) NULL UNIQUE AFTER offer_type,
ADD COLUMN IF NOT EXISTS usage_limit INT NULL AFTER offer_code,
ADD COLUMN IF NOT EXISTS per_user_limit INT NULL AFTER usage_limit,
ADD COLUMN IF NOT EXISTS used_count INT DEFAULT 0 AFTER per_user_limit,
ADD COLUMN IF NOT EXISTS min_order_value DECIMAL(10,2) NULL AFTER used_count,
ADD COLUMN IF NOT EXISTS max_discount_amount DECIMAL(10,2) NULL AFTER min_order_value,
ADD COLUMN IF NOT EXISTS applicable_on ENUM('all', 'menu', 'services', 'products') DEFAULT 'all' AFTER max_discount_amount,
ADD COLUMN IF NOT EXISTS applicable_ids TEXT NULL AFTER applicable_on,
ADD COLUMN IF NOT EXISTS days_of_week VARCHAR(50) NULL AFTER applicable_ids,
ADD COLUMN IF NOT EXISTS time_from TIME NULL AFTER days_of_week,
ADD COLUMN IF NOT EXISTS time_to TIME NULL AFTER time_from,
ADD COLUMN IF NOT EXISTS tnc TEXT NULL AFTER time_to,
ADD COLUMN IF NOT EXISTS redemption_instructions TEXT NULL AFTER tnc,
ADD COLUMN IF NOT EXISTS meta_data JSON NULL AFTER redemption_instructions,
ADD COLUMN IF NOT EXISTS priority INT DEFAULT 0 AFTER meta_data,
ADD COLUMN IF NOT EXISTS featured BOOLEAN DEFAULT FALSE AFTER priority,
MODIFY COLUMN offer_image VARCHAR(255) NULL,
MODIFY COLUMN title VARCHAR(255) NOT NULL,
MODIFY COLUMN description TEXT NULL,
MODIFY COLUMN business_id BIGINT(20) UNSIGNED NOT NULL;

-- 9. Create nearby_offer_images table
CREATE TABLE IF NOT EXISTS nearby_offer_images (
    id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    offer_id BIGINT(20) UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (offer_id) REFERENCES nearby_business_offers(id) ON DELETE CASCADE,
    INDEX idx_offer_images_offer (offer_id),
    INDEX idx_offer_images_primary (is_primary)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Create nearby_business_hours table
CREATE TABLE IF NOT EXISTS nearby_business_hours (
    id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT(20) UNSIGNED NOT NULL,
    day_of_week TINYINT NOT NULL COMMENT '0=Sunday, 1=Monday, ..., 6=Saturday',
    is_closed BOOLEAN DEFAULT FALSE,
    open_time TIME NULL,
    close_time TIME NULL,
    break_start TIME NULL,
    break_end TIME NULL,
    is_24_hours BOOLEAN DEFAULT FALSE,
    slot_duration INT DEFAULT 60 COMMENT 'in minutes for booking slots',
    max_advance_booking_days INT DEFAULT 30,
    notes VARCHAR(255) NULL,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (business_id) REFERENCES nearby_businesses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_business_day (business_id, day_of_week),
    INDEX idx_hours_business (business_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Create nearby_business_special_hours table
CREATE TABLE IF NOT EXISTS nearby_business_special_hours (
    id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT(20) UNSIGNED NOT NULL,
    date DATE NOT NULL,
    is_closed BOOLEAN DEFAULT FALSE,
    open_time TIME NULL,
    close_time TIME NULL,
    reason VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (business_id) REFERENCES nearby_businesses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_business_date (business_id, date),
    INDEX idx_special_hours_business (business_id),
    INDEX idx_special_hours_date (date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Insert default document types
INSERT INTO nearby_document_types (name, slug, description, is_mandatory, max_files, allowed_file_types, sort_order) VALUES
('GST Certificate', 'gst-certificate', 'Goods and Services Tax Registration Certificate', true, 1, 'pdf,jpg,jpeg,png', 1),
('Business Registration', 'business-registration', 'Business Registration or Incorporation Certificate', true, 1, 'pdf,jpg,jpeg,png', 2),
('Trade License', 'trade-license', 'Valid Trade License from Municipal Authority', true, 1, 'pdf,jpg,jpeg,png', 3),
('FSSAI License', 'fssai-license', 'Food Safety License (for food businesses)', false, 1, 'pdf,jpg,jpeg,png', 4),
('Shop & Establishment Act', 'shop-establishment', 'Shop and Establishment Registration', false, 1, 'pdf,jpg,jpeg,png', 5),
('Fire Safety Certificate', 'fire-safety', 'Fire Safety Compliance Certificate', false, 1, 'pdf,jpg,jpeg,png', 6),
('Health Trade License', 'health-license', 'Health Trade License (for salons, spas)', false, 1, 'pdf,jpg,jpeg,png', 7),
('Professional Tax Registration', 'professional-tax', 'Professional Tax Registration Certificate', false, 1, 'pdf,jpg,jpeg,png', 8),
('MSME Registration', 'msme-registration', 'MSME/Udyam Registration Certificate', false, 1, 'pdf,jpg,jpeg,png', 9),
('Trademark Certificate', 'trademark', 'Trademark Registration Certificate', false, 1, 'pdf,jpg,jpeg,png', 10),
('Partnership Deed', 'partnership-deed', 'Partnership Deed (if partnership firm)', false, 1, 'pdf,jpg,jpeg,png', 11),
('Memorandum of Association', 'moa', 'Memorandum of Association (for companies)', false, 1, 'pdf,jpg,jpeg,png', 12),
('Articles of Association', 'aoa', 'Articles of Association (for companies)', false, 1, 'pdf,jpg,jpeg,png', 13),
('PAN Card', 'pan-card', 'Permanent Account Number Card', true, 1, 'jpg,jpeg,png', 14),
('Aadhaar Card', 'aadhaar-card', 'Aadhaar Card of Owner/Proprietor', true, 1, 'jpg,jpeg,png', 15),
('Cancelled Cheque', 'cancelled-cheque', 'Cancelled Cheque or Bank Statement', true, 1, 'pdf,jpg,jpeg,png', 16),
('Insurance Certificate', 'insurance', 'Business Insurance Certificate', false, 1, 'pdf,jpg,jpeg,png', 17),
('Pollution Control Certificate', 'pollution-control', 'Pollution Control Board Certificate', false, 1, 'pdf,jpg,jpeg,png', 18),
('Liquor License', 'liquor-license', 'Liquor License (if applicable)', false, 1, 'pdf,jpg,jpeg,png', 19),
('Music License', 'music-license', 'Music Performance License', false, 1, 'pdf,jpg,jpeg,png', 20);

-- 13. Update existing documents with document_name if null
UPDATE nearby_business_documents SET document_name = CONCAT('Document_', id) WHERE document_name IS NULL;

-- 1. Create nearby_business_review_images table
CREATE TABLE IF NOT EXISTS `nearby_business_review_images` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `review_id` bigint(20) UNSIGNED NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `sort_order` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nearby_business_review_images_review_id_foreign` (`review_id`),
  CONSTRAINT `nearby_business_review_images_review_id_foreign` 
    FOREIGN KEY (`review_id`) 
    REFERENCES `nearby_business_reviews` (`id`) 
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Create nearby_business_review_likes table
CREATE TABLE IF NOT EXISTS `nearby_business_review_likes` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `review_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nearby_business_review_likes_review_user_unique` (`review_id`, `user_id`),
  KEY `nearby_business_review_likes_review_id_foreign` (`review_id`),
  KEY `nearby_business_review_likes_user_id_foreign` (`user_id`),
  CONSTRAINT `nearby_business_review_likes_review_id_foreign` 
    FOREIGN KEY (`review_id`) 
    REFERENCES `nearby_business_reviews` (`id`) 
    ON DELETE CASCADE,
  CONSTRAINT `nearby_business_review_likes_user_id_foreign` 
    FOREIGN KEY (`user_id`) 
    REFERENCES `users` (`id`) 
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Create nearby_business_review_replies table
CREATE TABLE IF NOT EXISTS `nearby_business_review_replies` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `review_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `replied_by` bigint(20) UNSIGNED NOT NULL,
  `reply` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nearby_business_review_replies_review_id_unique` (`review_id`),
  KEY `nearby_business_review_replies_review_id_foreign` (`review_id`),
  KEY `nearby_business_review_replies_business_id_foreign` (`business_id`),
  KEY `nearby_business_review_replies_replied_by_foreign` (`replied_by`),
  CONSTRAINT `nearby_business_review_replies_review_id_foreign` 
    FOREIGN KEY (`review_id`) 
    REFERENCES `nearby_business_reviews` (`id`) 
    ON DELETE CASCADE,
  CONSTRAINT `nearby_business_review_replies_business_id_foreign` 
    FOREIGN KEY (`business_id`) 
    REFERENCES `nearby_businesses` (`id`) 
    ON DELETE CASCADE,
  CONSTRAINT `nearby_business_review_replies_replied_by_foreign` 
    FOREIGN KEY (`replied_by`) 
    REFERENCES `users` (`id`) 
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `nearby_business_reviews` 
ADD COLUMN `rating_id` bigint(20) UNSIGNED NULL AFTER `user_id`,
ADD KEY `nearby_business_reviews_rating_id_foreign` (`rating_id`);

-- Create nearby_sponsor_banners table
CREATE TABLE `nearby_sponsor_banners` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `priority` int(11) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nearby_sponsor_banners_business_id_foreign` (`business_id`),
  KEY `nearby_sponsor_banners_status_start_date_end_date_index` (`status`, `start_date`, `end_date`),
  CONSTRAINT `nearby_sponsor_banners_business_id_foreign` FOREIGN KEY (`business_id`) REFERENCES `nearby_businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create nearby_sponsor_banner_images table
CREATE TABLE `nearby_sponsor_banner_images` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `banner_id` bigint(20) UNSIGNED NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nearby_sponsor_banner_images_banner_id_foreign` (`banner_id`),
  CONSTRAINT `nearby_sponsor_banner_images_banner_id_foreign` FOREIGN KEY (`banner_id`) REFERENCES `nearby_sponsor_banners` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `nearby_offer_images`
ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT NULL;

-- Optional: Add comment to document_type column for clarity
ALTER TABLE nearby_business_documents 
MODIFY COLUMN document_type VARCHAR(100) COMMENT 'Document type: license slugs, menu, rates, tariff, others';

-- Optional: Add index for better performance
ALTER TABLE nearby_business_documents 
ADD INDEX idx_document_type (document_type);

-- Optional: Add index for business_id and document_type combination
ALTER TABLE nearby_business_documents 
ADD INDEX idx_business_document_type (business_id, document_type);

-- Insert sample data (optional - for testing)
-- INSERT INTO nearby_business_documents 
-- (business_id, document_name, document_type, document_file, is_mandatory, document_size, document_mime_type, uploaded_by_type, uploaded_by_id, verified, verified_at, verified_by, created_at, updated_at)
-- VALUES 
-- (1, 'Sample Menu', 'menu', 'path/to/menu.pdf', 0, 1024, 'application/pdf', 'admin', 1, 1, NOW(), 1, NOW(), NOW());

-- Query to check existing document types
SELECT DISTINCT document_type, COUNT(*) as count 
FROM nearby_business_documents 
GROUP BY document_type;

-- Query to view all menu/rates/tariff documents
SELECT id, business_id, document_name, document_type, document_file, created_at 
FROM nearby_business_documents 
WHERE document_type IN ('menu', 'rates', 'tariff', 'others')
ORDER BY business_id, document_type, created_at DESC;

ALTER TABLE `nearby_businesses` ADD COLUMN `source` VARCHAR(255) NULL DEFAULT 'manual' COMMENT 'Source of business data: google, yahoo, manual, etc.' AFTER `approved_by`;

ALTER TABLE `nearby_businesses` 
ADD COLUMN `owner_name` VARCHAR(255) NULL 
COMMENT 'Business owner name' 
AFTER `name`;

-- Create nearby_business_saves table
CREATE TABLE IF NOT EXISTS `nearby_business_saves` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nearby_business_saves_business_user_unique` (`business_id`, `user_id`),
  KEY `nearby_business_saves_business_id_foreign` (`business_id`),
  KEY `nearby_business_saves_user_id_foreign` (`user_id`),
  CONSTRAINT `nearby_business_saves_business_id_foreign` FOREIGN KEY (`business_id`) REFERENCES `nearby_businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `nearby_business_saves_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## Models

### NearbyBusinessCategory.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessCategory extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_categories';

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'synonyms',
        'description',
        'status',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'status' => 'boolean',
        'synonyms' => 'array'
    ];

    public function subcategories()
    {
        return $this->hasMany(NearbyBusinessSubcategory::class, 'category_id');
    }

    public function businesses()
    {
        return $this->hasMany(NearbyBusiness::class, 'category_id');
    }

    public function activeBusinesses()
    {
        return $this->hasMany(NearbyBusiness::class, 'category_id')
            ->where('status', 1)
            ->where('active_status', 1);
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }

    public function getIconUrlAttribute()
    {
        return $this->icon ? asset('storage/' . $this->icon) : null;
    }

    public function getSynonymArrayAttribute()
    {
        return is_array($this->synonyms) ? $this->synonyms : [];
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function scopeSearch($query, $term)
    {
        return $query->where(function($q) use ($term) {
            $q->where('name', 'LIKE', "%{$term}%")
              ->orWhereJsonContains('synonyms', $term);
        });
    }
}
```

### NearbyBusinessSubcategory.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessSubcategory extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_subcategories';

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'icon',
        'synonyms',
        'description',
        'status',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'status' => 'boolean',
        'synonyms' => 'array'
    ];

    public function category()
    {
        return $this->belongsTo(NearbyBusinessCategory::class, 'category_id');
    }

    public function businesses()
    {
        return $this->hasMany(NearbyBusiness::class, 'subcategory_id');
    }

    public function activeBusinesses()
    {
        return $this->hasMany(NearbyBusiness::class, 'subcategory_id')
            ->where('status', 1)
            ->where('active_status', 1);
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }

    public function getIconUrlAttribute()
    {
        return $this->icon ? asset('storage/' . $this->icon) : null;
    }

    public function getSynonymArrayAttribute()
    {
        return is_array($this->synonyms) ? $this->synonyms : [];
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }
}
```

### NearbyBusiness.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusiness extends Model
{
    use HasFactory;

    protected $table = 'nearby_businesses';

    protected $fillable = [
        'user_id',
        'category_id',
        'subcategory_id',
        'neighborhood_id',
        'name',
        'slug',
        'description',
        'address',
        'latitude',
        'longitude',
        'phone',
        'email',
        'website',
        'timing',
        'featured_image',
        'status',
        'rejected',
        'active_status',
        'created_by_type',
        'approved_at',
        'approved_by',
        'rejection_reason'
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'status' => 'integer',
        'rejected' => 'boolean',
        'active_status' => 'boolean',
        'approved_at' => 'datetime'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(NearbyBusinessCategory::class, 'category_id');
    }

    public function subcategory()
    {
        return $this->belongsTo(NearbyBusinessSubcategory::class, 'subcategory_id');
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class);
    }

    public function galleryImages()
    {
        return $this->hasMany(NearbyBusinessGalleryImage::class, 'business_id')->orderBy('sort_order');
    }

    public function documents()
    {
        return $this->hasMany(NearbyBusinessDocument::class, 'business_id');
    }

    public function verifiedDocuments()
    {
        return $this->hasMany(NearbyBusinessDocument::class, 'business_id')->where('verified', true);
    }

    public function offers()
    {
        return $this->hasMany(NearbyBusinessOffer::class, 'business_id');
    }

    public function activeOffers()
    {
        return $this->hasMany(NearbyBusinessOffer::class, 'business_id')->where('status', true);
    }

    public function validOffers()
    {
        $now = now()->startOfDay();
        
        return $this->hasMany(NearbyBusinessOffer::class, 'business_id')
            ->where('status', true)
            ->where(function($q) use ($now) {
                $q->whereNull('valid_from')
                  ->orWhere('valid_from', '<=', $now);
            })
            ->where(function($q) use ($now) {
                $q->whereNull('valid_to')
                  ->orWhere('valid_to', '>=', $now);
            });
    }

    public function ratings()
    {
        return $this->hasMany(NearbyBusinessRating::class, 'business_id');
    }

    public function reviews()
    {
        return $this->hasMany(NearbyBusinessReview::class, 'business_id');
    }

    public function approver()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    // Scopes
    public function scopePendingApproval($query)
    {
        return $query->where('status', 0)
                     ->where('rejected', 0)
                     ->where('created_by_type', 'user');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 1);
    }

    public function scopeRejected($query)
    {
        return $query->where('rejected', 1);
    }

    public function scopeActive($query)
    {
        return $query->where('active_status', 1);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeBySubcategory($query, $subcategoryId)
    {
        return $query->where('subcategory_id', $subcategoryId);
    }

    public function scopeInNeighborhood($query, $neighborhoodId)
    {
        return $query->where('neighborhood_id', $neighborhoodId);
    }

    public function scopeInNearbyNeighborhoods($query, $userId)
    {
        $user = User::find($userId);
        if (!$user) {
            return $query;
        }
        
        $nearbyIds = $user->nearbyNeighborhoods()
            ->where('status', 1)
            ->pluck('neighborhood_id')
            ->toArray();
        
        $nearbyIds[] = $user->neighborhood_id;
        
        return $query->whereIn('neighborhood_id', array_filter($nearbyIds));
    }

    public function scopeCreatedByAdmin($query)
    {
        return $query->where('created_by_type', 'admin');
    }

    public function scopeCreatedByUser($query)
    {
        return $query->where('created_by_type', 'user');
    }

    public function scopeNearby($query, $lat, $lng, $radius = 10)
    {
        $haversine = "(6371 * acos(cos(radians($lat)) 
                     * cos(radians(latitude)) 
                     * cos(radians(longitude) - radians($lng)) 
                     + sin(radians($lat)) 
                     * sin(radians(latitude))))";

        return $query->select('*')
            ->selectRaw("{$haversine} AS distance")
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->having('distance', '<=', $radius)
            ->orderBy('distance');
    }

    // Attributes
    public function getAverageRatingAttribute()
    {
        return $this->ratings()->avg('rating_value') ?? 0;
    }

    public function getReviewsCountAttribute()
    {
        return $this->reviews()->count();
    }

    public function getIsApprovedAttribute()
    {
        return $this->status == 1 && $this->rejected == 0;
    }

    public function getApprovalStatusAttribute()
    {
        if ($this->status == 1) {
            return 'approved';
        } elseif ($this->rejected == 1) {
            return 'rejected';
        } else {
            return 'pending';
        }
    }

    public function getFeaturedImageUrlAttribute()
    {
        return $this->featured_image ? asset('storage/' . $this->featured_image) : null;
    }

    public function getGalleryImagesUrlsAttribute()
    {
        return $this->galleryImages->map(function($image) {
            return asset('storage/' . $image->image_path);
        });
    }
}
```

### NearbyBusinessGalleryImage.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessGalleryImage extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_gallery_images';

    protected $fillable = [
        'business_id',
        'image_path',
        'sort_order'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function getImageUrlAttribute()
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }
}
```

### NearbyBusinessDocument.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessDocument extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_documents';

    protected $fillable = [
        'business_id',
        'document_type',
        'document_number',
        'document_file',
        'verified',
        'verified_at',
        'verified_by'
    ];

    protected $casts = [
        'verified' => 'boolean',
        'verified_at' => 'datetime'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function verifier()
    {
        return $this->belongsTo(Admin::class, 'verified_by');
    }

    public function getDocumentUrlAttribute()
    {
        return $this->document_file ? asset('storage/' . $this->document_file) : null;
    }

    public function scopeVerified($query)
    {
        return $query->where('verified', true);
    }

    public function scopeUnverified($query)
    {
        return $query->where('verified', false);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('document_type', $type);
    }
}
```

### NearbyBusinessOffer.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessOffer extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_offers';

    protected $fillable = [
        'business_id',
        'title',
        'description',
        'discount_type',
        'discount_value',
        'valid_from',
        'valid_to',
        'terms_conditions',
        'offer_image',
        'status'
    ];

    protected $casts = [
        'valid_from' => 'date',
        'valid_to' => 'date',
        'status' => 'boolean',
        'discount_value' => 'decimal:2'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function getImageUrlAttribute()
    {
        return $this->offer_image ? asset('storage/' . $this->offer_image) : null;
    }

    public function getIsValidAttribute()
    {
        $now = now()->startOfDay();
        
        if (!$this->valid_from && !$this->valid_to) {
            return true;
        }
        
        if ($this->valid_from && $this->valid_to) {
            return $now->between($this->valid_from, $this->valid_to);
        }
        
        if ($this->valid_from) {
            return $now->gte($this->valid_from);
        }
        
        if ($this->valid_to) {
            return $now->lte($this->valid_to);
        }
        
        return true;
    }

    public function getDiscountDisplayAttribute()
    {
        switch ($this->discount_type) {
            case 'percentage':
                return $this->discount_value . '% OFF';
            case 'fixed':
                return '₹' . $this->discount_value . ' OFF';
            case 'bogo':
                return 'Buy One Get One';
            default:
                return '';
        }
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeValid($query)
    {
        $now = now()->startOfDay();
        
        return $query->where('status', true)
            ->where(function($q) use ($now) {
                $q->whereNull('valid_from')
                  ->orWhere('valid_from', '<=', $now);
            })
            ->where(function($q) use ($now) {
                $q->whereNull('valid_to')
                  ->orWhere('valid_to', '>=', $now);
            });
    }
}
```

### NearbyBusinessRating.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessRating extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_ratings';

    protected $fillable = [
        'business_id',
        'user_id',
        'rating_value'
    ];

    protected $casts = [
        'rating_value' => 'integer'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
```

### NearbyBusinessReview.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NearbyBusinessReview extends Model
{
    use HasFactory;

    protected $table = 'nearby_business_reviews';

    protected $fillable = [
        'business_id',
        'user_id',
        'review'
    ];

    public function business()
    {
        return $this->belongsTo(NearbyBusiness::class, 'business_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rating()
    {
        return $this->hasOne(NearbyBusinessRating::class, 'business_id', 'business_id')
            ->where('user_id', $this->user_id);
    }
}
```

## Admin Controllers

### Admin/NearbyCategoryController.php
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusinessCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class NearbyCategoryController extends Controller
{
    protected $viewPrefix = 'admin.nearby.';
    protected $routePrefix = 'admin.nearby.categories';

    public function index(Request $request)
    {
        $query = NearbyBusinessCategory::with(['creator', 'subcategories']);
        
        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        
        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        
        $categories = $query->latest()->paginate(15);
        
        if ($request->ajax()) {
            return view($this->viewPrefix . 'partials.categories-table', compact('categories'))->render();
        }
        
        return view($this->viewPrefix . 'categories.index', compact('categories'));
    }

    public function create()
    {
        return view($this->viewPrefix . 'categories.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:nearby_business_categories,name',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'synonyms' => 'nullable|string',
            'description' => 'nullable|string|max:1000',
            'status' => 'boolean'
        ]);

        $data = [
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'status' => $request->boolean('status', true),
            'created_by' => Auth::guard('admin')->id()
        ];

        // Process synonyms (comma-separated to array)
        if ($request->filled('synonyms')) {
            $synonyms = array_map('trim', explode(',', $request->synonyms));
            $data['synonyms'] = json_encode($synonyms);
        }

        // Upload icon
        if ($request->hasFile('icon')) {
            $path = $request->file('icon')->store('nearby/categories', 'public');
            $data['icon'] = $path;
        }

        $category = NearbyBusinessCategory::create($data);

        return redirect()->route($this->routePrefix . '.index')
            ->with('success', 'Category created successfully.');
    }

    public function edit($id)
    {
        $category = NearbyBusinessCategory::findOrFail($id);
        return view($this->viewPrefix . 'categories.edit', compact('category'));
    }

    public function update(Request $request, $id)
    {
        $category = NearbyBusinessCategory::findOrFail($id);

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('nearby_business_categories')->ignore($id)
            ],
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'synonyms' => 'nullable|string',
            'description' => 'nullable|string|max:1000',
            'status' => 'boolean'
        ]);

        $data = [
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'status' => $request->boolean('status', true),
            'updated_by' => Auth::guard('admin')->id()
        ];

        // Process synonyms
        if ($request->filled('synonyms')) {
            $synonyms = array_map('trim', explode(',', $request->synonyms));
            $data['synonyms'] = json_encode($synonyms);
        } else {
            $data['synonyms'] = null;
        }

        // Upload new icon
        if ($request->hasFile('icon')) {
            // Delete old icon
            if ($category->icon) {
                \Storage::disk('public')->delete($category->icon);
            }
            $path = $request->file('icon')->store('nearby/categories', 'public');
            $data['icon'] = $path;
        }

        $category->update($data);

        return redirect()->route($this->routePrefix . '.index')
            ->with('success', 'Category updated successfully.');
    }

    public function destroy($id)
    {
        $category = NearbyBusinessCategory::findOrFail($id);
        
        // Check if category has subcategories
        if ($category->subcategories()->exists()) {
            return redirect()->back()->with('error', 
                'Cannot delete category with associated subcategories. Delete subcategories first.');
        }
        
        // Check if category has businesses
        if ($category->businesses()->exists()) {
            return redirect()->back()->with('error', 
                'Cannot delete category with associated businesses.');
        }
        
        // Delete icon
        if ($category->icon) {
            \Storage::disk('public')->delete($category->icon);
        }
        
        $category->delete();
        
        return redirect()->route($this->routePrefix . '.index')
            ->with('success', 'Category deleted successfully.');
    }

    public function toggleStatus($id)
    {
        $category = NearbyBusinessCategory::findOrFail($id);
        $category->status = !$category->status;
        $category->updated_by = Auth::guard('admin')->id();
        $category->save();
        
        $status = $category->status ? 'activated' : 'deactivated';
        
        return redirect()->back()->with('success', "Category {$status} successfully.");
    }
}
```

### Admin/NearbySubcategoryController.php
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusinessCategory;
use App\Models\NearbyBusinessSubcategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class NearbySubcategoryController extends Controller
{
    protected $viewPrefix = 'admin.nearby.';
    protected $routePrefix = 'admin.nearby.subcategories';

    public function index(Request $request)
    {
        $query = NearbyBusinessSubcategory::with(['category', 'creator']);
        
        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        
        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('category', function($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%");
                  });
            });
        }
        
        $subcategories = $query->latest()->paginate(15);
        $categories = NearbyBusinessCategory::where('status', 1)->get();
        
        if ($request->ajax()) {
            return view($this->viewPrefix . 'partials.subcategories-table', compact('subcategories'))->render();
        }
        
        return view($this->viewPrefix . 'subcategories.index', compact('subcategories', 'categories'));
    }

    public function create(Request $request)
    {
        $categories = NearbyBusinessCategory::where('status', 1)->get();
        $selectedCategory = $request->get('category_id');
        
        return view($this->viewPrefix . 'subcategories.create', compact('categories', 'selectedCategory'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:nearby_business_categories,id',
            'name' => 'required|string|max:255|unique:nearby_business_subcategories,name',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'synonyms' => 'nullable|string',
            'description' => 'nullable|string|max:1000',
            'status' => 'boolean'
        ]);

        $data = [
            'category_id' => $request->category_id,
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'status' => $request->boolean('status', true),
            'created_by' => Auth::guard('admin')->id()
        ];

        // Process synonyms
        if ($request->filled('synonyms')) {
            $synonyms = array_map('trim', explode(',', $request->synonyms));
            $data['synonyms'] = json_encode($synonyms);
        }

        // Upload icon
        if ($request->hasFile('icon')) {
            $path = $request->file('icon')->store('nearby/subcategories', 'public');
            $data['icon'] = $path;
        }

        $subcategory = NearbyBusinessSubcategory::create($data);

        return redirect()->route($this->routePrefix . '.index')
            ->with('success', 'Subcategory created successfully.');
    }

    public function edit($id)
    {
        $subcategory = NearbyBusinessSubcategory::findOrFail($id);
        $categories = NearbyBusinessCategory::where('status', 1)->get();
        
        return view($this->viewPrefix . 'subcategories.edit', compact('subcategory', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $subcategory = NearbyBusinessSubcategory::findOrFail($id);

        $request->validate([
            'category_id' => 'required|exists:nearby_business_categories,id',
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('nearby_business_subcategories')->ignore($id)
            ],
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'synonyms' => 'nullable|string',
            'description' => 'nullable|string|max:1000',
            'status' => 'boolean'
        ]);

        $data = [
            'category_id' => $request->category_id,
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'status' => $request->boolean('status', true),
            'updated_by' => Auth::guard('admin')->id()
        ];

        // Process synonyms
        if ($request->filled('synonyms')) {
            $synonyms = array_map('trim', explode(',', $request->synonyms));
            $data['synonyms'] = json_encode($synonyms);
        } else {
            $data['synonyms'] = null;
        }

        // Upload new icon
        if ($request->hasFile('icon')) {
            // Delete old icon
            if ($subcategory->icon) {
                \Storage::disk('public')->delete($subcategory->icon);
            }
            $path = $request->file('icon')->store('nearby/subcategories', 'public');
            $data['icon'] = $path;
        }

        $subcategory->update($data);

        return redirect()->route($this->routePrefix . '.index')
            ->with('success', 'Subcategory updated successfully.');
    }

    public function destroy($id)
    {
        $subcategory = NearbyBusinessSubcategory::findOrFail($id);
        
        // Check if subcategory has businesses
        if ($subcategory->businesses()->exists()) {
            return redirect()->back()->with('error', 
                'Cannot delete subcategory with associated businesses.');
        }
        
        // Delete icon
        if ($subcategory->icon) {
            \Storage::disk('public')->delete($subcategory->icon);
        }
        
        $subcategory->delete();
        
        return redirect()->route($this->routePrefix . '.index')
            ->with('success', 'Subcategory deleted successfully.');
    }

    public function toggleStatus($id)
    {
        $subcategory = NearbyBusinessSubcategory::findOrFail($id);
        $subcategory->status = !$subcategory->status;
        $subcategory->updated_by = Auth::guard('admin')->id();
        $subcategory->save();
        
        $status = $subcategory->status ? 'activated' : 'deactivated';
        
        return redirect()->back()->with('success', "Subcategory {$status} successfully.");
    }

    public function getByCategory(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:nearby_business_categories,id'
        ]);
        
        $subcategories = NearbyBusinessSubcategory::where('category_id', $request->category_id)
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name']);
        
        return response()->json($subcategories);
    }
}
```

### Admin/NearbyBusinessApprovalController.php
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusiness;
use App\Models\NearbyBusinessCategory;
use App\Models\NearbyBusinessSubcategory;
use App\Models\NearbyBusinessDocument;
use App\Models\Neighborhood;
use App\Models\Admin;
use App\Models\Notification;
use App\Services\MailService;
use App\Services\PushNotiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class NearbyBusinessApprovalController extends Controller
{
    protected $viewPrefix = 'admin.nearby.';
    protected $routePrefix = 'admin.nearby.approvals';

    public function index(Request $request)
    {
        $query = NearbyBusiness::with(['user', 'neighborhood', 'category', 'subcategory'])
            ->where('status', 0)
            ->where('rejected', 0)
            ->where('created_by_type', 'user');
        
        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        
        // Filter by neighborhood
        if ($request->filled('neighborhood_id')) {
            $query->where('neighborhood_id', $request->neighborhood_id);
        }
        
        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('user', function($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%");
                  });
            });
        }
        
        $businesses = $query->latest()->paginate(15);
        $categories = NearbyBusinessCategory::where('status', 1)->get();
        $neighborhoods = Neighborhood::where('status', 1)->orderBy('name')->get();
        
        if ($request->ajax()) {
            return view($this->viewPrefix . 'partials.approvals-table', compact('businesses'))->render();
        }
        
        return view($this->viewPrefix . 'approvals.index', compact('businesses', 'categories', 'neighborhoods'));
    }

    public function show($id)
    {
        $business = NearbyBusiness::with([
            'user', 
            'neighborhood', 
            'category', 
            'subcategory',
            'galleryImages',
            'documents',
            'offers'
        ])->findOrFail($id);
        
        return view($this->viewPrefix . 'approvals.show', compact('business'));
    }

    public function approve(Request $request, $id)
    {
        $business = NearbyBusiness::findOrFail($id);
        
        if ($business->status == 1) {
            return redirect()->back()->with('error', 'Business is already approved.');
        }
        
        $business->update([
            'status' => 1,
            'rejected' => 0,
            'approved_at' => now(),
            'approved_by' => Auth::guard('admin')->id()
        ]);
        
        // Send notification to business owner
        $this->sendApprovalNotification($business);
        
        // Send push notification to neighborhood members
        $this->sendBusinessApprovedPush($business);
        
        return redirect()->route($this->routePrefix . '.index')
            ->with('success', 'Business approved successfully.');
    }

    public function reject(Request $request, $id)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:1000'
        ]);
        
        $business = NearbyBusiness::findOrFail($id);
        
        $business->update([
            'status' => 0,
            'rejected' => 1,
            'rejection_reason' => $request->rejection_reason,
            'approved_at' => null,
            'approved_by' => null
        ]);
        
        // Send rejection notification to business owner
        $this->sendRejectionNotification($business, $request->rejection_reason);
        
        return redirect()->route($this->routePrefix . '.index')
            ->with('success', 'Business rejected successfully.');
    }

    public function bulkApprove(Request $request)
    {
        $request->validate([
            'business_ids' => 'required|array',
            'business_ids.*' => 'exists:nearby_businesses,id'
        ]);
        
        $count = NearbyBusiness::whereIn('id', $request->business_ids)
            ->where('status', 0)
            ->where('rejected', 0)
            ->update([
                'status' => 1,
                'rejected' => 0,
                'approved_at' => now(),
                'approved_by' => Auth::guard('admin')->id()
            ]);
        
        // Send notifications
        foreach ($request->business_ids as $id) {
            $business = NearbyBusiness::find($id);
            if ($business && $business->status == 1) {
                $this->sendApprovalNotification($business);
            }
        }
        
        return redirect()->back()->with('success', "{$count} businesses approved successfully.");
    }

    private function sendApprovalNotification($business)
    {
        $user = $business->user;
        
        if (!$user) {
            return;
        }
        
        $subject = 'Your Business has been Approved!';
        $message = "
            <html>
                <head><title>Business Approved</title></head>
                <body>
                    <p>Hi <strong>{$user->name}</strong>,</p>
                    <p>Congratulations! 🎉 Your business <strong>{$business->name}</strong> has been approved and is now live on Neighbrsnook.</p>
                    <p>Your business will be visible to all members in {$business->neighborhood?->name} and nearby neighborhoods.</p>
                    <p>You can now:</p>
                    <ul>
                        <li>Add offers and deals</li>
                        <li>Respond to customer reviews</li>
                        <li>Update your business information</li>
                    </ul>
                    <p>– The NeighboursNook Team</p>
                </body>
            </html>
        ";
        
        try {
            $mailService = new MailService();
            $mailService->mail($user->email, $subject, $message);
        } catch (\Exception $e) {
            \Log::error('Approval email failed: ' . $e->getMessage());
        }
        
        // Push notification
        if (!empty($user->firebase_token)) {
            try {
                $pushService = new PushNotiService();
                $title = "Your Business is Live! 🎉";
                $body = "Congratulations! Your business {$business->name} has been approved on Neighbrsnook.";
                $pushService->send($user->firebase_token, $title, $body, [
                    'type' => 'business_approved',
                    'business_id' => $business->id
                ]);
            } catch (\Exception $e) {
                \Log::error('Approval push failed: ' . $e->getMessage());
            }
        }
    }

    private function sendRejectionNotification($business, $reason)
    {
        $user = $business->user;
        
        if (!$user) {
            return;
        }
        
        $subject = 'Update on Your Business Submission';
        $message = "
            <html>
                <head><title>Business Submission Update</title></head>
                <body>
                    <p>Hi <strong>{$user->name}</strong>,</p>
                    <p>Thank you for submitting your business <strong>{$business->name}</strong> to Neighbrsnook.</p>
                    <p>After reviewing your submission, we were unable to approve it at this time for the following reason:</p>
                    <p><em>{$reason}</em></p>
                    <p>You can update your business information and resubmit for approval.</p>
                    <p>If you have any questions, please contact our support team.</p>
                    <p>– The NeighboursNook Team</p>
                </body>
            </html>
        ";
        
        try {
            $mailService = new MailService();
            $mailService->mail($user->email, $subject, $message);
        } catch (\Exception $e) {
            \Log::error('Rejection email failed: ' . $e->getMessage());
        }
        
        // Push notification
        if (!empty($user->firebase_token)) {
            try {
                $pushService = new PushNotiService();
                $title = "Business Submission Update";
                $body = "Your business submission needs attention. Check your email for details.";
                $pushService->send($user->firebase_token, $title, $body, [
                    'type' => 'business_rejected',
                    'business_id' => $business->id
                ]);
            } catch (\Exception $e) {
                \Log::error('Rejection push failed: ' . $e->getMessage());
            }
        }
    }

    private function sendBusinessApprovedPush($business)
    {
        if (!$business->neighborhood_id) {
            return;
        }
        
        // Get all users in the neighborhood
        $users = User::where('neighborhood_id', $business->neighborhood_id)
            ->whereNotNull('firebase_token')
            ->get();
        
        $title = "New Business in Your Neighborhood! 🏪";
        $body = "{$business->name} is now open in {$business->neighborhood?->name}. Check them out!";
        
        foreach ($users as $user) {
            // Create notification in database using existing notifications table
            Notification::create([
                'transaction_id' => $business->id,
                'transaction_type' => 'business_approved',
                'user_id' => $user->id,
                'neighborhood_id' => $business->neighborhood_id,
                'title' => $title,
                'message' => $body,
                'status' => 1
            ]);
            
            // Send push notification
            if (!empty($user->firebase_token)) {
                try {
                    $pushService = new PushNotiService();
                    $pushService->send($user->firebase_token, $title, $body, [
                        'type' => 'business_approved',
                        'business_id' => $business->id
                    ]);
                } catch (\Exception $e) {
                    \Log::error('Push notification failed: ' . $e->getMessage());
                }
            }
        }
    }
}
```

### Admin/NearbyBusinessController.php
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusiness;
use App\Models\NearbyBusinessCategory;
use App\Models\NearbyBusinessSubcategory;
use App\Models\NearbyBusinessDocument;
use App\Models\NearbyBusinessOffer;
use App\Models\NearbyBusinessGalleryImage;
use App\Models\Neighborhood;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class NearbyBusinessController extends Controller
{
    protected $viewPrefix = 'admin.nearby.';
    protected $routePrefix = 'admin.nearby.businesses';

    public function index(Request $request)
    {
        $query = NearbyBusiness::with(['user', 'neighborhood', 'category', 'subcategory', 'approver']);
        
        // Filter by status
        if ($request->filled('status')) {
            if ($request->status == 'pending') {
                $query->where('status', 0)->where('rejected', 0);
            } elseif ($request->status == 'approved') {
                $query->where('status', 1);
            } elseif ($request->status == 'rejected') {
                $query->where('rejected', 1);
            }
        }
        
        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        
        // Filter by subcategory
        if ($request->filled('subcategory_id')) {
            $query->where('subcategory_id', $request->subcategory_id);
        }
        
        // Filter by neighborhood
        if ($request->filled('neighborhood_id')) {
            $query->where('neighborhood_id', $request->neighborhood_id);
        }
        
        // Filter by creator type
        if ($request->filled('created_by_type')) {
            $query->where('created_by_type', $request->created_by_type);
        }
        
        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhereHas('user', function($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%");
                  });
            });
        }
        
        $businesses = $query->latest()->paginate(15);
        $categories = NearbyBusinessCategory::where('status', 1)->get();
        $neighborhoods = Neighborhood::where('status', 1)->orderBy('name')->get();
        
        $stats = [
            'total' => NearbyBusiness::count(),
            'pending' => NearbyBusiness::where('status', 0)->where('rejected', 0)->count(),
            'approved' => NearbyBusiness::where('status', 1)->count(),
            'rejected' => NearbyBusiness::where('rejected', 1)->count(),
            'admin_created' => NearbyBusiness::where('created_by_type', 'admin')->count(),
            'user_created' => NearbyBusiness::where('created_by_type', 'user')->count()
        ];
        
        if ($request->ajax()) {
            return view($this->viewPrefix . 'partials.businesses-table', compact('businesses'))->render();
        }
        
        return view($this->viewPrefix . 'businesses.index', compact('businesses', 'categories', 'neighborhoods', 'stats'));
    }

    public function show($id)
    {
        $business = NearbyBusiness::with([
            'user', 
            'neighborhood', 
            'category', 
            'subcategory',
            'galleryImages',
            'documents',
            'offers',
            'ratings.user',
            'reviews.user',
            'approver'
        ])->findOrFail($id);
        
        return view($this->viewPrefix . 'businesses.show', compact('business'));
    }

    public function create()
    {
        $categories = NearbyBusinessCategory::where('status', 1)->get();
        $subcategories = collect();
        $neighborhoods = Neighborhood::where('status', 1)->orderBy('name')->get();
        
        return view($this->viewPrefix . 'businesses.create', compact('categories', 'subcategories', 'neighborhoods'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:nearby_businesses,name',
            'category_id' => 'required|exists:nearby_business_categories,id',
            'subcategory_id' => 'nullable|exists:nearby_business_subcategories,id',
            'neighborhood_id' => 'required|exists:neighborhoods,id',
            'description' => 'nullable|string',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'timing' => 'nullable|string',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120'
        ]);

        $data = $request->except(['featured_image', 'gallery_images']);
        
        // Set slug
        $data['slug'] = Str::slug($request->name);
        
        // Set admin-created fields
        $data['user_id'] = Auth::guard('admin')->id(); // Using admin as creator
        $data['created_by_type'] = 'admin';
        $data['status'] = 1; // Auto approved
        $data['rejected'] = 0;
        $data['approved_at'] = now();
        $data['approved_by'] = Auth::guard('admin')->id();
        
        // Handle featured image
        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')
                ->store('nearby/businesses/featured', 'public');
        }
        
        $business = NearbyBusiness::create($data);
        
        // Handle gallery images
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $index => $image) {
                $path = $image->store('nearby/businesses/gallery', 'public');
                
                NearbyBusinessGalleryImage::create([
                    'business_id' => $business->id,
                    'image_path' => $path,
                    'sort_order' => $index
                ]);
            }
        }
        
        return redirect()->route($this->routePrefix . '.show', $business->id)
            ->with('success', 'Business created and approved successfully.');
    }

    public function edit($id)
    {
        $business = NearbyBusiness::with('galleryImages')->findOrFail($id);
        $categories = NearbyBusinessCategory::where('status', 1)->get();
        $subcategories = NearbyBusinessSubcategory::where('category_id', $business->category_id)
            ->where('status', 1)
            ->get();
        $neighborhoods = Neighborhood::where('status', 1)->orderBy('name')->get();
        
        return view($this->viewPrefix . 'businesses.edit', compact('business', 'categories', 'subcategories', 'neighborhoods'));
    }

    public function update(Request $request, $id)
    {
        $business = NearbyBusiness::findOrFail($id);
        
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('nearby_businesses')->ignore($id)
            ],
            'category_id' => 'required|exists:nearby_business_categories,id',
            'subcategory_id' => 'nullable|exists:nearby_business_subcategories,id',
            'neighborhood_id' => 'required|exists:neighborhoods,id',
            'description' => 'nullable|string',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'timing' => 'nullable|string',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'delete_gallery_images' => 'nullable|array'
        ]);

        $data = $request->except(['featured_image', 'gallery_images', 'delete_gallery_images']);
        $data['slug'] = Str::slug($request->name);
        $data['updated_by'] = Auth::guard('admin')->id();
        
        // Handle featured image
        if ($request->hasFile('featured_image')) {
            // Delete old image
            if ($business->featured_image) {
                Storage::disk('public')->delete($business->featured_image);
            }
            $data['featured_image'] = $request->file('featured_image')
                ->store('nearby/businesses/featured', 'public');
        }
        
        $business->update($data);
        
        // Delete selected gallery images
        if ($request->filled('delete_gallery_images')) {
            foreach ($request->delete_gallery_images as $imageId) {
                $galleryImage = NearbyBusinessGalleryImage::find($imageId);
                if ($galleryImage && $galleryImage->business_id == $business->id) {
                    Storage::disk('public')->delete($galleryImage->image_path);
                    $galleryImage->delete();
                }
            }
        }
        
        // Add new gallery images
        if ($request->hasFile('gallery_images')) {
            $nextSortOrder = $business->galleryImages()->max('sort_order') + 1;
            
            foreach ($request->file('gallery_images') as $index => $image) {
                $path = $image->store('nearby/businesses/gallery', 'public');
                
                NearbyBusinessGalleryImage::create([
                    'business_id' => $business->id,
                    'image_path' => $path,
                    'sort_order' => $nextSortOrder + $index
                ]);
            }
        }
        
        return redirect()->route($this->routePrefix . '.show', $business->id)
            ->with('success', 'Business updated successfully.');
    }

    public function destroy($id)
    {
        $business = NearbyBusiness::findOrFail($id);
        
        // Delete featured image
        if ($business->featured_image) {
            Storage::disk('public')->delete($business->featured_image);
        }
        
        // Delete gallery images
        foreach ($business->galleryImages as $image) {
            Storage::disk('public')->delete($image->image_path);
            $image->delete();
        }
        
        // Delete documents
        foreach ($business->documents as $doc) {
            if ($doc->document_file) {
                Storage::disk('public')->delete($doc->document_file);
            }
            $doc->delete();
        }
        
        $business->delete();
        
        return redirect()->route($this->routePrefix . '.index')
            ->with('success', 'Business deleted successfully.');
    }

    public function toggleActive($id)
    {
        $business = NearbyBusiness::findOrFail($id);
        $business->active_status = !$business->active_status;
        $business->save();
        
        $status = $business->active_status ? 'activated' : 'deactivated';
        
        return redirect()->back()->with('success', "Business {$status} successfully.");
    }
}
```

## API Controllers

### Api/NearbyController.php
```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusinessCategory;
use App\Models\NearbyBusinessSubcategory;
use App\Models\NearbyBusiness;
use App\Models\NearbyBusinessOffer;
use App\Models\NearbyBusinessRating;
use App\Models\NearbyBusinessReview;
use App\Models\NearbyBusinessDocument;
use App\Models\NearbyBusinessGalleryImage;
use App\Models\Neighborhood;
use App\Models\Admin;
use App\Models\Notification;
use App\Services\MailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class NearbyController extends Controller
{
    /**
     * Get all categories with subcategories.
     */
    public function getCategories(Request $request)
    {
        $categories = NearbyBusinessCategory::with(['subcategories' => function($q) {
            $q->where('status', 1)->orderBy('name');
        }])
        ->where('status', 1)
        ->orderBy('name')
        ->get()
        ->map(function($category) {
            return [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'icon' => $category->icon_url,
                'description' => $category->description,
                'synonyms' => $category->synonym_array,
                'subcategories' => $category->subcategories->map(function($sub) {
                    return [
                        'id' => $sub->id,
                        'name' => $sub->name,
                        'slug' => $sub->slug,
                        'icon' => $sub->icon_url,
                        'synonyms' => $sub->synonym_array
                    ];
                })
            ];
        });
        
        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Categories fetched successfully',
            'data' => $categories
        ];
        
        $encrypted = Crypt::encrypt(json_encode($response));
        
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Get businesses by category or subcategory.
     */
    public function getBusinesses(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required_without:subcategory_id|exists:nearby_business_categories,id',
            'subcategory_id' => 'required_without:category_id|exists:nearby_business_subcategories,id',
            'neighborhood_id' => 'nullable|exists:neighborhoods,id',
            'nearby' => 'nullable|boolean',
            'latitude' => 'required_if:nearby,1|numeric',
            'longitude' => 'required_if:nearby,1|numeric',
            'radius' => 'nullable|numeric|min:1|max:50',
            'sort_by' => 'nullable|in:rating,newest,name,distance',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:50'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $user = Auth::user();
        $query = NearbyBusiness::with(['category', 'subcategory', 'neighborhood'])
            ->where('status', 1)
            ->where('active_status', 1);

        // Filter by category or subcategory
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('subcategory_id')) {
            $query->where('subcategory_id', $request->subcategory_id);
        }

        // Filter by neighborhood
        if ($request->filled('neighborhood_id')) {
            $query->where('neighborhood_id', $request->neighborhood_id);
        } elseif ($user && $request->boolean('nearby', true)) {
            // Get nearby neighborhoods
            $nearbyIds = $user->nearbyNeighborhoods()
                ->where('status', 1)
                ->pluck('neighborhood_id')
                ->toArray();
            
            $nearbyIds[] = $user->neighborhood_id;
            $query->whereIn('neighborhood_id', array_filter($nearbyIds));
        } elseif ($request->filled('latitude') && $request->filled('longitude')) {
            // Location-based search
            $radius = $request->get('radius', 10);
            $businesses = $this->getNearbyBusinesses(
                $request->latitude, 
                $request->longitude, 
                $radius,
                $query
            );
            
            // Apply sorting for distance
            if ($request->get('sort_by') == 'distance') {
                $businesses = $businesses->sortBy('distance');
            }
            
            $formatted = $this->formatBusinessList($businesses, $user);
            
            $response = [
                'status' => true,
                'code' => 200,
                'message' => 'Businesses fetched successfully',
                'data' => $formatted
            ];
            
            $encrypted = Crypt::encrypt(json_encode($response));
            
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $encrypted
            ]);
        }

        // Apply sorting
        switch ($request->get('sort_by', 'newest')) {
            case 'rating':
                $query->withAvg('ratings as avg_rating', 'rating_value')
                    ->orderBy('avg_rating', 'desc');
                break;
            case 'name':
                $query->orderBy('name');
                break;
            case 'newest':
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        $limit = $request->get('limit', 15);
        $businesses = $query->paginate($limit);
        
        $formatted = $this->formatBusinessList($businesses->items(), $user);
        
        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Businesses fetched successfully',
            'data' => [
                'current_page' => $businesses->currentPage(),
                'data' => $formatted,
                'total' => $businesses->total(),
                'per_page' => $businesses->perPage(),
                'last_page' => $businesses->lastPage()
            ]
        ];
        
        $encrypted = Crypt::encrypt(json_encode($response));
        
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Get business details with offers and reviews.
     */
    public function getBusinessDetails(Request $request, $id)
    {
        $business = NearbyBusiness::with([
            'category',
            'subcategory',
            'neighborhood',
            'galleryImages',
            'validOffers',
            'ratings' => function($q) {
                $q->with('user:id,name,userpic')->latest();
            },
            'reviews' => function($q) {
                $q->with('user:id,name,userpic')->latest()->limit(10);
            }
        ])->findOrFail($id);

        $user = Auth::user();
        $userRating = null;
        $userReview = null;

        if ($user) {
            $userRating = $business->ratings()->where('user_id', $user->id)->first();
            $userReview = $business->reviews()->where('user_id', $user->id)->first();
        }

        $details = [
            'id' => $business->id,
            'name' => $business->name,
            'slug' => $business->slug,
            'category' => $business->category ? [
                'id' => $business->category->id,
                'name' => $business->category->name
            ] : null,
            'subcategory' => $business->subcategory ? [
                'id' => $business->subcategory->id,
                'name' => $business->subcategory->name
            ] : null,
            'neighborhood' => $business->neighborhood ? [
                'id' => $business->neighborhood->id,
                'name' => $business->neighborhood->name
            ] : null,
            'description' => $business->description,
            'address' => $business->address,
            'latitude' => $business->latitude,
            'longitude' => $business->longitude,
            'phone' => $business->phone,
            'email' => $business->email,
            'website' => $business->website,
            'timing' => $business->timing,
            'featured_image' => $business->featured_image_url,
            'gallery_images' => $business->gallery_images_urls,
            'average_rating' => round($business->average_rating, 1),
            'reviews_count' => $business->reviews_count,
            'offers' => $business->validOffers->map(function($offer) {
                return [
                    'id' => $offer->id,
                    'title' => $offer->title,
                    'description' => $offer->description,
                    'discount_display' => $offer->discount_display,
                    'valid_from' => $offer->valid_from?->format('d M Y'),
                    'valid_to' => $offer->valid_to?->format('d M Y'),
                    'image' => $offer->image_url,
                    'terms' => $offer->terms_conditions
                ];
            }),
            'user_rating' => $userRating ? $userRating->rating_value : null,
            'user_review' => $userReview ? $userReview->review : null,
            'recent_reviews' => $business->reviews->map(function($review) {
                return [
                    'id' => $review->id,
                    'user' => [
                        'id' => $review->user?->id,
                        'name' => $review->user?->name,
                        'avatar' => $review->user?->userpic ? asset('storage/' . $review->user->userpic) : null
                    ],
                    'review' => $review->review,
                    'rating' => $review->rating?->rating_value,
                    'created_at' => $review->created_at->diffForHumans()
                ];
            })
        ];

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Business details fetched successfully',
            'data' => $details
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Search businesses by name or category.
     */
    public function searchBusinesses(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'query' => 'required|string|min:2',
            'neighborhood_id' => 'nullable|exists:neighborhoods,id',
            'nearby' => 'nullable|boolean',
            'latitude' => 'required_if:nearby,1|numeric',
            'longitude' => 'required_if:nearby,1|numeric',
            'radius' => 'nullable|numeric|min:1|max:50',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:50'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $user = Auth::user();
        $searchTerm = $request->query;

        $query = NearbyBusiness::with(['category', 'subcategory', 'neighborhood'])
            ->where('status', 1)
            ->where('active_status', 1)
            ->where(function($q) use ($searchTerm) {
                $q->where('name', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('description', 'LIKE', "%{$searchTerm}%")
                  ->orWhereHas('category', function($cq) use ($searchTerm) {
                      $cq->where('name', 'LIKE', "%{$searchTerm}%")
                         ->orWhereJsonContains('synonyms', $searchTerm);
                  })
                  ->orWhereHas('subcategory', function($sq) use ($searchTerm) {
                      $sq->where('name', 'LIKE', "%{$searchTerm}%")
                         ->orWhereJsonContains('synonyms', $searchTerm);
                  });
            });

        // Filter by location
        if ($request->filled('neighborhood_id')) {
            $query->where('neighborhood_id', $request->neighborhood_id);
        } elseif ($user && $request->boolean('nearby', true)) {
            $nearbyIds = $user->nearbyNeighborhoods()
                ->where('status', 1)
                ->pluck('neighborhood_id')
                ->toArray();
            $nearbyIds[] = $user->neighborhood_id;
            $query->whereIn('neighborhood_id', array_filter($nearbyIds));
        } elseif ($request->filled('latitude') && $request->filled('longitude')) {
            $radius = $request->get('radius', 10);
            $businesses = $this->getNearbyBusinesses(
                $request->latitude,
                $request->longitude,
                $radius,
                $query
            );

            $formatted = $this->formatBusinessList($businesses, $user);

            $response = [
                'status' => true,
                'code' => 200,
                'message' => 'Search results fetched successfully',
                'data' => $formatted
            ];

            $encrypted = Crypt::encrypt(json_encode($response));

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $encrypted
            ]);
        }

        $limit = $request->get('limit', 15);
        $businesses = $query->orderBy('name')->paginate($limit);

        $formatted = $this->formatBusinessList($businesses->items(), $user);

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Search results fetched successfully',
            'data' => [
                'current_page' => $businesses->currentPage(),
                'data' => $formatted,
                'total' => $businesses->total(),
                'per_page' => $businesses->perPage(),
                'last_page' => $businesses->lastPage()
            ]
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Submit a new business (for users).
     */
    public function submitBusiness(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:nearby_businesses,name',
            'category_id' => 'required|exists:nearby_business_categories,id',
            'subcategory_id' => 'nullable|exists:nearby_business_subcategories,id',
            'description' => 'nullable|string',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'timing' => 'nullable|string',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'documents' => 'required|array|min:1',
            'documents.*.type' => 'required|in:gst,pan,registration,license,other',
            'documents.*.number' => 'nullable|string|max:255',
            'documents.*.file' => 'required|file|mimes:jpeg,png,jpg,pdf|max:10240'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        // Determine neighborhood from user's location
        $neighborhoodId = $user->neighborhood_id;

        if (!$neighborhoodId && $request->filled('latitude') && $request->filled('longitude')) {
            // Find nearest neighborhood
            $neighborhood = $this->findNearestNeighborhood(
                $request->latitude,
                $request->longitude
            );
            $neighborhoodId = $neighborhood?->id;
        }

        $data = $request->except(['featured_image', 'gallery_images', 'documents']);
        $data['user_id'] = $user->id;
        $data['neighborhood_id'] = $neighborhoodId;
        $data['slug'] = Str::slug($request->name);
        $data['created_by_type'] = 'user';
        $data['status'] = 0; // Pending approval
        $data['rejected'] = 0;

        // Handle featured image
        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')
                ->store('nearby/businesses/featured', 'public');
        }

        $business = NearbyBusiness::create($data);

        // Handle gallery images
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $index => $image) {
                $path = $image->store('nearby/businesses/gallery', 'public');
                
                NearbyBusinessGalleryImage::create([
                    'business_id' => $business->id,
                    'image_path' => $path,
                    'sort_order' => $index
                ]);
            }
        }

        // Save documents
        foreach ($request->documents as $docData) {
            $path = $docData['file']->store('nearby/businesses/documents', 'public');
            
            NearbyBusinessDocument::create([
                'business_id' => $business->id,
                'document_type' => $docData['type'],
                'document_number' => $docData['number'] ?? null,
                'document_file' => $path,
                'verified' => false
            ]);
        }

        // Send notification to admins
        $this->notifyAdminsAboutNewBusiness($business);

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Business submitted successfully. It will be reviewed by our team.',
            'data' => [
                'business_id' => $business->id
            ]
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Rate a business.
     */
    public function rateBusiness(Request $request, $id)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized'
            ], 401);
        }

        $business = NearbyBusiness::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'rating' => 'required|numeric|min:1|max:5'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        $rating = NearbyBusinessRating::updateOrCreate(
            [
                'business_id' => $id,
                'user_id' => $user->id
            ],
            [
                'rating_value' => $request->rating
            ]
        );

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Rating submitted successfully',
            'data' => [
                'rating_id' => $rating->id,
                'average_rating' => round($business->average_rating, 1)
            ]
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Review a business.
     */
    public function reviewBusiness(Request $request, $id)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized'
            ], 401);
        }

        $business = NearbyBusiness::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'review' => 'required|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first()
            ], 400);
        }

        // Check if user already reviewed
        $existingReview = NearbyBusinessReview::where('business_id', $id)
            ->where('user_id', $user->id)
            ->first();

        if ($existingReview) {
            $existingReview->update([
                'review' => $request->review
            ]);
            $review = $existingReview;
            $message = 'Review updated successfully';
        } else {
            $review = NearbyBusinessReview::create([
                'business_id' => $id,
                'user_id' => $user->id,
                'review' => $request->review
            ]);
            $message = 'Review submitted successfully';
        }

        $response = [
            'status' => true,
            'code' => 200,
            'message' => $message,
            'data' => [
                'review_id' => $review->id
            ]
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Get all reviews for a business.
     */
    public function getBusinessReviews(Request $request, $id)
    {
        $business = NearbyBusiness::findOrFail($id);

        $reviews = NearbyBusinessReview::with('user:id,name,userpic')
            ->where('business_id', $id)
            ->latest()
            ->paginate($request->get('limit', 15));

        $formatted = $reviews->map(function($review) {
            $userRating = $review->business->ratings()
                ->where('user_id', $review->user_id)
                ->first();

            return [
                'id' => $review->id,
                'user' => [
                    'id' => $review->user?->id,
                    'name' => $review->user?->name,
                    'avatar' => $review->user?->userpic ? asset('storage/' . $review->user->userpic) : null
                ],
                'rating' => $userRating?->rating_value,
                'review' => $review->review,
                'created_at' => $review->created_at->diffForHumans()
            ];
        });

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Reviews fetched successfully',
            'data' => [
                'current_page' => $reviews->currentPage(),
                'data' => $formatted,
                'total' => $reviews->total(),
                'per_page' => $reviews->perPage(),
                'last_page' => $reviews->lastPage()
            ]
        ];

        $encrypted = Crypt::encrypt(json_encode($response));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encrypted
        ]);
    }

    /**
     * Helper: Format business list for API response.
     */
    private function formatBusinessList($businesses, $user = null)
    {
        return collect($businesses)->map(function($business) use ($user) {
            $userRating = null;
            if ($user) {
                $userRating = $business->ratings()
                    ->where('user_id', $user->id)
                    ->first();
            }

            return [
                'id' => $business->id,
                'name' => $business->name,
                'slug' => $business->slug,
                'category' => $business->category?->name,
                'subcategory' => $business->subcategory?->name,
                'neighborhood' => $business->neighborhood?->name,
                'description' => $business->description,
                'address' => $business->address,
                'latitude' => $business->latitude,
                'longitude' => $business->longitude,
                'phone' => $business->phone,
                'featured_image' => $business->featured_image_url,
                'average_rating' => round($business->average_rating, 1),
                'reviews_count' => $business->reviews_count,
                'offers_count' => $business->validOffers()->count(),
                'user_rating' => $userRating?->rating_value,
                'timing' => $business->timing,
                'distance' => $business->distance ?? null
            ];
        });
    }

    /**
     * Helper: Get nearby businesses by coordinates.
     */
    private function getNearbyBusinesses($lat, $lng, $radius = 10, $query = null)
    {
        $haversine = "(6371 * acos(cos(radians($lat)) 
                     * cos(radians(latitude)) 
                     * cos(radians(longitude) - radians($lng)) 
                     + sin(radians($lat)) 
                     * sin(radians(latitude))))";

        $businessQuery = $query ?? NearbyBusiness::where('status', 1)->where('active_status', 1);

        return $businessQuery
            ->select('nearby_businesses.*')
            ->selectRaw("{$haversine} AS distance")
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->having('distance', '<=', $radius)
            ->orderBy('distance')
            ->get();
    }

    /**
     * Helper: Find nearest neighborhood by coordinates.
     */
    private function findNearestNeighborhood($lat, $lng)
    {
        $haversine = "(6371 * acos(cos(radians($lat)) 
                     * cos(radians(latitude)) 
                     * cos(radians(longitude) - radians($lng)) 
                     + sin(radians($lat)) 
                     * sin(radians(latitude))))";

        return Neighborhood::select('*')
            ->selectRaw("{$haversine} AS distance")
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('status', 1)
            ->having('distance', '<=', 20) // Within 20km
            ->orderBy('distance')
            ->first();
    }

    /**
     * Helper: Notify admins about new business submission.
     */
    private function notifyAdminsAboutNewBusiness($business)
    {
        $admins = Admin::where('role_id', 1)->get();

        if ($admins->isEmpty()) {
            return;
        }

        $title = 'New Business Pending Approval - Nearby Module';
        $body = "Business: {$business->name} from {$business->user?->name} needs review.";
        
        $mailSubject = 'New Business Pending Approval - Nearby Module';
        $mailMessage = "
            <html>
                <head><title>New Business Submission</title></head>
                <body>
                    <p>Hello Admin,</p>
                    <p>A new business has been submitted for approval in the Nearby module:</p>
                    <ul>
                        <li><strong>Business:</strong> {$business->name}</li>
                        <li><strong>Owner:</strong> {$business->user?->name}</li>
                        <li><strong>Category:</strong> {$business->category?->name}</li>
                        <li><strong>Neighborhood:</strong> {$business->neighborhood?->name}</li>
                        <li><strong>Submitted:</strong> {$business->created_at->format('d M Y, h:i A')}</li>
                    </ul>
                    <p>Please review the business documents and approve/reject accordingly.</p>
                    <p>– NeighboursNook System</p>
                </body>
            </html>
        ";

        $mailService = new MailService();

        foreach ($admins as $admin) {
            // Create notification in database
            Notification::create([
                'transaction_id' => $business->id,
                'transaction_type' => 'new_business_pending',
                'user_id' => $admin->id,
                'neighborhood_id' => $business->neighborhood_id,
                'title' => $title,
                'message' => $body,
                'status' => 1
            ]);
            
            // Send email
            try {
                $mailService->mail($admin->email, $mailSubject, $mailMessage);
            } catch (\Exception $e) {
                \Log::error('Admin notification failed: ' . $e->getMessage());
            }
        }
    }
}
```

## Routes

Add these routes to `routes/web.php`:

```php
// Nearby Module Admin Routes
Route::prefix('admin/nearby')->name('admin.nearby.')->middleware(['auth:admin'])->group(function () {
    // Categories
    Route::resource('categories', 'Admin\NearbyCategoryController')->except(['show']);
    Route::post('categories/{id}/toggle-status', 'Admin\NearbyCategoryController@toggleStatus')->name('categories.toggle');
    
    // Subcategories
    Route::resource('subcategories', 'Admin\NearbySubcategoryController')->except(['show']);
    Route::post('subcategories/{id}/toggle-status', 'Admin\NearbySubcategoryController@toggleStatus')->name('subcategories.toggle');
    Route::get('get-subcategories-by-category', 'Admin\NearbySubcategoryController@getByCategory')->name('subcategories.by-category');
    
    // Business Approvals
    Route::prefix('approvals')->name('approvals.')->group(function () {
        Route::get('/', 'Admin\NearbyBusinessApprovalController@index')->name('index');
        Route::get('{id}', 'Admin\NearbyBusinessApprovalController@show')->name('show');
        Route::post('{id}/approve', 'Admin\NearbyBusinessApprovalController@approve')->name('approve');
        Route::post('{id}/reject', 'Admin\NearbyBusinessApprovalController@reject')->name('reject');
        Route::post('bulk-approve', 'Admin\NearbyBusinessApprovalController@bulkApprove')->name('bulk-approve');
    });
    
    // Businesses Management
    Route::resource('businesses', 'Admin\NearbyBusinessController');
    Route::post('businesses/{id}/toggle-active', 'Admin\NearbyBusinessController@toggleActive')->name('businesses.toggle');
});
```

Add these routes to `routes/api.php`:

```php
// Nearby Module API Routes
Route::prefix('nearby')->name('api.nearby.')->group(function () {
    // Public routes
    Route::get('categories', 'Api\NearbyController@getCategories');
    Route::get('businesses', 'Api\NearbyController@getBusinesses');
    Route::get('businesses/search', 'Api\NearbyController@searchBusinesses');
    Route::get('businesses/{id}', 'Api\NearbyController@getBusinessDetails');
    Route::get('businesses/{id}/reviews', 'Api\NearbyController@getBusinessReviews');
    
    // Protected routes (require authentication)
    Route::middleware('auth:api')->group(function () {
        Route::post('businesses/submit', 'Api\NearbyController@submitBusiness');
        Route::post('businesses/{id}/rate', 'Api\NearbyController@rateBusiness');
        Route::post('businesses/{id}/review', 'Api\NearbyController@reviewBusiness');
    });
});
```

## Summary

This Nearby Module provides:

1. **Complete Separation**: Uses `nearby_` prefix for all tables, models, and routes
2. **Normalized Design**: 
   - Gallery images in separate table
   - Documents in separate table  
   - Ratings and reviews in separate tables
3. **Approval Workflow**:
   - Admin-created businesses → Auto approved
   - User-created businesses → Pending approval → Admin approves/rejects
4. **Notification System**:
   - Uses existing `notifications` table with `transaction_id` and `transaction_type`
   - Push notifications via Firebase
   - Email notifications via MailService
5. **API Endpoints**:
   - Browse categories and businesses
   - Search with synonym support
   - Submit businesses with documents
   - Rate and review businesses
6. **Admin Features**:
   - Manage categories/subcategories with icons and synonyms
   - Approve/reject pending businesses
   - Create businesses directly (auto-approved)
   - View business details with all related data

The module is fully integrated with your existing notification system and follows Laravel best practices.
