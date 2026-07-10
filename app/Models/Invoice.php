<?php

namespace App\Models;

use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_OPEN = 'open';

    public const STATUS_PAID = 'paid';

    public const STATUS_OVERDUE = 'overdue';

    public const STATUS_VOID = 'void';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_FAILED = 'failed';

    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    protected $fillable = [
        'workspace_id',
        'company_subscription_id',
        'invoice_number',
        'provider',
        'provider_invoice_id',
        'status',
        'currency',
        'subtotal_amount',
        'tax_amount',
        'discount_amount',
        'total_amount',
        'hosted_invoice_url',
        'invoice_pdf',
        'issue_date',
        'due_date',
        'paid_at',
        'billing_name',
        'billing_email',
        'billing_address',
        'line_items',
        'notes',
        'metadata',
    ];

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<CompanySubscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(CompanySubscription::class, 'company_subscription_id');
    }

    /**
     * @return HasMany<PaymentRecord, $this>
     */
    public function paymentRecords(): HasMany
    {
        return $this->hasMany(PaymentRecord::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal_amount' => 'integer',
            'tax_amount' => 'integer',
            'discount_amount' => 'integer',
            'total_amount' => 'integer',
            'issue_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'billing_address' => 'array',
            'line_items' => 'array',
            'metadata' => 'array',
        ];
    }
}
