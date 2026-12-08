<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Services\CacheService;
use App\Services\StockReceiptWorkbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class StockReceiptController extends Controller
{
    public function index(Request $request)
    {
        if (! $this->tablesReady()) {
            return view('admin.stock-receipts.unavailable');
        }
        $sku = trim($request->string('sku')->limit(100)->toString());
        $receipts = DB::table('stock_receipts')->when($sku !== '', fn ($query) => $query->whereExists(fn ($lines) =>
            $lines->selectRaw('1')->from('stock_receipt_lines')->whereColumn('stock_receipt_id', 'stock_receipts.id')->where('sku', $sku)
        ))->latest('id')->paginate(25)->withQueryString();

        return view('admin.stock-receipts.index', compact('receipts', 'sku'));
    }

    public function create()
    {
        $this->requireTables();

        return view('admin.stock-receipts.form', ['receipt' => null, 'lines' => []]);
    }

    public function show(int $receipt)
    {
        $this->requireTables();
        $receipt = DB::table('stock_receipts as r')
            ->leftJoin('users as creator', 'creator.id', '=', 'r.created_by')
            ->leftJoin('users as confirmer', 'confirmer.id', '=', 'r.confirmed_by')
            ->select('r.*', 'creator.name as creator', 'confirmer.name as confirmer')
            ->where('r.id', $receipt)->first();
        abort_unless($receipt, 404);
        $lines = DB::table('stock_receipt_lines as line')
            ->leftJoin('product_variants as variant', 'variant.id', '=', 'line.product_variant_id')
            ->select('line.*', 'variant.stock as current_stock')
            ->where('line.stock_receipt_id', $receipt->id)->orderBy('line.id')->get();

        return view('admin.stock-receipts.form', compact('receipt', 'lines'));
    }

    public function search(Request $request)
    {
        $q = trim((string) ($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(ProductVariant::query()->with('product:id,name')->whereHas('product')
            ->where(fn ($query) => $query->where('sku', 'like', '%'.$q.'%')->orWhereHas('product', fn ($product) => $product->where('name', 'like', '%'.$q.'%')))
            ->orderByRaw('CASE WHEN sku = ? THEN 0 ELSE 1 END', [$q])->orderBy('sku')->limit(20)->get()
            ->map(fn ($variant) => ['sku' => $variant->sku, 'name' => $variant->product->name, 'color' => $variant->color_name, 'size' => $variant->size, 'stock' => $variant->stock]));
    }

    public function template(StockReceiptWorkbook $workbook)
    {
        return response()->download($workbook->template(), 'Mau_nhap_kho_SneakerShop.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function save(Request $request, StockReceiptWorkbook $workbook, ?int $receipt = null)
    {
        $this->requireTables();
        $data = $request->validate([
            'supplier' => 'required|string|max:255',
            'reference' => 'nullable|string|max:255',
            'received_on' => 'required|date_format:Y-m-d',
            'note' => 'nullable|string|max:2000',
            'revision' => $receipt === null ? 'nullable|integer|min:1' : 'required|integer|min:1',
            'workbook' => 'nullable|file|extensions:xlsx|max:2048',
            'lines' => 'nullable|array|max:'.StockReceiptWorkbook::MAX_ROWS,
            'lines.*.sku' => 'nullable|string|max:100',
            'lines.*.quantity' => 'nullable|string|max:24',
        ]);
        $rows = $request->hasFile('workbook')
            ? $workbook->read($request->file('workbook')->getRealPath())
            : collect($data['lines'] ?? [])->values()->map(fn ($line, $index) => [
                'row' => $index + 1, 'sku' => $line['sku'] ?? '', 'quantity' => $line['quantity'] ?? '',
            ])->reject(fn ($line) => $line['sku'] === '' && $line['quantity'] === '')->all();

        $lines = $this->resolveRows($rows);
        $id = DB::transaction(function () use ($request, $data, $receipt, $lines) {
            $fields = [
                'supplier' => $data['supplier'], 'reference' => $data['reference'] ?? null,
                'received_on' => $data['received_on'], 'note' => $data['note'] ?? null, 'updated_at' => now(),
            ];
            if ($receipt === null) {
                $id = DB::table('stock_receipts')->insertGetId($fields + ['created_by' => $request->user()->id, 'created_at' => now()]);
            } else {
                $record = DB::table('stock_receipts')->where('id', $receipt)->lockForUpdate()->first();
                abort_unless($record, 404);
                $this->checkDraft($record, (int) $data['revision']);
                $id = $receipt;
                DB::table('stock_receipts')->where('id', $id)->update($fields + ['revision' => $record->revision + 1]);
                DB::table('stock_receipt_lines')->where('stock_receipt_id', $id)->delete();
            }
            DB::table('stock_receipt_lines')->insert(array_map(fn ($line) => $line + ['stock_receipt_id' => $id], $lines));

            return $id;
        }, 3);

        return redirect()->route('admin.stock-receipts.show', $id)->with('success', 'Đã lưu nháp. Kiểm tra số lượng trước khi xác nhận; tồn chưa thay đổi.');
    }

    public function confirm(Request $request, int $receipt)
    {
        $this->requireTables();
        $revision = (int) $request->validate(['revision' => 'required|integer|min:1'])['revision'];
        $changed = DB::transaction(function () use ($request, $receipt, $revision) {
            $record = DB::table('stock_receipts')->where('id', $receipt)->lockForUpdate()->first();
            abort_unless($record, 404);
            if ($record->confirmed_at !== null) {
                return false;
            }
            $this->checkDraft($record, $revision);
            $lines = DB::table('stock_receipt_lines')->where('stock_receipt_id', $receipt)->orderBy('product_variant_id')->get();
            if ($lines->isEmpty()) {
                $this->invalid('Phiếu chưa có dòng hàng.');
            }
            $slugs = [];
            foreach ($lines as $line) {
                $variant = ProductVariant::query()->whereKey($line->product_variant_id)->lockForUpdate()->first();
                if (! $variant || $variant->sku !== $line->sku || $variant->size !== $line->size || $variant->color_name !== $line->color_name || ! ($product = $variant->product()->first(['id', 'slug']))) {
                    $this->invalid('Biến thể '.$line->sku.' đã thay đổi. Hãy lưu lại nháp và kiểm tra biến thể trước khi xác nhận.');
                }
                $after = $variant->stock + $line->quantity;
                if ($after > 4_294_967_295) {
                    $this->invalid('Tồn sau nhập vượt giới hạn đối với SKU '.$line->sku.'.');
                }
                $variant->update(['stock' => $after]);
                $slugs[$product->slug] = true;
                DB::table('stock_receipt_lines')->where('id', $line->id)->update([
                    'stock_before' => $after - $line->quantity, 'stock_after' => $after,
                ]);
            }
            DB::table('stock_receipts')->where('id', $receipt)->update([
                'confirmed_at' => now(), 'confirmed_by' => $request->user()->id, 'updated_at' => now(), 'revision' => $record->revision + 1,
            ]);

            DB::afterCommit(function () use ($slugs) {
                foreach (array_keys($slugs) as $slug) {
                    \Illuminate\Support\Facades\Cache::forget(CacheService::productDetailKey($slug));
                }
                CacheService::forgetProduct();
            });

            return true;
        }, 3);

        return redirect()->route('admin.stock-receipts.show', $receipt)->with('success', $changed ? 'Đã xác nhận phiếu và cộng tồn kho.' : 'Phiếu đã được xác nhận trước đó, không cộng kho lần nữa.');
    }

    private function resolveRows(array $rows): array
    {
        if ($rows === []) {
            $this->invalid('Nhập ít nhất một dòng SKU và số lượng thực nhận.');
        }
        $errors = [];
        $seen = [];
        $lines = [];
        foreach ($rows as $row) {
            $n = $row['row'];
            $sku = trim($row['sku']);
            $quantity = trim($row['quantity']);
            if ($sku === '' || mb_strlen($sku) > 100) {
                $errors[] = "Dòng $n, cột A (SKU): mã phải có từ 1 đến 100 ký tự.";
                continue;
            }
            $variant = ProductVariant::query()->with('product:id,name')->whereHas('product')->where('sku', $sku)->first();
            if (! $variant) {
                $errors[] = "Dòng $n, cột A (SKU): không tìm thấy mã $sku.";
            } elseif (isset($seen[$variant->id])) {
                $errors[] = "Dòng $n, cột A (SKU): trùng với dòng ".$seen[$variant->id].'.';
                $variant = null;
            } else {
                $seen[$variant->id] = $n;
            }
            if (! preg_match('/^[0-9]{1,7}$/D', $quantity) || (int) $quantity < 1 || (int) $quantity > 1_000_000) {
                $errors[] = "Dòng $n, cột E (Số lượng thực nhận): nhập số nguyên từ 1 đến 1.000.000.";
                continue;
            }
            if ($variant) {
                $lines[] = [
                    'product_variant_id' => $variant->id, 'sku' => $variant->sku, 'product_name' => $variant->product->name,
                    'size' => $variant->size, 'color_name' => $variant->color_name, 'quantity' => (int) $quantity,
                ];
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages(['lines' => $errors]);
        }

        return $lines;
    }

    private function checkDraft(object $record, int $revision): void
    {
        if ($record->confirmed_at !== null || (int) $record->revision !== $revision) {
            $this->invalid('Phiếu đã đổi ở phiên khác hoặc đã xác nhận. Hãy mở lại để kiểm tra.');
        }
    }

    private function tablesReady(): bool
    {
        return Schema::hasTable('stock_receipts') && Schema::hasTable('stock_receipt_lines');
    }

    private function requireTables(): void
    {
        abort_unless($this->tablesReady(), 503,
            'Chưa kích hoạt Nhập kho trên cơ sở dữ liệu này. Không có dữ liệu nào bị thay đổi.');
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['receipt' => $message]);
    }
}
