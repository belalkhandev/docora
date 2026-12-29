<?php

use App\Modules\Assistants\Http\Middleware\EnsureAssistantPermission;
use App\Modules\Auth\Http\Middleware\EndIdleAdminLogin;
use App\Modules\Auth\Http\Middleware\EnsureContactsVerified;
use App\Modules\Auth\Http\Middleware\EnsureRole;
use App\Modules\Billing\Http\Middleware\EnsureDoctorAccess;
use App\Modules\Desktop\Http\Middleware\RunAsDevice;
use App\Modules\Locale\Http\Middleware\SetLocale;
use App\Modules\Locale\Services\LocaleService;
use App\Modules\Organizations\Http\Middleware\EnsureOrgCapability;
use App\Modules\Organizations\Http\Middleware\EnsureOrgMember;
use App\Modules\Organizations\Http\Middleware\EnsureOrgPermission;
use App\Support\Http\Middleware\HandleInertiaRequests;
use App\Support\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
            'assistant.can' => EnsureAssistantPermission::class,
            'contacts.verified' => EnsureContactsVerified::class,
            'inertia' => HandleInertiaRequests::class,
            'doctor.access' => EnsureDoctorAccess::class,
            'org' => EnsureOrgMember::class,
            'org.can' => EnsureOrgPermission::class,
            'org.capability' => EnsureOrgCapability::class,
        ]);

        $middleware->statefulApi();

        $middleware->encryptCookies(except: ['mp_near', 'locale']);

        $middleware->web(append: [SetLocale::class, SecurityHeaders::class, RunAsDevice::class, EndIdleAdminLogin::class]);
        $middleware->api(prepend: [SetLocale::class], append: [SecurityHeaders::class, EndIdleAdminLogin::class]);
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: EndIdleAdminLogin::class);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*') ? route('admin.login') : locale_route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->role->homePath());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (NotFoundHttpException $exception, Request $request): void {
            app()->setLocale(app(LocaleService::class)->fromRequest($request));
        });

        $exceptions->render(fn (AuthenticationException $exception, Request $request): ?Response => $request->header('X-Inertia')
            ? Inertia::location($exception->redirectTo($request) ?? locale_route('login'))
            : null);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
