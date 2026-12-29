# GitHub Copilot Instructions for MBS Backend

## Project Overview
This is a Laravel 12 Medical Billing System (MBS) backend application providing RESTful API services for healthcare billing, patient management, and subscription-based features.

---

## 🎯 Coding Standards & Best Practices

### 1. **Laravel Conventions**

#### Naming Conventions
- **Controllers**: PascalCase with `Controller` suffix (e.g., `BillingController`)
- **Models**: Singular PascalCase (e.g., `User`, `Service`)
- **Traits**: PascalCase with `Trait` suffix (e.g., `CommonTrait`, `PurchaseTrait`)
- **Middleware**: PascalCase (e.g., `CheckUserStatus`, `IsSubscribed`)
- **Variables & Methods**: camelCase (e.g., `$userId`, `getUserProfile()`)
- **Database Tables**: Plural snake_case (e.g., `users`, `patient_details`)
- **Database Columns**: snake_case (e.g., `user_id`, `created_at`)
- **Routes**: kebab-case (e.g., `/api/v1/billing/resend-email`)

#### Class Structure
```php
<?php

namespace App\Http\Controllers\api\v1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Handles user authentication operations
 */
class AuthController extends BaseApiController
{
    /**
     * Register a new user
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function register(Request $request): JsonResponse
    {
        // Implementation
    }
}
```

### 2. **Type Declarations**

**ALWAYS include return types and parameter types:**

```php
// ✅ CORRECT
public function getUserById(int $userId): ?User
{
    return User::find($userId);
}

public function getSubscriptions(): Collection
{
    return UserSubscription::all();
}

// ❌ INCORRECT
public function getUserById($userId)
{
    return User::find($userId);
}
```

### 3. **Validation - Use Form Requests**

**Prefer Form Request classes over inline validation:**

```php
// ✅ CORRECT - Create Form Request Classes
// app/Http/Requests/CreateBillingRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateBillingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_id' => 'required|integer|exists:patient_details,id',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'patient_id.required' => 'Patient ID is required',
            'patient_id.exists' => 'Invalid patient ID',
        ];
    }
}

// Controller
public function createBilling(CreateBillingRequest $request): JsonResponse
{
    $validated = $request->validated();
    // Process billing
}

// ❌ INCORRECT - Inline validation in controllers
public function createBilling(Request $request)
{
    $validator = Validator::make($request->all(), [
        'patient_id' => 'required|integer|exists:patient_details,id',
    ]);
    
    if ($validator->fails()) {
        return $this->sendError($validator->errors()->first(), [], 422);
    }
}
```

### 4. **Exception Handling**

**Use specific exception types, never catch generic `\Exception`:**

```php
// ✅ CORRECT
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use App\Exceptions\SubscriptionNotFoundException;

public function getSubscription(int $userId): JsonResponse
{
    try {
        $subscription = UserSubscription::where('user_id', $userId)
            ->firstOrFail();
            
        return $this->sendResponse($subscription, 'Subscription retrieved');
        
    } catch (ModelNotFoundException $e) {
        Log::warning("Subscription not found for user {$userId}");
        return $this->sendError('Subscription not found', [], 404);
        
    } catch (ValidationException $e) {
        return $this->sendError('Validation failed', $e->errors(), 422);
    }
}

// ❌ INCORRECT - Generic exception catch
try {
    // code
} catch (\Exception $e) {
    return $this->sendError('Some error occurred', [$e->getMessage()], 500);
}
```

**NEVER expose exception messages directly to users (security risk):**

```php
// ❌ SECURITY RISK - Exposes internal details
catch (\Exception $e) {
    return $this->sendError('Error', [$e->getMessage()], 500);
}

// ✅ CORRECT - Log detail, return generic message
catch (\Exception $e) {
    Log::error('Billing creation failed', [
        'user_id' => $userId,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    return $this->sendError('Unable to process billing', [], 500);
}
```

### 5. **Service Layer Architecture**

**Move business logic to Service classes:**

```php
// ✅ CORRECT
// app/Services/BillingService.php
namespace App\Services;

use App\Models\Billing;
use App\Models\Cart;
use Illuminate\Support\Collection;

class BillingService
{
    public function createBillingFromCart(int $patientId, ?string $notes = null): Billing
    {
        $cartItems = Cart::where('patient_id', $patientId)->get();
        
        if ($cartItems->isEmpty()) {
            throw new \InvalidArgumentException('Cart is empty');
        }
        
        $totalAmount = $cartItems->sum(fn($item) => $item->quantity * $item->service->mbs_price);
        
        return Billing::create([
            'patient_id' => $patientId,
            'total_amount' => $totalAmount,
            'notes' => $notes,
        ]);
    }
}

// Controller (thin)
class BillingController extends BaseApiController
{
    public function __construct(
        private BillingService $billingService
    ) {}
    
    public function createBilling(CreateBillingRequest $request): JsonResponse
    {
        try {
            $billing = $this->billingService->createBillingFromCart(
                $request->validated('patient_id'),
                $request->validated('notes')
            );
            
            return $this->sendResponse($billing, 'Billing created successfully');
            
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), [], 422);
        }
    }
}

// ❌ INCORRECT - All logic in controller
public function createBilling(Request $request)
{
    // 100+ lines of business logic in controller
}
```

### 6. **Eloquent Over Query Builder**

**Prefer Eloquent models over DB facade:**

```php
// ✅ CORRECT - Use Eloquent
$user = User::where('email', $email)->first();

// ❌ INCORRECT - Raw DB queries
$user = DB::table('users')->where('email', $email)->first();
```

### 7. **API Resources for Consistent Responses**

**Always use API Resources for model transformation:**

```php
// ✅ CORRECT
// app/Http/Resources/UserResource.php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->first_name,
            'email' => $this->email,
            'profile_photo' => $this->profile_photo,
            'subscription' => new SubscriptionResource($this->whenLoaded('activeSubscription')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

// Controller
return $this->sendResponse(
    new UserResource($user),
    'User retrieved successfully'
);

// ❌ INCORRECT - Raw model in response
return $this->sendResponse($user, 'User retrieved');
```

### 8. **Constants & Enums**

**Use constants or enums instead of magic numbers/strings:**

