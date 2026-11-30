<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->uuid('client_request_id')->nullable()->unique();
            $table->string('request_hash', 64)->nullable();
        });

        Schema::table('custom_orders', function (Blueprint $table): void {
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category_slug', 40)->nullable();
            $table->string('inquiry_type', 30)->default('custom');
            $table->string('sample_image')->nullable();
            $table->uuid('client_request_id')->nullable()->unique();
            $table->string('request_hash', 64)->nullable();
        });

        Schema::table('feedback', function (Blueprint $table): void {
            $table->string('category_slug', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique(['client_request_id']);
            $table->dropColumn(['client_request_id', 'request_hash']);
        });

        Schema::table('custom_orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropUnique(['client_request_id']);
            $table->dropColumn(['category_slug', 'inquiry_type', 'sample_image', 'client_request_id', 'request_hash']);
        });

        Schema::table('feedback', function (Blueprint $table): void {
            $table->dropColumn('category_slug');
        });
    }
};
