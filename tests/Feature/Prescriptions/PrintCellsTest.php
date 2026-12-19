<?php

declare(strict_types=1);

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    Chamber::factory()->create(['doctor_id' => $doctor->id]);
    $this->actingAs($user);
    $this->print = $this->getJson('/dashboard/rx-api/settings')->assertOk()->json('data.print');
});

it('saves formatted header and footer columns and keeps their plain text', function (): void {
    $header = ['width' => 55, 'type' => 'text', 'align' => 'left', 'content' => "**{doctor_name}**\n\n{degrees}", 'html' => '<p><span style="color: #dc2626"><strong>{doctor_name}</strong></span></p><p></p><p>{degrees}</p>'];
    $footer = ['width' => 100, 'type' => 'text', 'content' => "Come back\n{signature}", 'html' => '<p>Come <u>back</u></p><p>{signature}</p>', 'align' => 'center'];

    $print = $this->putJson('/dashboard/rx-api/settings/print', [...$this->print, 'headerCells' => [$header, ['width' => 45, 'type' => 'barcode', 'content' => null]], 'footerCells' => [$footer]])
        ->assertOk()->json('data.print');

    expect($print['headerCells'][0])->toMatchArray(['width' => 55, 'align' => 'left', 'content' => $header['content']])
        ->and($print['headerCells'][0]['html'])->toContain('<span style="color:#dc2626;"><strong>{doctor_name}</strong></span>')
        ->and(substr_count($print['headerCells'][0]['html'], '<p>'))->toBe(3)
        ->and($print['headerCells'][1])->toMatchArray(['width' => 45, 'type' => 'barcode'])
        ->and($print['footerCells'][0]['html'])->toContain('<u>back</u>', '{signature}');
});

it('keeps headings, lists and alignment in a column', function (): void {
    $html = '<h1 style="text-align: center">{doctor_name}</h1><h3>Clinic</h3><ul><li><p style="text-align: right"><s>Old</s></p></li></ul><ol><li><p>One</p></li></ol>';

    $saved = $this->putJson('/dashboard/rx-api/settings/print', [...$this->print, 'headerCells' => [['width' => 100, 'content' => '{doctor_name}', 'html' => $html]]])
        ->assertOk()->json('data.print.headerCells.0.html');

    expect($saved)->toContain('<h1 style="text-align:center;">{doctor_name}</h1>', '<h3>Clinic</h3>', '<p style="text-align:right;">Old</p>', '<ul>', '<ol>');
});

it('strips everything but simple text formatting from a column', function (): void {
    $html = '<p onclick="x()"><span style="color: red; position: fixed; background: url(https://evil.test)">Hi</span></p><script>alert(1)</script><img src=x onerror=alert(2)><h4>Big</h4>';

    $saved = $this->putJson('/dashboard/rx-api/settings/print', [...$this->print, 'headerCells' => [['width' => 100, 'content' => 'Hi', 'html' => $html]]])
        ->assertOk()->json('data.print.headerCells.0.html');

    expect($saved)->toContain('Hi')->not->toContain('alert', 'onclick', 'position', 'url(', '<img', '<h4');
});

it('still accepts columns without formatting and rejects broken ones', function (): void {
    $this->putJson('/dashboard/rx-api/settings/print', [...$this->print, 'headerCells' => [['width' => 100, 'content' => '{doctor_name}']], 'footerCells' => []])
        ->assertOk()->assertJsonPath('data.print.headerCells.0.content', '{doctor_name}')->assertJsonPath('data.print.footerCells', []);

    $this->putJson('/dashboard/rx-api/settings/print', [...$this->print, 'headerCells' => [['width' => 300, 'type' => 'video']]])
        ->assertJsonValidationErrors(['headerCells.0.width', 'headerCells.0.type']);
});

it('saves a logo in a column and refuses anything that is not an embedded picture', function (): void {
    $save = fn (mixed $image, int $height = 20) => $this->putJson('/dashboard/rx-api/settings/print', [
        ...$this->print, 'headerCells' => [['width' => 100, 'type' => 'image', 'content' => null, 'align' => 'center', 'image' => $image, 'imageHeight' => $height]],
    ]);
    $logo = 'data:image/webp;base64,'.base64_encode(random_bytes(280000));

    $save($logo)->assertOk()->assertJsonPath('data.print.headerCells.0.image', $logo)->assertJsonPath('data.print.headerCells.0.imageHeight', 20);
    $save(null)->assertOk();

    foreach (['https://tracker.test/a.png', 'javascript:alert(1)', 'data:image/svg+xml;base64,PHN2Zz4=', 'data:text/html;base64,PHA+', $logo.str_repeat('A', 40000)] as $bad) {
        $save($bad)->assertJsonValidationErrors('headerCells.0.image');
    }

    $save($logo, 90)->assertJsonValidationErrors('headerCells.0.imageHeight');
});
