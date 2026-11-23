<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'description', 'category', 'price_satang', 'is_available'])]
class MenuItem extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['price_satang' => 'integer', 'is_available' => 'boolean'];
    }

    /** @return HasMany<MenuOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(MenuOption::class)->orderBy('type')->orderBy('position')->orderBy('id');
    }

    public function inventoryRecipe(): HasOne
    {
        return $this->hasOne(InventoryRecipe::class)->latestOfMany();
    }

    public function imageUrl(): ?string
    {
        return $this->image_path === null
            ? null
            : route('menu-images.show', ['filename' => basename($this->image_path)], absolute: false);
    }

    public function displayImageUrl(): string
    {
        return $this->imageUrl() ?? asset('images/menu-item-placeholder.webp');
    }

    #[Scope]
    protected function available(Builder $query): void
    {
        $query->where('is_available', true);
    }
}
