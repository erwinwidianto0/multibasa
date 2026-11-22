<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'personal',
                'name' => 'Personal',
                'tagline' => 'Untuk 1 website bisnis, portofolio, atau blog pribadi.',
                'price_idr' => 199000,
                'price_usd' => 1900,
                'billing_cycle' => 'yearly',
                'max_activations' => 1,
                'is_featured' => false,
                'sort_order' => 1,
                'features' => [
                    'unlimited_languages' => true,
                    'bulk_ai' => true,
                    'woocommerce' => true,
                    'elementor' => true,
                    'seo_meta' => true,
                    'po_mo_ai' => true,
                    'white_label' => false,
                ],
            ],
            [
                'slug' => 'business',
                'name' => 'Business',
                'tagline' => 'Untuk toko WooCommerce & pemilik banyak situs usaha.',
                'price_idr' => 499000,
                'price_usd' => 4900,
                'billing_cycle' => 'yearly',
                'max_activations' => 5,
                'is_featured' => true,
                'sort_order' => 2,
                'features' => [
                    'unlimited_languages' => true,
                    'bulk_ai' => true,
                    'woocommerce' => true,
                    'elementor' => true,
                    'seo_meta' => true,
                    'po_mo_ai' => true,
                    'white_label' => false,
                ],
            ],
            [
                'slug' => 'agency',
                'name' => 'Agency',
                'tagline' => 'Domain tanpa batas (Unlimited), sekali bayar seumur hidup (Lifetime) + White-Label untuk agensi & developer.',
                'price_idr' => 999000,
                'price_usd' => 9900,
                'billing_cycle' => 'lifetime',
                'max_activations' => 0,
                'is_featured' => false,
                'sort_order' => 3,
                'features' => [
                    'unlimited_languages' => true,
                    'bulk_ai' => true,
                    'woocommerce' => true,
                    'elementor' => true,
                    'seo_meta' => true,
                    'po_mo_ai' => true,
                    'white_label' => true,
                ],
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(['slug' => $plan['slug']], $plan);
        }

        Coupon::query()->updateOrCreate(
            ['code' => 'LAUNCH20'],
            [
                'discount_type' => 'percent',
                'discount_value' => 20,
                'max_uses' => 500,
                'is_active' => true,
            ]
        );
    }
}
