<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\AssetRegister;
use App\Models\Department;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Staff;
use App\Models\StockIssue;
use App\Models\Supplier;
use App\Services\Operations\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class InventoryController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $tab = $request->input('tab', 'items');

        return view('operations.inventory.index', [
            'tab' => $tab,
            'categories' => InventoryCategory::orderBy('name')->get(),
            'items' => InventoryItem::with('category')->orderBy('name')->get(),
            'lowStockItems' => InventoryItem::whereColumn('quantity_on_hand', '<=', 'reorder_level')->get(),
            'assets' => AssetRegister::with(['category', 'supplier', 'department'])->latest()->get(),
            'issues' => StockIssue::with(['item', 'department', 'staff'])->latest()->limit(30)->get(),
            'purchaseOrders' => PurchaseOrder::with(['supplier', 'items.item'])->latest()->get(),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'staffList' => Staff::where('employment_status', 'active')->orderBy('surname')->get(),
        ]);
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'inventory_category_id' => ['required', 'integer', 'exists:inventory_categories,id'],
            'item_code' => ['required', 'string', 'max:30', 'unique:inventory_items,item_code'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:30'],
            'quantity_on_hand' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'numeric', 'min:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        InventoryItem::create([...$validated, 'item_code' => strtoupper($validated['item_code'])]);
        return back()->with('success', 'Inventory item registered.');
    }

    public function receiveStock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'reference_no' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $item = InventoryItem::findOrFail($validated['inventory_item_id']);
        $this->inventory->receiveStock($item, (float) $validated['quantity'], (float) $validated['unit_cost'], $validated['reference_no'] ?? null, $validated['remarks'] ?? null);

        return back()->with('success', "Stock received for {$item->name}.");
    }

    public function issueStock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'issued_to_staff_id' => ['nullable', 'integer', 'exists:staff,id'],
            'issue_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $item = InventoryItem::findOrFail($validated['inventory_item_id']);
            $this->inventory->issueStock($item, (float) $validated['quantity'], $validated);
            return back()->with('success', "Stock issued for {$item->name}.");
        } catch (Throwable $e) {
            return back()->withErrors(['inventory' => $e->getMessage()]);
        }
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_tag' => ['required', 'string', 'max:40', 'unique:asset_register,asset_tag'],
            'inventory_category_id' => ['required', 'integer', 'exists:inventory_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'purchase_date' => ['nullable', 'date'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'location' => ['required', 'string', 'max:120'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'condition' => ['required', 'in:new,good,fair,poor,condemned'],
        ]);

        AssetRegister::create([...$validated, 'asset_tag' => strtoupper($validated['asset_tag'])]);
        return redirect()->route('inventory.index', ['tab' => 'assets'])->with('success', 'Fixed asset registered.');
    }

    public function storePurchaseOrder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'order_date' => ['required', 'date'],
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($validated) {
            $total = round((float) $validated['quantity'] * (float) $validated['unit_price'], 2);
            $po = PurchaseOrder::create([
                'po_number' => 'PO-' . now()->format('YmdHis'),
                'supplier_id' => $validated['supplier_id'],
                'order_date' => $validated['order_date'],
                'total_amount' => $total,
                'status' => 'approved',
                'created_by' => Auth::id(),
                'approved_by' => Auth::id(),
            ]);
            PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'inventory_item_id' => $validated['inventory_item_id'],
                'quantity' => $validated['quantity'],
                'unit_price' => $validated['unit_price'],
                'line_total' => $total,
            ]);
        });

        return redirect()->route('inventory.index', ['tab' => 'orders'])->with('success', 'Purchase Order created.');
    }
}