```php
// ✅ CORRECT
// app/Enums/UserStatus.php
namespace App\Enums;

enum UserStatus: int
{
    case INACTIVE = 0;
    case ACTIVE = 1;
    case SUSPENDED = 2;
    
    public function label(): string
    {
        return match($this) {
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::SUSPENDED => 'Suspended',
        };
    }
}

// Usage
if ($user->status === UserStatus::ACTIVE->value) {
    // Process
}

// ❌ INCORRECT - Magic numbers
if ($user->status == 1) {
    // What does 1 mean?
}
```

### 9. **Dependency Injection**

**Use constructor injection, not facades in methods:**

```php
// ✅ CORRECT
use App\Services\NotificationService;
use Illuminate\Contracts\Cache\Repository as Cache;

class UserController extends Controller
{
    public function __construct(
        private NotificationService $notifications,
        private Cache $cache
    ) {}
    
    public function notify(int $userId): JsonResponse
    {
        $user = $this->cache->remember(
            "user.{$userId}",
            3600,
            fn() => User::findOrFail($userId)
        );
        
        $this->notifications->send($user, 'Welcome!');
        
        return $this->sendResponse(null, 'Notification sent');
    }
}

// ❌ INCORRECT - Facades everywhere
use Illuminate\Support\Facades\Cache;

public function notify($userId)
{
    $user = Cache::remember("user.{$userId}", 3600, function() use ($userId) {
        return User::findOrFail($userId);
    });
}
```

### 10. **PHPDoc Documentation**

**Document all public methods:**

```php
/**
 * Create a new billing record from cart items
 *
 * @param int $patientId The patient's ID
 * @param string|null $notes Optional billing notes
 * @return Billing The created billing record
 * @throws \InvalidArgumentException If cart is empty
 * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If patient not found
 */
public function createBilling(int $patientId, ?string $notes = null): Billing
{
    // Implementation
}
```

### 11. **Testing**

**Write tests for all feature code:**

```php
// tests/Feature/BillingTest.php
namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Billing;
use Illuminate\Foundation\Testing\RefreshDatabase;

class BillingTest extends TestCase
{
    use RefreshDatabase;
    
    public function test_user_can_create_billing_from_cart(): void
    {
        $user = User::factory()->create();
        $patient = PatientDetails::factory()->for($user)->create();
        
        Cart::factory()->for($patient)->count(3)->create();
        
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/billing/add', [
                'patient_id' => $patient->id,
            ]);
        
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => ['id', 'total_amount'],
                'message'
            ]);
        
        $this->assertDatabaseHas('billing', [
            'patient_id' => $patient->id,
        ]);
    }
    
    public function test_billing_creation_fails_with_empty_cart(): void
    {
        $user = User::factory()->create();
        $patient = PatientDetails::factory()->for($user)->create();
        
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/billing/add', [
                'patient_id' => $patient->id,
            ]);
        
        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'No items found in cart for this patient.'
            ]);
    }
}
```

