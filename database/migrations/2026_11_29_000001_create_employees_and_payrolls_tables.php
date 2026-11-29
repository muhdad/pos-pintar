<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('outlet_id')->index();
            $table->string('name', 150);
            $table->string('position', 100)->default('Staf');
            $table->string('phone', 30)->nullable();
            $table->decimal('daily_rate', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('outlet_id')->references('id')->on('outlets')->cascadeOnDelete();
        });

        Schema::create('employee_payrolls', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('outlet_id')->index();
            $table->uuid('employee_id')->index();
            $table->string('period_month', 7)->index(); // Format YYYY-MM
            $table->decimal('daily_rate', 15, 2)->default(0);
            $table->decimal('days_worked', 5, 1)->default(0);
            $table->decimal('bonus', 15, 2)->default(0);
            $table->decimal('deduction', 15, 2)->default(0);
            $table->decimal('total_salary', 15, 2)->default(0);
            $table->string('status', 20)->default('UNPAID'); // UNPAID, PAID
            $table->timestamp('paid_at')->nullable();
            $table->string('cashflow_id', 36)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('outlet_id')->references('id')->on('outlets')->cascadeOnDelete();
            $table->foreign('employee_id')->references('id')->on('employees')->cascadeOnDelete();
            $table->unique(['employee_id', 'period_month']);
        });

        Schema::create('employee_attendances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('employee_id')->index();
            $table->uuid('outlet_id')->index();
            $table->date('work_date')->index();
            $table->string('status', 20)->default('PRESENT'); // PRESENT, HALF_DAY, ABSENT
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->foreign('employee_id')->references('id')->on('employees')->cascadeOnDelete();
            $table->foreign('outlet_id')->references('id')->on('outlets')->cascadeOnDelete();
            $table->unique(['employee_id', 'work_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_attendances');
        Schema::dropIfExists('employee_payrolls');
        Schema::dropIfExists('employees');
    }
};
