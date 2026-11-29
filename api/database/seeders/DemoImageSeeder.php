<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Placeholder artwork for the demo catalogue: original SVG illustrations
 * written to the public disk. Products and categories that already have an
 * image (e.g. uploaded in the admin) are left alone, so re-running is safe.
 */
class DemoImageSeeder extends Seeder
{
    private const PRODUCT_ART = [
        'demo-silver-khanjar' => ['khanjar', 'silver'],
        'demo-gold-khanjar' => ['khanjar', 'gold'],
        'demo-saif' => ['saif', 'silver'],
        'demo-bisht' => ['bisht', 'gold'],
        'demo-musar' => ['musar', 'gold'],
        'demo-shawl' => ['shawl', 'gold'],
        'demo-asa' => ['asa', 'gold'],
        'demo-incense' => ['incense', 'gold'],
        'demo-coffee-set' => ['dallah', 'gold'],
        'demo-decor' => ['lantern', 'gold'],
    ];

    private const CATEGORY_ART = [
        'musar' => 'musar',
        'shawls' => 'shawl',
        'khanjar' => 'khanjar',
        'saif' => 'saif',
        'bisht' => 'bisht',
        'asa' => 'asa',
        'jewellery' => 'necklace',
        'incense' => 'incense',
        'coffee-sets' => 'dallah',
        'decor' => 'lantern',
    ];

    private const EXTRA_ART = ['star', 'vase', 'lantern', 'dallah', 'necklace', 'incense'];

    private const BACKGROUNDS = [
        ['#2f6b73', '#153a40'],
        ['#2a5f68', '#0f2f34'],
        ['#356f6a', '#14363a'],
        ['#27606e', '#112d36'],
        ['#3a6f66', '#173831'],
    ];

    public function run(): void
    {
        $disk = Storage::disk('public');
        $i = 0;

        foreach (Product::where('slug', 'like', 'demo-%')->whereDoesntHave('images')->get() as $product) {
            [$art, $metal] = self::PRODUCT_ART[$product->slug]
                ?? [self::EXTRA_ART[$product->id % count(self::EXTRA_ART)], 'gold'];
            $path = "demo/products/{$product->slug}.svg";
            $disk->put($path, $this->svg($art, $metal, $i++));

            $product->images()->create([
                'path' => $path,
                'alt' => $product->name,
                'sort_order' => 0,
                'is_primary' => true,
            ]);
        }

        foreach (Category::whereNull('image_path')->get() as $category) {
            $art = self::CATEGORY_ART[$category->slug] ?? 'star';
            $path = "demo/categories/{$category->slug}.svg";
            $disk->put($path, $this->svg($art, 'gold', $i++));
            $category->update(['image_path' => $path]);
        }
    }

    private function svg(string $art, string $metal, int $variant): string
    {
        [$light, $dark] = self::BACKGROUNDS[$variant % count(self::BACKGROUNDS)];
        [$m1, $m2] = $metal === 'silver' ? ['#f5f7f9', '#8f9aa4'] : ['#f3d78a', '#a87a26'];
        $shape = $this->{$art}();

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="{$light}"/><stop offset="1" stop-color="{$dark}"/>
    </linearGradient>
    <radialGradient id="glow" cx="50%" cy="45%" r="45%">
      <stop offset="0" stop-color="#d4a73f" stop-opacity=".35"/><stop offset="1" stop-color="#d4a73f" stop-opacity="0"/>
    </radialGradient>
    <linearGradient id="m" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="{$m1}"/><stop offset="1" stop-color="{$m2}"/>
    </linearGradient>
    <pattern id="lattice" width="80" height="80" patternUnits="userSpaceOnUse">
      <g fill="none" stroke="#d4a73f" stroke-opacity=".12" stroke-width="1.2">
        <rect x="20" y="20" width="40" height="40"/>
        <rect x="20" y="20" width="40" height="40" transform="rotate(45 40 40)"/>
      </g>
    </pattern>
    <filter id="shadow" x="-20%" y="-20%" width="140%" height="140%">
      <feDropShadow dx="0" dy="14" stdDeviation="14" flood-color="#000" flood-opacity=".35"/>
    </filter>
  </defs>
  <rect width="800" height="600" fill="url(#bg)"/>
  <rect width="800" height="600" fill="url(#lattice)"/>
  <ellipse cx="400" cy="290" rx="300" ry="240" fill="url(#glow)"/>
  <ellipse cx="400" cy="512" rx="190" ry="18" fill="#000" fill-opacity=".22"/>
  <g transform="translate(200 100)" filter="url(#shadow)">{$shape}</g>
</svg>
SVG;
    }