### 12. **Model Best Practices**

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Billing extends Model
{
    use HasFactory, SoftDeletes;
    
    /**
     * The table associated with the model.
     */
    protected $table = 'billing';
    
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'patient_id',
        'user_id',
        'total_amount',
        'notes',
    ];
    
    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'total_amount' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];
    
    /**
     * Get the patient associated with this billing
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientDetails::class, 'patient_id');
    }
    
    /**
     * Get the user who created this billing
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

### 13. **Route Organization**

```php
// ✅ CORRECT - Grouped, named routes
Route::prefix('api/v1')
    ->name('api.v1.')
    ->middleware(['api', 'auth:sanctum'])
    ->group(function () {
        
        // Billing routes
        Route::prefix('billing')
            ->name('billing.')
            ->controller(BillingController::class)
            ->group(function () {
                Route::post('/', 'create')->name('create');
                Route::get('/', 'index')->name('index');
                Route::get('/{billing}', 'show')->name('show');
                Route::post('/{billing}/resend-email', 'resendEmail')->name('resend-email');
            });
    });

// ❌ INCORRECT - Flat, unnamed routes
Route::post('/api/v1/billing/add', [BillingController::class, 'createBilling']);
Route::post('/api/v1/billing/history', [BillingController::class, 'billingHistory']);
```

### 14. **Security Best Practices**

```php
// ✅ CORRECT - Authorize actions
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class BillingController extends BaseApiController
{
    use AuthorizesRequests;
    
    public function show(Billing $billing): JsonResponse
    {
        // Ensure user can only view their own billing
        $this->authorize('view', $billing);
        
        return $this->sendResponse(
            new BillingResource($billing),
            'Billing retrieved'
        );
    }
}

// app/Policies/BillingPolicy.php
public function view(User $user, Billing $billing): bool
{
    return $user->id === $billing->user_id;
}

// ❌ INCORRECT - No authorization
public function show($id)
{
    $billing = Billing::findOrFail($id);
    return $this->sendResponse($billing, 'Billing retrieved');
}
```

### 15. **Database Queries Optimization**

```php
// ✅ CORRECT - Eager loading to prevent N+1
$billings = Billing::with([
    'patient:id,name,email',
    'user:id,first_name',
    'items.service:id,service_name,service_code'
])->where('user_id', $userId)
  ->get();

// ❌ INCORRECT - N+1 query problem
$billings = Billing::where('user_id', $userId)->get();

foreach ($billings as $billing) {
    echo $billing->patient->name; // Separate query each iteration
}
```

### 16. **Environment Configuration**

```php
// ✅ CORRECT - Use config files
// config/services.php
'sns' => [
    'key' => env('AWS_SNS_ACCESS_KEY_ID'),
    'secret' => env('AWS_SNS_SECRET_ACCESS_KEY'),
    'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
],

// Usage
$snsConfig = config('services.sns');

// ❌ INCORRECT - Direct env() calls in code
$key = env('AWS_SNS_ACCESS_KEY_ID');
```

---

## 🐛 Code Issues to Fix in Existing Files (No New Files - Live Code)

> **Note**: These are issues in EXISTING code only. Do not suggest creating new files. Focus on fixing current code.

### ⚠️ CRITICAL - Fix Immediately



#### 1. **Security: Exception Message Exposure**
   - **Problem**: Sensitive error details exposed to API consumers
   - **Impact**: HIGH - Security vulnerability exposing stack traces, database info

**Files and Functions to Fix:**

**File**: `app/Http/Controllers/api/v1/ApiAuthController.php`
- **Function**: `signup()` (Line ~133)
  ```php
  // ❌ CURRENT (INSECURE)
  catch (\Exception $e) {
      return $this->sendError('Some error occurred', [$e->getMessage()], 500);
  }
  
  // ✅ FIX TO
  catch (\Exception $e) {
      Log::error('User signup failed', [
          'email' => $request->email,
          'error' => $e->getMessage(),
          'trace' => $e->getTraceAsString()
      ]);
      return $this->sendError('Unable to complete signup. Please try again.', [], 500);
  }
  ```

**File**: `app/Http/Controllers/api/v1/SubscriptionController.php`
- **Function**: `getSubscriptionPackages()` (Line ~36)
- **Function**: `verifyPurchase()` (Line ~116)
- **Function**: `getMySubscription()` (Line ~183)
- **Function**: `getSubscriptionHistory()` (Line ~228)
  ```php
  // ❌ CURRENT (INSECURE)
  catch (\Exception $e) {
      return response()->json([
          'status' => false,
          'message' => 'Failed to fetch subscription packages',
          'error' => $e->getMessage()  // ❌ EXPOSES INTERNAL ERRORS
      ], 500);
  }
  
  // ✅ FIX TO
  catch (\Exception $e) {
      Log::error('Failed to fetch subscription packages', [
          'user_id' => auth()->id(),
          'error' => $e->getMessage()
      ]);
      return response()->json([
          'status' => false,
          'message' => 'Unable to fetch subscription packages'
      ], 500);
  }
  ```

**File**: `app/Http/Controllers/ServiceManagementController.php`
- **Function**: `store()` (Line ~173)
- **Function**: `update()` (Line ~288)
- **Function**: `destroy()` (Line ~347)
- **Function**: `toggleStatus()` (Line ~388)

**File**: `app/Http/Controllers/CategoryServicesController.php`
- **Function**: `showCategoryServices()` (Line ~210)
- **Function**: `getServices()` (Line ~411)
- **Function**: `addToCart()` (Line ~540)
- **Function**: `removeFromCart()` (Line ~623)

**File**: `app/Http/Controllers/FavouriteController.php`
- **Function**: `toggleFavourite()` (Line ~167)

---

#### 2. **Missing Authorization Checks**
   - **Problem**: No policies enforcing user access to resources - users can access other users' data
   - **Impact**: HIGH - Security vulnerability allowing unauthorized data access

**Files and Functions to Fix:**

**File**: `app/Http/Controllers/api/v1/BillingController.php`
- **Function**: `createBilling()` - Already has patient ownership check ✅
- **Function**: `billingHistory()` - Add authorization
- **Function**: `billingSummary()` - Add authorization
- **Function**: `resendBillingEmail()` - Add authorization

**Action Required:**
1. Create `app/Policies/BillingPolicy.php`:
   ```php
   php artisan make:policy BillingPolicy --model=Billing
   ```
2. Add to policy:
   ```php
   public function view(User $user, Billing $billing): bool
   {
       return $user->id === $billing->user_id;
   }
   
   public function update(User $user, Billing $billing): bool
   {
       return $user->id === $billing->user_id;
   }
   ```
3. Use in controller:
   ```php
   public function show(Billing $billing): JsonResponse
   {
       $this->authorize('view', $billing);
       // ... rest of code
   }
   ```

**File**: `app/Http/Controllers/api/v1/PatientController.php`
- **Function**: `addPatient()` - Already has user ownership ✅
- **Function**: `getPatients()` - Already scoped to user ✅

**File**: `app/Http/Controllers/CategoryServicesController.php`
- **Function**: `getCart()` - Add patient ownership validation
- **Function**: `addToCart()` - Already has patient ownership check ✅
- **Function**: `removeFromCart()` - Add patient ownership validation

**File**: `app/Http/Controllers/FavouriteController.php`
- **Function**: `getFavourites()` - Already scoped to user ✅

**Create Missing Policies:**
```bash
php artisan make:policy PatientPolicy --model=PatientDetails
php artisan make:policy CartPolicy --model=Cart
php artisan make:policy ServicePolicy --model=Service
```

---

#### 3. **SQL Injection Risk in CommonTrait**
   - **Problem**: Raw DB queries with string concatenation vulnerable to SQL injection
   - **Impact**: HIGH - Critical security vulnerability

**File**: `app/Traits/Common_trait.php`
- **Function**: `create_unique_slug()` (Line ~15)
  ```php
  // ❌ CURRENT (VULNERABLE)
  public function create_unique_slug($string = '', $table = '', $field = 'slug', $col_name = null, $old_slug = null)
  {
      $slug = Str::of($string)->slug('-');
      $slug = strtolower($slug);
      
      $i = 0;
      $params = array();
      $params[$field] = $slug;
      if ($col_name) {
          $params["$col_name"] = "<> $old_slug";  // ❌ SQL INJECTION RISK
      }
      
      while (DB::table($table)->where($params)->count()) {  // ❌ DIRECT TABLE NAME
          // ...
      }
      return $slug;
  }
  
  // ✅ FIX TO - Use Eloquent or proper parameter binding
  public function createUniqueSlug(string $string, string $modelClass, string $field = 'slug', ?int $excludeId = null): string
  {
      $slug = Str::slug($string);
      $i = 0;
      
      $query = $modelClass::where($field, $slug);
      
      if ($excludeId) {
          $query->where('id', '!=', $excludeId);
      }
      
      while ($query->exists()) {
          $slug = Str::slug($string) . '-' . ++$i;
          $query = $modelClass::where($field, $slug);
          if ($excludeId) {
              $query->where('id', '!=', $excludeId);
          }
      }
      
      return $slug;
  }
  
  // Usage:
  // $slug = $this->createUniqueSlug('My Title', Service::class, 'slug', $service->id);
  ```

**File**: `app/Traits/Common_trait.php`
- **Function**: `sendOTP()` (Line ~73)
  - **Issue**: Direct env() calls should use config()
  ```php
  // ❌ CURRENT
  'From' => '+' . env('TWILIO_FROM_NUMBER'),
  
  // ✅ FIX TO
  'From' => '+' . config('services.twilio.from_number'),
  ```

### High Priority

#### 4. **Naming Convention: Trait Names**
   - **Problem**: `Common_trait` uses snake_case violating PSR-4
   - **Impact**: Medium - Code maintainability, autoloading issues

**File**: `app/Traits/Common_trait.php`
- **Action**: Rename file to `CommonTrait.php`
- **Functions to Update**:
  - `create_unique_slug()` → `createUniqueSlug()` (also fix naming)
  - `file_upload()` → `fileUpload()`
  - `deleteFile()` ✅ (already correct)
  - `sendOTP()` → `sendOtp()`
  - `sendEmail()` ✅ (already correct)

**Update all imports:**
```php
// ❌ CURRENT
use App\Traits\Common_trait;

// ✅ FIX TO
use App\Traits\CommonTrait;
```

**Files using Common_trait:**
- `app/Models/User.php` (Line 12)
- `app/Http/Controllers/api/v1/ApiAuthController.php` (Line 8)
- All other controllers using this trait

---

#### 5. **No Form Request Validation**
   - **Problem**: All validation inline in controllers causing code duplication
   - **Impact**: Medium - Code organization, reusability, testability

**Files and Functions to Refactor:**

**File**: `app/Http/Controllers/api/v1/ApiAuthController.php`
- **Function**: `signup()` (Line ~36)
  - Create: `app/Http/Requests/Auth/SignupRequest.php`
  ```php
  php artisan make:request Auth/SignupRequest
  ```
  
- **Function**: `sendOtpVerification()` (Line ~140)
  - Create: `app/Http/Requests/Auth/SendOtpRequest.php`
  
- **Function**: `login()` 
  - Create: `app/Http/Requests/Auth/LoginRequest.php`

**File**: `app/Http/Controllers/api/v1/BillingController.php`
- **Function**: `createBilling()` (Line ~27)
  - Create: `app/Http/Requests/Billing/CreateBillingRequest.php`
  ```php
  // Current inline validation:
  $validator = Validator::make($request->all(), [
      'patient_id' => 'required|integer|exists:patient_details,id',
      'is_continue' => 'nullable|boolean',
  ]);
  
  // Should be:
  public function createBilling(CreateBillingRequest $request): JsonResponse
  {
      $validated = $request->validated();
      // ...
  }
  ```

**File**: `app/Http/Controllers/api/v1/SubscriptionController.php`
- **Function**: `verifyPurchase()` (Line ~48)
  - Create: `app/Http/Requests/Subscription/VerifyPurchaseRequest.php`

**File**: `app/Http/Controllers/api/v1/PatientController.php`
- **Function**: `addPatient()`
  - Create: `app/Http/Requests/Patient/CreatePatientRequest.php`

**File**: `app/Http/Controllers/CategoryServicesController.php`
- **Function**: `showCategoryServices()` (Line ~118)
  - Create: `app/Http/Requests/Service/ShowCategoryServicesRequest.php`
  
- **Function**: `addToCart()` (Line ~540)
  - Create: `app/Http/Requests/Cart/AddToCartRequest.php`

**File**: `app/Http/Controllers/FavouriteController.php`
- **Function**: `addFavourite()` (Line ~13)
  - Create: `app/Http/Requests/Favourite/AddFavouriteRequest.php`

---

#### 6. **Missing Service Layer**
   - **Problem**: Business logic in controllers (fat controllers, 200+ lines)
   - **Impact**: Medium - Maintainability, testability, code reuse

**Files and Functions to Refactor:**

**File**: `app/Http/Controllers/api/v1/BillingController.php`
- **Function**: `createBilling()` (Line ~27, ~250 lines of logic)
  - **Extract to**: `app/Services/BillingService.php`
  - **Methods to create**:
    ```php
    class BillingService
    {
        public function checkSuggestedServices(Collection $cartItems, int $patientId): array
        public function createBillingFromCart(int $patientId, int $userId, ?string $notes, ?int $utcOffset): Billing
        public function generateInvoicePdf(Billing $billing): string
        public function sendBillingEmail(User $user, Billing $billing, PatientDetails $patient): void
    }
    ```

**File**: `app/Http/Controllers/api/v1/SubscriptionController.php`
- **Function**: `verifyPurchase()` (Line ~48, ~150 lines)
- **Function**: `handleAndroidWebhook()` 
- **Function**: `handleIosWebhook()`
  - **Extract to**: `app/Services/SubscriptionService.php`
  - **Methods to create**:
    ```php
    class SubscriptionService
    {
        public function verifyAndroidPurchase(string $packageName, string $productId, string $token, SubscriptionPackage $package, int $userId): array
        public function verifyIosPurchase(string $receiptData, string $productId, SubscriptionPackage $package, int $userId): array
        public function processWebhook(string $platform, array $data): void
        public function cancelSubscription(int $userId): bool
    }
    ```

**File**: `app/Http/Controllers/CategoryServicesController.php`
- **Function**: `showCategoryServices()` (Line ~118, ~100 lines)
- **Function**: `getServices()` (Line ~411)
  - **Extract to**: `app/Services/ServiceCatalogService.php`
  - **Methods to create**:
    ```php
    class ServiceCatalogService
    {
        public function searchServicesAndCategories(string $search, int $userId, ?int $patientId): array
        public function getServicesByCategory(int $categoryId, int $userId, ?int $patientId): Collection
        public function getCategoryHierarchy(int $categoryId): array
        public function addServiceToCart(int $serviceId, int $patientId, int $quantity): Cart
    }
    ```

**File**: `app/Http/Controllers/api/v1/PatientController.php`
- **Function**: `addPatient()`
  - **Extract to**: `app/Services/PatientService.php`
  - **Methods to create**:
    ```php
    class PatientService
    {
        public function createPatient(int $userId, array $data): PatientDetails
        public function updatePatient(int $patientId, int $userId, array $data): PatientDetails
        public function encryptPatientData(array $data): array
        public function decryptPatientData(PatientDetails $patient): PatientDetails
    }
    ```

---

#### 7. **Commented Code Blocks**
   - **Problem**: Multiple commented-out code sections (dead code)
   - **Impact**: Low - Code cleanliness, confusion

**Files and Lines to Clean:**

**File**: `app/Http/Controllers/api/v1/ApiAuthController.php`
- **Lines**: 120-124 (commented token tracking)
  ```php
  // ❌ REMOVE THESE LINES:
  // $lastToken = $user->tokens()->latest()->first();
  // if ($lastToken) {
  //     $user->last_token_id = $lastToken->id;
  //     $user->save();
  // }
  ```
- **Lines**: 125 (commented mail send)
  ```php
  // Mail::to($user->email)->send(new SuccessfulSignupMail($user));
  ```

**File**: `app/Traits/Common_trait.php`
- **Lines**: 43-57 (entire commented alternative file_upload method)
  ```php
  // ❌ REMOVE THIS ENTIRE BLOCK
  ```

**File**: `app/Http/Controllers/api/v1/BillingController.php`
- **Lines**: 243-245 (commented email send)
  ```php
  // ❌ REMOVE OR UNCOMMENT WITH PROPER FLAG:
  // // Send email with decrypted data
  // Mail::to($user->billing_email)
  //     ->send(new SendBillingDetails(...));
  ```

**File**: `app/Http/Controllers/ServiceManagementController.php`
- Review and remove any commented validation or logic blocks

---

#### 8. **Missing Tests**
   - **Problem**: Only default Laravel example tests exist
   - **Impact**: HIGH - No quality assurance, regression risk

**Tests to Create:**

**Feature Tests:**
```bash
# Authentication
php artisan make:test Feature/Auth/SignupTest
php artisan make:test Feature/Auth/LoginTest
php artisan make:test Feature/Auth/OtpVerificationTest

# Billing
php artisan make:test Feature/Billing/CreateBillingTest
php artisan make:test Feature/Billing/BillingHistoryTest
php artisan make:test Feature/Billing/ResendBillingEmailTest

# Subscriptions
php artisan make:test Feature/Subscription/VerifyPurchaseTest
php artisan make:test Feature/Subscription/CancelSubscriptionTest
php artisan make:test Feature/Subscription/WebhookTest

# Services & Cart
php artisan make:test Feature/Service/SearchServicesTest
php artisan make:test Feature/Cart/AddToCartTest
php artisan make:test Feature/Cart/RemoveFromCartTest

# Patients
php artisan make:test Feature/Patient/CreatePatientTest
php artisan make:test Feature/Patient/UpdatePatientTest

# Favourites
php artisan make:test Feature/Favourite/ToggleFavouriteTest
```

**Unit Tests:**
```bash
# Services (once created)
php artisan make:test Unit/Services/BillingServiceTest --unit
php artisan make:test Unit/Services/SubscriptionServiceTest --unit
php artisan make:test Unit/Services/PatientServiceTest --unit

# Models
php artisan make:test Unit/Models/UserTest --unit
php artisan make:test Unit/Models/BillingTest --unit
php artisan make:test Unit/Models/SubscriptionTest --unit
```

**Priority Test Examples:**

**File**: `tests/Feature/Billing/CreateBillingTest.php`
```php
public function test_user_can_create_billing_with_cart_items(): void
public function test_billing_creation_fails_with_empty_cart(): void
public function test_billing_creation_fails_for_other_users_patient(): void
public function test_suggested_services_are_returned(): void
public function test_billing_email_is_sent(): void
```

**File**: `tests/Feature/Auth/SignupTest.php`
```php
public function test_user_can_signup_with_valid_data(): void
public function test_signup_fails_with_duplicate_email(): void
public function test_signup_requires_otp_verification(): void
public function test_signup_fails_with_weak_password(): void
```

### Medium Priority

#### 9. **Inconsistent Response Format**
   - **Problem**: Some endpoints return raw JSON, others use API Resources
   - **Impact**: Medium - API inconsistency, harder to maintain

**Files and Functions to Fix:**

**File**: `app/Http/Controllers/api/v1/SubscriptionController.php`
- **ALL Functions** return raw JSON arrays instead of Resources
- **Functions to fix**:
  - `getSubscriptionPackages()` (Line ~24)
  - `verifyPurchase()` (Line ~48)
  - `getMySubscription()` (Line ~147)
  - `getSubscriptionHistory()` (Line ~203)
  
**Create Resources:**
```bash
php artisan make:resource SubscriptionPackageResource
php artisan make:resource UserSubscriptionResource
php artisan make:resource SubscriptionHistoryResource
```

**Example Fix:**
```php
// ❌ CURRENT
return response()->json([
    'status' => true,
    'data' => $packages
], 200);

// ✅ FIX TO
return $this->sendResponse(
    SubscriptionPackageResource::collection($packages),
    'Subscription packages retrieved successfully'
);
```

**File**: `app/Http/Controllers/api/v1/BillingController.php`
- **Function**: `billingHistory()` - Returns raw query results
- **Function**: `billingSummary()` - Returns raw data
  
**Create Resources:**
```bash
php artisan make:resource BillingResource
php artisan make:resource BillingHistoryResource
```

**File**: `app/Http/Controllers/CategoryServicesController.php`
- **Function**: `showCategoryServices()` (Line ~118)
- **Function**: `getServices()` (Line ~411)
- Returns manually formatted arrays
  
**Create Resources:**
```bash
php artisan make:resource ServiceResource
php artisan make:resource ServiceCategoryResource
```

**File**: `app/Http/Controllers/FavouriteController.php`
- **Function**: `getFavourites()` (Line ~48)
  
**Create Resource:**
```bash
php artisan make:resource FavouriteResource
```

---

#### 10. **Missing Type Hints**
   - **Problem**: Many methods lack return type and parameter type declarations
   - **Impact**: Medium - Type safety, IDE support, runtime errors

**Files and Functions to Add Type Hints:**

**File**: `app/Http/Controllers/api/v1/ApiAuthController.php`
- **Function**: `signup(Request $req)` → `signup(Request $req): JsonResponse`
- **Function**: `sendOtpVerification(Request $req)` → `sendOtpVerification(Request $req): JsonResponse`
- **Function**: `verifyOtp(Request $req)` → `verifyOtp(Request $req): JsonResponse`
- **Function**: `login(Request $req)` → `login(Request $req): JsonResponse`
- **Function**: `logout(Request $req)` → `logout(Request $req): JsonResponse`
- **Function**: `profile()` → `profile(): JsonResponse`
- **Function**: `changePassword(Request $req)` → `changePassword(Request $req): JsonResponse`

**File**: `app/Http/Controllers/api/v1/SubscriptionController.php`
- **Function**: `getSubscriptionPackages()` → `getSubscriptionPackages(): JsonResponse`
- **Function**: `verifyPurchase(Request $request)` → `verifyPurchase(Request $request): JsonResponse`
- **Function**: `getMySubscription()` → `getMySubscription(): JsonResponse`

**File**: `app/Http/Controllers/api/v1/BillingController.php`
- **Function**: `createBilling(Request $request)` → `createBilling(Request $request): JsonResponse`
- **Function**: `billingHistory(Request $request)` → `billingHistory(Request $request): JsonResponse`
- **Function**: `resendBillingEmail(Request $request)` → `resendBillingEmail(Request $request): JsonResponse`

**File**: `app/Traits/Common_trait.php`
- **Function**: `create_unique_slug($string = '', ...)` → `createUniqueSlug(string $string, ...): string`
- **Function**: `file_upload($file, $path)` → `fileUpload(UploadedFile $file, string $path): string`
- **Function**: `deleteFile($filePath)` → `deleteFile(?string $filePath): bool`
- **Function**: `sendOTP($to = '', ...)` → `sendOtp(string $to, ...): bool`

**File**: `app/Http/Controllers/CategoryServicesController.php`
- **Function**: `showCategoryServices(Request $request)` → `showCategoryServices(Request $request): JsonResponse`
- **Function**: `getServices(Request $request)` → `getServices(Request $request): JsonResponse`
- **Function**: `addToCart(Request $request)` → `addToCart(Request $request): JsonResponse`
- **Private Function**: `getCategoryHierarchy($categoryId)` → `getCategoryHierarchy(int $categoryId): array`
- **Private Function**: `searchServices($search, $userId, $patientId = null)` → `searchServices(string $search, int $userId, ?int $patientId = null): Collection`

**File**: `app/Http/Controllers/FavouriteController.php`
- **Function**: `addFavourite(Request $request)` → `addFavourite(Request $request): JsonResponse`
- **Function**: `getFavourites(Request $request)` → `getFavourites(Request $request): JsonResponse`
- **Function**: `removeFavourite(Request $request)` → `removeFavourite(Request $request): JsonResponse`
- **Function**: `toggleFavourite(Request $request)` → `toggleFavourite(Request $request): JsonResponse`

---

#### 11. **Hard-coded Values (Magic Numbers/Strings)**
   - **Problem**: Status codes, types, roles hard-coded throughout codebase
   - **Impact**: Medium - Maintainability, unclear meaning, error-prone

**Files and Hard-coded Values to Fix:**

**File**: `app/Http/Controllers/api/v1/ApiAuthController.php`
- **Line ~108**: `'type' => 1` (OTP type)
- **Line ~127**: `'status' => 1` (User active status)
- **Function**: `sendOtpVerification()` - Multiple type values

**Create Enums:**
```bash
mkdir -p app/Enums
```

**File**: `app/Enums/UserStatus.php`
```php
<?php
namespace App\Enums;

enum UserStatus: int
{
    case INACTIVE = 0;
    case ACTIVE = 1;
    case SUSPENDED = 2;
    
    public function label(): string
    {
        return match($this) {
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::SUSPENDED => 'Suspended',
        };
    }
}
```

**File**: `app/Enums/OtpType.php`
```php
<?php
namespace App\Enums;

enum OtpType: int
{
    case EMAIL = 1;
    case SMS = 2;
    
    public function label(): string
    {
        return match($this) {
            self::EMAIL => 'Email',
            self::SMS => 'SMS',
        };
    }
}
```

**File**: `app/Enums/VerificationType.php`
```php
<?php
namespace App\Enums;

enum VerificationType: int
{
    case SIGNUP = 1;
    case FORGOT_PASSWORD = 2;
    case CHANGE_EMAIL = 3;
}
```

**File**: `app/Enums/SubscriptionStatus.php`
```php
<?php
namespace App\Enums;

enum SubscriptionStatus: string
{
    case ACTIVE = 'active';
    case CANCELLED = 'cancelled';
    case EXPIRED = 'expired';
    case PENDING = 'pending';
}
```

**File**: `app/Enums/ServiceStatus.php`
```php
<?php
namespace App\Enums;

enum ServiceStatus: int
{
    case INACTIVE = 0;
    case ACTIVE = 1;
}
```

**Usage Examples:**
```php
// ❌ CURRENT
if ($user->status == 1) {
    // Do something
}

// ✅ FIX TO
use App\Enums\UserStatus;

if ($user->status === UserStatus::ACTIVE->value) {
    // Do something
}

// Or better, add method to User model:
public function isActive(): bool
{
    return $this->status === UserStatus::ACTIVE->value;
}

// Then use:
if ($user->isActive()) {
    // Do something
}
```

**Hard-coded values to replace:**
- `status = 1` → `UserStatus::ACTIVE->value`
- `type = 1` → `OtpType::EMAIL->value` or `VerificationType::SIGNUP->value`
- `service_status = 1` → `ServiceStatus::ACTIVE->value`
- `'active'` → `SubscriptionStatus::ACTIVE->value`

---

#### 12. **Inconsistent Controller Location**
   - **Problem**: API controllers split between root and `api/v1/` folders
   - **Impact**: Low - Project organization, confusion

**Files to Move to `app/Http/Controllers/api/v1/`:**

1. **File**: `app/Http/Controllers/ServiceManagementController.php`
   - **Move to**: `app/Http/Controllers/api/v1/ServiceManagementController.php`
   - **Update namespace**: `namespace App\Http\Controllers\api\v1;`
   - **Update routes** in `routes/api_v1.php` or `routes/web.php`

2. **File**: `app/Http/Controllers/ServiceCategoryController.php`
   - **Move to**: `app/Http/Controllers/api/v1/ServiceCategoryController.php`
   - **Update namespace**: `namespace App\Http\Controllers\api\v1;`

3. **File**: `app/Http/Controllers/CategoryServicesController.php`
   - **Move to**: `app/Http/Controllers/api/v1/CategoryServicesController.php`
   - **Update namespace**: `namespace App\Http\Controllers\api\v1;`
   - **Update routes** in `routes/api_v1.php`

4. **File**: `app/Http/Controllers/FavouriteController.php`
   - **Move to**: `app/Http/Controllers/api/v1/FavouriteController.php`
   - **Update namespace**: `namespace App\Http\Controllers\api\v1;`
   - **Update routes** in `routes/api_v1.php`

5. **File**: `app/Http/Controllers/ResetPasswordController.php`
   - **Move to**: `app/Http/Controllers/api/v1/ResetPasswordController.php`
   - **Update namespace**: `namespace App\Http\Controllers\api\v1;`

**After moving, update all route files:**
```php
// Update imports in routes/api_v1.php
use App\Http\Controllers\api\v1\CategoryServicesController;
use App\Http\Controllers\api\v1\FavouriteController;
// etc...
```

**Run after moving:**
```bash
composer dump-autoload
php artisan route:clear
php artisan cache:clear
```

### Low Priority

#### 13. **Missing PHPDoc Comments**
   - **Problem**: Methods lack comprehensive documentation
   - **Impact**: Low - Developer experience, IDE support, maintainability

**Files and Functions Missing PHPDoc:**

**File**: `app/Http/Controllers/api/v1/ApiAuthController.php`
- **All functions** need PHPDoc blocks
```php
// ✅ ADD PHPDOC LIKE THIS:
/**
 * Register a new user account
 *
 * Validates user input, sends OTP verification email if not already verified,
 * creates user account and returns authentication token.
 *
 * @param Request $request Contains email, password, device_id, device_type
 * @return JsonResponse User data with token or error message
 * @throws \Exception If user creation fails
 */
