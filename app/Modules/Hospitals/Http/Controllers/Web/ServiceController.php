<?php

declare(strict_types=1);

namespace App\Modules\Hospitals\Http\Controllers\Web;

use App\Modules\Hospitals\Services\HospitalService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class ServiceController extends Controller
{
    public function __construct(
        private readonly HospitalService $hospitals,
        private readonly SeoBuilder $seo,
    ) {}

    public function show(string $service): View
    {
        $config = config("docora.services.{$service}");

        abort_if($config === null, 404);

        $copy = ui("services.{$service}");
        $url = locale_route('services.show', $service);

        $this->seo
            ->title($copy['title'])
            ->description($copy['description'])
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => $copy['title'], 'url' => $url],
            ]);

        return view('hospitals::service', [
            'slug' => $service,
            'icon' => $config['icon'],
            'copy' => $copy,
            'filtered' => $config['department'] !== null,
            'hospitals' => $config['department'] === null ? [] : $this->hospitals->withDepartment($config['department']),
        ]);
    }
}
