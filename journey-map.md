# MBS Backend - Project Journey Map

## 📋 Project Overview

**Project Name:** MBS Backend  
**Type:** Laravel 12 RESTful API Backend  
**Framework:** Laravel Framework (PHP 8.2+)  
**Purpose:** Medical Billing System backend providing API services for healthcare billing, patient management, and subscription-based services

---

## 🏗️ Architecture & Technology Stack

### Core Technologies
- **Framework:** Laravel 12.x
- **PHP Version:** ^8.2
- **Authentication:** Laravel Sanctum (Token-based API authentication)
- **Database:** MySQL/MariaDB (via Laravel Eloquent ORM)
- **API Design:** RESTful API with versioned endpoints (v1, v2)

### Key Dependencies
- **AWS SDK:** `aws/aws-sdk-php` - AWS services integration (S3, SNS)
- **PDF Generation:** `barryvdh/laravel-dompdf` - Billing PDF generation
- **JWT:** `firebase/php-jwt` - JWT token handling
- **File Storage:** `league/flysystem-aws-s3-v3` - AWS S3 file storage
- **Development Tools:**
  - `barryvdh/laravel-debugbar` - Debug toolbar
  - Laravel Pint - Code style fixer
  - PHPUnit - Testing framework

---

## 🎯 Main Components

### 1. **API Controllers** (`app/Http/Controllers/`)

#### API v1 Controllers (`api/v1/`)
| Controller | Responsibility |
|-----------|---------------|
| `ApiAuthController` | User authentication (signup, login, OTP verification, password reset) |
| `SubscriptionController` | Subscription package management, purchase verification, webhooks |
| `BillingController` | Billing creation, history, summary, email resend |
| `PatientController` | Patient data management |
| `FAQController` | FAQ management |
| `NotificationController` | Push notification handling |
| `S3UploadController` | File upload to AWS S3 |
| `CountriesController` | Country data retrieval |
| `GeminiController` | Gemini API integration |
| `OnlineOfflineController` | Data sync (push/pull) for offline mode |
| `BaseApiController` | Base controller with standardized response methods |

#### Root Level Controllers
| Controller | Responsibility |
|-----------|---------------|
| `ServiceManagementController` | Service CRUD operations |
| `ServiceCategoryController` | Service category management |
| `CategoryServicesController` | Service-category mapping |
| `FavouriteController` | User favorites management |

#### Admin Controllers (`admin/`)
| Controller | Responsibility |
|-----------|---------------|
| `AdminAuthController` | Admin authentication |
| `AdminDashboardController` | Dashboard statistics |
| `AdminUserController` | User management |
| `TransactionController` | Transaction monitoring |

### 2. **Models** (`app/Models/`)

| Model | Purpose |
|-------|---------|
| `User` | Core user model with Sanctum authentication |
| `Service` | Medical services catalog |
| `ServiceCategories` | Service categorization |
| `ServiceCategoryMap` | Many-to-many service-category relationship |
| `PatientDetails` | Patient information |
| `Billing` | Billing records |
| `Cart` | Shopping cart for services |
| `Favourite` | User favorites |
| `SubscriptionPackages` | Available subscription plans |
| `UserSubscription` | User subscription records |
| `SubscribedOrgTransaction` | Organization subscription transactions |
| `SubscriptionWebhook` | Webhook logs (Android/iOS) |
| `TransactionHistory` | Payment transaction history |
| `Verification` | OTP verification records |
| `FAQ` | Frequently asked questions |
| `Designation` | User designations/roles |
| `Roles` | User role definitions |

### 3. **Services** (`app/Services/`)

| Service | Purpose |
|---------|---------|
| `SnsNotificationService` | AWS SNS SMS notification service |

### 4. **Traits** (`app/Traits/`)

| Trait | Purpose |
|-------|---------|
| `Common_trait` | Common utility methods shared across models |
| `PurchaseTrait` | Subscription purchase verification logic |
| `SearchHelper` | Search functionality helpers |

### 5. **Middleware** (`app/Http/Middleware/`)

| Middleware | Purpose |
|-----------|---------|
| `Authenticate` | Standard Laravel authentication |
| `AuthenticateApi` | API-specific authentication |
| `CheckUserStatus` | Verify user account status (active/blocked) |
| `IsSubscribed` | Check if user has active subscription |
| `PreventBackHistory` | Prevent browser back button on certain pages |
| `RedirectIfAuthenticated` | Redirect authenticated users |

