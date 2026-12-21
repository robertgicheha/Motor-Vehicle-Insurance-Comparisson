<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Claim extends Model
{
    protected $fillable = [
        'claim_number',
        'underwriter_claim_number',
        'user_id',
        'on_behalf_of_user_id',
        'registration_number',
        'vehicle_details',
        'incident_date',
        'incident_description',
        'claim_type',
        'claim_type_other',
        'police_abstract_reference',
        'documents_confirmed',
        'other_documents',
        'settlement_amount',
        'settlement_notes',
        'admin_notes',
        'acknowledged_at',
        'reviewed_at',
        'settled_at',
        'declined_at',
        'status',
        'vehicle_assessment_done',
        'police_notified',
    ];

    protected function casts(): array
    {
        return [
            'vehicle_details' => 'array',
            'documents_confirmed' => 'array',
            'other_documents' => 'array',
            'incident_date' => 'date',
            'acknowledged_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'settled_at' => 'datetime',
            'declined_at' => 'datetime',
            'settlement_amount' => 'decimal:2',
            'vehicle_assessment_done' => 'boolean',
        ];
    }

    public const STATUS_REPORTED = 'reported';

    public const STATUS_ACKNOWLEDGED = 'acknowledged';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_SETTLED = 'settled';

    public const STATUS_DECLINED = 'declined';

    public static function statuses(): array
    {
        return [
            self::STATUS_REPORTED => 'Claim is Reported',
            self::STATUS_ACKNOWLEDGED => 'Acknowledged by Underwriter',
            self::STATUS_UNDER_REVIEW => 'Under Review',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_SETTLED => 'Settled',
            self::STATUS_DECLINED => 'Declined',
        ];
    }

    /**
     * Statuses that still need action from the underwriter or the claimant.
     */
    public static function openStatuses(): array
    {
        return [
            self::STATUS_REPORTED,
            self::STATUS_ACKNOWLEDGED,
            self::STATUS_UNDER_REVIEW,
            self::STATUS_APPROVED,
        ];
    }

    /**
     * The position of a status in the claim lifecycle, used to render the
     * timeline (a skipped status is one the underwriter jumped past).
     */
    public static function statusIndex(string $status): int|false
    {
        return array_search($status, array_keys(self::statuses()), true);
    }

    /**
     * Timestamp columns recording when a claim reached each lifecycle stage.
     * A stage's timestamp is only set the first time it is reached.
     */
    public function statusTimestampAttributes(string $status): array
    {
        $attributes = [];

        if ($status !== self::STATUS_REPORTED && ! $this->acknowledged_at) {
            $attributes['acknowledged_at'] = now();
        }

        if (in_array($status, [self::STATUS_UNDER_REVIEW, self::STATUS_APPROVED, self::STATUS_SETTLED, self::STATUS_DECLINED], true) && ! $this->reviewed_at) {
            $attributes['reviewed_at'] = now();
        }

        if ($status === self::STATUS_SETTLED && ! $this->settled_at) {
            $attributes['settled_at'] = now();
        }

        if ($status === self::STATUS_DECLINED && ! $this->declined_at) {
            $attributes['declined_at'] = now();
        }

        return $attributes;
    }

    /**
     * The statuses to render on the claim timeline for a given status.
     * Declined is a terminal branch, not a step after "Approved", so it gets
     * its own trail instead of everything up to its index.
     */
    public static function statusTrail(string $status): array
    {
        $all = array_keys(self::statuses());

        if (! in_array($status, $all, true)) {
            return [self::STATUS_REPORTED];
        }

        if ($status === self::STATUS_DECLINED) {
            return [self::STATUS_REPORTED, self::STATUS_ACKNOWLEDGED, self::STATUS_UNDER_REVIEW, self::STATUS_DECLINED];
        }

        return array_slice($all, 0, array_search($status, $all, true) + 1);
    }

    public static function documentTypes(): array
    {
        return [
            'claim_form' => 'Claim Form',
            'police_abstract' => 'Police Abstract',
            'drivers_licence' => 'Drivers Licence',
            'log_book' => 'Copy of Log Book',
            'drivers_statement' => 'Drivers Statement',
            'other' => 'Other Documentation',
        ];
    }

    public static function claimTypes(): array
    {
        return [
            'own_damage' => 'Own Damage',
            'tpo' => 'TPO - Third Party Only',
            'windscreen' => 'Windscreen',
            'partial_theft' => 'Partial Theft',
            'others' => 'Others',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function onBehalfOfUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'on_behalf_of_user_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ClaimDocument::class);
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(ClaimEmailLog::class);
    }

    /**
     * Non-personal vehicle identity drawn from the stored registration number
     * and vehicle_details snapshot, used wherever the removed customer_name
     * used to be shown.
     */
    public function getVehicleDescriptionAttribute(): string
    {
        $details = is_array($this->vehicle_details) ? $this->vehicle_details : [];
        $description = trim(collect([$details['make'] ?? null, $details['model'] ?? null])->filter()->implode(' '));
        $registration = $this->registration_number;

        if ($description !== '' && $registration) {
            return $description.' ('.$registration.')';
        }

        return $description !== '' ? $description : ($registration ?: 'Vehicle');
    }

    public function getCustomerNameAttribute(): string
    {
        return $this->vehicle_description;
    }

    public function getCustomerEmailAttribute(): ?string
    {
        return null;
    }

    public function getCustomerPhoneAttribute(): ?string
    {
        return null;
    }

    public static function generateNumber(): string
    {
        $prefix = 'CLM';
        $year = now()->format('Y');
        $month = now()->format('m');
        $day = now()->format('d');
        $seq = static::whereDate('created_at', today())->count() + 1;
        $unique = chr(rand(65, 90)).chr(rand(65, 90)).chr(rand(65, 90)).str_pad($seq, 3, '0', STR_PAD_LEFT);

        return $prefix.'-'.$year.'/'.$day.'/'.$month.'-'.$unique;
    }
}
