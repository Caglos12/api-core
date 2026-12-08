<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 80);
            $table->string('last_name', 120)->comment('Apellidos (paterno y materno)');
            $table->char('curp', 18)->unique();
            $table->string('rfc', 13)->unique();
            $table->date('birth_date');
            $table->string('position', 120)->comment('Puesto');
            $table->string('address', 500);
            $table->string('personal_email')->nullable();
            $table->string('institutional_email')->unique();
            $table->string('phone', 10);
            $table->string('emergency_contact_name', 150);
            $table->string('emergency_contact_phone', 10);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['last_name', 'first_name']);
            $table->index('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
