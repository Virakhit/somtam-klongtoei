<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoMenuSeeder extends Seeder
{
    public function run(): void
    {
        $directory = __DIR__.'/demo-menu';
        $menu = json_decode(File::get($directory.'/catalog.json'), true, flags: JSON_THROW_ON_ERROR);
        $disk = Storage::disk('local');

        DB::transaction(function () use ($menu, $disk, $directory): void {
            $existing = MenuItem::withTrashed()->whereIn('name', array_column($menu, 'name'))->pluck('name')->flip();

            foreach ($menu as $dish) {
                if ($existing->has($dish['name'])) {
                    continue;
                }

                $image = File::get($directory.'/images/'.$dish['image']);
                $filename = substr(hash('sha256', $dish['image']."\0".$image), 0, 40).'.webp';
                $path = 'menu-images/'.$filename;

                if (! $disk->put($path, $image)) {
                    throw new RuntimeException('Unable to store the demo photo for '.$dish['name']);
                }

                $item = new MenuItem([
                    'name' => $dish['name'],
                    'description' => $dish['description'],
                    'category' => $dish['category'],
                    'price_satang' => $dish['price_satang'],
                    'is_available' => true,
                ]);
                $item->image_path = $path;
                $item->save();
            }
        }, 3);
    }
}
