# Neighbrsnook - Complete Knowledge Transfer Documentation

## 📋 Table of Contents
1. [Project Overview](#project-overview)
2. [Technology Stack](#technology-stack)
3. [Project Structure](#project-structure)
4. [Database Architecture](#database-architecture)
5. [Module-wise Documentation](#module-wise-documentation)
6. [API Documentation](#api-documentation)
7. [Authentication & Authorization](#authentication--authorization)
8. [Third-Party Integrations](#third-party-integrations)
9. [Deployment & Configuration](#deployment--configuration)

---

## 🎯 Project Overview

**Neighbrsnook** is a neighborhood-based social networking platform built with Laravel that connects residents within specific geographic communities.

1. **Website:** https://neighbrsnook.com
2. **Mobile App:** [Android] https://play.google.com/store/apps/details?id=com.app_neighbrsnook&hl=en_IN
   [iOS] https://apps.apple.com/in/app/neighbrsnook/id6746369263
3. **Admin Panel:** https://www.neighbrsnook.com/admin_access/login

Username: pavan05992@gmail.com
Password: Pkdubey@00

### Key Features
- User registration with document verification (Aadhar, Passport, Voter ID, Driving License, Electricity Bill, Phone Bill etc.)
- Neighborhood-based content sharing (Posts, Events, Groups, Polls, Marketplace, Direct Messaging, Nearby Businesses, Announcements, Sponsor Posts, etc.)
- Business directory and marketplace
- Direct messaging between neighbors
- Admin panel for user approval and content moderation
- WhatsApp integration for notifications
- Referral system

---

## 🛠 Technology Stack

### Backend
- **Framework**: Laravel 11.x
- **PHP Version**: 8.2+
- **Database**: MySQL
- **Authentication**: JWT (php-open-source-saver/jwt-auth)
- **Queue**: Database driver
- **Storage**: VPS(Hostinger) + Google Cloud Storage

### Frontend
- **Admin Panel**: Blade Templates + Bootstrap
- **Mobile App**: API-based (REST API)

### Third-Party Services
- **Firebase**: Push notifications
- **Google Maps API**: Location services
- **DigiLocker**: Document verification
- **WhatsApp Business API**: Messaging
- **Fast2SMS**: OTP services
- **Mailtrap/SMTP**: Email services

### Key Packages
```json
{
  "barryvdh/laravel-dompdf": "PDF generation",
  "maatwebsite/excel": "Excel export/import",
  "kreait/firebase-php": "Firebase integration",
  "intervention/image": "Image processing",
  "google/cloud-storage": "Cloud storage"
}
```

---

## 📁 Project Structure

```
neighbrsnook/
├── app/
│   ├── Console/Commands/          # Artisan commands
│   ├── Events/                    # Event classes
│   ├── Exports/                   # Excel export classes
│   ├── Helpers/                   # Helper functions
│   ├── Http/
│   │   ├── Controllers/           # All controllers
│   │   │   ├── Admin/            # Admin-specific controllers
│   │   │   ├── Api/              # API controllers
│   │   │   └── ...               # Other controllers
│   │   └── Middleware/           # Custom middleware
│   ├── Jobs/                      # Queue jobs
│   ├── Models/                    # Eloquent models (100+ models)
│   ├── Services/                  # Business logic services
│   └── Traits/                    # Reusable traits
├── config/                        # Configuration files
├── database/
│   ├── migrations/               # Database migrations
│   └── seeders/                  # Database seeders
├── public/                        # Public assets
├── resources/
│   └── views/
│       ├── admin/                # Admin panel views
│       └── blog/                 # Blog views
├── routes/
│   ├── api.php                   # API routes
│   └── web.php                   # Web routes
└── storage/                       # File storage
```

---

## 🗄 Database Architecture

### Core Tables

#### 1. **users** - User Management
```sql
Key Fields:
- id (PK)
- name, first_name, last_name
- email, phone_no, password
- neighborhood_id (FK)
- country_id, state_id, city_id (FK)
- verified, status, restricted
- digilocker_verified, digilocker_kyc_data
- aadhar, passport, voter_id, driving_license (JSON)
- latitude, longitude, address
- firebase_token
- referred_status
```

#### 2. **neighborhoods** - Geographic Areas
```sql
Key Fields:
- id (PK)
- name, slug
- city_id, state_id, country_id (FK)
- latitude, longitude
- radius
- status
```

#### 3. **nearby_neighborhoods** - User's Nearby Areas
```sql
Key Fields:
- id (PK)
- user_id (FK)
- neighborhood_id (FK)
- status
```

#### 4. **posts** - User Posts
```sql
Key Fields:
- id (PK)
- user_id (FK)
- neighborhood_id (FK)
- post_type_id (FK)
- message
- status
```

#### 5. **businesses** - Business Listings
```sql
Key Fields:
- id (PK)
- user_id (FK)
- neighborhood_id (FK)
- category_id (FK)
- name, tag_line, description
- address_line1, address_line2
- status, active_status
- approved_by, approved_on
```

#### 6. **groups** - Community Groups
```sql
Key Fields:
- id (PK)
- user_id (FK)
- neighborhood_id (FK)
- name, description, image
- join_type (open/approval)
- status
```

#### 7. **events** - Community Events
```sql
Key Fields:
- id (PK)
- user_id (FK)
- neighborhood_id (FK)
- title, event_detail
- event_date, event_start_time, event_end_time
- cover_image
- is_private
- status
```

#### 8. **polls** - Community Polls
```sql
Key Fields:
- id (PK)
- user_id (FK)
- neighborhood_id (FK)
- question
- status
```

#### 9. **marketplace_products** - Marketplace Items
```sql
Key Fields:
- id (PK)
- user_id (FK)
- neighborhood_id (FK)
- category_id (FK)
- title, description, price
- status, sell_status
```

#### 10. **approvals** - User Verification
```sql
Key Fields:
- id (PK)
- user_id (FK)
- verified_by (FK to admins)
- status
- remarks
```

### Supporting Tables

#### Nearby Business Module (New Feature)
- **nearby_businesses** - Business listings
- **nearby_business_categories** - Business categories
- **nearby_business_subcategories** - Subcategories
- **nearby_business_reviews** - Reviews
- **nearby_business_ratings** - Ratings
- **nearby_business_hours** - Operating hours
- **nearby_business_menu** - Menu items
- **nearby_business_documents** - Business documents
- **nearby_sponsor_banners** - Sponsored banners

#### Notification System
- **user_notifications** - In-app notifications
- **notifications** - System notifications
- **firebase_data** - Firebase tokens
- **email_notifications** - Email notification logs

#### Referral System
- **referrals** - Referral tracking
  - referrer_user_id (FK)
  - referred_phone
  - referred_user_id (FK)
  - status (pending/completed/rejected/expired)

#### Admin & Permissions
- **admins** - Admin users
- **roles** - User roles
- **permissions** - System permissions
- **role_permissions** - Role-permission mapping

#### WhatsApp Integration
- **whatsapp_users** - WhatsApp user data
- **whatsapp_production** - Production messages
- **whatsapp_non_registered** - Non-registered users
- **whatsapp_blocked** - Blocked numbers

#### Other Important Tables
- **comments** - Post comments
- **post_favorites** - Favorited posts
- **post_emojis** - Post reactions
- **direct_messages** - DM between users
- **user_blocks** - Blocked users
- **user_deactivations** - Deactivated accounts
- **user_deletion_requests** - Account deletion requests
- **directories** - Directory listings
- **announcements** - System announcements
- **sponsor_posts** - Sponsored content

---

## 📦 Module-wise Documentation

### 1. 👤 User Management Module

**Controllers**: `AuthController`, `AdminAuthController`

**Key Features**:
- Multi-step registration process
- Document verification (Aadhar, Passport, DigiLocker)
- Email & phone verification
- User approval workflow
- Profile management

**Registration Flow**:
```
Step 1: RegisterInit
  ↓
Step 2: RegisterInitDoc (Document Upload)
  ↓
Step 3: RegisterInProcess (Neighborhood Selection)
  ↓
Step 4: RegisterFinalize (Complete Profile)
  ↓
Admin Approval
  ↓
User Verified
```

**Key Models**: `User`, `Approval`, `Awaiting`, `UserHold`

**API Endpoints**:
- `POST /api/RegisterInit` - Start registration
- `POST /api/RegisterInitDoc` - Upload documents
- `POST /api/RegisterInProcess` - Select neighborhood
- `POST /api/RegisterFinalize` - Complete registration
- `POST /api/login` - User login
- `POST /api/logout` - User logout

---

### 2. 🏘 Neighborhood Module

**Controllers**: `NeighborhoodController`, `NeighController`

**Key Features**:
- Neighborhood creation & management
- Nearby neighborhood detection (radius-based)
- Google Places API integration
- Neighborhood search
- User neighborhood assignment

**Key Models**: `Neighborhood`, `NearbyNeighborhood`, `DefaultNearbyNeighborhood`

**API Endpoints**:
- `POST /api/myneighborhood` - Get user's neighborhoods
- `POST /api/searchneighborhood` - Search neighborhoods
- `POST /api/CurrentLocation` - Update current location
- `POST /api/change-nearbystatus` - Toggle nearby neighborhood

**Admin Routes**:
- `GET /admin/neighborhood` - List neighborhoods
- `POST /admin/neighborhood_create` - Create neighborhood
- `POST /admin/auto_store` - Bulk create neighborhoods

---

### 3. 📝 Post Module

**Controllers**: `PostController`, `PostAdminController`

**Key Features**:
- Create, edit, delete posts
- Image & video attachments
- Post types (General, Question, Announcement, etc.)
- Comments & replies
- Emoji reactions
- Favorite posts
- Post reporting

**Key Models**: `Post`, `PostImage`, `PostVideo`, `Comment`, `PostEmoji`, `PostFavorite`, `PostReport`

**API Endpoints**:
- `POST /api/post` - Create post
- `POST /api/post/update` - Update post
- `POST /api/post/delete` - Delete post
- `POST /api/post_comment` - Add comment
- `POST /api/post/toggle_post_reaction` - React to post
- `POST /api/post_favorite` - Toggle favorite
- `POST /api/post/report-post` - Report post

---

### 4. 👥 Group Module

**Controllers**: `GroupController`

**Key Features**:
- Create & manage groups
- Public/Private groups
- Join requests & approvals
- Group chat
- Member management
- Favorite groups

**Key Models**: `Group`, `GroupUser`, `GroupChat`, `GroupFavourite`

**API Endpoints**:
- `POST /api/group_store` - Create group
- `POST /api/group_join` - Join group
- `POST /api/group_chat_store` - Send message
- `POST /api/group_chat_fetch` - Get messages
- `POST /api/group_favorite` - Toggle favorite

---

### 5. 🎉 Event Module

**Controllers**: `EventController`

**Key Features**:
- Create & manage events
- Event attendance tracking
- Event likes & comments
- Event image gallery
- Private/Public events
- Favorite events

**Key Models**: `Event`, `EventJoin`, `EventLike`, `EventComment`, `EventImage`, `EventFavourite`

**API Endpoints**:
- `POST /api/event_store` - Create event
- `POST /api/Attender` - Join/leave event
- `POST /api/ToggleLike` - Like event
- `POST /api/StoreComment` - Comment on event
- `POST /api/StoreImages` - Upload event images

---

### 6. 💼 Business Module

**Controllers**: `BusinessController`, `BusinessAdminController`

**Key Features**:
- Business listing creation
- Business categories
- Ratings & reviews
- Business hours & weekly offs
- Document verification
- Business approval workflow
- Favorite businesses

**Key Models**: `Business`, `BusinessCategory`, `BusinessRating`, `BusinessReview`, `BusinessMedia`, `BusinessDocument`, `BusinessFavourite`

**API Endpoints**:
- `POST /api/business_store` - Create business
- `POST /api/business_rating` - Rate business
- `POST /api/business_review` - Review business
- `POST /api/business/favourite/add` - Toggle favorite

---

### 7. 🏪 Nearby Business Module (New)

**Controllers**: `Admin\NearbyBusinessController`, `Api\NearbyController`

**Key Features**:
- Advanced business listings
- Categories & subcategories
- Menu management
- Operating hours (regular & special)
- Tariff/pricing slabs
- Reviews with images
- Review likes & replies
- Business bookmarks
- Sponsored banners

**Key Models**: 
- `NearbyBusiness`
- `NearbyBusinessCategory`
- `NearbyBusinessSubcategory`
- `NearbyBusinessReview`
- `NearbyBusinessRating`
- `NearbyBusinessMenu`
- `NearbyBusinessHour`
- `NearbySponsorBanner`

**API Endpoints**:
- `GET /api/nearby/categories` - Get categories
- `POST /api/nearby/businesses` - Get businesses
- `POST /api/nearby/businesses/submit` - Submit business
- `POST /api/nearby/businesses/rating-review` - Submit review
- `POST /api/nearby/businesses/save` - Bookmark business

---

### 8. 🛒 Marketplace Module

**Controllers**: `MarketPlaceController`

**Key Features**:
- Product listings
- Product categories
- Product search & filters
- Wishlist
- Chat with seller
- Mark as sold

**Key Models**: `MarketplaceProduct`, `MarketplaceCategory`, `MarketplaceWishlist`, `MarketplaceProductChat`

**API Endpoints**:
- `POST /api/marketplace/StoreProduct` - Create product
- `POST /api/marketplace/toggleWishlist` - Toggle wishlist
- `POST /api/marketplace/chat/create` - Chat with seller
- `POST /api/marketplace/SearchProducts` - Search products

---

### 9. 📊 Poll Module

**Controllers**: `PollController`

**Key Features**:
- Create polls with multiple options
- Vote on polls
- Poll results
- Favorite polls

**Key Models**: `Poll`, `PollOption`, `PollVote`, `PollFavourite`

**API Endpoints**:
- `POST /api/poll/create` - Create poll
- `POST /api/poll/vote` - Vote on poll
- `POST /api/poll/favourite/add` - Toggle favorite

---

### 10. 💬 Direct Message Module

**Controllers**: `DirectMessageController`

**Key Features**:
- One-on-one messaging
- Message attachments
- Chat list
- Message deletion
- Member search

**Key Models**: `DirectMessage`, `DirectMessageMedia`, `UserConversation`

**API Endpoints**:
- `POST /api/direct-message/send` - Send message
- `POST /api/direct-message/messages` - Get conversation
- `POST /api/direct-message/chats` - Get chat list
- `POST /api/members_list` - Search members

---

### 11. 📢 Notification Module

**Controllers**: `NotificationController`, `UserNotificationController`

**Key Features**:
- Push notifications (Firebase)
- In-app notifications
- Email notifications
- WhatsApp notifications
- Notification templates
- Scheduled notifications
- Bulk notifications

**Key Models**: `UserNotification`, `Notification`, `NotificationTemplate`, `FirebaseData`

**API Endpoints**:
- `GET /api/notifications` - Get notifications
- `POST /api/notifications/mark-read` - Mark as read
- `POST /api/notifications/mark-all-read` - Mark all as read
- `GET /api/notifications/unread-count` - Get unread count

**Admin Features**:
- Send bulk notifications
- Schedule notifications
- Target by neighborhood/city/state
- Notification analytics

---

### 12. 🔐 Admin Panel Module

**Controllers**: `AdminAuthController`

**Key Features**:
- User approval/rejection
- Content moderation
- Role & permission management
- Analytics dashboard
- Export functionality (Excel/PDF)
- Member conversations tracking

**Admin Routes**:
- `/admin/dashboard` - Dashboard
- `/admin/members` - User management
- `/admin/members_request` - Pending approvals
- `/admin/posts` - Post management
- `/admin/businesses` - Business management
- `/admin/roles` - Role management
- `/admin/permissions` - Permission management

**Key Models**: `Admin`, `Role`, `Permission`, `RolePermission`

---

### 13. 🎁 Referral Module

**Controllers**: `ReferralController`

**Key Features**:
- Generate referral codes
- Track referrals
- Validate referral eligibility
- Neighborhood-based validation
- Referral statistics

**Key Models**: `Referral`

**API Endpoints**:
- `POST /api/referrals/create` - Create referral
- `POST /api/referrals/validate-code` - Validate code
- `POST /api/referrals/complete` - Complete referral
- `POST /api/referrals/user-referrals` - Get user referrals
- `POST /api/referrals/stats` - Get statistics

**Referral Logic**:
- User must be verified to refer
- User must have uploaded documents
- Admin must have approved documents
- Referred user must be in referrer's neighborhood

---

### 14. 📱 WhatsApp Integration Module

**Controllers**: `MessageController`

**Key Features**:
- WhatsApp webhook handling
- Bulk message sending
- Template messages
- Message status tracking
- Non-registered user tracking

**Key Models**: `WhatsappUser`, `WhatsappProduction`, `WhatsappNonRegistered`, `WhatsappBlocked`

**Routes**:
- `POST /whatsapp-webhook` - Webhook handler
- `/admin/message_form` - Send messages
- `/admin/whatsappStatus` - Message status

---

### 15. 🔒 User Block Module

**Controllers**: `BlockController`

**Key Features**:
- Block/unblock users
- Blocked users list
- Hide blocked user content

**Key Models**: `UserBlock`

**API Endpoints**:
- `POST /api/block-user` - Block user
- `POST /api/unblock-user` - Unblock user
- `GET /api/blocked-users` - Get blocked list

---

### 16. 📂 Directory Module

**Controllers**: `DirectoryController`

**Key Features**:
- Directory listings
- Directory categories
- Neighborhood-specific directories

**Key Models**: `Directory`, `DirectoryCategory`, `DirectoryNeighborhood`

**API Endpoints**:
- `GET /api/directories` - Get directories

---

### 17. 📰 Blog Module

**Controllers**: `BlogController`, `BlogAdminController`

**Key Features**:
- Blog post management
- Categories & tags
- Author management
- SEO meta tags

**Key Models**: `BlogPost`, `BlogCategory`, `BlogAuthor`, `BlogImage`

**Routes**:
- `GET /blogs` - Blog listing
- `GET /blogs/{slug}` - Single blog post
- `/admin/blog-panel` - Admin blog management

---

### 18. 📋 Announcement Module

**Controllers**: `AnnouncementController`

**Key Features**:
- System-wide announcements
- Location-based targeting
- Schedule announcements
- Active/inactive status

**Key Models**: `Announcement`, `AnnouncementCountry`, `AnnouncementState`, `AnnouncementCity`, `AnnouncementNeighborhood`

---

### 19. 💰 Sponsor Post Module

**Controllers**: `SponsorPostController`

**Key Features**:
- Sponsored content
- Location targeting
- Click & view tracking
- Active/inactive status

**Key Models**: `SponsorPost`, `SponsorPostView`, `SponsorPostClick`

---

### 20. 🔍 DigiLocker Integration

**Controllers**: `DigiLockerController`

**Key Features**:
- DigiLocker authentication
- Document fetching (Aadhaar)
- KYC verification
- Mobile deep linking

**API Endpoints**:
- `GET /digilocker/initiate` - Start DigiLocker flow
- `GET /digilocker/callback` - Handle callback
- `GET /api/digilocker/verification-status` - Check status

---

## 🔐 Authentication & Authorization

### JWT Authentication
```php
// Middleware: auth:api
// Token in header: Authorization: Bearer {token}
```

### User Status Checks
```php
Middleware: check.user.status
- Checks if user is restricted
- Checks if user is deactivated
- Checks if user is deleted
```

### Admin Authentication
```php
Middleware: admin
- Session-based authentication
- Role-based access control
```

### Permission System
```php
Middleware: check.admin.permission
- Checks admin permissions for routes
- Based on roles and permissions tables
```

---

## 🔌 Third-Party Integrations

### 1. Firebase (Push Notifications)
```php
Service: PushNotiService
Config: config/services.php
```

### 2. Google Maps API
```php
Used for:
- Neighborhood location
- Place autocomplete
- Geocoding
```

### 3. DigiLocker
```php
Service: DigiLockerController
OAuth 2.0 flow
Document types: Aadhaar, Passport, Voter ID, Driving License etc.
```

### 4. WhatsApp Business API
```php
Service: WhatsAppService
Webhook: /whatsapp-webhook
```

### 5. Fast2SMS (OTP)
```php
Controller: OtpController
Used for phone verification
```

### 6. Email (SMTP/Mailtrap)
```php
Service: MailService
Config: config/mail.php
```

### 7. Google Cloud Storage
```php
Used for file storage
Config: config/filesystems.php
```

---

## 🚀 Deployment & Configuration

### Environment Variables (.env)
```env
# App
APP_NAME=NeighbrsNook
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourapp.com

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password

# JWT
JWT_SECRET=your_jwt_secret

# Firebase
FIREBASE_CREDENTIALS=path/to/credentials.json

# Google Maps
GOOGLE_MAPS_API_KEY=your_api_key

# DigiLocker
DIGILOCKER_CLIENT_ID=your_client_id
DIGILOCKER_CLIENT_SECRET=your_client_secret
DIGILOCKER_REDIRECT_URI=your_redirect_uri

# WhatsApp
WHATSAPP_API_URL=your_whatsapp_api
WHATSAPP_TOKEN=your_token

# Fast2SMS
FAST2SMS_API_KEY=your_api_key

# Mail
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
```

### Installation Steps
```bash
# 1. Clone repository
git clone <repository-url>

# 2. Install dependencies
composer install

# 3. Copy environment file
cp .env.example .env

# 4. Generate app key
php artisan key:generate

# 5. Generate JWT secret
php artisan jwt:secret

# 6. Run migrations
php artisan migrate

# 7. Seed database
php artisan db:seed

# 8. Create storage link
php artisan storage:link

# 9. Set permissions
chmod -R 775 storage bootstrap/cache
```

### Queue Worker
```bash
# Start queue worker
php artisan queue:work --tries=3

# Or use supervisor for production
```

### Cron Jobs
```bash
# Add to crontab
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

---

## 📊 Key Business Logic

### User Approval Workflow
1. User registers → `init_status = 1`
2. User uploads documents → `doc_status = 1`
3. Admin reviews → Creates `Approval` record
4. Admin approves → `verified = 1`, `status = 1`
5. User can access full features

### Neighborhood Assignment
1. User selects primary neighborhood
2. System calculates nearby neighborhoods (radius-based)
3. User can toggle nearby neighborhoods
4. Content filtered by user's neighborhoods

### Content Visibility Rules
- Posts/Events/Groups visible to users in same neighborhood
- Blocked users' content hidden
- Deactivated users' content hidden
- Private events only visible to invited users

### Referral Validation
1. Referrer must be verified
2. Referrer must have uploaded documents
3. Referred user must be in referrer's neighborhood (or nearby)
4. Referral expires after 30 days

---

## 🐛 Common Issues & Solutions

### Issue 1: JWT Token Invalid
**Solution**: Regenerate JWT secret and clear cache
```bash
php artisan jwt:secret
php artisan config:clear
```

### Issue 2: Queue Jobs Not Processing
**Solution**: Restart queue worker
```bash
php artisan queue:restart
```

### Issue 3: Storage Link Broken
**Solution**: Recreate storage link
```bash
php artisan storage:link
```

### Issue 4: Firebase Push Not Working
**Solution**: Check Firebase credentials and token
```php
// Verify firebase_token in users table
// Check Firebase credentials file
```

---

## 📞 Support & Contacts

### Important Files
- **API Collection**: `API Collections/NeighbrsNook New Api.postman_collection.json`
- **Database Backup**: `u889605001_nbnook.sql`
- **Nearby Module Docs**: `NearBy.md`

### Key Services
```php
app/Services/
├── PushNotiService.php          # Push notifications
├── MailService.php              # Email sending
├── WhatsAppService.php          # WhatsApp integration
├── InAppNotiService.php         # In-app notifications
└── UserCleanupService.php       # User data cleanup
```

### Important Traits
```php
app/Traits/
├── ConvertsNullToEmpty.php      # Converts null to empty string
├── HidesDeactivatedUserData.php # Hides deactivated user data
├── EmailNotificationTrait.php   # Email notification helper
└── NotificationTrait.php        # Notification helper
```

---

## 📝 Notes for New Developer

1. **Always check user status** before allowing actions
2. **Use middleware** for authentication and authorization
3. **Follow neighborhood-based filtering** for content
4. **Handle blocked users** in all queries
5. **Use queues** for heavy operations (emails, notifications)
6. **Log errors** properly for debugging
7. **Test with Postman collection** provided
8. **Check API documentation** in routes/api.php
9. **Use transactions** for critical operations
10. **Follow Laravel best practices**

---

## 🎓 Learning Resources

### Laravel Documentation
- https://laravel.com/docs

### JWT Authentication
- https://jwt-auth.readthedocs.io/

### Firebase PHP SDK
- https://firebase-php.readthedocs.io/

### Google Maps API
- https://developers.google.com/maps

---

**Document Version**: 1.0  
**Last Updated**: 17-04-2026 
**Prepared By**: Pavan Kumar Dubey
**Project**: Neighbrsnook

---

## 🔄 Quick Reference Commands

```bash
# Clear all cache
php artisan optimize:clear

# Run migrations
php artisan migrate

# Seed database
php artisan db:seed --class=AdminSeeder

# Create admin user
php artisan db:seed --class=AdminSeeder

# Export data
php artisan export:members

# Queue worker
php artisan queue:work

# Test notification
php artisan test:notification {user_id}
```

---

**End of Documentation**

