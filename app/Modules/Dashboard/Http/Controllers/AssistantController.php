<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Assistants\Data\AssistantInputData;
use App\Modules\Assistants\Services\AssistantService;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Doctors\Support\DoctorScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class AssistantController extends Controller
{
    public function __construct(private readonly AssistantService $assistants) {}

    public function index(DoctorScope $scope, ChamberService $chambers): Response
    {
        return Inertia::render('Dashboard/Assistants/Index', [
            'assistants' => $this->assistants->list($scope),
            'chambers' => $chambers->list($scope->doctorId),
        ]);
    }

    public function store(AssistantInputData $data, DoctorScope $scope): RedirectResponse
    {
        $this->assistants->create($scope, $data);

        return back()->with('success', __('dashboard::messages.assistant_saved'));
    }

    public function update(int $id, AssistantInputData $data, DoctorScope $scope): RedirectResponse
    {
        $this->assistants->update($scope, $id, $data);

        return back()->with('success', __('dashboard::messages.assistant_saved'));
    }

    public function destroy(int $id, DoctorScope $scope): RedirectResponse
    {
        $this->assistants->delete($scope, $id);

        return back()->with('success', __('dashboard::messages.assistant_deleted'));
    }
}
