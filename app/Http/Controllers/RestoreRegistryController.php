<?php

namespace App\Http\Controllers;

use App\Models\SheetRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RestoreRegistryController extends Controller
{
    public function restore()
    {
        $tables = DB::select('SHOW TABLES LIKE "cnop_%"');
        $restored = 0;
        $messages = [];

        foreach ($tables as $t) {
            $tableName = array_values((array)$t)[0];
            
            // Check if exists
            if (SheetRegistry::where('table_name', $tableName)->exists()) {
                continue;
            }

            try {
                $count = DB::table($tableName)->count();
                $cols = Schema::getColumnListing($tableName);
                
                // Simple headers
                $headers = array_map(function($c) {
                    return ucfirst(str_replace('_', ' ', $c));
                }, $cols);

                // Generate columns meta
                $columnsMeta = [];
                foreach ($cols as $col) {
                    $columnsMeta[] = [
                        'column' => $col,
                        'header' => ucfirst(str_replace('_', ' ', $col)),
                    ];
                }

                SheetRegistry::create([
                    'sheet_name' => 'Restored ' . substr($tableName, -6),
                    'table_name' => $tableName,
                    'display_name' => 'Restored Data (' . $tableName . ')',
                    'headers_json' => $headers,
                    'columns_json' => $columnsMeta,
                    'row_count' => $count,
                    'column_count' => count($cols),
                    'last_imported_at' => now(),
                ]);

                $restored++;
                $messages[] = "Restored $tableName with $count rows.";
            } catch (\Exception $e) {
                $messages[] = "Failed to restore $tableName: " . $e->getMessage();
            }
        }

        return response()->json([
            'success' => true,
            'restored_count' => $restored,
            'messages' => $messages
        ]);
}
}