<?php

namespace App\Services\Pos;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Ai\AiConsultantService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        protected InventoryDeductionService $inventoryDeductionService
    ) {}

    /**
     * Proses transaksi checkout pesanan baru atau sinkronisasi order offline.
     * Menggunakan DB::transaction() untuk menjaga integritas data keuangan & stok.
     *
     * @param array $payload
     * @return Order
     */
    public function checkout(array $payload): Order
    {
        $orderId = $payload['id'] ?? (string) Str::uuid();

        // 1. Cek Idempotensi / Pelunasan Open Bill dari sinkronisasi offline
        $existingOrder = Order::find($orderId);
        if ($existingOrder) {
            if (
                in_array(strtoupper((string) $existingOrder->status), ['PENDING', 'HOLD'], true)
                && strtoupper((string) ($payload['status'] ?? 'PAID')) === 'PAID'
            ) {
                return $this->settleOpenBill($existingOrder->id, $payload);
            }

            return $existingOrder;
        }

        return DB::transaction(function () use ($payload, $orderId) {
            $prepared = $this->prepareItemsData($payload['items'] ?? []);
            $totalAmount = $prepared['total_amount'];
            $itemsToCreate = $prepared['items'];

            $discountAmount = (float) ($payload['discount_amount'] ?? 0);
            $taxAmount = (float) ($payload['tax_amount'] ?? 0);
            $finalAmount = max(0, $totalAmount - $discountAmount + $taxAmount);

            // Buat nomor struk unik format: POS-YYYYMMDD-XXXXX
            $orderNumber = $payload['order_number'] ?? sprintf(
                'POS-%s-%s',
                date('Ymd'),
                strtoupper(Str::random(5))
            );

            // Resolusi tenant_id, outlet_id, dan user_id yang valid
            $tenantId = ! empty($payload['tenant_id']) && ! in_array($payload['tenant_id'], ['default-tenant', 'demo-tenant'])
                ? $payload['tenant_id']
                : (Tenant::first()->id ?? null);

            $outletId = ! empty($payload['outlet_id']) && ! in_array($payload['outlet_id'], ['default-outlet', 'demo-outlet'])
                ? $payload['outlet_id']
                : (Outlet::where('tenant_id', $tenantId)->first()->id ?? Outlet::first()->id ?? null);

            $userId = ! empty($payload['user_id']) && User::where('id', $payload['user_id'])->exists()
                ? $payload['user_id']
                : (User::first()->id ?? null);

            $shiftId = ! empty($payload['shift_id']) && Shift::where('id', $payload['shift_id'])->exists()
                ? $payload['shift_id']
                : null;

            // 3. Simpan entitas Order
            $order = Order::create([
                'id' => $orderId,
                'tenant_id' => $tenantId,
                'outlet_id' => $outletId,
                'shift_id' => $shiftId,
                'user_id' => $userId,
                'table_id' => ! empty($payload['table_id']) ? $payload['table_id'] : null,
                'order_number' => $orderNumber,
                'status' => strtoupper($payload['status'] ?? 'PAID'),
                'total_amount' => $totalAmount,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'final_amount' => $finalAmount,
                'customer_name' => $payload['customer_name'] ?? null,
                'customer_phone' => $payload['customer_phone'] ?? null,
                'synced_at' => ! empty($payload['is_offline_sync']) ? now() : null,
            ]);

            // 4. Simpan OrderItem dengan snapshot finansial
            foreach ($itemsToCreate as $itemData) {
                OrderItem::create([
                    'id' => $itemData['id'],
                    'order_id' => $order->id,
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'unit_cost' => $itemData['unit_cost'],
                    'subtotal' => $itemData['subtotal'],
                    'notes' => $itemData['notes'],
                ]);
            }

            // 5. Simpan Payment jika ada (Dukungan Single & Multi-Payment / Split Payment)
            $this->createPaymentsForOrder($order, $payload);

            // 6. Pemotongan stok bahan baku resep (BOM) otomatis
            $this->inventoryDeductionService->deductForOrder($order);

            // 7. Update status okupansi Meja jika ada
            if (! empty($order->table_id)) {
                \App\Models\Table::where('id', $order->table_id)->update([
                    'is_occupied' => in_array($order->status, ['PENDING', 'HOLD', 'DRAFT']),
                    'current_order_id' => in_array($order->status, ['PENDING', 'HOLD', 'DRAFT']) ? $order->id : null,
                ]);
            }

            // 8. Catat Audit Log
            AuditLog::create([
                'tenant_id' => $order->tenant_id,
                'user_id' => $order->user_id,
                'action' => in_array($order->status, ['PENDING', 'HOLD']) ? 'OPEN_BILL_CREATED' : 'ORDER_CREATED',
                'description' => "Order {$order->order_number} dibuat (Status: {$order->status}, Total: Rp" . number_format($order->final_amount, 0, ',', '.') . ")",
                'metadata' => [
                    'order_id' => $order->id,
                    'status' => $order->status,
                    'table_id' => $order->table_id,
                    'items_count' => count($itemsToCreate),
                    'payment_method' => $payload['payment']['method'] ?? ($payload['payments'][0]['method'] ?? 'NONE'),
                    'is_offline_sync' => ! empty($payload['is_offline_sync']),
                ],
            ]);

            // 8. Segera perbarui AI Daily Report hari ini agar omzet langsung tersinkron
            try {
                app(AiConsultantService::class)->generateDailyReport($order->tenant_id, null, date('Y-m-d'));
            } catch (\Throwable $e) {
                Log::warning('Auto-refresh AI report failed after checkout: ' . $e->getMessage());
            }

            return $order;
        });
    }

    /**
     * Batch sync transaksi offline dari browser client Dexie.js ke cloud backend.
     *
     * @param array $ordersList
     * @return array
     */
    public function syncBatch(array $ordersList): array
    {
        $syncedIds = [];
        $errors = [];

        foreach ($ordersList as $orderPayload) {
            try {
                $orderPayload['is_offline_sync'] = true;
                $order = $this->checkout($orderPayload);
                $syncedIds[] = $order->id;
            } catch (\Throwable $e) {
                Log::error("POS Sync Order Error: " . $e->getMessage(), ['order' => $orderPayload]);
                $errors[] = [
                    'order_id' => $orderPayload['id'] ?? 'unknown',
                    'error' => $e->getMessage(),
                ];
            }
        }

        return [
            'success' => true,
            'synced_count' => count($syncedIds),
            'synced_ids' => $syncedIds,
            'errors' => $errors,
        ];
    }

    /**
     * Pembatalan (Void) pesanan dengan otorisasi PIN supervisor/owner.
     * Mengembalikan stok bahan baku secara transaksional ke inventaris gudang.
     */
    public function voidOrder(string $orderId, int $authorizingUserId, string $reason): Order
    {
        return DB::transaction(function () use ($orderId, $authorizingUserId, $reason) {
            $order = Order::with('items.product.recipes.rawMaterial')->findOrFail($orderId);

            if ($order->status === 'VOIDED') {
                return $order;
            }

            $order->update([
                'status' => 'VOIDED',
            ]);

            // 1. Reversal otomatis stok bahan baku resep (BOM)
            $this->inventoryDeductionService->revertForOrder($order, $reason);

            // 2. Bebaskan nomor meja jika transaksi terikat pada meja tertentu
            if (! empty($order->table_id)) {
                \App\Models\Table::where('id', $order->table_id)->update([
                    'is_occupied' => false,
                    'current_order_id' => null,
                ]);
            }

            // 3. Catat log pembatalan transaksi dengan user yang mengotorisasi
            AuditLog::create([
                'tenant_id' => $order->tenant_id,
                'user_id' => $authorizingUserId,
                'action' => 'VOID_ORDER',
                'description' => "Order #{$order->order_number} dibatalkan (VOID). Alasan: {$reason}",
                'metadata' => [
                    'order_id' => $order->id,
                    'void_by' => $authorizingUserId,
                    'amount_voided' => (float) $order->final_amount,
                ],
            ]);

            // Refresh AI Report
            try {
                app(AiConsultantService::class)->generateDailyReport($order->tenant_id, null, date('Y-m-d'));
            } catch (\Throwable $e) {
                // ignore
            }

            return $order;
        });
    }

    /**
     * Simpan pesanan gantung (Hold Order / Open Bill) atau perbarui item Open Bill yang sudah ada.
     */
    public function holdOrder(array $payload): Order
    {
        if (! empty($payload['id'])) {
            $existingOrder = Order::find($payload['id']);
            if ($existingOrder) {
                if (in_array(strtoupper((string) $existingOrder->status), ['PENDING', 'HOLD'], true)) {
                    return DB::transaction(function () use ($existingOrder, $payload) {
                        return $this->replaceOrderItemsAndTotals($existingOrder, $payload);
                    });
                }

                return $existingOrder;
            }
        }

        $payload['status'] = 'PENDING';
        $payload['payment'] = null; // Belum dibayar
        $payload['payments'] = null;

        return $this->checkout($payload);
    }

    /**
     * Ambil daftar Open Bill yang sedang aktif belum dibayar di outlet terkait.
     */
    public function getActiveOpenBills(string $outletId)
    {
        return Order::where('outlet_id', $outletId)
            ->whereIn('status', ['PENDING', 'HOLD'])
            ->with(['items.product', 'table', 'user'])
            ->latest()
            ->get();
    }

    /**
     * Pelunasan pesanan Open Bill yang telah selesai makan (mendukung tambah/ubah item saat bayar).
     */
    public function settleOpenBill(string $orderId, array $paymentPayload): Order
    {
        return DB::transaction(function () use ($orderId, $paymentPayload) {
            $order = Order::with('items.product.recipes.rawMaterial')->findOrFail($orderId);

            // Idempotensi: jangan buat pembayaran ganda jika sudah lunas
            if (strtoupper((string) $order->status) === 'PAID') {
                return $order->fresh(['items.product', 'table', 'payments']);
            }

            if (! empty($paymentPayload['items']) && is_array($paymentPayload['items'])) {
                $order = $this->replaceOrderItemsAndTotals($order, $paymentPayload);
            } else {
                $discountAmount = array_key_exists('discount_amount', $paymentPayload)
                    ? max(0, (float) $paymentPayload['discount_amount'])
                    : (float) $order->discount_amount;
                $taxAmount = array_key_exists('tax_amount', $paymentPayload)
                    ? max(0, (float) $paymentPayload['tax_amount'])
                    : (float) $order->tax_amount;

                $order->update([
                    'discount_amount' => $discountAmount,
                    'tax_amount' => $taxAmount,
                    'final_amount' => max(0, (float) $order->total_amount - $discountAmount + $taxAmount),
                ]);
            }

            $oldTableId = $order->table_id;
            $order->update(['status' => 'PAID']);

            // Simpan pembayaran berdasarkan nominal akhir terbaru
            $this->createPaymentsForOrder($order, $paymentPayload);

            // Bebaskan meja lama & baru
            if (! empty($oldTableId)) {
                \App\Models\Table::where('id', $oldTableId)->update([
                    'is_occupied' => false,
                    'current_order_id' => null,
                ]);
            }
            if (! empty($order->table_id) && $order->table_id !== $oldTableId) {
                \App\Models\Table::where('id', $order->table_id)->update([
                    'is_occupied' => false,
                    'current_order_id' => null,
                ]);
            }

            AuditLog::create([
                'tenant_id' => $order->tenant_id,
                'user_id' => $order->user_id,
                'action' => 'OPEN_BILL_SETTLED',
                'description' => "Open Bill #{$order->order_number} telah dilunasi (Total: Rp" . number_format($order->final_amount, 0, ',', '.') . ")",
                'metadata' => [
                    'order_id' => $order->id,
                    'final_amount' => (float) $order->final_amount,
                    'items_count' => $order->items()->count(),
                ],
            ]);

            try {
                app(AiConsultantService::class)->generateDailyReport($order->tenant_id, null, date('Y-m-d'));
            } catch (\Throwable $e) {
                Log::warning('Auto-refresh AI report failed after settleOpenBill: ' . $e->getMessage());
            }

            return $order->fresh(['items.product', 'table', 'payments']);
        });
    }

    /**
     * Siapkan daftar item beserta snapshot harga jual dan HPP (unit_cost).
     *
     * @return array{total_amount: float, items: array<int, array<string, mixed>>}
     */
    protected function prepareItemsData(array $itemsData): array
    {
        $totalAmount = 0.0;
        $itemsToCreate = [];

        foreach ($itemsData as $item) {
            $product = Product::with('recipes.rawMaterial')->findOrFail($item['product_id']);

            $quantity = (int) ($item['quantity'] ?? 1);
            $unitPrice = isset($item['unit_price']) ? (float) $item['unit_price'] : (float) $product->selling_price;
            $unitCost = (float) $product->cogs;
            $subtotal = $unitPrice * $quantity;
            $totalAmount += $subtotal;

            $itemsToCreate[] = [
                'id' => (string) Str::uuid(),
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'unit_cost' => $unitCost,
                'subtotal' => $subtotal,
                'notes' => $item['notes'] ?? null,
                'product' => $product,
            ];
        }

        return [
            'total_amount' => $totalAmount,
            'items' => $itemsToCreate,
        ];
    }

    /**
     * Ganti item dan hitung ulang total Open Bill dengan pembalikan & pemotongan stok BOM.
     */
    protected function replaceOrderItemsAndTotals(Order $order, array $payload): Order
    {
        $order->loadMissing('items.product.recipes.rawMaterial');

        // Kembalikan pemotongan stok item lama sebelum diganti dengan daftar item terbaru
        if ($order->items->isNotEmpty()) {
            $this->inventoryDeductionService->revertForOrder($order, 'Pembaruan item Open Bill');
        }

        OrderItem::where('order_id', $order->id)->delete();

        $prepared = $this->prepareItemsData($payload['items'] ?? []);
        $totalAmount = $prepared['total_amount'];

        foreach ($prepared['items'] as $itemData) {
            OrderItem::create([
                'id' => $itemData['id'],
                'order_id' => $order->id,
                'product_id' => $itemData['product_id'],
                'quantity' => $itemData['quantity'],
                'unit_price' => $itemData['unit_price'],
                'unit_cost' => $itemData['unit_cost'],
                'subtotal' => $itemData['subtotal'],
                'notes' => $itemData['notes'],
            ]);
        }

        $discountAmount = array_key_exists('discount_amount', $payload)
            ? max(0, (float) $payload['discount_amount'])
            : (float) $order->discount_amount;
        $taxAmount = array_key_exists('tax_amount', $payload)
            ? max(0, (float) $payload['tax_amount'])
            : (float) $order->tax_amount;

        $updateData = [
            'total_amount' => $totalAmount,
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'final_amount' => max(0, $totalAmount - $discountAmount + $taxAmount),
        ];

        if (array_key_exists('customer_name', $payload) && ! empty($payload['customer_name'])) {
            $updateData['customer_name'] = $payload['customer_name'];
        }
        if (array_key_exists('table_id', $payload)) {
            $updateData['table_id'] = ! empty($payload['table_id']) ? $payload['table_id'] : null;
        }

        $order->update($updateData);

        $freshOrder = $order->fresh('items.product.recipes.rawMaterial');
        $this->inventoryDeductionService->deductForOrder($freshOrder);

        return $freshOrder;
    }

    /**
     * Simpan baris Payment untuk single maupun multi-payment.
     */
    protected function createPaymentsForOrder(Order $order, array $payload): void
    {
        if (! empty($payload['payments']) && is_array($payload['payments'])) {
            foreach ($payload['payments'] as $p) {
                if ((float) ($p['amount'] ?? 0) > 0) {
                    Payment::create([
                        'id' => (string) Str::uuid(),
                        'order_id' => $order->id,
                        'method' => strtoupper($p['method'] ?? 'CASH'),
                        'amount' => (float) ($p['amount'] ?? 0),
                        'status' => strtoupper($p['status'] ?? 'SETTLED'),
                        'reference_no' => $p['reference_no'] ?? null,
                        'paid_at' => $p['paid_at'] ?? now(),
                    ]);
                }
            }
        } elseif (! empty($payload['payment'])) {
            Payment::create([
                'id' => (string) Str::uuid(),
                'order_id' => $order->id,
                'method' => strtoupper($payload['payment']['method'] ?? 'CASH'),
                'amount' => $payload['payment']['amount'] ?? (float) $order->final_amount,
                'status' => strtoupper($payload['payment']['status'] ?? 'SETTLED'),
                'reference_no' => $payload['payment']['reference_no'] ?? null,
                'paid_at' => $payload['payment']['paid_at'] ?? now(),
            ]);
        }
    }
}
