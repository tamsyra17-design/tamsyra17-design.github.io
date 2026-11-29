<?php

namespace Database\Seeders;

use App\Models\HeroSlide;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Three starter slides with drawn backgrounds, added once after any existing
 * slides. Replace the photos and text in the admin (Hero slides).
 */
class HeroSlideSeeder extends Seeder
{
    public function run(): void
    {
        if (HeroSlide::query()->where('image_path', 'like', 'hero/starter-%')->exists()) {
            return;
        }

        $after = (int) HeroSlide::query()->max('sort_order') + 1;

        $art = new DemoImageSeeder;
        $slides = [
            [
                'art' => ['khanjar', 'musar'],
                'badge' => ['ar' => 'منذ عام 1986', 'en' => 'Since 1986'],
                'title' => ['ar' => 'تراثنا العماني الأصيل', 'en' => 'Our authentic Omani heritage'],
                'subtitle' => ['ar' => 'بيع وتأجير مستلزمات الأفراح الرجالية', 'en' => "Men's wedding attire for sale and rent"],
                'primary_label' => ['ar' => 'تسوّق الآن', 'en' => 'Shop now'],
                'primary_url' => '/shop',
                'secondary_label' => ['ar' => 'استأجر قطعة', 'en' => 'Rent a piece'],
                'secondary_url' => '/rental',
            ],
            [
                'art' => ['bisht', 'saif'],
                'badge' => ['ar' => 'لمناسباتكم', 'en' => 'For your occasions'],
                'title' => ['ar' => 'إطلالة كاملة ليوم العرس', 'en' => 'The complete look for the wedding day'],
                'subtitle' => ['ar' => 'بشت، خنجر، سيف ومصر — للإيجار بأسعار مناسبة', 'en' => 'Bisht, khanjar, saif and musar — to rent at fair prices'],
                'primary_label' => ['ar' => 'تصفّح الإيجار', 'en' => 'Browse rentals'],
                'primary_url' => '/rental',
                'secondary_label' => null,
                'secondary_url' => null,
            ],
            [
                'art' => ['dallah', 'incense'],
                'badge' => ['ar' => 'هدايا', 'en' => 'Gifts'],
                'title' => ['ar' => 'هدايا تراثية تليق بالمناسبة', 'en' => 'Heritage gifts worthy of the occasion'],
                'subtitle' => ['ar' => 'أطقم قهوة، بخور وقطع ديكور عمانية', 'en' => 'Coffee sets, incense and Omani keepsakes'],
                'primary_label' => ['ar' => 'تسوّق الهدايا', 'en' => 'Shop gifts'],
                'primary_url' => '/shop',
                'secondary_label' => null,
                'secondary_url' => null,
            ],
        ];

        foreach ($slides as $index => $slide) {
            $path = 'hero/starter-'.($index + 1).'.svg';
            Storage::disk('public')->put($path, $art->wideSvg($slide['art'][0], $slide['art'][1], $index));

            unset($slide['art']);
            HeroSlide::query()->create($slide + ['image_path' => $path, 'sort_order' => $after + $index, 'is_active' => true]);
        }
    }
}
