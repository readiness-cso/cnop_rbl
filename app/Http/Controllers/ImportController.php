<?php

namespace App\Http\Controllers;

use App\Models\SheetRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportController extends Controller
{
    public function index()
    {
        if (Auth::user()->division !== 'CSO') {
            abort(403, 'Only CSO users can import data');
        }
        
        return view('import');
    }

    public function store(Request $request)
    {
        if (Auth::user()->division !== 'CSO') {
            abort(403, 'Only CSO users can import data');
        }

        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:51200', // 50MB max
        ]);

        try {
            $file = $request->file('import_file');
            $tempPath = $file->getPathname();
            
            // Load file using IOFactory (auto-detects format)
            $spreadsheet = IOFactory::load($tempPath);
            
            // Get first sheet
            $worksheet = $spreadsheet->getSheet(0);
            $sheetName = $worksheet->getTitle(); // Use sheet name from file
            
            // Read data
            $data = $worksheet->toArray(null, true, true, true);
            
            if (empty($data)) {
                return back()->withErrors(['import_file' => 'File kosong atau tidak valid']);
            }
            
            // Extract headers (first row)
            $headers = array_values(array_filter(reset($data)));
            $headers = array_map('trim', $headers); // Clean headers
            $columnCount = count($headers);
            
            if ($columnCount === 0) {
                return back()->withErrors(['import_file' => 'Header tidak ditemukan']);
            }
            
            // Generate table name
            $timestamp = time();
            $cleanSheetName = preg_replace('/[^a-zA-Z0-9]/', '_', $sheetName);
            $tableName = 'cnop_' . strtolower(substr($cleanSheetName, 0, 10)) . '_' . substr((string)$timestamp, -6);
            
            // Create columns metadata
            $columnsMeta = [];
            foreach ($headers as $index => $header) {
                $columnName = 'col_' . ($index + 1);
                $columnsMeta[] = [
                    'header' => $header,
                    'column' => $columnName,
                ];
            }
            
            // Create dynamic table
            $this->createDynamicTable($tableName, $columnCount);
            
            // Insert data
            $rows = array_slice($data, 1); // Skip header
            $insertedCount = 0;
            
            foreach ($rows as $rowData) {
                $values = array_values($rowData);
                
                // Skip empty rows
                if (count(array_filter($values)) === 0) {
                    continue;
                }
                
                $record = [];
                foreach ($columnsMeta as $index => $meta) {
                    $record[$meta['column']] = isset($values[$index]) ? trim($values[$index]) : '';
                }
                
                DB::table($tableName)->insert($record);
                $insertedCount++;
            }
            
            // Update or create sheet registry
            SheetRegistry::updateOrCreate(
                ['sheet_name' => $sheetName],
                [
                    'table_name' => $tableName,
                    'display_name' => $sheetName,
                    'headers_json' => $headers,
                    'columns_json' => $columnsMeta,
                    'row_count' => $insertedCount,
                    'column_count' => $columnCount,
                    'last_imported_at' => now(),
                ]
            );
            
            return back()->with('success', "Berhasil import {$insertedCount} baris data dari '{$sheetName}'");
            
        } catch (\Exception $e) {
            return back()->withErrors(['import_file' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    private function createDynamicTable(string $tableName, int $columnCount): void
    {
        // Drop existing table if exists
        DB::statement("DROP TABLE IF EXISTS `{$tableName}`");
        
        // Create table
        $columns = ['`id` INT AUTO_INCREMENT PRIMARY KEY'];
        
        for ($i = 1; $i <= $columnCount; $i++) {
            $columns[] = "`col_{$i}` TEXT";
        }
        
        $sql = "CREATE TABLE `{$tableName}` (" . implode(', ', $columns) . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        DB::statement($sql);
    }
}
