<?php

namespace App\Imports;

use App\Models\Claim;
use App\Models\User;
use App\Notifications\ClaimStatusChanged;
use Carbon\Carbon;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Imports underwriter claim reports (Excel/CSV) and applies them to the
 * claims register: claim numbers, statuses, settlements and notes. Used by
 * admins to acknowledge claims and keep the claims dashboard current.
 */
class ClaimsImport
{
    protected array $errors = [];

    protected int $processed = 0;

    protected int $updated = 0;

    protected int $acknowledged = 0;

    protected int $unchanged = 0;

    /**
     * Normalised header name => claim field.
     */
    protected const HEADER_ALIASES = [
        'claim_number' => ['claim_number', 'our_claim_number', 'portal_claim_number', 'claim_no', 'claim_reference', 'reference'],
        'underwriter_claim_number' => ['underwriter_claim_number', 'underwriter_claim_no', 'underwriter_claim_id', 'insurer_claim_number', 'insurer_claim_no', 'insurance_claim_number', 'their_claim_number', 'claim_id'],
        'registration_number' => ['registration_number', 'registration', 'reg_number', 'reg_no', 'vehicle_registration', 'vehicle_registration_number', 'plate', 'number_plate'],
        'status' => ['status', 'claim_status', 'underwriter_status', 'state'],
        'settlement_amount' => ['settlement_amount', 'settlement', 'amount', 'offer_amount', 'settled_amount', 'amount_offered', 'amount_payable'],
        'settlement_notes' => ['settlement_notes', 'remarks', 'notes', 'comments', 'underwriter_remarks', 'assessment_notes'],
        'acknowledged_at' => ['acknowledged_at', 'acknowledged_date', 'acknowledgement_date', 'date_acknowledged'],
    ];

    public function import(string $filePath, string $type = 'xlsx'): array
    {
        $this->errors = [];
        $this->processed = 0;
        $this->updated = 0;
        $this->acknowledged = 0;
        $this->unchanged = 0;

        $reader = $type === 'csv' ? new CsvReader : new Reader;
        $reader->open($filePath);

        $columnMap = null;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $index => $row) {
                $cells = array_map(
                    fn ($cell) => $cell instanceof \DateTimeInterface ? $cell->format('Y-m-d') : trim((string) ($cell ?? '')),
                    $row->toArray()
                );

                if ($index === 1) {
                    $columnMap = $this->mapHeaders($cells);
                    if (! $this->hasIdentifierColumn($columnMap)) {
                        $this->errors[] = 'Header row must contain at least one of: claim number, underwriter claim number or registration number.';

                        $reader->close();

                        return $this->summary();
                    }

                    continue;
                }

                if ($columnMap === null || $this->rowIsEmpty($cells)) {
                    continue;
                }

                $this->processed++;
                $this->processRow($index, $this->rowData($columnMap, $cells));
            }

