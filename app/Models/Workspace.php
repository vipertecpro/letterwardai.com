<?php

namespace App\Models;

use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $owner_id
 * @property string $name
 * @property string $slug
 * @property string|null $company_email
 * @property string|null $company_phone
 * @property string|null $company_website
 * @property string|null $country_code
 * @property string|null $currency_code
 * @property string|null $stripe_customer_id
 * @property string|null $billing_email
 * @property string|null $billing_country_code
 * @property string|null $billing_currency_code
 * @property string|null $billing_name
 * @property array<string, mixed>|null $billing_address
 * @property string $status
 * @property string $plan_name
 * @property int|null $max_users
 * @property int|null $max_projects
 * @property int|null $monthly_ai_credits
 * @property int|null $max_storage_mb
 * @property int|null $max_generated_assets
 * @property int|null $max_video_minutes
 * @property bool $ai_enabled
 */
#[Fillable([
    'owner_id',
    'name',
    'slug',
    'company_email',
    'company_phone',
    'company_website',
    'country_code',
    'currency_code',
    'stripe_customer_id',
    'billing_email',
    'billing_country_code',
    'billing_currency_code',
    'billing_name',
    'billing_address',
    'status',
    'plan_name',
    'max_users',
    'max_projects',
    'monthly_ai_credits',
    'max_storage_mb',
    'max_generated_assets',
    'max_video_minutes',
    'ai_enabled',
    'company_profile_completed_at',
])]
class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'active',
        'plan_name' => 'Starter',
        'max_users' => 5,
        'max_projects' => 10,
        'monthly_ai_credits' => 100,
        'max_storage_mb' => 1024,
        'max_generated_assets' => 100,
        'max_video_minutes' => 10,
        'ai_enabled' => true,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * @return HasMany<CompanyInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(CompanyInvitation::class);
    }

    /**
     * @return HasMany<CompanyUsageRecord, $this>
     */
    public function usageRecords(): HasMany
    {
        return $this->hasMany(CompanyUsageRecord::class);
    }

    /**
     * @return HasMany<CompanySubscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(CompanySubscription::class);
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * @return HasMany<PaymentRecord, $this>
     */
    public function paymentRecords(): HasMany
    {
        return $this->hasMany(PaymentRecord::class);
    }

    /**
     * @return HasMany<UpgradeRequest, $this>
     */
    public function upgradeRequests(): HasMany
    {
        return $this->hasMany(UpgradeRequest::class);
    }

    public function currentSubscription(): ?CompanySubscription
    {
        return $this->subscriptions()
            ->with('plan')
            ->latest('id')
            ->first();
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->owner_id === $user->id;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'company_profile_completed_at' => 'datetime',
            'billing_address' => 'array',
            'max_users' => 'integer',
            'max_projects' => 'integer',
            'monthly_ai_credits' => 'integer',
            'max_storage_mb' => 'integer',
            'max_generated_assets' => 'integer',
            'max_video_minutes' => 'integer',
            'ai_enabled' => 'boolean',
        ];
    }
}