    /**
     * Wide (1600 × 700) hero background: an illustration on each side and a
     * clear middle for the slide text.
     */
    public function wideSvg(string $leftArt, string $rightArt, int $variant): string
    {
        [$light, $dark] = self::BACKGROUNDS[$variant % count(self::BACKGROUNDS)];
        $left = $this->{$leftArt}();
        $right = $this->{$rightArt}();

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 700" preserveAspectRatio="xMidYMid slice">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="{$light}"/><stop offset="1" stop-color="{$dark}"/>
    </linearGradient>
    <radialGradient id="glow" cx="50%" cy="50%" r="50%">
      <stop offset="0" stop-color="#d4a73f" stop-opacity=".32"/><stop offset="1" stop-color="#d4a73f" stop-opacity="0"/>
    </radialGradient>
    <linearGradient id="m" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#f3d78a"/><stop offset="1" stop-color="#a87a26"/>
    </linearGradient>
    <pattern id="lattice" width="90" height="90" patternUnits="userSpaceOnUse">
      <g fill="none" stroke="#d4a73f" stroke-opacity=".13" stroke-width="1.3">
        <rect x="22" y="22" width="46" height="46"/>
        <rect x="22" y="22" width="46" height="46" transform="rotate(45 45 45)"/>
      </g>
    </pattern>
    <filter id="shadow" x="-20%" y="-20%" width="140%" height="140%">
      <feDropShadow dx="0" dy="16" stdDeviation="16" flood-color="#000" flood-opacity=".35"/>
    </filter>
  </defs>
  <rect width="1600" height="700" fill="url(#bg)"/>
  <rect width="1600" height="700" fill="url(#lattice)"/>
  <ellipse cx="300" cy="360" rx="300" ry="280" fill="url(#glow)"/>
  <ellipse cx="1300" cy="360" rx="300" ry="280" fill="url(#glow)"/>
  <g transform="translate(110 140) scale(.95)" filter="url(#shadow)" opacity=".92">{$left}</g>
  <g transform="translate(1110 140) scale(.95)" filter="url(#shadow)" opacity=".92">{$right}</g>
</svg>
SVG;
    }

    private function khanjar(): string
    {
        return '<rect x="160" y="18" width="80" height="16" rx="8" fill="url(#m)"/>'
            .'<path d="M168 40 Q200 10 232 40 L222 128 H178 Z" fill="url(#m)" stroke="#000" stroke-opacity=".2" stroke-width="3"/>'
            .'<path d="M178 128 H222 C224 210 240 266 298 306 C330 328 308 362 276 344 C210 304 180 236 178 128 Z" fill="url(#m)" stroke="#000" stroke-opacity=".25" stroke-width="3"/>'
            .'<path d="M184 170 H220 M188 214 H226 M206 262 L236 248" stroke="#000" stroke-opacity=".25" stroke-width="5" stroke-linecap="round"/>'
            .'<circle cx="200" cy="80" r="12" fill="#fff" fill-opacity=".45"/>';
    }

    private function saif(): string
    {
        return '<g transform="rotate(-32 200 200)">'
            .'<path d="M188 36 L200 8 L212 36 V290 H188 Z" fill="url(#m)" stroke="#000" stroke-opacity=".2" stroke-width="3"/>'
            .'<path d="M200 30 V286" stroke="#fff" stroke-opacity=".5" stroke-width="3"/>'
            .'<rect x="142" y="288" width="116" height="16" rx="8" fill="#d4a73f"/>'
            .'<rect x="191" y="304" width="18" height="64" rx="6" fill="#3a2a1a"/>'
            .'<circle cx="200" cy="378" r="14" fill="#d4a73f"/></g>';
    }

