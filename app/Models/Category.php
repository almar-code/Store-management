<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $table = 'categories';

    protected $primaryKey = 'cat_id';

    protected $fillable = [
        'cat_name',
        'cat_name_en'
    ];

    // منتجات القسم عبر الفئات
    public function products()
    {
        return $this->hasManyThrough(Product::class, Subcategory::class, 'cat_id', 'subcat_id', 'cat_id', 'subcat_id');
    }
    
}