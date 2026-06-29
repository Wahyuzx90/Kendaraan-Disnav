<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('nip')->nullable();
            $table->string('sk_number')->nullable();
            $table->date('assignment_date')->nullable();
            $table->string('sk_document_path')->nullable();
            $table->string('sk_file_name')->nullable();
            $table->string('position')->nullable();
            $table->string('unit')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('holder_id')->nullable()->constrained()->nullOnDelete();
            $table->string('asset_code')->unique();
            $table->string('brand_model');
            $table->string('category')->nullable();
            $table->string('police_number')->unique();
            $table->string('bpkb_number')->nullable();
            $table->string('chassis_number')->nullable();
            $table->string('engine_number')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('color')->nullable();
            $table->string('fuel_type')->nullable();
            $table->unsignedInteger('odometer')->default(0);
            $table->date('tax_due_date')->nullable();
            $table->date('plate_due_date')->nullable();
            $table->string('status')->default('Aktif');
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('tax_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->date('payment_date');
            $table->unsignedBigInteger('amount')->default(0);
            $table->string('payment_type')->default('Tahunan');
            $table->string('invoice_no')->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('status')->default('Lunas');
            $table->timestamps();
        });

        Schema::create('plate_renewals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->date('renewal_date');
            $table->date('new_plate_due_date');
            $table->string('invoice_no')->nullable();
            $table->unsignedBigInteger('cost')->default(0);
            $table->string('tnkb_document_path')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('file_type')->default('Lainnya');
            $table->date('upload_date')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('file_size')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->date('service_date');
            $table->unsignedInteger('odometer')->default(0);
            $table->string('workshop_name');
            $table->unsignedBigInteger('total_cost')->default(0);
            $table->string('before_photo_path')->nullable();
            $table->string('after_photo_path')->nullable();
            $table->string('invoice_document_path')->nullable();
            $table->string('receipt_document_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('service_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_service_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedBigInteger('price')->default(0);
            $table->timestamps();
        });

        Schema::create('service_labors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_service_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedBigInteger('price')->default(0);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('activity');
            $table->text('details')->nullable();
            $table->string('user_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('service_labors');
        Schema::dropIfExists('service_parts');
        Schema::dropIfExists('vehicle_services');
        Schema::dropIfExists('vehicle_documents');
        Schema::dropIfExists('plate_renewals');
        Schema::dropIfExists('tax_payments');
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('holders');
    }
};
