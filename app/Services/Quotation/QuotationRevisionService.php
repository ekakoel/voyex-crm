<?php

namespace App\Services\Quotation;

use App\Models\Quotation;
use App\Models\QuotationItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class QuotationRevisionService
{
    /** @var array<string, array<string, true>> */
    private array $columnCache = [];

    public function __construct(
        private readonly QuotationValidationService $validationService,
        private readonly QuotationWorkflowService $workflowService
    ) {}

    /**
     * Start a new in-place revision while preserving the one-to-one Inquiry link.
     *
     * The previous commercial snapshot is stored in quotation_revisions.metadata;
     * the quotation and its items keep their stable IDs and inquiry_id.
     */
    public function createRevisionFromQuotation(Quotation $quotation, array $payload = [], ?int $actorId = null): Quotation
    {
        return DB::transaction(function () use ($quotation, $payload, $actorId): Quotation {
            /** @var Quotation $current */
            $current = Quotation::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail((int) $quotation->id);

            $revisionNumber = max(1, (int) ($current->revision_number ?? 1)) + 1;
            $revisionReason = trim((string) ($payload['revision_reason'] ?? '')) ?: null;

            $this->writeRevisionLog($current, $revisionNumber, $revisionReason, $actorId);

            $quotationPatch = [
                'revision_number' => $revisionNumber,
                'is_current_revision' => true,
                'revision_reason' => $revisionReason,
                'status' => $payload['status'] ?? Quotation::STATUS_NEED_VALIDATION,
                'validation_status' => $payload['validation_status'] ?? QuotationValidationService::STATUS_PENDING,
                // The previous send remains in quotation_send_logs and the immutable snapshot.
                // The active revision itself must return to an unsent state so validation can run.
                'send_status' => null,
                'last_sent_at' => null,
                'validated_at' => null,
                'validated_by' => null,
                'approved_by' => null,
                'approved_at' => null,
                'approval_note' => null,
                'approval_note_by' => null,
                'approval_note_at' => null,
                'updated_by' => $actorId,
                'updated_at' => now(),
            ];

            $current->forceFill($this->filterColumns('quotations', $quotationPatch));
            Quotation::withoutActivityLogging(fn () => $current->save());

            if ((bool) ($payload['force_revalidation'] ?? false)) {
                foreach ($current->items as $item) {
                    if (! (bool) ($item->is_validation_required ?? false)) {
                        continue;
                    }

                    $itemPatch = [
                        'is_validated' => false,
                        'validated_at' => null,
                        'validated_by' => null,
                        'status' => $item->status === QuotationItem::STATUS_VALIDATED
                            ? QuotationItem::STATUS_ACTIVE
                            : $item->status,
                        'validation_notes' => 'Vendor price revalidation required.',
                    ];

                    $item->forceFill($this->filterColumns('quotation_items', $itemPatch));
                    $item->save();
                }
            }

            $this->validationService->syncValidationStatus($current, $actorId);
            $this->workflowService->syncDimensions($current, $actorId, [
                'source_quotation_id' => (int) $current->id,
                'revision_number' => $revisionNumber,
                'revision_mode' => 'in_place',
            ]);

            return $current->fresh(['items']) ?? $current;
        });
    }

    private function writeRevisionLog(
        Quotation $quotation,
        int $revisionNumber,
        ?string $revisionReason,
        ?int $actorId
    ): void {
        if (! Schema::hasTable('quotation_revisions')) {
            return;
        }

        $actorId = $this->validUserId($actorId);
        $snapshot = [
            'quotation' => $quotation->getAttributes(),
            'items' => $quotation->items
                ->map(fn (QuotationItem $item): array => $item->getAttributes())
                ->values()
                ->all(),
        ];

        DB::table('quotation_revisions')->insert([
            'quotation_id' => (int) $quotation->id,
            'parent_quotation_id' => (int) ($quotation->revision_of_id ?: $quotation->id),
            'created_from_revision_id' => (int) $quotation->id,
            'quotation_number' => (string) ($quotation->quotation_number ?? ''),
            'version' => $revisionNumber,
            'revision_reason' => $revisionReason,
            'revision_requested_by' => $actorId,
            'revision_requested_at' => now(),
            'created_by' => $actorId,
            'metadata' => json_encode([
                'mode' => 'in_place',
                'snapshot' => $snapshot,
                'source_status' => (string) ($quotation->status ?? ''),
                'source_revision_number' => (int) ($quotation->revision_number ?? 1),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function filterColumns(string $table, array $attributes): array
    {
        $columns = $this->columnCache[$table] ??= array_fill_keys(Schema::getColumnListing($table), true);

        return array_intersect_key($attributes, $columns);
    }

    private function validUserId(?int $userId): ?int
    {
        if (! $userId || ! Schema::hasTable('users')) {
            return null;
        }

        return DB::table('users')->where('id', $userId)->exists() ? $userId : null;
    }
}
