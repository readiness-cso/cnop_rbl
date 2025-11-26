<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SheetRegistry;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Reorder columns to enforce requested positioning for key fields.
     */
    private function reorderColumns(array $columns): array
    {
        $normalize = function ($value) {
            $value = $value ?? '';
            $value = str_replace('_', ' ', $value);
            $value = preg_replace('/\s+/', ' ', $value);
            return strtolower(trim($value));
        };

        $columns = array_values($columns);

        $findIndex = function ($keys, callable $filter = null) use ($columns, $normalize) {
            foreach ($columns as $idx => $column) {
                $key = $normalize($column['column'] ?? ($column['header'] ?? ''));
                $match = false;
                foreach ($keys as $candidate) {
                    if ($key === $candidate || str_contains($key, $candidate)) {
                        $match = true;
                        break;
                    }
                }
                if ($match && (!$filter || $filter($key, $column))) {
                    return $idx;
                }
            }
            return -1;
        };

        $moveBefore = function ($fromIdx, $toIdx) use (&$columns) {
            if ($fromIdx < 0 || $toIdx < 0 || $fromIdx === $toIdx) {
                return;
            }
            $item = $columns[$fromIdx];
            array_splice($columns, $fromIdx, 1);
            $insertAt = $fromIdx < $toIdx ? $toIdx - 1 : $toIdx;
            array_splice($columns, $insertAt, 0, [$item]);
        };

        // Category immediately left of Site ID
        $categoryIdx = $findIndex(
            ['category', 'kategori', 'cat'],
            fn ($key) => !str_contains($key, 'alpro')
        );
        $siteIdx = $findIndex(['site id', 'siteid', 'site_id', 'site']);
        if ($categoryIdx >= 0 && $siteIdx >= 0) {
            $moveBefore($categoryIdx, $siteIdx);
        }

        // SOW ORDER immediately left of LAT
        $sowIdx = $findIndex(['sow order', 'sow_order', 'sow']);
        $latIdx = $findIndex(['lat', 'latitude']);
        if ($sowIdx >= 0 && $latIdx >= 0) {
            $moveBefore($sowIdx, $latIdx);
        }

        return $columns;
    }

    public function index()
    {
        $sheets = SheetRegistry::orderBy('display_name')->get();
        
        // Decode JSON fields
        $sheets->transform(function ($sheet) {
            $sheet->headers = $sheet->headers_json ?? [];
            $sheet->columns_meta = $sheet->columns_json ?? [];

            // Fallback if columns_meta is empty
            if (empty($sheet->columns_meta)) {
                $cols = \Illuminate\Support\Facades\Schema::getColumnListing($sheet->table_name);
                $meta = [];
                $headers = [];
                foreach ($cols as $col) {
                    $meta[] = [
                        'column' => $col,
                        'header' => ucfirst(str_replace('_', ' ', $col)),
                    ];
                    $headers[] = ucfirst(str_replace('_', ' ', $col));
                }
                $sheet->columns_meta = $meta;
                    $sheet->headers = $headers;
            }

            $sheet->columns_meta = $this->reorderColumns($sheet->columns_meta ?? []);
            $sheet->headers = collect($sheet->columns_meta)->map(function ($column) {
                return $column['header'] ?? ucfirst(str_replace('_', ' ', $column['column'] ?? ''));
            })->toArray();
            $sheet->display_label = $sheet->display_name === 'NL' ? 'Order' : $sheet->display_name;

            return $sheet;
        });

        $totalEntries = $sheets->sum('row_count');
        $lastUpdated = $sheets->max('last_imported_at');
        
        $pendingUserCount = 0;
        if (auth()->user()->division === 'CSO') {
            $pendingUserCount = \App\Models\User::where('is_approved', 0)
                ->where('is_rejected', 0)
                ->count();
        }

        return view('dashboard', compact('sheets', 'totalEntries', 'lastUpdated', 'pendingUserCount'));
    }

    public function getData(Request $request)
    {
        $sheetName = $request->query('sheet');
        $registry = SheetRegistry::where('sheet_name', $sheetName)->first();

        if (!$registry) {
            return response()->json([]);
        }

        $columnsMeta = $registry->columns_json ?? [];
        
        // Fallback if columns_json is empty
        if (empty($columnsMeta)) {
            $cols = \Illuminate\Support\Facades\Schema::getColumnListing($registry->table_name);
            foreach ($cols as $col) {
                $columnsMeta[] = [
                    'column' => $col,
                    'header' => ucfirst(str_replace('_', ' ', $col)),
                ];
            }
        }

        $columnsMeta = $this->reorderColumns($columnsMeta);

        $rows = DB::table($registry->table_name)->orderBy('id')->get();
        
        $serializedRows = $rows->map(function ($row, $index) use ($columnsMeta) {
            $row = (array) $row;
            $values = [];
            $rowMap = [];
            
            foreach ($columnsMeta as $meta) {
                $colName = $meta['column'];
                $val = $row[$colName] ?? '';
                
                // Basic formatting
                if (str_contains(strtolower($meta['header'] ?? ''), 'date')) {
                    $val = $val ? date('d-M-Y', strtotime($val)) : '';
                }
                
                $values[] = $val;
                $rowMap[$colName] = $val;
            }

            return [
                'id' => $row['id'],
                'row_number' => $index + 1,
                'values' => $values,
                'row_map' => $rowMap,
                'search' => implode(' ', array_values($rowMap)),
                'milestone' => null, // Allow JS to find it in row_map
            ];
        });

        return response()->json($serializedRows);
    }
}