public function signup(Request $request): JsonResponse
{
    // Implementation
}
```

**File**: `app/Http/Controllers/api/v1/SubscriptionController.php`
- Missing PHPDoc on all methods
  - `getSubscriptionPackages()`
  - `verifyPurchase(Request $request)`
  - `getMySubscription()`
  - `getSubscriptionHistory()`
  - `cancelSubscription(Request $request)`
  - `restorePurchase(Request $request)`
  - `handleAndroidWebhook(Request $request)`
  - `handleIosWebhook(Request $request)`

**File**: `app/Http/Controllers/api/v1/BillingController.php`
- Missing PHPDoc on all methods
  - `createBilling(Request $request)`
  - `billingHistory(Request $request)`
  - `billingSummary(Request $request)`
  - `resendBillingEmail(Request $request)`

**File**: `app/Traits/Common_trait.php`
- Missing PHPDoc on all helper methods
  - `create_unique_slug(...)`
  - `file_upload(...)`
  - `deleteFile(...)`
  - `sendOTP(...)`
  - `sendEmail(...)`

**File**: `app/Http/Controllers/CategoryServicesController.php`
- Missing PHPDoc on:
  - `showCategoryServices(Request $request)`
  - `getServices(Request $request)`
  - `addToCart(Request $request)`
  - `removeFromCart(Request $request)`
  - `getCategoryHierarchy($categoryId)` (private)
  - `searchServices(...)` (private)

**File**: `app/Services/SnsNotificationService.php`
- Has PHPDoc on `sendSms()` ✅
- Missing on other methods if any exist

**Models Missing PHPDoc:**
- `app/Models/User.php` - Relationship methods need docs
- `app/Models/Service.php` - All methods
- `app/Models/Billing.php` - All methods
- `app/Models/Cart.php` - All methods
- `app/Models/PatientDetails.php` - All methods

**Example PHPDoc for Models:**
```php
/**
 * Get the patient associated with this billing record
 *
 * @return BelongsTo
 */
