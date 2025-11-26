<?php

namespace App\Http\Controllers;

use App\Models\SheetRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class UpdateRowController extends Controller
{
    public function update(Request $request)
    {
        // Only CSO users can edit
        if (Auth::user()->division !== 'CSO') {
            return response()->json([
                'success' => false,
                'message' => 'Only CSO users can edit data'
            ], 403);
        }

        $request->validate([
            'table' => 'required|string',
            'row_id' => 'required|integer',
            'data' => 'required|array',
        ]);

        try {
            $tableName = $request->input('table');
            $rowId = $request->input('row_id');
            $data = $request->input('data');

            // Verify table exists in sheet_registry
            $registry = SheetRegistry::where('table_name', $tableName)->first();
            
            if (!$registry) {
                return response()->json([
                    'success' => false,
                    'message' => 'Table not found in registry'
                ], 404);
            }

            // Update the row
            $affected = DB::table($tableName)
                ->where('id', $rowId)
                ->update($data);

            if ($affected === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Row not found or no changes made'
                ], 404);
            }

            // Get updated row data
            $updatedRow = DB::table($tableName)->where('id', $rowId)->first();
            $columnsMeta = $registry->columns_json ?? [];
            
            // Format response
            $values = [];
            $rowMap = [];
            
            foreach ($columnsMeta as $meta) {
                $colName = $meta['column'];
                $val = $updatedRow->{$colName} ?? '';
                $values[] = $val;
                $rowMap[$colName] = $val;
            }

            return response()->json([
                'success' => true,
                'message' => 'Data updated successfully',
                'data' => [
                    'id' => $rowId,
                    'values' => $values,
                    'row_map' => $rowMap,
                    'search' => implode(' ', array_values($rowMap)),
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
