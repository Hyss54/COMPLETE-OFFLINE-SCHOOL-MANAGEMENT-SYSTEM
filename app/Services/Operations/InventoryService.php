<?php

namespace App\Services\Operations;

use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\StockIssue;
use App\Services\Security\AuditService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class InventoryService
{
    public function __construct(private readonly AuditService $audit) {}

    public function receiveStock(InventoryItem $item, float $quantity, float $unitCost, ?string $ref = null, ?string $remarks = null): InventoryTransaction
    {
        return DB::transaction(function () use ($item, $quantity, $unitCost, $ref, $remarks) {
            /** @var InventoryItem $locked */
            $locked = InventoryItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'quantity_on_hand' => round((float) $locked->quantity_on_hand + $quantity, 2),
                'unit_cost' => $unitCost > 0 ? $unitCost : $locked->unit_cost,
            ]);

            $tx = InventoryTransaction::create([
                'inventory_item_id' => $locked->id,
                'transaction_type' => 'receipt',
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'reference_no' => $ref ?? ('REC-' . strtoupper(Str::random(6))),
                'remarks' => $remarks,
                'recorded_by' => Auth::id(),
                'created_at' => now(),
            ]);

            $this->audit->log('inventory', 'stock_receipt', "Received {$quantity} {$locked->unit} of {$locked->name}", $locked);
            return $tx;
        });
    }

    public function issueStock(InventoryItem $item, float $quantity, array $meta): StockIssue
    {
        return DB::transaction(function () use ($item, $quantity, $meta) {
            /** @var InventoryItem $locked */
            $locked = InventoryItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            if ((float) $locked->quantity_on_hand < $quantity) {
                throw new RuntimeException("Insufficient stock for '{$locked->name}'. Available: {$locked->quantity_on_hand} {$locked->unit}.");
            }

            $locked->update([
                'quantity_on_hand' => round((float) $locked->quantity_on_hand - $quantity, 2),
            ]);

            $issueNo = 'ISS-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
            $issue = StockIssue::create([
                'issue_no' => $issueNo,
                'inventory_item_id' => $locked->id,
                'department_id' => $meta['department_id'] ?? null,
                'issued_to_staff_id' => $meta['issued_to_staff_id'] ?? null,
                'quantity' => $quantity,
                'issue_date' => $meta['issue_date'] ?? now()->toDateString(),
                'issued_by' => Auth::id(),
                'remarks' => $meta['remarks'] ?? null,
            ]);

            InventoryTransaction::create([
                'inventory_item_id' => $locked->id,
                'transaction_type' => 'issue',
                'quantity' => $quantity,
                'unit_cost' => $locked->unit_cost,
                'reference_no' => $issueNo,
                'remarks' => $meta['remarks'] ?? null,
                'recorded_by' => Auth::id(),
                'created_at' => now(),
            ]);

            $this->audit->log('inventory', 'stock_issue', "Issued {$quantity} {$locked->unit} of {$locked->name} ({$issueNo})", $issue);
            return $issue;
        });
    }
}
