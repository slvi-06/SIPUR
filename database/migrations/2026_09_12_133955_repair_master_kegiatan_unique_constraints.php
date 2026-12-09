<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | KEGIATANS
        |--------------------------------------------------------------------------
        |
        | Hapus UNIQUE lama:
        |   (kode_rekening)
        |
        | Buat UNIQUE baru:
        |   (kode_rekening, nama_kegiatan)
        |
        */

        $this->dropUniqueByColumns(
            'kegiatans',
            ['kode_rekening']
        );

        if (!$this->uniqueExists(
            'kegiatans',
            ['kode_rekening', 'nama_kegiatan']
        )) {
            Schema::table('kegiatans', function (Blueprint $table) {
                $table->unique(
                    ['kode_rekening', 'nama_kegiatan'],
                    'kegiatans_kode_nama_unique'
                );
            });
        }


        /*
        |--------------------------------------------------------------------------
        | SUB KEGIATANS
        |--------------------------------------------------------------------------
        |
        | Hapus UNIQUE lama:
        |   (kegiatan_id, kode)
        |
        | Buat UNIQUE baru:
        |   (kegiatan_id, bagian_id, kode)
        |
        */

        $this->dropUniqueByColumns(
            'sub_kegiatans',
            ['kegiatan_id', 'kode']
        );

        if (!$this->uniqueExists(
            'sub_kegiatans',
            ['kegiatan_id', 'bagian_id', 'kode']
        )) {
            Schema::table('sub_kegiatans', function (Blueprint $table) {
                $table->unique(
                    ['kegiatan_id', 'bagian_id', 'kode'],
                    'sub_kegiatans_kegiatan_bagian_kode_unique'
                );
            });
        }
    }


    public function down(): void
    {
        /*
        |--------------------------------------------------------------------------
        | SUB KEGIATANS - KEMBALIKAN
        |--------------------------------------------------------------------------
        */

        $this->dropUniqueByColumns(
            'sub_kegiatans',
            ['kegiatan_id', 'bagian_id', 'kode']
        );

        if (!$this->uniqueExists(
            'sub_kegiatans',
            ['kegiatan_id', 'kode']
        )) {
            Schema::table('sub_kegiatans', function (Blueprint $table) {
                $table->unique(
                    ['kegiatan_id', 'kode'],
                    'sub_kegiatans_kegiatan_id_kode_unique'
                );
            });
        }


        /*
        |--------------------------------------------------------------------------
        | KEGIATANS - KEMBALIKAN
        |--------------------------------------------------------------------------
        */

        $this->dropUniqueByColumns(
            'kegiatans',
            ['kode_rekening', 'nama_kegiatan']
        );

        if (!$this->uniqueExists(
            'kegiatans',
            ['kode_rekening']
        )) {
            Schema::table('kegiatans', function (Blueprint $table) {
                $table->unique(
                    'kode_rekening',
                    'kegiatans_kode_rekening_unique'
                );
            });
        }
    }


    /**
     * Ambil seluruh UNIQUE index dan cek kolomnya.
     *
     * Menggunakan SHOW INDEX agar kompatibel dengan MySQL
     * tanpa bergantung pada nama property hasil information_schema.
     */
    private function getUniqueIndexes(string $table): array
    {
        $rows = DB::select(
            'SHOW INDEX FROM `' . str_replace('`', '``', $table) . '`'
        );

        $indexes = [];

        foreach ($rows as $row) {
            /*
             * SHOW INDEX MySQL biasanya menghasilkan:
             *
             * Key_name
             * Column_name
             * Seq_in_index
             * Non_unique
             */

            $keyName = $row->Key_name ?? null;
            $columnName = $row->Column_name ?? null;
            $seq = $row->Seq_in_index ?? null;
            $nonUnique = $row->Non_unique ?? null;

            if (!$keyName || !$columnName) {
                continue;
            }

            /*
             * PRIMARY bukan UNIQUE index yang ingin kita ubah.
             */
            if ($keyName === 'PRIMARY') {
                continue;
            }

            /*
             * Non_unique = 0 berarti UNIQUE.
             */
            if ((int) $nonUnique !== 0) {
                continue;
            }

            if (!isset($indexes[$keyName])) {
                $indexes[$keyName] = [];
            }

            $indexes[$keyName][] = [
                'seq' => (int) $seq,
                'column' => $columnName,
            ];
        }

        /*
         * Urutkan kolom berdasarkan Seq_in_index.
         */
        foreach ($indexes as $keyName => &$columns) {
            usort($columns, function ($a, $b) {
                return $a['seq'] <=> $b['seq'];
            });

            $columns = array_column($columns, 'column');
        }

        unset($columns);

        return $indexes;
    }


    /**
     * Apakah UNIQUE dengan kombinasi kolom tertentu sudah ada?
     */
    private function uniqueExists(
        string $table,
        array $columns
    ): bool {
        $target = array_values($columns);

        foreach ($this->getUniqueIndexes($table) as $indexColumns) {
            if ($indexColumns === $target) {
                return true;
            }
        }

        return false;
    }


    /**
     * Hapus UNIQUE berdasarkan kombinasi kolom,
     * bukan berdasarkan nama index.
     */
    private function dropUniqueByColumns(
        string $table,
        array $columns
    ): void {
        $target = array_values($columns);

        foreach ($this->getUniqueIndexes($table) as $keyName => $indexColumns) {

            if ($indexColumns !== $target) {
                continue;
            }

            DB::statement(
                'ALTER TABLE `' .
                str_replace('`', '``', $table) .
                '` DROP INDEX `' .
                str_replace('`', '``', $keyName) .
                '`'
            );
        }
    }
};