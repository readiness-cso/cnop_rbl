<?php

namespace App\Http\Controllers;

use App\Models\SheetRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class AddRowController extends Controller
{
    public function store(Request $request)
    {
        // Only CSO users can add data (assuming same as edit/import)
        // Or maybe all users? User said "kelola data belum ada". Usually "kelola" implies admin/CSO.
        // I'll restrict to CSO for consistency, but can be changed.
        if (Auth::user()->division !== 'CSO') {
            return response()->json([
                'success' => false,
                'message' => 'Only CSO users can add data'
            ], 403);
        }

        $request->validate([
            'sheet_name' => 'required|string',
            'data' => 'required|array',
        ]);

        try {
            $sheetName = $request->input('sheet_name');
            $data = $request->input('data');

            // Verify table exists in sheet_registry
            $registry = SheetRegistry::where('sheet_name', $sheetName)->first();
            
            if (!$registry) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sheet not found in registry'
                ], 404);
            }
            
            $tableName = $registry->table_name;

            // Insert new row
            $id = DB::table($tableName)->insertGetId($data);

            // Update row count in registry
            $registry->increment('row_count');

            // Get the new row
            $newRow = DB::table($tableName)->where('id', $id)->first();
            $columnsMeta = $registry->columns_json ?? [];
            
            // Format response
            $values = [];
            $rowMap = [];
            
            foreach ($columnsMeta as $meta) {
                $colName = $meta['column'];
                $val = $newRow->{$colName} ?? '';
                $values[] = $val;
                $rowMap[$colName] = $val;
            }

            return response()->json([
                'success' => true,
                'message' => 'Data added successfully',
                'data' => [
                    'id' => $id,
                    'values' => $values,
                    'row_map' => $rowMap,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
