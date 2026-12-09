<?php

namespace App\Support;

/**
 * Every editable text on the public website, grouped by page.
 * type: text (one line) | textarea (plain, several lines) | markdown (formatted) | lines (one item per line) | image (picked from Media)
 * Placeholders that fill themselves in: {site_name} {fee_rate} {min_fee} {min_order} {inspection_fee}
 * {india_tariff} {china_tariff} {factory_count} {year}
 */
class ContentRegistry
{
    public static function groups(): array
    {
        return [
            'site' => ['label' => 'Whole site (header, footer, brand)', 'fields' => [
                'site.tagline' => ['Tagline (under the logo in the footer)', 'textarea', 'Verified Indian factories for US ecommerce brands. A division of HeadFord Interactive, Milrose Lane, Monsey, NY 10952.'],
                'site.logo' => ['Logo image (leave empty for the built-in mark)', 'image', ''],
                'site.header_cta' => ['Header button for buyers', 'text', 'Get factory quotes'],
                'site.header_factory_cta' => ['Header button for factories and exporters (empty = hidden)', 'text', 'Factory? Join free'],
                'site.factory_strip_lead' => ['Phone/tablet bar under the header: first part', 'text', 'Indian factory or exporter?'],
                'site.factory_strip_link' => ['Phone/tablet bar under the header: link text', 'text', 'Join free, get US orders'],
                'site.announcement' => ['Announcement bar (top of every page; empty = hidden)', 'text', ''],
                'site.footer_col1_title' => ['Footer column 1 title', 'text', 'For brands'],
                'site.footer_col2_title' => ['Footer column 2 title', 'text', 'Company'],
                'site.footer_bottom' => ['Footer bottom line', 'text', '© {year} HeadFord Interactive. Duty figures are estimates; US Customs makes the final assessment.'],
                'seo.default_description' => ['Default search description', 'textarea', 'HeadFord Sourcing helps US ecommerce brands make leather goods and home textiles with verified Indian factories: factory visits, pre-shipment inspection and US landed cost before you pay.'],
            ]],
            'home' => ['label' => 'Home page', 'fields' => [
                'seo.home.title' => ['Search title', 'text', 'Verified Indian factories for US brands'],
                'seo.home.description' => ['Search description', 'textarea', 'Make leather goods and home textiles in India with verified factories. Factory visits, pre-shipment inspection and full US landed cost before you pay.'],
                'home.hero_eyebrow' => ['Hero label', 'text', 'For US ecommerce brands'],
                'home.hero_title' => ['Hero headline', 'text', 'Make your products in India, with someone you can call.'],
                'home.hero_text' => ['Hero paragraph', 'textarea', 'HeadFord Sourcing finds verified Indian factories for leather goods and home textiles, visits them, inspects your order before it ships, and shows the full US landed cost before you pay a cent.'],
                'home.hero_cta1' => ['Hero main button', 'text', 'Get factory quotes, free'],
                'home.hero_cta2' => ['Hero second button', 'text', 'Compare India vs China cost'],
                'home.hero_points' => ['Hero bullet points (one per line)', 'lines', "Every factory visited by our team\nInspection before you pay the balance\nUS hours, US company"],
                'home.hero_image' => ['Hero image (optional; replaces the India vs China card)', 'image', ''],
                'home.compare_title' => ['Comparison card title', 'text', 'Same product, two origins'],
                'home.compare_note' => ['Comparison card note', 'textarea', 'Illustration at the same factory price, before our sourcing fee. Your quote uses the exact HTS code.'],
                'home.how_eyebrow' => ['How it works: label', 'text', 'How it works'],
                'home.how_title' => ['How it works: heading', 'text', 'From your spec sheet to cartons in your warehouse'],
                'home.step1_title' => ['Step 1 title', 'text', 'Tell us what you need'],
                'home.step1_text' => ['Step 1 text', 'textarea', 'Product, quantity, target landed price and a photo or link. Two minutes.'],
                'home.step2_title' => ['Step 2 title', 'text', 'Compare factory quotes'],
                'home.step2_text' => ['Step 2 text', 'textarea', 'In 3-5 business days you get options from visited factories with the full US landed cost per unit.'],
                'home.step3_title' => ['Step 3 title', 'text', 'Approve a sample'],
                'home.step3_text' => ['Step 3 text', 'textarea', 'We check the sample against your spec, then the factory starts production.'],
                'home.step4_title' => ['Step 4 title', 'text', 'Inspection, then ship'],
                'home.step4_text' => ['Step 4 text', 'textarea', 'Our team inspects the finished order with photos and video. You pay the balance only after it passes.'],
                'home.how_link' => ['Link under the steps', 'text', 'See fees, payment terms and what we check'],
                'home.source_eyebrow' => ['Categories: label', 'text', 'What we source'],
                'home.source_title' => ['Categories: heading', 'text', 'Two things India does very well'],
                'home.source_text' => ['Categories: text', 'textarea', 'Agra and Kanpur for leather, Jaipur for hand block-printed cotton and home decor. We focus there, so we know the factories in person.'],
                'home.products_eyebrow' => ['Products: label', 'text', 'From our factories'],
                'home.products_title' => ['Products: heading', 'text', 'Recent products'],
                'home.why_eyebrow' => ['Why us: label', 'text', 'Why brands choose us'],
                'home.why_title' => ['Why us: heading', 'text', 'The four things that go wrong, handled'],
                'home.why1_title' => ['Why us 1: title', 'text', 'Traders pretending to be factories'],
                'home.why1_text' => ['Why us 1: text', 'textarea', 'Our team visits every factory, checks its GST and export registration, and scores it out of 10. Only 7+ gets the Verified badge.'],
                'home.why2_title' => ['Why us 2: title', 'text', 'Bulk order not matching the sample'],
                'home.why2_text' => ['Why us 2: text', 'textarea', 'The approved sample is photographed and measured. A pre-shipment inspection checks the bulk order against it.'],
                'home.why3_title' => ['Why us 3: title', 'text', 'Surprise duty and fees'],
                'home.why3_text' => ['Why us 3: text', 'textarea', 'Every quote shows US duty, customs fees, freight and our fee per unit. No surprises at the port.'],
                'home.why4_title' => ['Why us 4: title', 'text', 'Nobody answers'],
                'home.why4_text' => ['Why us 4: text', 'textarea', 'We work US business hours and send a written update on every order every week until it is delivered.'],
                'home.calc_title' => ['Calculator band: heading', 'text', 'Is India cheaper for your product?'],
                'home.calc_text' => ['Calculator band: text', 'textarea', "Put in your factory price and see the landed cost per unit from India and from China, with today's US duty, customs fees and freight."],
                'home.calc_cta' => ['Calculator band: button', 'text', 'Open the calculator'],
                'home.factory_title' => ['Factory band: heading', 'text', 'Indian manufacturer?'],
                'home.factory_text' => ['Factory band: text', 'textarea', 'Join free and receive real orders from US brands. We visit, verify and handle the buyer.'],
                'home.factory_cta' => ['Factory band: button', 'text', 'Register your factory'],
                'home.faq_title' => ['FAQ heading (questions are under FAQs)', 'text', 'Questions brands ask'],
            ]],
            'how' => ['label' => 'How it works page', 'fields' => [
                'seo.how.title' => ['Search title', 'text', 'How it works, fees and payment terms'],
                'seo.how.description' => ['Search description', 'textarea', 'How HeadFord Sourcing works: free factory quotes in 3-5 days, sample checks, 30/70 payment to the factory, pre-shipment inspection and weekly updates.'],
                'how.eyebrow' => ['Label', 'text', 'How it works'],
                'how.title' => ['Heading', 'text', 'One team from factory floor to your US warehouse'],
                'how.intro' => ['Intro', 'textarea', 'You deal with one US company. We deal with the factory, the inspection and the paperwork.'],
                'how.steps' => ['Steps (one per line: Title | text)', 'lines', "Sourcing request | You share product, quantity, target landed price, photos. Free.\nFactory quotes in 3-5 business days | Options from visited factories, each with FOB price, MOQ, production time and the full US landed cost per unit.\nSample | You pay the sample and courier cost. We check it against your spec and record it as the approved sample.\nOrder and 30% advance | You pay the factory directly. We start production follow-up.\nPre-shipment inspection | Our team checks the finished goods by random sampling (AQL), with photos and video.\nBalance 70%, then shipping | You pay the balance only after the inspection passes. Goods ship; your customs broker clears them.\nWeekly updates until delivery | A written update on your order every week, in US business hours."],
                'how.fees_title' => ['Fees heading', 'text', 'Fees'],
                'how.fees_note' => ['Note under the fees table', 'textarea', 'Minimum bulk order: ${min_order} at factory price. We take no commission from factories, so our only interest is your order going well.'],
                'how.checks_title' => ['Checks heading', 'text', 'What we check at the factory'],
                'how.check1_title' => ['Check card 1: title', 'text', 'Before listing a factory'],
                'how.check1_text' => ['Check card 1: text', 'textarea', 'Site visit, real factory vs trader, GST and export registration, capacity and MOQ, quality control, working conditions. Scored out of 10; 7+ gets the Verified badge.'],
                'how.check2_title' => ['Check card 2: title', 'text', 'Before your goods ship'],
                'how.check2_text' => ['Check card 2: text', 'textarea', 'Quantity, packing and carton marks, "Made in India" labels, match against the approved sample, function and measurements, defects by AQL. Photo and video report.'],
                'how.band_title' => ['Bottom band: heading', 'text', 'Ready to compare quotes?'],
                'how.band_text' => ['Bottom band: text', 'text', 'Free to ask. You decide only after you see the landed cost.'],
                'how.band_cta' => ['Bottom band: button', 'text', 'Send a sourcing request'],
            ]],
            'catalog' => ['label' => 'Products, factories and calculator pages', 'fields' => [
                'seo.products.title' => ['Products: search title', 'text', 'Products from verified Indian factories'],
                'seo.products.description' => ['Products: search description', 'textarea', 'Leather bags, wallets, belts and block-print home textiles from verified Indian factories. FOB prices in USD, MOQs and US landed cost on request.'],
                'products.eyebrow' => ['Products: label', 'text', 'Catalog'],
                'products.title' => ['Products: heading', 'text', 'Products from our factories'],
                'products.intro' => ['Products: intro', 'textarea', 'Factory (FOB India) prices in USD. Click "Get a quote" for your exact spec and the full US landed cost.'],
                'seo.factories.title' => ['Factories: search title', 'text', 'Verified Indian factories'],
                'seo.factories.description' => ['Factories: search description', 'textarea', 'Indian leather and home-textile factories visited and scored by our team on site, documents, quality and capacity. Only 7+ scores get Verified.'],
                'factories.eyebrow' => ['Factories: label', 'text', 'Our network'],
                'factories.title' => ['Factories: heading', 'text', 'Factories we work with'],
                'factories.intro' => ['Factories: intro', 'textarea', 'Every factory here was visited by our team and scored out of 10 on site, documents, quality and capacity. Names stay private until you place an order, so we can stand behind the quality and the timeline.'],
                'seo.calculator.title' => ['Calculator: search title', 'text', 'India vs China landed cost calculator'],
                'seo.calculator.description' => ['Calculator: search description', 'textarea', 'Compare the US landed cost of a product made in India and in China: factory price, freight, US duty with current tariffs, MPF, HMF and customs broker.'],
                'calculator.eyebrow' => ['Calculator: label', 'text', 'Free tool'],
                'calculator.title' => ['Calculator: heading', 'text', 'India vs China landed cost'],
                'calculator.intro' => ['Calculator: intro', 'textarea', "What one unit really costs at your US door, with today's duty and customs fees."],
                'calculator.cta' => ['Calculator: button under results', 'text', 'Get real quotes from Indian factories'],
                'calculator.disclaimer' => ['Calculator: disclaimer', 'textarea', 'An estimate, not a customs ruling. US Customs and Border Protection decides the final duty at entry.'],
            ]],
            'rules' => ['label' => 'US import rules page', 'fields' => [
                'seo.rules.title' => ['Search title', 'text', 'US import rules: Indian leather and textiles'],
                'seo.rules.description' => ['Search description', 'textarea', 'US import rules for leather goods and home textiles from India: importer of record, customs bond, MPF and HMF fees, origin and fiber labels.'],
                'rules.eyebrow' => ['Label', 'text', 'US import rules'],
                'rules.title' => ['Heading', 'text', 'What US Customs expects'],
                'rules.intro' => ['Intro', 'textarea', 'A short guide for the categories we source. Your customs broker confirms the exact HTS code and duty for each product.'],
                'rules.card1_title' => ['Card 1: title', 'text', 'You are the importer'],
                'rules.card1_text' => ['Card 1: text', 'textarea', 'Your company is the importer of record. A licensed US customs broker files the entry. Most shipments over $2,500 need a formal entry and a customs bond.'],
                'rules.card2_title' => ['Card 2: title', 'text', 'Customs fees'],
                'rules.card2_text' => ['Card 2: text', 'textarea', 'Merchandise Processing Fee (a small % of value with a yearly minimum and maximum) on every formal entry, plus the Harbor Maintenance Fee on sea shipments. Our calculator includes both.'],
                'rules.card3_title' => ['Card 3: title', 'text', 'Labels'],
                'rules.card3_text' => ['Card 3: text', 'textarea', 'Every item must show the country of origin. Home textiles also need fiber content and an importer or RN number. We check labels at inspection.'],
                'rules.disclaimer' => ['Disclaimer', 'text', 'This page is general information, not legal or customs advice.'],
            ]],
            'contact' => ['label' => 'Contact and sign-up pages', 'fields' => [
                'seo.contact.title' => ['Contact: search title', 'text', 'Contact us'],
                'seo.contact.description' => ['Contact: search description', 'textarea', 'Talk to HeadFord Sourcing about making leather goods or home textiles in India. We reply within one US business day.'],
                'seo.register.title' => ['Buyer sign-up: search title', 'text', 'Get free quotes from Indian factories'],
                'seo.register.description' => ['Buyer sign-up: search description', 'textarea', 'Create a free account to send sourcing requests, compare factory quotes with the full US landed cost and track every order.'],
                'seo.supplier.title' => ['Factory sign-up: search title', 'text', 'Indian manufacturers: get US orders'],
                'seo.supplier.description' => ['Factory sign-up: search description', 'textarea', 'Indian leather and textile manufacturers: join free, get verified by our team and receive real orders from US brands. No commission.'],
                'contact.eyebrow' => ['Contact: label', 'text', 'Talk to us'],
                'contact.title' => ['Contact: heading', 'text', 'Planning a product run?'],
                'contact.intro' => ['Contact: intro', 'textarea', 'Tell us what you sell. We reply within one US business day.'],
                'contact.address' => ['Contact: address line', 'textarea', 'HeadFord Sourcing, a division of HeadFord Interactive, Milrose Lane, Monsey, NY 10952.'],
                'contact.thanks' => ['Contact: message after sending', 'text', 'Thanks! We reply within one US business day.'],
                'register.title' => ['Buyer sign-up: heading', 'text', 'Get quotes from verified Indian factories'],
                'register.intro' => ['Buyer sign-up: intro', 'textarea', 'Free account. Send sourcing requests, compare landed costs and track orders.'],
                'supplier.title' => ['Factory sign-up: heading', 'text', 'Get orders from US brands'],
                'supplier.intro' => ['Factory sign-up: intro', 'textarea', 'Free to join. No commission from you. Our team visits your factory, then you receive real buyer requests and send quotes in INR or USD.'],
            ]],
            'legal' => ['label' => 'Legal pages', 'fields' => [
                'legal.terms' => ['Buyer terms (changing this updates the terms version)', 'markdown', self::file('terms')],
                'legal.supplier_terms' => ['Supplier terms (changing this updates the terms version)', 'markdown', self::file('supplier-terms')],
                'legal.privacy' => ['Privacy policy', 'markdown', self::file('privacy')],
            ]],
            'seo' => ['label' => 'Google & social sharing', 'fields' => [
                'seo.share_image' => ['Picture shown when a page is shared on LinkedIn, WhatsApp, Facebook (1200x630 best; empty = built-in)', 'image', ''],
                'seo.google_verification' => ['Google Search Console code (only the code inside content="...")', 'text', ''],
                'seo.bing_verification' => ['Bing Webmaster code (only the code inside content="...")', 'text', ''],
                'seo.org_email' => ['Company email shown to Google', 'text', ''],
                'seo.org_phone' => ['Company phone shown to Google (e.g. +1-845-000-0000)', 'text', ''],
                'seo.org_street' => ['Street', 'text', 'Milrose Lane'],
                'seo.org_city' => ['City', 'text', 'Monsey'],
                'seo.org_region' => ['State', 'text', 'NY'],
                'seo.org_postal' => ['ZIP code', 'text', '10952'],
                'seo.org_same_as' => ['Your social profiles (one https:// link per line: LinkedIn, YouTube, Instagram)', 'lines', ''],
            ]],
            'emails' => ['label' => 'Emails sent by the site', 'fields' => [
                'email.verify_subject' => ['Confirm email: subject', 'text', 'Confirm your email for {site_name}'],
                'email.verify_line' => ['Confirm email: message', 'textarea', 'Please confirm your email address to activate your {site_name} account.'],
                'email.verify_button' => ['Confirm email: button', 'text', 'Confirm email'],
                'email.reset_subject' => ['Password reset: subject', 'text', 'Reset your {site_name} password'],
                'email.reset_line' => ['Password reset: message', 'textarea', 'We received a request to reset your password. The link works for 60 minutes. If you did not ask for this, ignore this email.'],
                'email.reset_button' => ['Password reset: button', 'text', 'Set a new password'],
                'email.signature' => ['Signature', 'text', 'The {site_name} team'],
                'email.enquiry_ack_subject' => ['Contact form auto-reply: subject', 'text', 'We got your message - {site_name}'],
                'email.enquiry_ack_line' => ['Contact form auto-reply: message', 'textarea', 'Thanks for writing to us. A real person from our team will reply within one US business day. If you are planning a product run, you can also send a free sourcing request at headfordsourcing.com/register and get factory quotes with the full US landed cost.'],
                'email.factory_nudge_subject' => ['New factory reminder (day 3 and 7): subject', 'text', 'Add your products to get US buyer requests - {site_name}'],
                'email.factory_nudge_line' => ['New factory reminder: message', 'textarea', 'Namaste! Thank you for registering your factory with {site_name}. US buyers choose factories by their products, so please add 3-5 of your best products with clear photos and FOB prices. After that our team will check your documents and plan a factory visit. Add products here:'],
            ]],
            'blog' => ['label' => 'Blog page', 'fields' => [
                'seo.blog.title' => ['Search title', 'text', 'Sourcing guides for US brands'],
                'seo.blog.description' => ['Search description', 'textarea', 'Guides on making leather goods and home textiles in India: costs, duty, factories, samples and inspection.'],
                'blog.eyebrow' => ['Label', 'text', 'Guides'],
                'blog.title' => ['Heading', 'text', 'Sourcing from India, explained'],
                'blog.intro' => ['Intro', 'textarea', 'Practical guides on costs, US duty, factories, samples and inspection.'],
            ]],
        ];
    }

    public static function fields(): array
    {
        $all = [];
        foreach (self::groups() as $g) {
            foreach ($g['fields'] as $k => $f) {
                $all[$k] = ['label' => $f[0], 'type' => $f[1], 'default' => $f[2]];
            }
        }

        return $all;
    }

    // Legal defaults live in resources/content/*.md so they are easy to read.
    private static function file(string $name): string
    {
        $p = resource_path("content/{$name}.md");

        return is_file($p) ? file_get_contents($p) : '';
    }
}
