<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_options', function (Blueprint $table) {
            $table->id();
            $table->string('group', 40);
            $table->string('label', 100);
            $table->string('label_si', 150)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['group', 'label']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('name_si', 150)->nullable();
        });

        $now = now();
        $rows = [
            ["categories", "Cinnamon sticks and quills", "\u{0D9A}\u{0DD4}\u{0DBB}\u{0DD4}\u{0DB3}\u{0DD4} \u{0DB4}\u{0DDC}\u{0DAD}\u{0DD4} \u{0DC3}\u{0DC4} \u{0D9A}\u{0DD4}\u{0DBB}\u{0DD4}\u{0DB3}\u{0DD4} \u{0D9A}\u{0DD6}\u{0DBB}\u{0DD4}", 10],
            ["categories", "Cinnamon powder", "\u{0D9A}\u{0DD4}\u{0DBB}\u{0DD4}\u{0DB3}\u{0DD4} \u{0D9A}\u{0DD4}\u{0DA9}\u{0DD4}", 20],
            ["categories", "Cinnamon tea", "\u{0D9A}\u{0DD4}\u{0DBB}\u{0DD4}\u{0DB3}\u{0DD4} \u{0DAD}\u{0DDA}", 30],
            ["categories", "Cinnamon oil and extracts", "\u{0D9A}\u{0DD4}\u{0DBB}\u{0DD4}\u{0DB3}\u{0DD4} \u{0DAD}\u{0DD9}\u{0DBD}\u{0DCA} \u{0DC3}\u{0DC4} \u{0DC3}\u{0DCF}\u{0DBB}", 40],
            ["categories", "Beauty and wellness (balm, perfume)", "\u{0DBB}\u{0DD6}\u{0DB4}\u{0DBD}\u{0DCF}\u{0DC0}\u{0DAB}\u{0DCA}\u{200D}\u{0DBA} \u{0DC3}\u{0DC4} \u{0DC3}\u{0DD4}\u{0DC0}\u{0DAD}\u{0DCF} (\u{0D86}\u{0DBD}\u{0DDA}\u{0DB4}\u{0DB1}, \u{0DC3}\u{0DD4}\u{0DC0}\u{0DB3} \u{0DC0}\u{0DD2}\u{0DBD}\u{0DC0}\u{0DD4}\u{0DB1}\u{0DCA})", 50],
            ["categories", "Full range", "\u{0DC3}\u{0DB8}\u{0DCA}\u{0DB4}\u{0DD6}\u{0DBB}\u{0DCA}\u{0DAB} \u{0DB4}\u{0DBB}\u{0DCF}\u{0DC3}\u{0DBA}", 60],
            ["brand_types", "Producer / grower", "\u{0DB1}\u{0DD2}\u{0DC2}\u{0DCA}\u{0DB4}\u{0DCF}\u{0DAF}\u{0D9A} / \u{0DC0}\u{0D9C}\u{0DCF}\u{0D9A}\u{0DBB}\u{0DD4}", 10],
            ["brand_types", "Manufacturer", "\u{0DB1}\u{0DD2}\u{0DC2}\u{0DCA}\u{0DB4}\u{0DCF}\u{0DAF}\u{0D9A}\u{0DBA}\u{0DCF}", 20],
            ["brand_types", "Exporter", "\u{0D85}\u{0DB4}\u{0DB1}\u{0DBA}\u{0DB1}\u{0D9A}\u{0DBB}\u{0DD4}", 30],
            ["brand_types", "Wholesaler / distributor", "\u{0DAD}\u{0DDC}\u{0D9C} \u{0DC0}\u{0DD9}\u{0DC5}\u{0DD9}\u{0DB1}\u{0DCA}\u{0DAF}\u{0DCF} / \u{0DB6}\u{0DD9}\u{0DAF}\u{0DCF}\u{0DC4}\u{0DBB}\u{0DD2}\u{0DB1}\u{0DCA}\u{0DB1}\u{0DCF}", 40],
            ["brand_types", "Retail brand", "\u{0DC3}\u{0DD2}\u{0DBD}\u{0DCA}\u{0DBD}\u{0DBB} \u{0DC3}\u{0DB1}\u{0DCA}\u{0DB1}\u{0DCF}\u{0DB8}\u{0DBA}", 50],
            ["business_types", "Individual / sole proprietor", "\u{0DB4}\u{0DD4}\u{0DAF}\u{0DCA}\u{0D9C}\u{0DBD}\u{0DD2}\u{0D9A} / \u{0DAD}\u{0DB1}\u{0DD2} \u{0DC4}\u{0DD2}\u{0DB8}\u{0DD2}\u{0D9A}\u{0DBB}\u{0DD4}", 10],
            ["business_types", "Partnership", "\u{0DC4}\u{0DC0}\u{0DD4}\u{0DBD}\u{0DCA}\u{0D9A}\u{0DCF}\u{0DBB}\u{0DD2}\u{0DAD}\u{0DCA}\u{0DC0}\u{0DBA}", 20],
            ["business_types", "Private limited company", "\u{0DB4}\u{0DD4}\u{0DAF}\u{0DCA}\u{0D9C}\u{0DBD}\u{0DD2}\u{0D9A} \u{0DC3}\u{0DD3}\u{0DB8}\u{0DCF}\u{0DC3}\u{0DC4}\u{0DD2}\u{0DAD} \u{0DC3}\u{0DB8}\u{0DCF}\u{0D9C}\u{0DB8}", 30],
            ["business_types", "Cooperative / society", "\u{0DC3}\u{0DB8}\u{0DD4}\u{0DB4}\u{0D9A}\u{0DCF}\u{0DBB} / \u{0DC3}\u{0DB8}\u{0DD2}\u{0DAD}\u{0DD2}\u{0DBA}", 40],
            ["business_types", "Other", "\u{0DC0}\u{0DD9}\u{0DB1}\u{0DAD}\u{0DCA}", 50],
            ["target_markets", "Sri Lanka", "\u{0DC1}\u{0DCA}\u{200D}\u{0DBB}\u{0DD3} \u{0DBD}\u{0D82}\u{0D9A}\u{0DCF}\u{0DC0}", 10],
            ["target_markets", "South Asia", "\u{0DAF}\u{0D9A}\u{0DD4}\u{0DAB}\u{0DD4} \u{0D86}\u{0DC3}\u{0DD2}\u{0DBA}\u{0DCF}\u{0DC0}", 20],
            ["target_markets", "Middle East", "\u{0DB8}\u{0DD0}\u{0DAF}\u{0DB4}\u{0DD9}\u{0DBB}\u{0DAF}\u{0DD2}\u{0D9C}", 30],
            ["target_markets", "Europe", "\u{0DBA}\u{0DD4}\u{0DBB}\u{0DDD}\u{0DB4}\u{0DBA}", 40],
            ["target_markets", "North America", "\u{0D8B}\u{0DAD}\u{0DD4}\u{0DBB}\u{0DD4} \u{0D87}\u{0DB8}\u{0DBB}\u{0DD2}\u{0D9A}\u{0DCF}\u{0DC0}", 50],
            ["target_markets", "Asia Pacific", "\u{0D86}\u{0DC3}\u{0DD2}\u{0DBA}\u{0DCF} \u{0DB4}\u{0DD0}\u{0DC3}\u{0DD2}\u{0DC6}\u{0DD2}\u{0D9A}\u{0DCA}", 60],
            ["target_markets", "Africa", "\u{0D85}\u{0DB4}\u{0DCA}\u{200D}\u{0DBB}\u{0DD2}\u{0D9A}\u{0DCF}\u{0DC0}", 70],
            ["target_markets", "Worldwide", "\u{0DBD}\u{0DDC}\u{0DC0} \u{0DB4}\u{0DD4}\u{0DBB}\u{0DCF}", 80],
            ["shipping_methods", "Courier (DHL, FedEx)", "\u{0D9A}\u{0DD4}\u{0DBB}\u{0DD2}\u{0DBA}\u{0DBB}\u{0DCA} (DHL, FedEx)", 10],
            ["shipping_methods", "Air freight", "\u{0D9C}\u{0DD4}\u{0DC0}\u{0DB1}\u{0DCA} \u{0DB7}\u{0DCF}\u{0DAB}\u{0DCA}\u{0DA9}", 20],
            ["shipping_methods", "Sea freight", "\u{0DB8}\u{0DD4}\u{0DC4}\u{0DD4}\u{0DAF}\u{0DD4} \u{0DB7}\u{0DCF}\u{0DAB}\u{0DCA}\u{0DA9}", 30],
            ["shipping_methods", "Postal service", "\u{0DAD}\u{0DD0}\u{0DB4}\u{0DD0}\u{0DBD}\u{0DCA} \u{0DC3}\u{0DDA}\u{0DC0}\u{0DCF}\u{0DC0}", 40],
            ["shipping_methods", "Local delivery (Sri Lanka)", "\u{0DAF}\u{0DDA}\u{0DC1}\u{0DD3}\u{0DBA} \u{0DB6}\u{0DD9}\u{0DAF}\u{0DCF}\u{0DC4}\u{0DD0}\u{0DBB}\u{0DD3}\u{0DB8} (\u{0DC1}\u{0DCA}\u{200D}\u{0DBB}\u{0DD3} \u{0DBD}\u{0D82}\u{0D9A}\u{0DCF}\u{0DC0})", 50],
            ["shipping_methods", "Customer pickup", "\u{0DB4}\u{0DCF}\u{0DBB}\u{0DD2}\u{0DB7}\u{0DDD}\u{0D9C}\u{0DD2}\u{0D9A}\u{0DBA}\u{0DCF} \u{0DC0}\u{0DD2}\u{0DC3}\u{0DD2}\u{0DB1}\u{0DCA} \u{0DBB}\u{0DD0}\u{0D9C}\u{0DD9}\u{0DB1} \u{0DBA}\u{0DCF}\u{0DB8}", 60],
            ["certifications", "Organic", "\u{0D89}\u{0DB1}\u{0DCA}\u{0DAF}\u{0DCA}\u{200D}\u{0DBB}\u{0DD3}\u{0DBA}", 10],
            ["certifications", "ISO 22000", null, 20],
            ["certifications", "HACCP", null, 30],
            ["certifications", "GMP", null, 40],
            ["certifications", "SLS (Sri Lanka Standards)", "SLS (\u{0DC1}\u{0DCA}\u{200D}\u{0DBB}\u{0DD3} \u{0DBD}\u{0D82}\u{0D9A}\u{0DCF} \u{0DB4}\u{0DCA}\u{200D}\u{0DBB}\u{0DB8}\u{0DD2}\u{0DAD}\u{0DD2})", 50],
            ["certifications", "Fairtrade", "\u{0DC3}\u{0DCF}\u{0DB0}\u{0DCF}\u{0DBB}\u{0DAB} \u{0DC0}\u{0DD9}\u{0DC5}\u{0DB3}\u{0DCF}\u{0DB8}", 60],
            ["certifications", "Halal", "\u{0DC4}\u{0DBD}\u{0DCF}\u{0DBD}\u{0DCA}", 70],
            ["certifications", "Kosher", "\u{0D9A}\u{0DDC}\u{0DC2}\u{0DBB}\u{0DCA}", 80],
            ["certifications", "Export Development Board", "\u{0D85}\u{0DB4}\u{0DB1}\u{0DBA}\u{0DB1} \u{0DC3}\u{0D82}\u{0DC0}\u{0DBB}\u{0DCA}\u{0DB0}\u{0DB1} \u{0DB8}\u{0DAB}\u{0DCA}\u{0DA9}\u{0DBD}\u{0DBA}", 90],
            ["certifications", "Other", "\u{0DC0}\u{0DD9}\u{0DB1}\u{0DAD}\u{0DCA}", 100],
        ];

        foreach ($rows as [$group, $label, $si, $order]) {
            DB::table('form_options')->insert([
                'group' => $group, 'label' => $label, 'label_si' => $si, 'sort_order' => $order,
                'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $names = [
            ["Cinnamon sticks", "\u{0D9A}\u{0DD4}\u{0DBB}\u{0DD4}\u{0DB3}\u{0DD4} \u{0DB4}\u{0DDC}\u{0DAD}\u{0DD4}"],
            ["Cinnamon powder", "\u{0D9A}\u{0DD4}\u{0DBB}\u{0DD4}\u{0DB3}\u{0DD4} \u{0D9A}\u{0DD4}\u{0DA9}\u{0DD4}"],
            ["Cinnamon tea", "\u{0D9A}\u{0DD4}\u{0DBB}\u{0DD4}\u{0DB3}\u{0DD4} \u{0DAD}\u{0DDA}"],
            ["Cinnamon oil", "\u{0D9A}\u{0DD4}\u{0DBB}\u{0DD4}\u{0DB3}\u{0DD4} \u{0DAD}\u{0DD9}\u{0DBD}\u{0DCA}"],
            ["Cinnamon balm", "\u{0D9A}\u{0DD4}\u{0DBB}\u{0DD4}\u{0DB3}\u{0DD4} \u{0D86}\u{0DBD}\u{0DDA}\u{0DB4}\u{0DB1}"],
            ["Cinnamon perfume", "\u{0D9A}\u{0DD4}\u{0DBB}\u{0DD4}\u{0DB3}\u{0DD4} \u{0DC3}\u{0DD4}\u{0DC0}\u{0DB3} \u{0DC0}\u{0DD2}\u{0DBD}\u{0DC0}\u{0DD4}\u{0DB1}\u{0DCA}"],
            ["Cinnamon Soaps", "\u{0D9A}\u{0DD4}\u{0DBB}\u{0DD4}\u{0DB3}\u{0DD4} \u{0DC3}\u{0DB6}\u{0DB1}\u{0DCA}"],
        ];

        foreach ($names as [$name, $si]) {
            DB::table('categories')->where('name', $name)->update(['name_si' => $si]);
        }
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('name_si');
        });

        Schema::dropIfExists('form_options');
    }
};