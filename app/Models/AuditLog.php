<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $workspace_id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $entity_type
 * @property int|null $entity_id
 * @property array<string, mixed>|null $metadata
 */
#[Fillable(['workspace_id', 'user_id', 'action', 'entity_type', 'entity_id', 'metadata', 'ip_address', 'user_agent', 'created_at'])]
class AuditLog extends Model
{
    public const UPDATED_COMPANY = 'company.updated';

    public const INVITED_USER = 'user.invited';

    public const ACCEPTED_INVITE = 'user.accepted_invite';

    public const DEACTIVATED_USER = 'user.deactivated';

    public const REACTIVATED_USER = 'user.reactivated';

    public const DELETED_DOCUMENT = 'document.deleted';

    public const UPLOADED_DOCUMENT = 'document.uploaded';

    public const RETRIED_DOCUMENT = 'document.retry_started';

    public const FAILED_DOCUMENT_PROCESSING = 'document.processing_failed';

    public const ASKED_AI_QUESTION = 'ai.question_asked';

    public const SUBMITTED_AI_FEEDBACK = 'ai.feedback_submitted';

    public const UPDATED_AI_SETTINGS = 'ai.settings_updated';

    public const STRIPE_CHECKOUT_STARTED = 'billing.stripe_checkout_started';

    public const STRIPE_CHECKOUT_COMPLETED = 'billing.stripe_checkout_completed';

    public const STRIPE_SUBSCRIPTION_CREATED = 'billing.stripe_subscription_created';

    public const STRIPE_SUBSCRIPTION_UPDATED = 'billing.stripe_subscription_updated';

    public const STRIPE_SUBSCRIPTION_CANCELLED = 'billing.stripe_subscription_cancelled';

    public const STRIPE_INVOICE_PAID = 'billing.stripe_invoice_paid';

    public const STRIPE_PAYMENT_FAILED = 'billing.stripe_payment_failed';

    public const MANUAL_SUBSCRIPTION_CREATED = 'billing.manual_subscription_created';

    public const MANUAL_PAYMENT_RECORDED = 'billing.manual_payment_recorded';

    public const INVOICE_CREATED = 'billing.invoice_created';

    public const UPGRADE_REQUESTED = 'billing.upgrade_requested';

    public const SUBSCRIPTION_SUSPENDED = 'billing.subscription_suspended';

    public const SUBSCRIPTION_REACTIVATED = 'billing.subscription_reactivated';

    public $timestamps = false;

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
