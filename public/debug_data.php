<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

use App\Models\SheetRegistry;
use Illuminate\Support\Facades\DB;

$sheet = SheetRegistry::first();

if ($sheet) {
    echo "Sheet Name: " . $sheet->sheet_name . "\n";
    echo "Table Name: " . $sheet->table_name . "\n";
    echo "Registered Rows: " . $sheet->row_count . "\n";
    
    // Check actual table
    try {
        $actualCount = DB::table($sheet->table_name)->count();
        echo "Actual Table Rows: " . $actualCount . "\n";
    } catch (\Exception $e) {
        echo "Error querying table: " . $e->getMessage() . "\n";
    }
} else {
    echo "No sheets found in registry.\n";
}
