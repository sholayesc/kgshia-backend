<?php
// ═══════════════════════════════════════════
// database/migrations/2024_01_01_000001_create_kgshia_tables.php
// Run: php artisan migrate
// ═══════════════════════════════════════════

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Plans ──────────────────────────────────────────────
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('target');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_monthly')->nullable()->comment('kobo');
            $table->unsignedBigInteger('price_semester')->nullable()->comment('kobo');
            $table->unsignedBigInteger('price_annual')->comment('kobo');
            $table->string('currency', 3)->default('NGN');
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // ── Enrollees ─────────────────────────────────────────
        Schema::create('enrollees', function (Blueprint $table) {
            $table->id();
            $table->string('enrollee_id', 20)->unique()->index();
            $table->string('nin', 11)->unique()->index();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('phone', 15)->unique()->index();
            $table->string('email')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['M', 'F', 'OTHER'])->nullable();
            $table->string('address', 500)->nullable();
            $table->string('lga', 100)->index();
            $table->string('ministry')->nullable();
            $table->string('institution')->nullable();
            $table->enum('type', ['civil_servant', 'tiship', 'informal_sector'])->index();
            $table->enum('status', ['pending_payment', 'active', 'suspended', 'expired'])
                  ->default('pending_payment')->index();
            $table->foreignId('plan_id')->constrained('plans');
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        // ── Beneficiaries ─────────────────────────────────────
        Schema::create('beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollee_id')->constrained('enrollees')->cascadeOnDelete();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->enum('relationship', ['spouse', 'child', 'parent', 'sibling']);
            $table->date('date_of_birth')->nullable();
            $table->string('nin', 11)->nullable();
            $table->timestamps();
        });

        // ── Hospitals ─────────────────────────────────────────
        Schema::create('hospitals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('lga', 100)->index();
            $table->string('address');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->json('type')->nullable();      // ['general','maternity','specialist']
            $table->json('services')->nullable();
            $table->string('hours', 100)->nullable();
            $table->boolean('is_accredited')->default(true)->index();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->timestamp('accredited_at')->nullable();
            $table->timestamps();
        });

        // ── Claims ────────────────────────────────────────────
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_ref', 20)->unique()->index();
            $table->foreignId('enrollee_id')->constrained('enrollees');
            $table->foreignId('hospital_id')->constrained('hospitals');
            $table->date('date_of_service');
            $table->string('diagnosis', 500);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('amount')->comment('kobo');
            $table->enum('status', ['submitted', 'under_review', 'approved', 'rejected', 'paid'])
                  ->default('submitted')->index();
            $table->text('admin_notes')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('documents')->nullable();
            $table->timestamps();

            $table->index(['enrollee_id', 'status']);
        });

        // ── Transactions ──────────────────────────────────────
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollee_id')->constrained('enrollees');
            $table->unsignedBigInteger('amount')->comment('kobo');
            $table->string('currency', 3)->default('NGN');
            $table->string('reference', 100)->unique()->index();
            $table->string('paystack_id')->nullable();
            $table->enum('method', ['paystack_card', 'paystack_bank', 'ussd', 'bank_transfer'])->nullable();
            $table->enum('status', ['pending', 'success', 'failed', 'refunded'])->default('pending')->index();
            $table->json('metadata')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        // ── Admins ────────────────────────────────────────────
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['super_admin', 'admin', 'claims_officer', 'enrollment_officer', 'readonly'])
                  ->default('readonly');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        // ── Contact Messages ──────────────────────────────────
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 15);
            $table->string('email')->nullable();
            $table->string('subject');
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
        });

        // ── Audit Logs ────────────────────────────────────────
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('actor_id');
            $table->string('actor_type', 50);  // enrollee | admin | system
            $table->string('action', 100)->index();
            $table->string('resource', 100)->index();
            $table->string('resource_id')->nullable();
            $table->json('metadata')->nullable();
            $table->ipAddress('ip')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('admins');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('claims');
        Schema::dropIfExists('hospitals');
        Schema::dropIfExists('beneficiaries');
        Schema::dropIfExists('enrollees');
        Schema::dropIfExists('plans');
    }
};
