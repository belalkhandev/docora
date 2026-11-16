<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('rx_templates')->orderBy('id')->each(function (object $template): void {
            $content = json_decode((string) $template->content, true);

            if (! is_array($content) || ! array_key_exists('history', $content)) {
                return;
            }

            unset($content['history']);

            DB::table('rx_templates')->where('id', $template->id)->update(['content' => json_encode($content)]);
        });
    }

    public function down(): void {}
};
