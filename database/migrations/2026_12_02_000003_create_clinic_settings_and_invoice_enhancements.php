<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->timestamps();
        });

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                if (!Schema::hasColumn('invoices', 'subtotal_amount')) {
                    $table->decimal('subtotal_amount', 10, 2)->default(0)->after('amount');
                }
                if (!Schema::hasColumn('invoices', 'gst_rate')) {
                    $table->decimal('gst_rate', 5, 2)->default(18.00)->after('subtotal_amount');
                }
                if (!Schema::hasColumn('invoices', 'cgst_amount')) {
                    $table->decimal('cgst_amount', 10, 2)->default(0)->after('gst_rate');
                }
                if (!Schema::hasColumn('invoices', 'sgst_amount')) {
                    $table->decimal('sgst_amount', 10, 2)->default(0)->after('cgst_amount');
                }
                if (!Schema::hasColumn('invoices', 'igst_amount')) {
                    $table->decimal('igst_amount', 10, 2)->default(0)->after('sgst_amount');
                }
                if (!Schema::hasColumn('invoices', 'payment_mode')) {
                    $table->string('payment_mode', 50)->nullable()->after('status');
                }
                if (!Schema::hasColumn('invoices', 'razorpay_payment_link_id')) {
                    $table->string('razorpay_payment_link_id')->nullable()->after('payment_mode');
                }
                if (!Schema::hasColumn('invoices', 'razorpay_payment_link_url')) {
                    $table->string('razorpay_payment_link_url')->nullable()->after('razorpay_payment_link_id');
                }
                if (!Schema::hasColumn('invoices', 'razorpay_payment_id')) {
                    $table->string('razorpay_payment_id')->nullable()->after('razorpay_payment_link_url');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_settings');
    }
};