            break;
        }

        $reader->close();

        return $this->summary();
    }

    protected function processRow(int $index, array $data): void
    {
        $claimNumber = trim((string) ($data['claim_number'] ?? ''));
        $underwriterClaimNumber = trim((string) ($data['underwriter_claim_number'] ?? ''));
        $registration = strtoupper(trim((string) ($data['registration_number'] ?? '')));
        $statusInput = trim((string) ($data['status'] ?? ''));

        $claim = $this->findClaim($claimNumber, $underwriterClaimNumber, $registration, $index);

        if (! $claim) {
            return;
        }

        $status = null;
        if ($statusInput !== '') {
            $status = $this->normalizeStatus($statusInput);
            if ($status === null) {
                $this->errors[] = "Row {$index}: unrecognised status \"{$statusInput}\" for claim {$claim->claim_number}.";

                return;
            }
        }

        $settlementAmount = null;
        $rawAmount = trim((string) ($data['settlement_amount'] ?? ''));
        if ($rawAmount !== '') {
            $numeric = preg_replace('/[^0-9.\-]/', '', $rawAmount);
            if ($numeric === '' || ! is_numeric($numeric)) {
                $this->errors[] = "Row {$index}: invalid settlement amount \"{$rawAmount}\" for claim {$claim->claim_number}.";

                return;
            }
            $settlementAmount = (float) $numeric;
        }

        $settlementNotes = trim((string) ($data['settlement_notes'] ?? ''));
        $acknowledgedAt = $this->parseDate($data['acknowledged_at'] ?? null);

        $oldStatus = $claim->status;
        $changes = [];

        if ($underwriterClaimNumber !== '' && $claim->underwriter_claim_number !== $underwriterClaimNumber) {
            $changes['underwriter_claim_number'] = $underwriterClaimNumber;
        }

        if ($status !== null && $status !== $oldStatus) {
            $changes['status'] = $status;
        }

        if ($settlementAmount !== null) {
            $changes['settlement_amount'] = $settlementAmount;
        }

        if ($settlementNotes !== '') {
            $changes['settlement_notes'] = $settlementNotes;
        }

        $effectiveStatus = $status ?? $oldStatus;
        $timestamps = $claim->statusTimestampAttributes($effectiveStatus);

        if (isset($timestamps['acknowledged_at']) && $acknowledgedAt) {
            $timestamps['acknowledged_at'] = $acknowledgedAt;
        }

        $changes = array_merge($changes, $timestamps);

        if (empty($changes)) {
            $this->unchanged++;

            return;
        }

        $claim->update($changes);
        $this->updated++;

        if (isset($changes['acknowledged_at'])) {
            $this->acknowledged++;
        }

        if (isset($changes['status'])) {
            $this->notifyStatusChange($claim, $oldStatus, $changes['status']);
        }
    }

    protected function findClaim(string $claimNumber, string $underwriterClaimNumber, string $registration, int $index): ?Claim
    {
        // Either identifier column may hold our CLM number or the
        // underwriter's own number, so each value is tried against both.
        $identifiers = array_values(array_unique(array_filter([$claimNumber, $underwriterClaimNumber])));

        foreach ($identifiers as $identifier) {
            $claim = Claim::whereRaw('UPPER(claim_number) = ?', [strtoupper($identifier)])->first();
            if ($claim) {
                return $claim;
            }
        }

        foreach ($identifiers as $identifier) {
            $claim = Claim::whereRaw('UPPER(underwriter_claim_number) = ?', [strtoupper($identifier)])->first();
            if ($claim) {
                return $claim;
            }
        }

        if ($registration !== '') {
            $matches = Claim::whereRaw('UPPER(registration_number) = ?', [$registration])
                ->latest()
                ->limit(2)
                ->get();

            if ($matches->count() === 1) {
                return $matches->first();
            }

            if ($matches->count() > 1) {
                $this->errors[] = "Row {$index}: multiple claims exist for {$registration} - include the claim number to identify one.";

                return null;
            }
        }

        $this->errors[] = "Row {$index}: no matching claim found (claim number: ".($claimNumber ?: 'n/a')
            .', underwriter claim number: '.($underwriterClaimNumber ?: 'n/a')
            .', registration: '.($registration ?: 'n/a').').';

        return null;
    }

    protected function normalizeStatus(string $value): ?string
    {
        $value = strtolower(trim($value));

        return match (true) {
            str_contains($value, 'declin') || str_contains($value, 'reject') || str_contains($value, 'repudiat') || str_contains($value, 'denied') => Claim::STATUS_DECLINED,
            str_contains($value, 'settl') || str_contains($value, 'paid') || str_contains($value, 'closed') || str_contains($value, 'complet') => Claim::STATUS_SETTLED,
            str_contains($value, 'approv') || str_contains($value, 'admit') || str_contains($value, 'accept') => Claim::STATUS_APPROVED,
            str_contains($value, 'review') || str_contains($value, 'assess') || str_contains($value, 'process') || str_contains($value, 'progress') => Claim::STATUS_UNDER_REVIEW,
            str_contains($value, 'acknowledg') || str_contains($value, 'receiv') || str_contains($value, 'consider') => Claim::STATUS_ACKNOWLEDGED,
            str_contains($value, 'report') || str_contains($value, 'new') || str_contains($value, 'log') => Claim::STATUS_REPORTED,
            default => null,
        };
    }

    protected function notifyStatusChange(Claim $claim, string $oldStatus, string $newStatus): void
    {
        $actorId = auth()->id();

        if ($claim->user && $claim->user->id !== $actorId) {
            $claim->user->notify(new ClaimStatusChanged($claim, $oldStatus, $newStatus));
        }

        if ($claim->onBehalfOfUser && $claim->onBehalfOfUser->id !== $actorId) {
            $claim->onBehalfOfUser->notify(new ClaimStatusChanged($claim, $oldStatus, $newStatus));
        }

        $admins = User::role(['super-admin', 'admin'])->where('id', '!=', $actorId)->get();
        foreach ($admins as $admin) {
            $admin->notify(new ClaimStatusChanged($claim, $oldStatus, $newStatus));
        }
    }

    protected function mapHeaders(array $cells): array
    {
        $map = [];

        foreach ($cells as $position => $header) {
            $normalized = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $header)));

            foreach (self::HEADER_ALIASES as $field => $aliases) {
                if (in_array($normalized, $aliases, true)) {
                    $map[$field] = $position;
                    break;
                }
            }
        }

        return $map;
    }

    protected function hasIdentifierColumn(array $columnMap): bool
    {
        return isset($columnMap['claim_number'])
            || isset($columnMap['underwriter_claim_number'])
            || isset($columnMap['registration_number']);
    }

    protected function rowData(array $columnMap, array $cells): array
    {
        $data = [];

        foreach ($columnMap as $field => $position) {
            $data[$field] = $cells[$position] ?? '';
        }

        return $data;
    }

    protected function rowIsEmpty(array $cells): bool
    {
        return collect($cells)->every(fn ($cell) => trim((string) $cell) === '');
    }

    protected function parseDate(?string $value): ?Carbon
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function summary(): array
    {
        return [
            'processed' => $this->processed,
            'updated' => $this->updated,
            'acknowledged' => $this->acknowledged,
            'unchanged' => $this->unchanged,
            'errors' => $this->errors,
        ];
    }
}