    private function musar(): string
    {
        return '<ellipse cx="200" cy="300" rx="170" ry="62" fill="#efe4cc"/>'
            .'<path d="M60 290 C60 150 340 150 340 290 Z" fill="#f7efdc"/>'
            .'<path d="M70 262 C140 220 260 220 330 262 M80 228 C150 188 250 188 320 228 M110 190 C170 162 230 162 290 190" stroke="#2f6b73" stroke-width="12" fill="none" stroke-linecap="round"/>'
            .'<path d="M74 246 C144 204 256 204 326 246 M94 210 C160 176 240 176 306 210" stroke="url(#m)" stroke-width="6" fill="none" stroke-linecap="round"/>'
            .'<path d="M300 300 C340 330 350 370 330 400 L312 392 C326 366 320 338 290 312 Z" fill="#efe4cc"/>'
            .'<path d="M314 396 l-6 18 m14-12 l-2 18 m12-22 l4 16" stroke="#d4a73f" stroke-width="4" stroke-linecap="round"/>';
    }

    private function shawl(): string
    {
        return '<rect x="50" y="150" width="300" height="180" rx="16" fill="#c98b6b" transform="rotate(-6 200 240)"/>'
            .'<rect x="60" y="120" width="290" height="170" rx="16" fill="#f1e6d0"/>'
            .'<path d="M60 160 H350 M60 250 H350" stroke="#2f6b73" stroke-width="14"/>'
            .'<path d="M60 172 H350 M60 238 H350" stroke="url(#m)" stroke-width="5"/>'
            .'<path d="M150 200 l18 -14 l18 14 l-18 14 z M220 200 l18 -14 l18 14 l-18 14 z" fill="#c98b6b"/>'
            .'<path d="M80 290 v26 M104 290 v26 M128 290 v26 M152 290 v26 M176 290 v26 M200 290 v26 M224 290 v26 M248 290 v26 M272 290 v26 M296 290 v26 M320 290 v26" stroke="#d4a73f" stroke-width="5" stroke-linecap="round"/>';
    }

    private function bisht(): string
    {
        return '<path d="M120 70 L200 48 L280 70 L350 380 H50 Z" fill="#1d2326"/>'
            .'<path d="M150 62 L200 48 L250 62 L236 140 H164 Z" fill="#2b3337"/>'
            .'<path d="M164 70 L190 380 M236 70 L210 380" stroke="url(#m)" stroke-width="12" fill="none"/>'
            .'<path d="M170 140 L194 300 M230 140 L206 300" stroke="#f3d78a" stroke-width="3" stroke-dasharray="6 8"/>'
            .'<path d="M50 380 H350" stroke="url(#m)" stroke-width="10"/>';
    }

    private function asa(): string
    {
        return '<path d="M140 110 C140 40 236 40 236 110 V372" stroke="#5a3a22" stroke-width="20" fill="none" stroke-linecap="round"/>'
            .'<path d="M140 110 C140 40 236 40 236 110" stroke="#fff" stroke-opacity=".2" stroke-width="5" fill="none"/>'
            .'<rect x="224" y="160" width="24" height="20" rx="5" fill="url(#m)"/>'
            .'<rect x="224" y="250" width="24" height="12" rx="4" fill="url(#m)"/>'
            .'<rect x="226" y="360" width="20" height="26" rx="5" fill="url(#m)"/>';
    }

