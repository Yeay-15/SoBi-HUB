<?php

namespace App\Models;

use App\Enums\Pocket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseCategory extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['pocket' => Pocket::class, 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'category_id');
    }
}
