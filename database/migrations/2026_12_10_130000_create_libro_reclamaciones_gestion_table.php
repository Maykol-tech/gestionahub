<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seguimiento del Libro de Reclamaciones (superadmin): estado, respuesta y quién respondió.
 * Tabla nueva, una fila por hoja; no cambia libro_reclamaciones.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('libro_reclamaciones_gestion')) {
            return;
        }

        Schema::create('libro_reclamaciones_gestion', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('libro_reclamacion_id')->unique();
            $t->string('estado', 15)->default('pendiente'); // pendiente, en_proceso, respondido
            $t->text('respuesta')->nullable();
            $t->timestamp('respondido_at')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();

            $t->foreign('libro_reclamacion_id')->references('id')->on('libro_reclamaciones')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('libro_reclamaciones_gestion');
    }
};
