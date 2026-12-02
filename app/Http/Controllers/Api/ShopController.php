<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActiveEffect;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShopController extends Controller
{
    public function items(): JsonResponse
    {
        return response()->json([
            'data' => Item::orderBy('id')->get(),
        ]);
    }

    public function buy(Request $request, Item $item): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $quantity = $validated['quantity'] ?? 1;
        $unitPrice = $item->price;
        $total = $unitPrice * $quantity;
        $userId = $request->user()->id;

        return DB::transaction(function () use ($userId, $item, $quantity, $unitPrice, $total) {
            $user = User::where('id', $userId)->lockForUpdate()->firstOrFail();

            if ($user->green_coins < $total) {
                return response()->json([
                    'message' => 'Saldo insuficiente de green_coins.',
                    'required_coins' => $total,
                    'green_coins' => $user->green_coins,
                ], 409);
            }

            $user->green_coins -= $total;
            $user->save();

            $inventory = Inventory::where('user_id', $user->id)
                ->where('item_id', $item->id)
                ->lockForUpdate()
                ->first();

            if ($inventory) {
                $inventory->quantity += $quantity;
                $inventory->save();
            } else {
                $inventory = Inventory::create([
                    'user_id' => $user->id,
                    'item_id' => $item->id,
                    'quantity' => $quantity,
                ]);
            }

            $purchase = Purchase::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total' => $total,
                'purchased_at' => now(),
            ]);

            return response()->json([
                'message' => 'Compra realizada con éxito.',
                'green_coins' => $user->green_coins,
                'purchase' => $purchase,
                'inventory' => $inventory->load('item'),
            ], 200);
        });
    }

    public function inventory(Request $request): JsonResponse
    {
        $items = Inventory::with('item')
            ->where('user_id', $request->user()->id)
            ->where('quantity', '>', 0)
            ->get();

        return response()->json([
            'green_coins' => $request->user()->green_coins,
            'data' => $items,
        ]);
    }

    public function useItem(Request $request, Item $item): JsonResponse
    {
        $validated = $request->validate([
            'tree_id' => ['required', 'integer', 'exists:trees,id'],
        ]);

        $userId = $request->user()->id;

        return DB::transaction(function () use ($userId, $item, $validated) {
            $tree = Tree::where('id', $validated['tree_id'])->lockForUpdate()->firstOrFail();

            if ($tree->user_id !== $userId) {
                return response()->json([
                    'message' => 'No tienes permiso para aplicar ítems a este árbol.',
                ], 403);
            }

            if ($tree->status !== 'ACTIVE') {
                return response()->json([
                    'message' => 'El ítem solo puede aplicarse a un árbol en estado ACTIVE.',
                ], 409);
            }

            $inventory = Inventory::where('user_id', $userId)
                ->where('item_id', $item->id)
                ->lockForUpdate()
                ->first();

            if (! $inventory || $inventory->quantity < 1) {
                return response()->json([
                    'message' => 'No tienes unidades disponibles de este ítem en tu inventario.',
                ], 409);
            }

            $inventory->quantity -= 1;
            $inventory->save();

            if ($item->effect === 'heal_30') {
                $tree->health = min(100, $tree->health + 30);
            } elseif ($item->effect === 'progress_boost') {
                $tree->progress += 1;
                if ($tree->progress >= 3) {
                    $tree->level += 1;
                    $tree->progress = 0;
                    if ($tree->level >= 10) {
                        $tree->level = 10;
                        $tree->status = 'MATURE';
                    }
                }
            }

            $tree->save();

            $now = now();
            $activeEffect = ActiveEffect::create([
                'tree_id' => $tree->id,
                'item_id' => $item->id,
                'effect' => $item->effect,
                'starts_at' => $now,
                'expires_at' => $item->duration > 0 ? $now->copy()->addMinutes($item->duration) : null,
                'status' => 'ACTIVE',
            ]);

            return response()->json([
                'message' => 'Ítem utilizado con éxito.',
                'remaining_quantity' => $inventory->quantity,
                'active_effect' => $activeEffect,
                'tree' => $tree,
            ], 200);
        });
    }
}