public function patient(): BelongsTo
{
    return $this->belongsTo(PatientDetails::class, 'patient_id');
}

/**
 * Check if user has an active subscription
 *
 * @return bool True if subscription is active and not expired
 */
public function hasActiveSubscription(): bool
{
    return $this->activeSubscription()->exists();
}
```

---

#### 14. **Inconsistent Model Fillable/Guarded**
   - **Problem**: Mix of `$fillable` and `$guarded` usage across models
   - **Impact**: Low - Consistency, potential security issues

**Files to Standardize:**

**File**: `app/Models/Verification.php`
- **Current**: Uses `protected $guarded = [];`
- **Fix**: Replace with explicit `$fillable` array
```php
// ❌ CURRENT (UNSAFE)
protected $guarded = [];

// ✅ FIX TO (EXPLICIT)
protected $fillable = [
    'value',
    'device_id',
    'device_type',
    'otp',
    'type',
    'otp_type',
    'status',
    'expires_at',
];
```

**All Other Models Using $fillable** (Keep as is ✅):
- `app/Models/User.php`
- `app/Models/Billing.php`
- `app/Models/Cart.php`
- `app/Models/Service.php`
- `app/Models/ServiceCategories.php`
- `app/Models/PatientDetails.php`
- `app/Models/Favourite.php`
- `app/Models/UserSubscription.php`
- `app/Models/SubscriptionPackages.php`
- `app/Models/TransactionHistory.php`

**Models to Review:**
Check all models and ensure they use `$fillable` with explicit fields, never use:
- `protected $guarded = [];` (too permissive)
- Empty `$fillable = []` (blocks mass assignment entirely)

---

#### 15. **Inconsistent Error Response Codes**
   - **Problem**: Some methods return wrong HTTP status codes
   - **Impact**: Low - API semantics, client error handling

**Files and Functions with Wrong Status Codes:**

**File**: `app/Http/Middleware/IsSubscribed.php`
- **Line 31**: Returns 404 for "Active subscription required"
```php
// ❌ CURRENT (WRONG CODE)
return response()->json([
    'status' => false,
    'message' => 'Active subscription required'
], 404);  // Should be 403 (Forbidden) not 404 (Not Found)