---

## 🗄️ Database Architecture

### Core Tables (Migrations)

| Migration | Table | Purpose |
|-----------|-------|---------|
| `create_users_table` | `users` | User accounts |
| `create_personal_access_tokens_table` | `personal_access_tokens` | Sanctum API tokens |
| `create_verifications_table` | `verifications` | OTP verification records |
| `create_otp_templates_table` | `otp_templates` | OTP message templates |
| `mbs_patient_details` | `patient_details` | Patient records |
| `create_service_categories_table` | `service_categories` | Service categories |
| `create_services_table` | `services` | Medical services |
| `service_category_map_table` | `service_category_map` | Services-categories mapping |
| `create_cart_table` | `cart` | Shopping cart items |
| `create_billing_table` | `billing` | Billing records |
| `create_table_mbs_transaction_history` | `transaction_history` | Payment transactions |
| `create_table_mbs_favourites` | `favourites` | User favorites |
| `create_subscription_package_table` | `subscription_packages` | Subscription plans |
| `create_user_subscription_table` | `user_subscriptions` | User subscriptions |
| `create_subscribed_org_transaction_table` | `subscribed_org_transactions` | Organization subscription payments |
| `create_subscription_webhook_table` | `subscription_webhooks` | Webhook event logs |
| `mbs_designations` | `designations` | Professional designations |
| `create_table_roles` | `roles` | User roles |
| `create_table_mbs_faq` | `faqs` | FAQ content |
| `create_cache_table` | `cache` | Laravel cache storage |
| `create_jobs_table` | `jobs` | Queue jobs |

---

## 🔌 API Structure

### API Versioning
- **Version 1:** `/api/v1/*` (Primary API)
- **Version 2:** `/api/v2/*` (Future version)
- **Legacy:** `/api/*` (Fallback routes)

### Authentication Routes (`/api/v1/auth/`)

#### Public Routes (No Authentication)
```
POST /api/v1/checkEmail
POST /api/v1/auth/login
POST /api/v1/signup
POST /api/v1/send-otp
POST /api/v1/verify-otp
POST /api/v1/forgot-password
GET  /api/v1/get-countries
```

#### Protected Routes (Requires `auth:sanctum`)
```
GET  /api/v1/user
GET  /api/v1/auth/profile
POST /api/v1/auth/updateProfile
POST /api/v1/auth/setup-profile
POST /api/v1/auth/change-password
POST /api/v1/auth/logout
DELETE /api/v1/auth/delete-user
GET  /api/v1/auth/get-designations
```

### Feature-Specific Routes

#### Patient Management
```
POST /api/v1/patient/add-patient
GET  /api/v1/patient/get-patients
```

#### Service & Category Management
```
POST /api/v1/service/get-category
POST /api/v1/service/get-services (Requires subscription)
POST /api/v1/service/add-to-cart
POST /api/v1/service/get-cart
POST /api/v1/service/remove-from-cart
POST /api/v1/service/delete-cart
```

#### Favourites
```
POST /api/v1/favourite/add
POST /api/v1/favourite/remove
POST /api/v1/favourite/toggle
GET  /api/v1/favourites
```

#### Billing
```
POST /api/v1/billing/add (Requires subscription)
POST /api/v1/billing/history
POST /api/v1/billing/summary
POST /api/v1/billing/resend-email
```

#### Subscriptions
```
GET  /api/v1/subscription-packages
POST /api/v1/subscription/verify-purchase
GET  /api/v1/subscription/my-subscription
GET  /api/v1/subscription/subscription-history
POST /api/v1/subscription/cancel-subscription
POST /api/v1/subscription/restore-purchase
POST /api/v1/subscription/android-webhook
POST /api/v1/subscription/ios-webhook
```

#### Offline Sync
```
POST /api/v1/data/push
POST /api/v1/data/pull
```

#### FAQ
```
GET /api/v1/faq/show-faqs
```

---

## 👥 User Roles & Authentication

### Authentication System
- **Method:** Laravel Sanctum (Token-based)
- **Token Storage:** `personal_access_tokens` table
- **Password Reset:** Email-based with token
- **OTP Verification:** SMS/Email OTP with 10-minute expiry
- **Rate Limiting:** Throttling on OTP endpoints (`otp_limit`)

### User Status Validation
- Middleware checks user status before allowing access
- Supports user blocking/activation functionality

