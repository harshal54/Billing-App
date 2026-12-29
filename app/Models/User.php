<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Notifications\CustomResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Traits\Common_trait;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, Common_trait, SoftDeletes;

    // Explicitly define the table name
    protected $table;

    protected $fillable = [
        'first_name',
        'email',
        'phone',
        'password',
        'profile_photo',
        'device_type',
        'device_id',
        'login_type',
        'forgot_token',
        'role',
        'language',
        'status',
        'is_subscribe',
        'social_id',
        'bill_count',
        'is_trial_popup_shown',
    ];

    /** Max billing addresses per user (1 primary + up to 4 CC). */
    public const MAX_BILLING_EMAILS = 5;

    protected $casts = [
        'billing_cc_emails' => 'array',
    ];

    protected $appends = ['billing_emails'];

    /**
     * All billing addresses, primary first: ["primary@x.com", "cc1@x.com", ...]
     */
    public function getBillingEmailsAttribute(): array
    {
        $emails = array_merge(
            [$this->attributes['billing_email'] ?? null],
            $this->billing_cc_emails ?? []
        );

        return array_values(array_unique(array_filter(array_map(
            fn ($e) => is_string($e) ? trim($e) : null,
            $emails
        ))));
    }

    /**
     * Store a list of billing addresses: first becomes primary (To), rest CC.
     */
    public function setBillingEmails(array $emails): void
    {
        $emails = array_slice(array_values($emails), 0, self::MAX_BILLING_EMAILS);

        $this->billing_email = $emails[0] ?? null;
        $cc = array_slice($emails, 1);
        $this->billing_cc_emails = $cc ?: null;
    }

    /**
     * Recipients for invoice emails: ['to' => string|null, 'cc' => string[]]
     */
    public function billingRecipients(): array
    {
        $emails = $this->billing_emails;

        return [
            'to' => $emails[0] ?? null,
            'cc' => array_slice($emails, 1),
        ];
    }

    /**
     * Normalise the `billing_emails` request input. Accepts a real array
     * (JSON body / multipart billing_emails[]), a JSON-encoded string, or a
     * comma-separated string. Trims, lowercases, drops blanks and duplicates.
     */
    public static function normalizeBillingEmailsInput(mixed $input): mixed
    {
        if (is_string($input)) {
            $decoded = json_decode($input, true);
            $input = is_array($decoded) ? $decoded : explode(',', $input);
        }

        if (! is_array($input)) {
            return $input; // let validation reject it
        }

        $clean = [];
        foreach ($input as $email) {
            if (! is_string($email)) {
                $clean[] = $email; // let validation reject it
                continue;
            }
            $email = strtolower(trim($email));
            if ($email !== '' && ! in_array($email, $clean, true)) {
                $clean[] = $email;
            }
        }

        return $clean;
    }


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.users');
    }

    public function role()
    {
        return $this->belongsTo(Roles::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CustomResetPassword($token));
    }

    public function getProfilePhotoAttribute($value)
    {
        if (!$value) {
            return null;
        }

        return asset($value); // automatically convert to full URL
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    public function patientDetails()
    {
        return $this->hasMany(PatientDetails::class, 'user_id');
    }

    public function transactions()
    {
        return $this->hasMany(TransactionHistory::class, 'user_id');
    }

    public function subscriptions()
    {
        return $this->hasMany(UserSubscription::class);
    }

    public function activeSubscription()
    {
        return $this->hasOne(UserSubscription::class)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->latest();
    }

    public function hasActiveSubscription(): bool
    {
        return $this->activeSubscription()->exists();
    }

    public function subscriptionTransactions()
    {
        return $this->hasMany(SubscribedOrgTransaction::class);
    }
}
