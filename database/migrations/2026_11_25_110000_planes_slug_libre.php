<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El identificador del plan era una lista fija (emprendedor, negocio, pro), así que el superadmin
 * no podía crear un cuarto plan. Lo pasa a texto libre. Los planes y datos que ya existen se quedan igual.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('planes_saas') || ! Schema::hasColumn('planes_saas', 'slug')) {
            return;
        }
        Schema::table('planes_saas', function (Blueprint $t) {
            $t->string('slug', 60)->change();
        });
    }

    public function down(): void
    {
        // No se vuelve a la lista fija para no perder planes nuevos.
    }
};
