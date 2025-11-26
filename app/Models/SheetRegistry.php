<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SheetRegistry extends Model
{
    protected $table = 'sheet_registry';

    protected $fillable = [
        'sheet_name',
        'table_name',
        'display_name',
        'headers_json',
        'columns_json',
        'row_count',
        'column_count',
        'last_imported_at',
    ];

    protected $casts = [
        'headers_json' => 'array',
        'columns_json' => 'array',
        'last_imported_at' => 'datetime',
    ];

    public $timestamps = false; // We don't have created_at/updated_at in this table
}
