<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class SamplePassportSeeder extends Seeder
{
    public function run(): void
    {
        $grower = User::where('role', 'grower')->first();

        if (! $grower) {
            $grower = new User();
            $grower->forceFill([
                'name' => 'Sample Grower',
                'email' => 'grower.sample@cinnamontrust.lk',
                'password' => bcrypt('grower123'),
                'role' => 'grower',
            ])->save();
        }

        $made = [];

        foreach (Product::query()->whereNotNull('batch_code')->get() as $product) {
            $code = $product->batch_code;

            if (Batch::where('code', $code)->exists()) {
                continue;
            }

            $produced = $product->production_date ?? now()->subDays(20);

            $batch = Batch::create([
                'grower_id' => $grower->id,
                'plot' => 'Sample plot, '.($product->brand?->district ?? 'Galle'),
                'weight_kg' => 30 + (crc32($code) % 60),
                'harvest_date' => $produced->copy()->subDays(14)->toDateString(),
                'drying_days' => 5 + (crc32($code) % 4),
                'grade' => in_array(strtoupper((string) $product->grade), Batch::GRADES, true) ? strtoupper($product->grade) : 'C5',
                'source' => 'sms',
                'status' => 'recorded',
            ]);

            // use the code the seller already typed on the product
            $batch->forceFill(['code' => $code])->saveQuietly();
            $made[] = $code;
        }

        $this->command?->info('Created sample passports for: '.($made ? implode(', ', $made) : '(nothing new)'));
    }
}