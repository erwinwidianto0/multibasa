<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_AWAITING_VERIFICATION = 'awaiting_verification';

    public const STATUS_PAID = 'paid';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_REFUNDED = 'refunded';

    public const GATEWAY_MIDTRANS = 'midtrans';

    public const GATEWAY_MANUAL_BANK = 'manual_bank';

    public const TYPE_NEW = 'new';

    public const TYPE_RENEWAL = 'renewal';

    public const TYPE_UPGRADE = 'upgrade';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_number',
        'order_type',
        'user_id',
        'plan_id',
        'target_license_id',
        'bank_account_id',
        'customer_name',
        'customer_email',
        'customer_whatsapp',
        'gateway',
        'gateway_reference',
        'snap_token',
        'amount_idr',
        'discount_idr',
        'unique_code',
        'payable_amount_idr',
        'coupon_code',
        'status',
        'payment_proof_path',
        'payment_submitted_at',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'paid_at',
        'expires_at',
        'payment_url',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'plan_id' => 'integer',
            'target_license_id' => 'integer',
            'bank_account_id' => 'integer',
            'verified_by' => 'integer',
            'amount_idr' => 'integer',
            'discount_idr' => 'integer',
            'unique_code' => 'integer',
            'payable_amount_idr' => 'integer',
            'payment_submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<BankAccount, $this>
     */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return HasOne<License, $this>
     */
    public function license(): HasOne
    {
        return $this->hasOne(License::class);
    }

    /**
     * @return BelongsTo<License, $this>
     */
    public function targetLicense(): BelongsTo
    {
        return $this->belongsTo(License::class, 'target_license_id');
    }

    public function formattedPayableIdr(): string
    {
        return 'Rp '.number_format((int) $this->payable_amount_idr, 0, ',', '.');
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function localizedStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => __('admin_orders.status_pending'),
            self::STATUS_AWAITING_VERIFICATION => __('admin_orders.status_awaiting_verification'),
            self::STATUS_PAID => __('admin_orders.status_paid'),
            self::STATUS_REJECTED => __('admin_orders.status_rejected'),
            self::STATUS_EXPIRED => __('admin_orders.status_expired'),
            self::STATUS_REFUNDED => __('admin_orders.status_refunded'),
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function canUploadProof(bool $allowOverwriteAwaiting = false): bool
    {
        if ($this->gateway !== self::GATEWAY_MANUAL_BANK) {
            return false;
        }

        if ($this->status !== self::STATUS_REJECTED && $this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        $allowed = $allowOverwriteAwaiting
            ? [self::STATUS_PENDING, self::STATUS_REJECTED, self::STATUS_AWAITING_VERIFICATION]
            : [self::STATUS_PENDING, self::STATUS_REJECTED];

        return in_array($this->status, $allowed, true);
    }
}