// ✅ FIX TO
return response()->json([
    'status' => false,
    'message' => 'Active subscription required'
], 403);
```

**File**: `app/Http/Controllers/FavouriteController.php`
- **Function**: `addFavourite()` (Line ~30)
```php
// ❌ CURRENT
return $this->sendError("Already added to favourites.", [], 409);  // ✅ Correct - 409 Conflict

// Keep as is ✅
```

**Common HTTP Status Code Guidelines:**
- `200 OK` - Successful GET, PUT, PATCH
- `201 Created` - Successful POST creating resource
- `204 No Content` - Successful DELETE
- `400 Bad Request` - Invalid request format
- `401 Unauthorized` - Not authenticated
- `403 Forbidden` - Authenticated but not authorized
- `404 Not Found` - Resource doesn't exist
- `409 Conflict` - Duplicate resource
- `422 Unprocessable Entity` - Validation failed
- `500 Internal Server Error` - Server error

**Review and Fix:**
- Search for all `sendError()` calls with `404` - verify it's actually "not found"
- Change authorization failures from `401` to `403` if user is authenticated
- Change validation errors to `422` instead of `400`

---

#### 16. **Missing Model Casts**
   - **Problem**: Database columns not properly cast to correct types
   - **Impact**: Low - Type safety, date handling

**Files to Add Casts:**

**File**: `app/Models/User.php`
- **Add casts** for:
```php
protected $casts = [
    'email_verified_at' => 'datetime',
    'password' => 'hashed',  // Laravel 10+
    'status' => 'integer',
    'is_subscribe' => 'boolean',
    'bill_count' => 'integer',
    'role' => 'integer',
    'language' => 'integer',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
    'deleted_at' => 'datetime',
];
```

**File**: `app/Models/Service.php`
- **Add casts** for:
```php
protected $casts = [
    'service_status' => 'boolean',
    'mbs_price' => 'decimal:2',
    'ama_price' => 'decimal:2',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
    'deleted_at' => 'datetime',
];
```

**File**: `app/Models/Cart.php`
- **Add casts** for:
```php
protected $casts = [
    'quantity' => 'integer',
    'mbs_price' => 'decimal:2',
    'ama_price' => 'decimal:2',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
];
```

**File**: `app/Models/PatientDetails.php`
- **Add casts** for encrypted fields if needed:
```php
protected $casts = [
    'dob' => 'date',  // If stored as date
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
];
```

**File**: `app/Models/UserSubscription.php`
- **Add casts** for:
```php
protected $casts = [
    'subscribed_at' => 'datetime',
    'expires_at' => 'datetime',
    'cancelled_at' => 'datetime',
    'is_recurring' => 'boolean',
    'amount' => 'decimal:2',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
];
```

**File**: `app/Models/SubscriptionPackages.php`
- **Add casts** for:
```php
protected $casts = [
    'active' => 'boolean',
    'amount' => 'decimal:2',
    'duration' => 'integer',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
];
```

**File**: `app/Models/Verification.php`
- **Add casts** for:
```php
protected $casts = [
    'otp' => 'integer',
    'type' => 'integer',
    'otp_type' => 'integer',
    'status' => 'boolean',
    'expires_at' => 'datetime',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
];
```

---

## 📂 Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── api/
│   │   │   └── v1/          # API v1 controllers (preferred location)
│   │   ├── admin/           # Admin panel controllers
│   │   └── *Controller.php  # Move these to api/v1/ or api/v2/
│   ├── Middleware/          # Custom middleware
│   ├── Requests/            # Form Request validation (CREATE THIS)
│   └── Resources/           # API Resources for responses
├── Models/                  # Eloquent models
├── Services/                # Business logic layer (EXPAND THIS)
├── Repositories/            # Data access layer (CREATE THIS)
├── Traits/                  # Reusable traits
├── Enums/                   # Enum classes (CREATE THIS)
├── Policies/                # Authorization policies (CREATE THIS)
├── Exceptions/              # Custom exceptions
└── helpers.php              # Global helper functions
```