### Subscription-Based Access Control
- Certain features require active subscription
- `check.user.subscribe` middleware enforces subscription validation
- Multiple subscription types: Android, iOS, Web

---

## 🎨 Core Features/Modules

### 1. **User Management**
- Multi-role user registration (Child, Parent, Business)
- Profile management with photo upload
- Account deletion (soft delete support)
- Status management (active/blocked)

### 2. **Authentication & Security**
- Email/password authentication
- Social authentication support
- OTP verification (email/SMS)
- Password reset flow
- Device tracking (device_type, device_id)
- Forgot password with email verification

### 3. **Patient Management**
- Add/update patient details
- Patient listing
- Patient-provider relationship

### 4. **Medical Services Catalog**
- Service categories
- Service listings
- Service-category mapping
- Search functionality
- Favorites system

### 5. **Billing System**
- Create billing records
- Generate PDF invoices (DomPDF)
- Billing history
- Billing summary reports
- Email billing documents
- Cart functionality for multiple services
- Bill count tracking per user

### 6. **Subscription Management**
- Multiple subscription packages
- In-app purchase verification (Android/iOS)
- Subscription history tracking
- Webhook handling for payment events
- Auto-renewal support
- Subscription cancellation
- Purchase restoration
- Organization subscriptions

### 7. **Notifications**
- AWS SNS SMS notifications
- Email notifications (OTP, password reset)
- Push notifications

### 8. **File Management**
- AWS S3 file upload
- Profile photo storage
- Document storage
- Local/cloud storage toggle

### 9. **Offline Sync**
- Data push/pull mechanism
- Supports offline-first mobile apps
- Conflict resolution

### 10. **Admin Panel**
- Admin authentication
- Dashboard analytics
- User management
- Transaction monitoring
- Service/category management

---

## 🔗 Third-Party Integrations

### 1. **AWS Services**
- **S3:** File storage for uploads, profile photos, documents
- **SNS:** SMS notifications via AWS Simple Notification Service
- **Configuration:** Via environment variables (`AWS_*` keys)

### 2. **Payment Processing**
- **Android:** Google Play in-app purchases
- **iOS:** Apple App Store in-app purchases
- **Webhooks:** Real-time payment event processing

### 3. **Gemini API**
- AI integration for enhanced features
- API key management

### 4. **Email Service**
- Laravel Mail for transactional emails
- OTP delivery
- Password reset emails
- Billing email delivery

---

## 🚀 Infrastructure & Configuration

### Environment Configuration
- **Application:** `config/app.php`
- **Database:** `config/database.php`
- **Authentication:** `config/auth.php`, `config/sanctum.php`
- **File Systems:** `config/filesystems.php` (S3 configuration)
- **Mail:** `config/mail.php`
- **Queue:** `config/queue.php`
- **Custom Constants:** `config/constants.php`
- **Table Names:** `config/tables.php`
- **Services:** `config/services.php`

### Key Constants
```php
FILE_UPLOAD_LOCATION = 'local'
UPLOADS = 'uploads'
USER_PROFILE_PHOTO = 'profile_photo'
PER_PAGE = 15
OTP_EXPIRY_MINUTES = 10
```

### Queue System
- Background job processing
- Email queue
- Notification queue

### Logging
- Comprehensive error logging
- Transaction logging
- Webhook logging
- Debug toolbar (development)

---

## 📁 Directory Structure

```
MBS_Backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── admin/           # Admin panel controllers
│   │   │   ├── api/v1/          # API v1 controllers
│   │   │   └── *.php            # Shared controllers
│   │   └── Middleware/          # Custom middleware
│   ├── Models/                  # Eloquent models
│   ├── Services/                # Business logic services
│   ├── Traits/                  # Reusable traits
│   ├── Mail/                    # Mail classes
│   ├── Notifications/           # Notification classes
│   ├── Jobs/                    # Queue jobs
│   └── helpers.php              # Global helper functions
├── config/                      # Configuration files
├── database/
│   ├── migrations/              # Database migrations
│   ├── seeders/                 # Database seeders
│   └── factories/               # Model factories
├── routes/
│   ├── api.php                  # Legacy API routes
│   ├── api_v1.php               # API v1 routes
│   ├── api_v2.php               # API v2 routes
│   ├── web.php                  # Web routes (admin panel)
│   └── console.php              # Artisan commands
├── resources/
│   ├── views/                   # Blade templates
│   ├── js/                      # JavaScript assets
│   └── css/                     # CSS assets
├── public/
│   ├── uploads/                 # Public file uploads
│   ├── storage/                 # Public storage link
│   └── index.php                # Entry point
├── storage/
│   ├── app/                     # Application storage
│   ├── logs/                    # Application logs
│   └── framework/               # Framework cache/sessions
├── tests/                       # PHPUnit tests
└── vendor/                      # Composer dependencies
```

