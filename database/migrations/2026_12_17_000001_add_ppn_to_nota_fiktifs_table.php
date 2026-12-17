<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasColumn('nota_fiktifs', 'ppn')) {
            Schema::table('nota_fiktifs', function (Blueprint $table) {
                $table->decimal('ppn', 15, 2)->default(0)->after('diskon');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('nota_fiktifs', 'ppn')) {
            Schema::table('nota_fiktifs', function (Blueprint $table) {
                $table->dropColumn('ppn');
            });
        }
    }
};
