<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Organizations\Models\LabOrder;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

final readonly class LabReportSheet
{
    public const array DEFAULTS = ['show_letterhead' => true, 'top_space' => 45, 'bottom_space' => 20, 'footer' => ''];

    /** @return array{show_letterhead: bool, top_space: int, bottom_space: int, footer: string} */
    public static function settings(Organization $organization): array
    {
        return [...self::DEFAULTS, ...($organization->settings['lab_report'] ?? [])];
    }

    /** @param  Collection<int, LabOrder>  $orders */
    public function response(Organization $organization, Collection $orders, bool $onOwnPad = false): Response
    {
        $settings = self::settings($organization);

        return response()->view('organizations::lab-report', [
            'title' => $orders->map(fn (LabOrder $order): string => $order->name)->implode(', '),
            'letterhead' => $onOwnPad && ! $settings['show_letterhead'] ? null : $organization->receiptHead(),
            'settings' => $settings,
            'pages' => $orders->map($this->page(...))->all(),
        ], 200, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** @return array<string, mixed> */
    private function page(LabOrder $order): array
    {
        $report = $order->report;
        $bill = $order->bill;

        return [
            'name' => $order->name,
            'department' => $report->department?->label(),
            'released' => $report->isReleased(),
            'corrected' => filled($report->corrections),
            'about' => array_filter([
                'Patient' => $bill->patient_name,
                'Bill no.' => $bill->number(),
                'Age' => $bill->patient_age,
                'Billed' => $bill->created_at->format('d M Y, g:i A'),
                'Gender' => $bill->patient_gender === null ? null : ucfirst($bill->patient_gender),
                'Sample taken' => $report->sample === null ? null : $order->collected_at?->format('d M Y, g:i A'),
                'Referred by' => $bill->doctor_name ?? $bill->referred_by,
                'Reported' => $report->released_at?->format('d M Y, g:i A'),
                'Sample' => $report->sample,
            ]),
            'sections' => collect($report->results ?? [])->groupBy(fn (array $result): string => (string) $result['section'])->all(),
            'findings' => $report->findings,
            'impression' => $report->impression,
            'notes' => array_filter([$report->note, $order->labTest?->note]),
            'signatories' => array_map(fn (array $signatory): array => [...$signatory, 'image' => self::signature($signatory['signature_path'] ?? null)], $report->signatories ?? []),
        ];
    }

    public static function signature(?string $path): ?string
    {
        $bytes = $path === null ? null : Storage::disk('local')->get($path);

        return $bytes === null ? null : 'data:image/webp;base64,'.base64_encode($bytes);
    }
}