---

## 🚀 Development Workflow

### When Creating New Features

1. **Create Migration** → `php artisan make:migration create_xyz_table`
2. **Create Model** → `php artisan make:model Xyz -mf`
3. **Create Policy** → `php artisan make:policy XyzPolicy --model=Xyz`
4. **Create Form Requests** → `php artisan make:request StoreXyzRequest`
5. **Create API Resource** → `php artisan make:resource XyzResource`
6. **Create Service** → Manually create in `app/Services/XyzService.php`
7. **Create Controller** → `php artisan make:controller api/v1/XyzController`
8. **Write Tests** → `php artisan make:test XyzTest`
9. **Update Routes** → Add to `routes/api_v1.php`

### Git Commit Conventions

Use semantic commit messages:
- `feat:` New feature
- `fix:` Bug fix
- `refactor:` Code restructuring
- `test:` Adding tests
- `docs:` Documentation
- `chore:` Maintenance tasks

Example: `feat: add billing PDF generation with email delivery`

---

## 🔍 Code Review Checklist

Before committing code, ensure:

- [ ] All methods have return type hints
- [ ] Validation uses Form Request classes
- [ ] Business logic is in Service layer
- [ ] API responses use Resource classes
- [ ] Specific exceptions are caught (not generic `\Exception`)
- [ ] Error messages don't expose sensitive data
- [ ] Authorization checks are in place
- [ ] Eager loading prevents N+1 queries
- [ ] PHPDoc comments are present
- [ ] Tests are written and passing
- [ ] No commented-out code
- [ ] No hard-coded values (use enums/constants)

---

## 📖 Additional Resources

- [Laravel Documentation](https://laravel.com/docs/12.x)
- [Laravel Best Practices](https://github.com/alexeymezenin/laravel-best-practices)
- [PHP The Right Way](https://phptherightway.com/)
- [PSR-12: Extended Coding Style](https://www.php-fig.org/psr/psr-12/)

---

## 💡 Quick Tips for Copilot

- When suggesting authentication code, always use Laravel Sanctum
- Default to Eloquent ORM, not Query Builder
- Suggest Form Requests for validation
- Recommend Service classes for business logic
- Always include authorization checks
- Prefer specific exceptions over generic ones
- Use strict type hints (PHP 8.2+)
- Follow PSR-12 coding standards
- Suggest tests alongside feature code
- Use API Resources for all API responses

---

**Last Updated**: March 16, 2026  
**Laravel Version**: 12.x  
**PHP Version**: 8.2+
