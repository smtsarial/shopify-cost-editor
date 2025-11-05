<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopifyProduct extends Model
{
    public $incrementing = false;
    
    protected $keyType = 'string';
    
    protected $fillable = [
        'id',
        'title',
        'status',
        'variantsCount',
        'totalInventory',
    ];
    
    protected $casts = [
        'variantsCount' => 'integer',
        'totalInventory' => 'integer',
    ];
    
    // This model doesn't use a database table
    public function getTable()
    {
        return 'shopify_products';
    }
    
    public function save(array $options = [])
    {
        // Prevent saving - this is just a data container
        return false;
    }
}

