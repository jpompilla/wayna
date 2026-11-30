<?php namespace Soroche\Wayna\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;
use Db;

class Migration1026 extends Migration
{
    public function up()
    {        
        
        Schema::table('soroche_wayna_reservas', function($table)
        {
            $table->date('fecha_reserva')->nullable();
            $table->decimal('comision_soles', 10, 2)->nullable();
        });
        
        Db::statement(<<<'SQL'
            UPDATE soroche_wayna_reservas r
            LEFT JOIN (
                SELECT 
                    pagable_id AS reserva_id, 
                    MIN(operacion_fecha) AS primer_pago
                FROM 
                    soroche_wayna_pagos
                WHERE 
                    pagable_type = 'Soroche\\Wayna\\Models\\Reserva'
                GROUP BY 
                    pagable_id
            ) p ON r.id = p.reserva_id
            SET r.fecha_reserva = p.primer_pago
        SQL);
    }

    public function down()
    {
        Schema::table('soroche_wayna_reservas', function($table)
        {
            $table->dropColumn('fecha_reserva');
            $table->dropColumn('comision_soles');
        });
    }
}