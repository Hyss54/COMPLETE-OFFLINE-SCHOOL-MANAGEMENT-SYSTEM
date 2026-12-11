@extends('layouts.app')

@section('title', 'Inventory & Procurement')

@section('content')
@php $cur = $smsSchool->currency_symbol ?? 'GH₵'; @endphp
<h4 class="fw-bold mb-3" style="color:var(--sms-navy-900);">Inventory, Assets &amp; Procurement</h4>

@if($lowStockItems->isNotEmpty())
<div class="alert alert-warning py-2 small">
    <strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Reorder Alert:</strong>
    {{ $lowStockItems->pluck('name')->implode(', ') }} at or below reorder threshold.
</div>
@endif

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link {{ $tab === 'items' ? 'active fw-semibold' : '' }}" href="{{ route('inventory.index', ['tab' => 'items']) }}">Stock &amp; Issues</a></li>
    <li class="nav-item"><a class="nav-link {{ $tab === 'assets' ? 'active fw-semibold' : '' }}" href="{{ route('inventory.index', ['tab' => 'assets']) }}">Fixed Asset Register</a></li>
    <li class="nav-item"><a class="nav-link {{ $tab === 'orders' ? 'active fw-semibold' : '' }}" href="{{ route('inventory.index', ['tab' => 'orders']) }}">Purchase Orders</a></li>
</ul>

@if($tab === 'items')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card mb-3">
            <div class="sms-card-header">Consumables &amp; Stock Balances</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Code</th><th>Item</th><th>On Hand</th><th>Reorder Level</th><th>Unit Cost</th></tr></thead>
                <tbody>
                @forelse($items as $it)
                    <tr class="{{ $it->isLowStock() ? 'table-warning' : '' }}">
                        <td><code>{{ $it->item_code }}</code></td>
                        <td class="fw-semibold">{{ $it->name }}</td>
                        <td class="fw-bold">{{ $it->quantity_on_hand }} {{ $it->unit }}</td>
                        <td class="small">{{ $it->reorder_level }}</td>
                        <td class="small">{{ $cur }} {{ number_format((float)$it->unit_cost, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No inventory items yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @can('inventory.manage')
    <div class="col-lg-4 d-flex flex-column gap-3">
        <div class="sms-card">
            <div class="sms-card-header">Issue Stock</div>
            <div class="p-3">
                <form action="{{ route('inventory.issue') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12"><select name="inventory_item_id" class="form-select form-select-sm">@foreach($items as $it)<option value="{{ $it->id }}">{{ $it->name }} ({{ $it->quantity_on_hand }})</option>@endforeach</select></div>
                    <div class="col-6"><input type="number" step="0.01" name="quantity" class="form-control form-control-sm" placeholder="Qty" required></div>
                    <div class="col-6"><input type="date" name="issue_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-12"><select name="department_id" class="form-select form-select-sm"><option value="">Department</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Issue Stock</button></div>
                </form>
            </div>
        </div>
        <div class="sms-card">
            <div class="sms-card-header">Receive Stock</div>
            <div class="p-3">
                <form action="{{ route('inventory.receive') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12"><select name="inventory_item_id" class="form-select form-select-sm">@foreach($items as $it)<option value="{{ $it->id }}">{{ $it->name }}</option>@endforeach</select></div>
                    <div class="col-6"><input type="number" step="0.01" name="quantity" class="form-control form-control-sm" placeholder="Qty" required></div>
                    <div class="col-6"><input type="number" step="0.01" name="unit_cost" class="form-control form-control-sm" placeholder="Cost" value="0" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-success w-100">Record Receipt</button></div>
                </form>
            </div>
        </div>
        <div class="sms-card">
            <div class="sms-card-header">New Inventory Item</div>
            <div class="p-3">
                <form action="{{ route('inventory.items.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12"><select name="inventory_category_id" class="form-select form-select-sm">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-5"><input type="text" name="item_code" class="form-control form-control-sm" placeholder="Code" required></div>
                    <div class="col-7"><input type="text" name="name" class="form-control form-control-sm" placeholder="Item Name" required></div>
                    <div class="col-4"><input type="text" name="unit" class="form-control form-control-sm" placeholder="Unit" required></div>
                    <div class="col-4"><input type="number" step="0.01" name="quantity_on_hand" class="form-control form-control-sm" value="0"></div>
                    <div class="col-4"><input type="number" step="0.01" name="reorder_level" class="form-control form-control-sm" value="10"></div>
                    <input type="hidden" name="unit_cost" value="0">
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100">Add Item</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>

@elseif($tab === 'assets')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card">
            <div class="sms-card-header">Fixed Asset Register</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Tag</th><th>Asset Name</th><th>Serial</th><th>Location</th><th>Condition</th></tr></thead>
                <tbody>
                @forelse($assets as $a)
                    <tr><td><code>{{ $a->asset_tag }}</code></td><td class="fw-semibold">{{ $a->name }}</td><td class="small">{{ $a->serial_number }}</td><td class="small">{{ $a->location }}</td><td><span class="badge bg-light text-dark border">{{ strtoupper($a->condition) }}</span></td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No fixed assets registered.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @can('inventory.manage')
    <div class="col-lg-4">
        <div class="sms-card">
            <div class="sms-card-header">Register Fixed Asset</div>
            <div class="p-3">
                <form action="{{ route('inventory.assets.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-5"><input type="text" name="asset_tag" class="form-control form-control-sm" placeholder="AST-001" required></div>
                    <div class="col-7"><input type="text" name="name" class="form-control form-control-sm" placeholder="Asset Name" required></div>
                    <div class="col-12"><select name="inventory_category_id" class="form-select form-select-sm">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-6"><input type="text" name="location" class="form-control form-control-sm" placeholder="Location" required></div>
                    <div class="col-6"><input type="number" step="0.01" name="purchase_price" class="form-control form-control-sm" value="0" required></div>
                    <div class="col-12"><select name="condition" class="form-select form-select-sm"><option value="new">New</option><option value="good" selected>Good</option><option value="fair">Fair</option><option value="poor">Poor</option></select></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Register Asset</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>

@elseif($tab === 'orders')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sms-card">
            <div class="sms-card-header">Purchase Orders</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>PO No</th><th>Supplier</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($purchaseOrders as $po)
                    <tr><td><code>{{ $po->po_number }}</code></td><td>{{ $po->supplier->name }}</td><td class="small">{{ $po->order_date->format('d M Y') }}</td><td class="fw-bold">{{ $cur }} {{ number_format((float)$po->total_amount, 2) }}</td><td><span class="badge bg-primary">{{ strtoupper($po->status) }}</span></td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No purchase orders created yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @can('inventory.manage')
    <div class="col-lg-4">
        <div class="sms-card">
            <div class="sms-card-header">Create Purchase Order</div>
            <div class="p-3">
                <form action="{{ route('inventory.po.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12"><select name="supplier_id" class="form-select form-select-sm">@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    <div class="col-12"><select name="inventory_item_id" class="form-select form-select-sm">@foreach($items as $it)<option value="{{ $it->id }}">{{ $it->name }}</option>@endforeach</select></div>
                    <div class="col-4"><input type="number" step="0.01" name="quantity" class="form-control form-control-sm" placeholder="Qty" required></div>
                    <div class="col-4"><input type="number" step="0.01" name="unit_price" class="form-control form-control-sm" placeholder="Price" required></div>
                    <div class="col-4"><input type="date" name="order_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-navy w-100">Create PO</button></div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>
@endif
@endsection
