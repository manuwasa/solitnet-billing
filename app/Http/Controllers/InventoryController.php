<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $q         = $request->query('q', '');
        $category  = $request->query('category', '');
        $items = InventoryItem::when($q, fn($query) => $query->where('name', 'like', "%{$q}%"))
            ->when($category, fn($query) => $query->where('category', $category))
            ->orderBy('category')->orderBy('name')
            ->paginate(30)->withQueryString();

        $categories    = InventoryItem::distinct()->pluck('category')->filter()->sort()->values();
        $lowStockCount = InventoryItem::where('quantity', '<', 5)->count();
        return view('inventory.index', compact('items', 'categories', 'q', 'category', 'lowStockCount'));
    }

    public function create()
    {
        $categories = InventoryItem::distinct()->pluck('category')->filter()->sort()->values();
        return view('inventory.form', ['item' => null, 'categories' => $categories]);
    }

    public function store(Request $request)
    {
        $data = $this->validateItem($request);
        InventoryItem::create($data);
        return redirect()->route('inventory.index')->with('success', 'Item ditambahkan.');
    }

    public function edit(InventoryItem $item)
    {
        $categories = InventoryItem::distinct()->pluck('category')->filter()->sort()->values();
        return view('inventory.form', compact('item', 'categories'));
    }

    public function update(Request $request, InventoryItem $item)
    {
        $item->update($this->validateItem($request));
        return redirect()->route('inventory.index')->with('success', 'Item diperbarui.');
    }

    public function destroy(InventoryItem $item)
    {
        $item->delete();
        return redirect()->route('inventory.index')->with('success', 'Item dihapus.');
    }

    private function validateItem(Request $request): array
    {
        return $request->validate([
            'name'       => 'required|string|max:200',
            'category'   => 'nullable|string|max:100',
            'unit'       => 'nullable|string|max:20',
            'quantity'   => 'required|integer|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'sell_price' => 'nullable|numeric|min:0',
            'supplier'   => 'nullable|string|max:200',
            'notes'      => 'nullable|string|max:1000',
        ]);
    }
}