---

## 🔄 Workflow Examples

### User Registration Flow
1. User submits signup data → `ApiAuthController::signup()`
2. Email validation and uniqueness check
3. OTP sent via SMS (AWS SNS) → `sendOtpVerification()`
4. User verifies OTP → `verifyOtp()`
5. Account activated, Sanctum token issued
6. Profile setup → `setupProfile()`

### Billing Creation Flow
1. User adds services to cart → `CategoryServicesController::addToCart()`
2. User reviews cart → `getCart()`
3. User creates billing → `BillingController::createBilling()`
   - Subscription check via middleware
   - PDF invoice generated (DomPDF)
   - Email sent with invoice
   - Transaction recorded
4. Bill count incremented for user

### Subscription Purchase Flow
1. User views packages → `SubscriptionController::getSubscriptionPackages()`
2. User initiates purchase (in-app)
3. Platform webhook received → `handleAndroidWebhook()` / `handleIosWebhook()`
4. Purchase verified → `verifyPurchase()`
5. Subscription created/updated in `user_subscriptions`
6. Transaction logged in `subscribed_org_transactions`

---

## 🛡️ Security Features

1. **Authentication:** Sanctum token-based authentication
2. **Authorization:** Middleware-based access control
3. **Rate Limiting:** Throttling on sensitive endpoints (OTP)
4. **Input Validation:** Laravel validators on all inputs
5. **CSRF Protection:** Enabled for web routes
6. **SQL Injection Prevention:** Eloquent ORM query builder
7. **Password Hashing:** Bcrypt hashing
8. **Soft Deletes:** User data retention with soft delete
9. **Status Checking:** Active user verification middleware
10. **Subscription Validation:** Feature access control via subscription

---

## 📊 Response Format

### Success Response
```json
{
    "success": true,
    "data": { ... },
    "message": "Success message"
}
```

### Error Response
```json
{
    "success": false,
    "message": "Error message",
    "errors": { ... },
    "code": 404
}
```

---

## 🔧 Development Tools

- **Code Style:** Laravel Pint
- **Debug:** Laravel Debugbar
- **Testing:** PHPUnit
- **API Testing:** Built-in testing suite
- **Logging:** Laravel Pail (real-time log viewing)
- **Queue Monitoring:** `php artisan queue:listen`

### Development Commands
```bash
composer dev       # Run concurrent dev servers (app, queue, logs, vite)
php artisan serve  # Start development server
php artisan queue:listen --tries=1
php artisan pail --timeout=0
npm run dev        # Vite frontend build
```

---

## 📈 Scalability Considerations

1. **API Versioning:** Supports multiple API versions for backward compatibility
2. **Queue System:** Offloads heavy tasks (emails, notifications)
3. **Cloud Storage:** AWS S3 for scalable file storage
4. **Database Indexing:** Eloquent model optimization
5. **Caching:** Laravel cache system
6. **CDN Ready:** Static assets can be served via CDN

---

## 🎯 Key Business Logic

1. **Subscription-Based Access:** Premium features locked behind subscriptions
2. **Multi-Platform Support:** Android, iOS, Web clients
3. **Offline Capabilities:** Data sync for offline mobile apps
4. **Bill Tracking:** Per-user bill count monitoring
5. **Service Marketplace:** Catalog of medical billing services
6. **Multi-Tenant Ready:** Organization/business user support
7. **Webhook Integration:** Real-time payment event handling

---

## 📝 Notes

- Project uses Laravel 12 (latest version as of creation)
- PHP 8.2+ required for modern PHP features
- Multi-role user system (Child, Parent, Business, Admin)
- Follows RESTful API best practices
- Comprehensive error logging and monitoring
- Mobile-first approach with offline sync capabilities
- HIPAA-consideration for patient data handling (implied by medical context)

---

**Document Version:** 1.0  
**Last Updated:** March 16, 2026  
**Maintained By:** Development Team
