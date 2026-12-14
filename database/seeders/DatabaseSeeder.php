<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\DeliveryArea;
use App\Models\LandingPage;
use App\Models\LicenseKey;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---- Users (change these passwords before going live)
        User::forceCreate(['name' => 'Admin', 'email' => 'admin@sellpage.test', 'password' => Hash::make('password'), 'role' => 'admin']);
        User::forceCreate(['name' => 'Order Manager', 'email' => 'manager@sellpage.test', 'password' => Hash::make('password'), 'role' => 'manager']);

        // ---- Payment gateways (all off until credentials are added)
        foreach ([
            'bkash' => 'bKash', 'nagad' => 'Nagad', 'sslcommerz' => 'SSLCommerz',
            'rocket' => 'Rocket', 'manual' => 'Manual (Send Money)', 'cod' => 'Cash on Delivery',
        ] as $type => $label) {
            PaymentGateway::create([
                'type' => $type, 'label' => $label, 'is_enabled' => in_array($type, ['cod', 'manual'], true),
                'credentials' => $type === 'manual' ? ['number' => '01700000000', 'instructions' => 'Send Money kore TrxID din.'] : null,
            ]);
        }

        // ---- Delivery areas and settings
        foreach (['Dhaka city' => 70, 'Dhaka suburb' => 100, 'Outside Dhaka' => 130] as $name => $charge) {
            DeliveryArea::create(['name' => $name, 'charge' => $charge]);
        }
        Setting::put('monthly_target', 500000);

        // ---- Categories
        $cats = [];
        foreach (['T-shirt', 'Juta', 'Modhu', 'Course', 'Book'] as $name) {
            $cats[$name] = Category::create(['name' => $name, 'slug' => \Illuminate\Support\Str::slug($name)]);
        }
        // Example of sub-categories: T-shirt and Juta sit under Fashion.
        $fashion = Category::create(['name' => 'Fashion', 'slug' => 'fashion']);
        $cats['T-shirt']->update(['parent_id' => $fashion->id]);
        $cats['Juta']->update(['parent_id' => $fashion->id]);

        // ---- Products
        $course = Product::create(['category_id' => $cats['Course']->id, 'name' => 'Laravel Course', 'slug' => 'laravel-course', 'type' => 'digital', 'price' => 1990, 'offer_price' => 1490, 'access_url' => 'https://example.com/course', 'description' => 'Zero theke project, bangla-te.']);
        foreach (['DEMO-AAAA-0001', 'DEMO-AAAA-0002', 'DEMO-AAAA-0003'] as $key) {
            LicenseKey::create(['product_id' => $course->id, 'key' => $key]);
        }

        $shoe = Product::create(['category_id' => $cats['Juta']->id, 'name' => 'Premium Shoe', 'slug' => 'premium-shoe', 'type' => 'physical', 'price' => 1800, 'description' => 'Genuine leather juta.']);
        foreach ([40, 41, 42, 43] as $size) {
            $shoe->variants()->create(['name' => "Size $size", 'size' => (string) $size, 'stock' => 10]);
        }

        $tee = Product::create(['category_id' => $cats['T-shirt']->id, 'name' => 'Classic Tee', 'slug' => 'classic-tee', 'type' => 'physical', 'price' => 650, 'description' => '100% cotton t-shirt.']);
        foreach (['Black' => ['M', 'L', 'XL'], 'White' => ['M', 'L']] as $color => $sizes) {
            foreach ($sizes as $size) {
                $tee->variants()->create(['name' => "$color / $size", 'size' => $size, 'color' => $color, 'stock' => $size === 'XL' ? 3 : 25]);
            }
        }
        $polo = Product::create(['category_id' => $cats['T-shirt']->id, 'name' => 'Polo Tee', 'slug' => 'polo-tee', 'type' => 'physical', 'price' => 850]);
        foreach (['M', 'L'] as $size) {
            $polo->variants()->create(['name' => "Navy / $size", 'size' => $size, 'color' => 'Navy', 'stock' => 15]);
        }

        $honey = Product::create(['category_id' => $cats['Modhu']->id, 'name' => 'Sundarban Pure Honey', 'slug' => 'pure-honey', 'type' => 'physical', 'price' => 450, 'description' => 'Chak theke sangraha kora khati modhu.']);
        foreach (['250g' => 240, '500g' => 450, '1kg' => 850] as $weight => $price) {
            $honey->variants()->create(['name' => $weight, 'weight' => $weight, 'price' => $price, 'stock' => 25]);
        }

        $ebook = Product::create(['category_id' => $cats['Book']->id, 'name' => 'Islamic E-book', 'slug' => 'islamic-ebook', 'type' => 'digital', 'price' => 290, 'access_url' => 'https://example.com/ebook']);

        // ---- Landing pages
        $gateways = PaymentGateway::pluck('id', 'type');
        $pages = [
            ['laravel-course', $course, 'Laravel shikhun zero theke', ['bkash', 'manual']],
            ['premium-shoe', $shoe, 'Premium chamrar juta', ['sslcommerz', 'cod']],
            ['classic-tee', $tee, 'Classic cotton t-shirt', ['bkash', 'nagad', 'cod']],
            ['pure-honey', $honey, 'Sundarbaner khati modhu', ['bkash', 'cod']],
            ['islamic-ebook', $ebook, 'Islamic e-book', ['rocket', 'manual']],
        ];
        $pageModels = [];
        foreach ($pages as [$slug, $product, $headline, $methods]) {
            $page = LandingPage::create(['slug' => $slug, 'title' => $product->name, 'headline' => $headline, 'subheadline' => $product->description, 'product_id' => $product->id, 'status' => 'published']);
            $page->seedSections();
            $page->sections()->where('type', 'hero')->first()->update(['content' => ['title' => $headline, 'body' => $product->description, 'items' => []]]);
            $page->sections()->where('type', 'features')->first()->update(['content' => ['title' => 'Keno nebo', 'body' => '', 'items' => ['Khati o bishsho', 'Nirapod packing', 'Cash on delivery (physical)']]]);
            $page->gateways()->sync(collect($methods)->map(fn ($m) => $gateways[$m])->all());
            $pageModels[] = $page;
        }

        // ---- Demo orders over the last 30 days
        mt_srand(7);
        $statuses = ['delivered', 'delivered', 'delivered', 'shipped', 'confirmed', 'pending', 'failed', 'cancelled'];
        for ($i = 0; $i < 120; $i++) {
            $page = $pageModels[array_rand($pageModels)];
            $product = $page->product->load('variants');
            $variant = $product->variants->isNotEmpty() ? $product->variants->random() : null;
            $methods = $page->gateways()->pluck('type');
            $method = $methods->random();
            $qty = $product->isDigital() ? 1 : mt_rand(1, 2);
            $unit = $variant ? $variant->price() : $product->sellingPrice();
            $delivery = $product->isDigital() ? 0 : 70;
            $when = now()->subDays(mt_rand(0, 29))->subMinutes(mt_rand(0, 1200));

            $status = $statuses[array_rand($statuses)];
            if ($product->isDigital() && $status !== 'failed') {
                $status = 'delivered';
            }

            // Every fourth order comes from an earlier buyer, so the Customers screen has repeat buyers to show.
            $customer = $i % 4 === 3
                ? Customer::orderBy('id')->skip(mt_rand(0, min(14, Customer::count() - 1)))->first()
                : Customer::create(['name' => 'Customer '.($i + 1), 'phone' => '01'.mt_rand(3, 9).str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT)]);
            $order = Order::create([
                'number' => Order::nextNumber(), 'customer_id' => $customer->id, 'landing_page_id' => $page->id,
                'status' => $status, 'payment_method' => $method,
                'payment_status' => in_array($status, ['delivered', 'shipped', 'confirmed'], true) && $method !== 'cod' ? 'paid' : ($status === 'failed' ? 'failed' : 'unpaid'),
                'name' => $customer->name, 'phone' => $customer->phone, 'address' => 'Demo address', 'area' => $product->isDigital() ? null : 'Dhaka city',
                'subtotal' => $unit * $qty, 'delivery_charge' => $delivery, 'total' => $unit * $qty + $delivery,
                'created_at' => $when, 'updated_at' => $when,
            ]);
            $order->items()->create(['product_id' => $product->id, 'product_variant_id' => $variant?->id, 'name' => $product->name.($variant ? ' - '.$variant->name : ''), 'quantity' => $qty, 'unit_price' => $unit, 'total' => $unit * $qty, 'created_at' => $when, 'updated_at' => $when]);
        }
    }
}
