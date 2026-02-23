<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('password', 120)->nullable();
            $table->string('mx', 256)->nullable();
            $table->boolean('enable')->default(true);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('firstname')->nullable();
            $table->string('lastname')->nullable();
            $table->string('firstname_location')->nullable();
            $table->string('lastname_location')->nullable();
            $table->string('email')->nullable();
            $table->string('vat', 128)->nullable();
            $table->string('locale', 8)->nullable();
            $table->string('adress1')->nullable();
            $table->string('adress2')->nullable();
            $table->string('adress3')->nullable();
            $table->string('zip')->nullable();
            $table->string('city')->nullable();
            $table->string('country', 5)->nullable();
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('firstname')->nullable();
            $table->string('lastname')->nullable();
            $table->string('vat', 128)->nullable();
            $table->string('adress1')->nullable();
            $table->string('adress2')->nullable();
            $table->string('adress3')->nullable();
            $table->string('zip')->nullable();
            $table->string('city')->nullable();
            $table->string('country', 5)->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('location_id')->nullable();
            $table->datetime('created');
            $table->date('term')->nullable();
            $table->decimal('total', 10, 2)->nullable();
            $table->decimal('total_with_discount', 10, 2)->nullable();
            $table->decimal('discount', 10, 2)->nullable();
            $table->text('discount_comment')->nullable();
            $table->string('discount_type', 2)->nullable();
            $table->string('reference', 25)->nullable();
            $table->integer('invoice_number')->nullable();
            $table->date('paiement')->nullable();
            $table->string('reference_paiement', 50)->nullable();
            $table->integer('status')->default(0);
            $table->timestamps();

            $table->index('status');
            $table->index('invoice_number');
        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->smallInteger('quantity')->nullable();
            $table->decimal('tax_rate', 10, 2)->default(0.21);
            $table->timestamps();
        });

        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->cascadeOnDelete();
            $table->datetime('created');
            $table->integer('type');
            $table->timestamps();
        });

        Schema::create('erases', function (Blueprint $table) {
            $table->id();
            $table->datetime('created');
            $table->integer('type');
            $table->integer('number');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erases');
        Schema::dropIfExists('reminders');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('companies');
    }
};