    private function necklace(): string
    {
        $beads = '';
        foreach ([[96, 120], [112, 180], [138, 232], [170, 268], [230, 268], [262, 232], [288, 180], [304, 120]] as [$x, $y]) {
            $beads .= "<circle cx=\"{$x}\" cy=\"{$y}\" r=\"13\" fill=\"url(#m)\"/>";
        }

        return '<path d="M80 60 C100 330 300 330 320 60" stroke="url(#m)" stroke-width="7" fill="none"/>'
            .$beads
            .'<path d="M200 286 C236 320 230 370 200 390 C170 370 164 320 200 286 Z" fill="url(#m)" stroke="#000" stroke-opacity=".2" stroke-width="3"/>'
            .'<circle cx="200" cy="344" r="12" fill="#b8325a"/>';
    }

    private function incense(): string
    {
        return '<path d="M150 380 H250 L232 318 H168 Z" fill="url(#m)"/>'
            .'<path d="M112 222 H288 L252 318 H148 Z" fill="url(#m)" stroke="#000" stroke-opacity=".2" stroke-width="3"/>'
            .'<path d="M132 182 H268 V222 H132 Z" fill="#8a5a2b"/>'
            .'<path d="M150 252 h100 M160 284 h80" stroke="#000" stroke-opacity=".2" stroke-width="6"/>'
            .'<path d="M180 170 C160 130 210 120 190 80 C175 50 205 40 200 20 M222 170 C210 140 246 126 228 96" stroke="#fff" stroke-opacity=".55" stroke-width="6" fill="none" stroke-linecap="round"/>';
    }

    private function dallah(): string
    {
        return '<path d="M150 230 C100 232 96 310 156 312" stroke="url(#m)" stroke-width="14" fill="none" stroke-linecap="round"/>'
            .'<path d="M244 236 C300 226 318 168 352 142" stroke="url(#m)" stroke-width="16" fill="none" stroke-linecap="round"/>'
            .'<path d="M150 360 C126 280 150 214 200 204 C250 214 274 280 250 360 Z" fill="url(#m)" stroke="#000" stroke-opacity=".2" stroke-width="3"/>'
            .'<path d="M180 204 L168 134 H232 L220 204 Z" fill="url(#m)"/>'
            .'<path d="M160 134 Q200 64 240 134 Z" fill="url(#m)" stroke="#000" stroke-opacity=".2" stroke-width="3"/>'
            .'<circle cx="200" cy="62" r="12" fill="url(#m)"/>'
            .'<ellipse cx="200" cy="364" rx="62" ry="12" fill="#a87a26"/>'
            .'<path d="M158 290 H242" stroke="#000" stroke-opacity=".2" stroke-width="6"/>';
    }

    private function lantern(): string
    {
        return '<circle cx="200" cy="34" r="18" fill="none" stroke="url(#m)" stroke-width="7"/>'
            .'<path d="M150 104 L200 52 L250 104 Z" fill="url(#m)"/>'
            .'<rect x="140" y="104" width="120" height="220" rx="10" fill="url(#m)"/>'
            .'<path d="M160 300 V170 Q180 130 200 130 Q220 130 240 170 V300 Z" fill="#f7d98a" fill-opacity=".9"/>'
            .'<path d="M200 130 V300 M160 216 H240" stroke="#a87a26" stroke-width="5"/>'
            .'<path d="M130 324 H270 L250 360 H150 Z" fill="url(#m)"/>';
    }

    private function vase(): string
    {
        return '<path d="M168 70 H232 L226 106 C300 150 300 312 246 370 H154 C100 312 100 150 174 106 Z" fill="url(#m)" stroke="#000" stroke-opacity=".2" stroke-width="3"/>'
            .'<path d="M130 190 H270 M120 260 H280" stroke="#2f6b73" stroke-width="12"/>'
            .'<path d="M176 226 l24 -18 l24 18 l-24 18 z" fill="#2f6b73"/>';
    }

    private function star(): string
    {
        return '<rect x="100" y="100" width="200" height="200" rx="10" fill="url(#m)"/>'
            .'<rect x="100" y="100" width="200" height="200" rx="10" fill="url(#m)" transform="rotate(45 200 200)"/>'
            .'<circle cx="200" cy="200" r="62" fill="#2f6b73"/>'
            .'<circle cx="200" cy="200" r="30" fill="url(#m)"/>';
    }
}
