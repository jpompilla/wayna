<?php namespace Soroche\Wayna\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class Migration1025 extends Migration
{
    public function up()
    {
        Schema::table('backend_users', function($table)
        {
            $table->text('calificacion')->nullable();
            $table->text('calculo')->nullable();
        });
    }

    public function down()
    {
        Schema::table('backend_users', function($table)
        {
            $table->dropColumn('calificacion');
            $table->dropColumn('calculo');
        });
    }
}