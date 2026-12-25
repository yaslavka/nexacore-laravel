<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-service data archive: an optional ZIP uploaded in the admin panel
 * that is attached to the payment receipt e-mail after a successful
 * payment for that service.
 *
 *  - zip_path: storage path on the `local` disk (storage/app/private);
 *  - zip_name: original file name as uploaded (shown as the attachment
 *    name in the e-mail; Filament stores it via storeFileNamesIn()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('zip_path')->nullable()->after('deliverables');
            $table->string('zip_name')->nullable()->after('zip_path');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            foreach (['zip_path', 'zip_name'] as $column) {
                if (Schema::hasColumn('services', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
