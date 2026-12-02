<?php

use App\Support\Zusatzplaetze;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'veranstaltungen';

    public function up(): void
    {
        Schema::table('sitzplaetze', function (Blueprint $table) {
            // '' = regulärer Platz, 'vorne'/'hinten' = Zusatzplatz (z. B. 1A / 17A)
            $table->string('zusatz', 10)->default('')->after('platz');
        });

        // Erst den neuen Schlüssel anlegen, dann den alten entfernen (der Fremdschlüssel braucht immer einen Index).
        Schema::table('sitzplaetze', function (Blueprint $table) {
            $table->unique(['prunksitzung_id', 'tisch', 'platz', 'zusatz'], 'sitzplaetze_platz_unique');
        });
        Schema::table('sitzplaetze', function (Blueprint $table) {
            $table->dropUnique(['prunksitzung_id', 'tisch', 'platz']);
        });

        $this->addZusatzplaetzeToExistingPlans();
    }

    public function down(): void
    {
        DB::connection('veranstaltungen')->table('sitzplaetze')->where('zusatz', '!=', '')->delete();

        Schema::table('sitzplaetze', function (Blueprint $table) {
            $table->unique(['prunksitzung_id', 'tisch', 'platz']);
        });
        Schema::table('sitzplaetze', function (Blueprint $table) {
            $table->dropUnique('sitzplaetze_platz_unique');
        });
        Schema::table('sitzplaetze', function (Blueprint $table) {
            $table->dropColumn('zusatz');
        });
    }

    private function addZusatzplaetzeToExistingPlans(): void
    {
        $db = DB::connection('veranstaltungen');
        $now = now();

        $db->table('sitzplaetze')->select('prunksitzung_id', 'tisch', 'platz')->get()
            ->groupBy('prunksitzung_id')
            ->each(function ($plaetze, $prunksitzungId) use ($db, $now) {
                $rows = array_map(fn (array $z) => $z + [
                    'prunksitzung_id' => $prunksitzungId,
                    'status' => 'aus',
                    'created_at' => $now,
                    'updated_at' => $now,
                ], Zusatzplaetze::fuer($plaetze->map(fn ($p) => ['tisch' => $p->tisch, 'platz' => $p->platz])));

                foreach (array_chunk($rows, 200) as $chunk) {
                    $db->table('sitzplaetze')->insert($chunk);
                }
            });
    }
};
