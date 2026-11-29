<?php

declare(strict_types=1);

use App\Modules\Prescriptions\Models\RxSetting;
use App\Modules\Prescriptions\Models\RxTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array PAIRS = [
        [1, 14706, 'Tab. Napa 500 mg', 'Tablet Napa 500 mg'],
        [2, 70801, 'Tab. Napa Extend 665 mg', 'Tablet Napa Extend 665mg'],
        [3, 19403, 'Syp. Ace 120 mg/5 ml', 'Syrup Ace 120 mg/5 ml'],
        [4, 25615, 'Cap. Seclo 20 mg', 'Capsule Seclo 20mg'],
        [5, 26320, 'Cap. Losectil 20 mg', 'Capsule Losectil 20mg'],
        [6, 76410, 'Tab. Maxpro 20 mg', 'Tablet Maxpro 20mg'],
        [7, 716, 'Tab. Amdocal 5 mg', 'Tablet Amdocal 5 mg'],
        [8, 727, 'Tab. Amlovas 5 mg', 'Tablet Amlovas 5 mg'],
        [11, 1363, 'Tab. Tenoloc 50 mg', 'Tablet Tenoloc 50 mg'],
        [15, 16277, 'Tab. Rosuva 10 mg', 'Tablet Rosuva 10 mg'],
        [17, 71627, 'Tab. Ecosprin 75 mg', 'Tablet Ecosprin 75mg'],
        [25, 1620, 'Tab. Azithro 500 mg', 'Tablet Azithro 500 mg'],
        [26, 5262, 'Tab. Ciprocin 500 mg', 'Tablet Ciprocin 500 mg'],
        [27, 12431, 'Tab. Flagyl 400 mg', 'Tablet Flagyl 400 mg'],
        [31, 84867, 'Tab. Ceevit 250 mg', 'Tablet Ceevit 250MG'],
        [38, 9355, 'Tab. Lasix 40 mg', 'Tablet Lasix 40 mg'],
    ];

    public function up(): void
    {
        $renames = [];

        foreach (self::PAIRS as [$dropId, $keepId, $oldName, $newName]) {
            if ($this->merge($dropId, $keepId, $oldName, $newName)) {
                $renames[$oldName] = $newName;
            }
        }

        if ($renames !== []) {
            $this->rename($renames);
        }
    }

    public function down(): void {}

    private function merge(int $dropId, int $keepId, string $oldName, string $newName): bool
    {
        return DB::transaction(function () use ($dropId, $keepId, $oldName, $newName): bool {
            $shared = fn () => DB::table('drugs')->whereNull('doctor_id')->whereNull('organization_id');
            $drop = $shared()->where('id', $dropId)->where('display_name', $oldName)->first();
            $keep = $shared()->where('id', $keepId)->where('display_name', $newName)->first();

            if ($drop === null || $keep === null) {
                return false;
            }

            $classes = collect([...json_decode((string) $keep->classes, true), ...json_decode((string) $drop->classes, true)])
                ->unique(fn (string $class): string => mb_strtolower($class))
                ->values()
                ->all();

            DB::table('drugs')->where('id', $keepId)->update(['classes' => json_encode($classes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);

            foreach (['prescription_medicines', 'rx_history_medications'] as $table) {
                DB::table($table)->where('drug_id', $dropId)->update(['drug_id' => $keepId]);
            }

            DB::table('drugs')->where('id', $dropId)->delete();

            return true;
        });
    }

    private function rename(array $renames): void
    {
        $replace = function (mixed $value) use (&$replace, $renames): mixed {
            if (is_array($value)) {
                return array_map($replace, $value);
            }

            return is_string($value) ? ($renames[$value] ?? $value) : $value;
        };

        foreach ([[RxTemplate::class, 'content'], [RxSetting::class, 'presets']] as [$model, $column]) {
            $model::query()->eachById(function ($record) use ($column, $replace): void {
                $current = $record->getAttribute($column);

                if (! is_array($current)) {
                    return;
                }

                $next = $replace($current);

                if ($next !== $current) {
                    $record->update([$column => $next]);
                }
            });
        }

        foreach ($renames as $old => $new) {
            DB::table('rx_dosage_defaults')->where('medicine_name', $old)->update(['medicine_name' => $new]);
        }
    }
};
