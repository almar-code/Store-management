<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subcategory extends Model
{


     protected $table = 'subcategories';

    protected $primaryKey = 'subcat_id';

    protected $fillable = [
        'subcat_name',
        'subcat_name_en',
        'subcat_image',
        'cat_id'
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'cat_id', 'cat_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'subcat_id', 'subcat_id');
    }

    // خيارات الفئات لقائمة الفلاتر: الفئة المكررة داخل نفس القسم تظهر مرة واحدة
    // options = [رقم الفئة => النص والقسم] و ids = [رقم كل فئة => رقم الخيار الذي يمثلها]
    public static function filterOptions(): array
    {
        $categories = self::with('category')->orderBy('subcat_name')->get();
        $options = [];
        $ids = [];

        foreach ($categories->groupBy(fn ($c) => trim($c->subcat_name)) as $name => $sameName) {
            $bySection = $sameName->groupBy('cat_id');

            foreach ($bySection as $sectionId => $group) {
                $first = $group->first();
                $section = $bySection->count() > 1 ? $first->category?->cat_name : null;
                $options[$first->subcat_id] = [
                    'label' => $section ? "{$name} ({$section})" : (string) $name,
                    'parent' => $sectionId,
                ];

                foreach ($group as $category) {
                    $ids[$category->subcat_id] = $first->subcat_id;
                }
            }
        }

        return ['options' => $options, 'ids' => $ids];
    }

}
