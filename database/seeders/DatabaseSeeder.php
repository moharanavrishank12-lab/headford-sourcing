<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Faq;
use App\Models\MenuLink;
use App\Models\Post;
use App\Support\Menus;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin login. The panel forces a new password and 2-step login on first use.
        $admin = User::updateOrCreate(['email' => 'admin@headfordsourcing.local'], [
            'name' => 'Admin', 'password' => 'ChangeMe@123', 'role' => 'admin', 'must_change_password' => true, 'country' => 'India',
        ]);
        $admin->forceFill(['email_verified_at' => $admin->email_verified_at ?? now()])->save();

        // US base duty rates are STARTING ESTIMATES by product family. The exact rate depends on the
        // 10-digit HTS code of each product: confirm with a US customs broker or hts.usitc.gov before quoting.
        $textileNote = 'US textile labeling rules apply: fiber content, country of origin ("Made in India") and the importer or RN number on every piece. Pillows with filling may also need state law labels.';
        $leatherNote = 'Mark every piece "Made in India". Metal hardware should be lead-safe; products sold in California may need a Proposition 65 warning. Exotic leathers are not accepted.';
        $categories = [
            ['Leather bags', 'leather-bags', 'Handbags, totes, backpacks, briefcases, travel bags', '4202.21 / 4202.11 (leather outer surface)', 10, 7.5, 'standard', $leatherNote],
            ['Leather wallets and small goods', 'leather-small-goods', 'Wallets, card holders, passport covers, key cases', '4202.31 (pocket or handbag articles, leather)', 8, 7.5, 'standard', $leatherNote],
            ['Leather belts', 'leather-belts', 'Dress and casual belts, buckles', '4203.30 (belts of leather)', 2.7, 7.5, 'standard', $leatherNote],
            ['Cushion covers and throws', 'cushion-covers-throws', 'Block-print cushion covers, throws, quilts, bedspreads', '6304.92 / 6301 (cotton furnishings)', 5.8, 7.5, 'labeling', $textileNote],
            ['Table and kitchen linen', 'table-kitchen-linen', 'Tablecloths, runners, napkins, kitchen towels', '6302.91 (cotton table and kitchen linen)', 9.2, 7.5, 'labeling', $textileNote],
            ['Home decor', 'home-decor', 'Brass, wood and marble decor, trays, candle holders', '8306.29 / 4420 / 6802 (varies by material)', 3, 7.5, 'standard', 'Rates vary by material. Wooden items may need a Lacey Act declaration, and wooden pallets or crates must be heat-treated (ISPM 15).'],
            ['Exotic leather', 'exotic-leather', 'Crocodile, python and other wildlife leather', '4202 (reptile leather)', 0, 0, 'restricted', 'Not accepted: wildlife leather needs CITES and US Fish and Wildlife permits.'],
        ];
        foreach ($categories as $i => [$name, $slug, $desc, $hts, $mfn, $cnList, $comp, $note]) {
            Category::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'short_description' => $desc, 'hts_hint' => $hts, 'us_mfn_rate' => $mfn, 'china_list_rate' => $cnList,
                'compliance' => $comp, 'compliance_note' => $note, 'sort_order' => $i, 'is_active' => $comp !== 'restricted',
            ]);
        }

        // DEMO factories, logins and products so every screen has something to show.
        // Delete them in the admin panel before launch (Factories, People).
        if (Supplier::count() === 0) {
            $c = Category::pluck('id', 'slug');
            $agra = Supplier::create([
                'name' => 'Demo Leather Works (Agra)', 'public_alias' => 'Leather goods factory, Agra', 'category_id' => $c['leather-bags'],
                'state' => 'Uttar Pradesh', 'city' => 'Agra', 'products' => 'Leather bags, wallets and belts. Vegetable and chrome-tanned cowhide.',
                'moq' => '300 pcs', 'years_in_business' => 14, 'workers' => 85, 'gstin' => '09AAAAA0000A1Z5', 'iec' => 'AAAAA0000A',
                'docs_status' => 'verified', 'field_score' => 8, 'visited_on' => now()->subDays(10)->toDateString(),
                'is_verified' => true, 'is_public' => true, 'approval' => 'approved', 'internal_notes' => 'Demo record. Delete before launch.',
            ]);
            $jaipur = Supplier::create([
                'name' => 'Demo Block Print House (Jaipur)', 'public_alias' => 'Block-print textile workshop, Jaipur', 'category_id' => $c['cushion-covers-throws'],
                'state' => 'Rajasthan', 'city' => 'Jaipur', 'products' => 'Hand block-printed cotton cushion covers, table linen, quilts.',
                'moq' => '200 pcs per design', 'years_in_business' => 9, 'workers' => 40, 'gstin' => '08BBBBB1111B1Z5',
                'docs_status' => 'verified', 'field_score' => 7, 'visited_on' => now()->subDays(6)->toDateString(),
                'is_verified' => true, 'is_public' => true, 'approval' => 'approved', 'internal_notes' => 'Demo record. Delete before launch.',
            ]);

            User::updateOrCreate(['email' => 'vendor@headfordsourcing.local'], [
                'name' => 'Demo Factory Owner', 'password' => 'ChangeMe@123', 'role' => 'vendor', 'supplier_id' => $agra->id,
                'company' => $agra->name, 'phone' => '+91 90000 00000', 'country' => 'India', 'state' => 'Uttar Pradesh', 'city' => 'Agra',
                'terms_accepted_at' => now(), 'terms_version' => config('importsetu.terms_version'),
            ])->forceFill(['email_verified_at' => now()])->save();
            User::updateOrCreate(['email' => 'buyer@headfordsourcing.local'], [
                'name' => 'Demo Buyer', 'password' => 'ChangeMe@123', 'role' => 'buyer', 'company' => 'Demo Goods Co.',
                'website' => 'https://example.com', 'country' => 'United States', 'state' => 'Texas',
                'terms_accepted_at' => now(), 'terms_version' => config('importsetu.terms_version'),
            ])->forceFill(['email_verified_at' => now()])->save();

            $demo = [
                [$agra, 'leather-bags', 'Full-grain leather tote bag', 'Full-grain cowhide, cotton lining, brass hardware, 14 x 12 x 5 in.', 14.5, 18.0, 300],
                [$agra, 'leather-bags', 'Leather laptop messenger bag', 'Fits 15 in laptop, padded sleeve, adjustable strap.', 21.0, 26.0, 200],
                [$agra, 'leather-small-goods', 'Bifold leather wallet', 'Vegetable-tanned leather, 6 card slots, RFID lining optional.', 3.2, 4.1, 500],
                [$agra, 'leather-belts', 'Classic leather dress belt', '35 mm, full-grain, nickel-free buckle, sizes 30-44.', 2.6, 3.4, 500],
                [$jaipur, 'cushion-covers-throws', 'Hand block-print cushion cover', '100% cotton, 18 x 18 in, natural dyes, hidden zip.', 2.1, 2.8, 200],
                [$jaipur, 'table-kitchen-linen', 'Block-print cotton table runner', '14 x 72 in, 100% cotton, pre-washed.', 3.4, 4.2, 200],
            ];
            foreach ($demo as [$sup, $slug, $name, $desc, $min, $max, $moq]) {
                Product::create(['supplier_id' => $sup->id, 'category_id' => $c[$slug], 'name' => $name, 'description' => $desc,
                    'price_usd_min' => $min, 'price_usd_max' => $max, 'moq' => $moq, 'unit' => 'pcs', 'is_active' => true]);
            }
        }

        $this->seedWebsite($admin->id);
    }

    // Starting website content. Runs only when each part is empty, so it never overwrites admin edits.
    private function seedWebsite(int $adminId): void
    {
        if (! Faq::exists()) {
            $faqs = [
                ['home', 'How do you get paid?', 'A sourcing fee of {fee_rate}% of the factory price (minimum ${min_fee} per order), half at order confirmation and half before shipping. We take no hidden commission from factories.'],
                ['home', 'Who do I pay for the goods?', 'You pay the factory directly, to its company bank account: usually 30% advance and 70% after our inspection passes. We never hold your money.'],
                ['home', 'What is the minimum order?', 'Factory MOQs start around 200-500 pieces per design. Our minimum bulk order is ${min_order} at factory price. Sample orders are welcome first.'],
                ['home', 'Who imports the goods into the US?', 'You are the importer of record, using your own customs broker or one we introduce. We give the broker the invoice, packing list and HTS suggestion.'],
                ['how', 'How long does a first order take?', 'Usually 3-5 business days for quotes, 2-3 weeks for a sample, 30-60 days of production, then about 4-6 weeks by sea to the US.'],
                ['how', 'What if the inspection fails?', 'The factory fixes or remakes the problem pieces and we inspect again. You do not pay the 70% balance until the goods pass.'],
                ['supplier', 'Do I pay anything to join?', 'No. Joining is free and we take no commission from factories. US brands pay our fee.'],
                ['supplier', 'Why can buyers not see my company name?', 'We introduce you when an order is placed. This protects you from copy-cat sellers and lets us stand behind the quality and the timeline.'],
                ['supplier', 'How do I get the Verified badge?', 'After you register, our team visits your factory, checks your GST and IEC, and scores the visit out of 10. A score of 7 or more earns the badge.'],
            ];
            foreach ($faqs as $i => [$page, $q, $a]) {
                Faq::create(['page' => $page, 'question' => $q, 'answer' => $a, 'sort_order' => ($i + 1) * 10, 'is_active' => true]);
            }
        }
        if (! MenuLink::exists()) {
            foreach (Menus::defaults() as $loc => $links) {
                foreach ($links as $i => [$label, $url]) {
                    MenuLink::create(['location' => $loc, 'label' => $label, 'url' => $url, 'sort_order' => ($i + 1) * 10, 'is_active' => true]);
                }
            }
        }
        if (! Post::exists()) {
            Post::create(['type' => 'post', 'status' => 'draft', 'author_id' => $adminId,
                'title' => 'India vs China: what a leather wallet really costs at your US door',
                'slug' => 'india-vs-china-leather-wallet-landed-cost',
                'excerpt' => 'Factory price is only part of it. US duty, customs fees, freight and broker costs decide which origin wins.',
                'meta_description' => 'Compare the US landed cost of leather wallets made in India and China, with current duty and customs fees.',
                'body' => "Draft: check the numbers with your customs broker before publishing.\n\n## Factory price is only the start\n\nTwo factories can quote the same price and still land at very different costs in the US. The difference is mostly duty.\n\n## What you pay on top\n\n- **US duty**: the base rate for the HTS code, plus the extra tariff for the country of origin (today: {india_tariff}% extra for India, {china_tariff}% extra for China plus older list duties).\n- **Customs fees**: the Merchandise Processing Fee on every formal entry, and the Harbor Maintenance Fee for sea shipments.\n- **Freight, insurance and your customs broker.**\n\n## Try your own numbers\n\nPut your factory price into our [India vs China landed cost calculator](/landed-cost-calculator) and see both totals side by side.\n\n## Want real quotes?\n\n[Send a sourcing request](/register). It is free, and every quote shows the full landed cost per unit."]);
            Post::create(['type' => 'page', 'status' => 'draft', 'author_id' => $adminId, 'title' => 'About us', 'slug' => 'about-us',
                'body' => "HeadFord Sourcing is a division of HeadFord Interactive, Milrose Lane, Monsey, NY 10952.\n\nWe help US ecommerce brands make leather goods and home textiles with verified factories in Agra, Kanpur and Jaipur.\n\n## What we do\n\n- Visit and verify every factory\n- Collect quotes with the full US landed cost\n- Check samples and inspect every order before it ships\n- Send a written update every week until delivery"]);
        }
    }
}
