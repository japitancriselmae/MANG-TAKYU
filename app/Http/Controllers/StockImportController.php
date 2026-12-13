<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Inventory;
use App\Models\InventoryCategory;
use App\Models\StockMovement;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use SplFileObject;

class StockImportController extends Controller
{
    private const CSV_HEADERS = [
        'ingredient_name',
        'category_name',
        'unit',
        'quantity',
        'minimum_stock',
        'purchase_price',
        'status',
    ];

    private const MAX_ROWS = 500;

    public function store(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'extensions:csv', 'max:2048'],
        ]);

        $csv = new SplFileObject($validated['file']->getPathname(), 'r');
        $csv->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY);
        $headers = $csv->fgetcsv(',', '"', '');

        if (is_array($headers) && isset($headers[0]) && is_string($headers[0])) {
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
        }

        if ($headers !== self::CSV_HEADERS) {
            throw ValidationException::withMessages([
                'file' => 'The CSV must start with these exact columns: '.implode(',', self::CSV_HEADERS).'.',
            ]);
        }

        $rows = [];
        $rowNumbers = [];
        $rejectedRows = [];
        $seenNames = [];
        $categoryNames = [];
        $rowNumber = 1;
        $dataRowCount = 0;

        while (! $csv->eof()) {
            $values = $csv->fgetcsv(',', '"', '');

            if ($values === false || $values === [null]) {
                continue;
            }

            $rowNumber++;
            $dataRowCount++;

            if ($dataRowCount > self::MAX_ROWS) {
                throw ValidationException::withMessages([
                    'file' => 'The CSV cannot contain more than 500 stock rows.',
                ]);
            }

            if (count($values) !== count(self::CSV_HEADERS)) {
                $rejectedRows[] = [
                    'row' => $rowNumber,
                    'reasons' => ['The row must contain exactly seven columns.'],
                ];

                continue;
            }

            $row = array_combine(self::CSV_HEADERS, array_map(
                static fn (mixed $value): string => trim((string) $value),
                $values,
            ));

            $validator = Validator::make($row, [
                'ingredient_name' => ['required', 'string', 'max:255'],
                'category_name' => ['required', 'string', 'max:100'],
                'unit' => ['required', 'string', 'max:50'],
                'quantity' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
                'minimum_stock' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
                'purchase_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
                'status' => ['required', 'in:Active,Inactive'],
            ]);

            if ($validator->fails()) {
                $rejectedRows[] = [
                    'row' => $rowNumber,
                    'reasons' => $validator->errors()->all(),
                ];

                continue;
            }

            $nameKey = mb_strtolower($row['ingredient_name']);

            if (isset($seenNames[$nameKey])) {
                $rejectedRows[] = [
                    'row' => $rowNumber,
                    'reasons' => ["Ingredient name duplicates row {$seenNames[$nameKey]} in this file."],
                ];

                continue;
            }

            $seenNames[$nameKey] = $rowNumber;

            $categoryKey = mb_strtolower($row['category_name']);
            $categoryNames[$categoryKey] ??= $row['category_name'];
            $row['category_name'] = $categoryNames[$categoryKey];

            $rows[] = $row;
            $rowNumbers[] = $rowNumber;
        }

        $existingNames = Ingredient::query()->pluck('ingredient_name')
            ->map(static fn (string $name): string => mb_strtolower(trim($name)))
            ->flip();

        $importableRows = [];

        foreach ($rows as $index => $row) {
            if ($existingNames->has(mb_strtolower($row['ingredient_name']))) {
                $rejectedRows[] = [
                    'row' => $rowNumbers[$index],
                    'reasons' => ["Ingredient '{$row['ingredient_name']}' already exists."],
                ];

                continue;
            }

            $importableRows[] = $row;
        }

        $rows = $importableRows;

        $existingCategories = InventoryCategory::query()
            ->get(['id', 'name'])
            ->mapWithKeys(static fn (InventoryCategory $category): array => [
                mb_strtolower(trim($category->name)) => [
                    'id' => $category->id,
                    'name' => $category->name,
                ],
            ]);

        foreach ($rows as &$row) {
            $categoryKey = mb_strtolower($row['category_name']);

            if ($existingCategories->has($categoryKey)) {
                $row['category_name'] = $existingCategories->get($categoryKey)['name'];
            }
        }
        unset($row);

        usort($rejectedRows, static fn (array $firstRow, array $secondRow): int => $firstRow['row'] <=> $secondRow['row']);

        DB::transaction(function () use ($rows, $activityLogger): void {
            $categoryIds = InventoryCategory::query()
                ->get(['id', 'name'])
                ->mapWithKeys(static fn (InventoryCategory $category): array => [
                    mb_strtolower(trim($category->name)) => $category->id,
                ]);

            foreach ($rows as $row) {
                $categoryKey = mb_strtolower($row['category_name']);

                if (! $categoryIds->has($categoryKey)) {
                    $category = InventoryCategory::create([
                        'name' => $row['category_name'],
                    ]);
                    $categoryIds->put($categoryKey, $category->id);
                }

                $ingredient = Ingredient::create([
                    'inventory_category_id' => $categoryIds->get($categoryKey),
                    'ingredient_name' => $row['ingredient_name'],
                    'unit' => $row['unit'],
                    'minimum_stock' => $row['minimum_stock'],
                    'purchase_price' => $row['purchase_price'],
                    'status' => $row['status'],
                ]);

                $activityLogger->record(
                    action: 'ingredient.created',
                    module: 'inventory',
                    description: 'Ingredient imported from CSV.',
                    subject: $ingredient,
                    newValues: [
                        'ingredient_name' => $ingredient->ingredient_name,
                        'sku' => null,
                        'category_id' => $ingredient->inventory_category_id,
                        'unit' => $ingredient->unit,
                        'minimum_stock' => (string) $ingredient->minimum_stock,
                        'purchase_price' => (string) $ingredient->purchase_price,
                        'status' => $ingredient->status,
                    ],
                );

                $inventory = Inventory::create([
                    'ingredient_id' => $ingredient->ingredient_id,
                    'quantity' => $row['quantity'],
                    'minimum_stock' => $row['minimum_stock'],
                    'last_updated' => now(),
                ]);

                $activityLogger->record(
                    action: 'inventory.created',
                    module: 'inventory',
                    description: 'Opening stock imported from CSV.',
                    subject: $inventory,
                    newValues: [
                        'ingredient_id' => $inventory->ingredient_id,
                        'quantity' => (string) $inventory->quantity,
                        'minimum_stock' => (string) $inventory->minimum_stock,
                    ],
                );

                if ((float) $inventory->quantity > 0) {
                    $stockMovement = StockMovement::create([
                        'ingredient_id' => $ingredient->ingredient_id,
                        'user_id' => auth()->id(),
                        'movement_type' => 'Opening Balance',
                        'quantity' => $inventory->quantity,
                        'movement_date' => now(),
                        'reference' => 'CSV stock import',
                        'remarks' => 'Opening stock imported from CSV.',
                    ]);

                    $activityLogger->record(
                        action: 'stock.movement_recorded',
                        module: 'inventory',
                        description: 'Opening stock movement recorded from CSV.',
                        subject: $stockMovement,
                        newValues: [
                            'ingredient_id' => $stockMovement->ingredient_id,
                            'movement_type' => $stockMovement->movement_type,
                            'quantity' => (string) $stockMovement->quantity,
                        ],
                    );
                }
            }
        });

        return redirect()
            ->route('inventories.index', ['tab' => 'import'])
            ->with('import_result', [
                'imported_count' => count($rows),
                'rejected_rows' => $rejectedRows,
            ]);
    }
}
