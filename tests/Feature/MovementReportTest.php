<?php

use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\Responsible;
use App\Models\User;
use App\Support\XlsxWorkbook;
use Inertia\Testing\AssertableInertia as Assert;

test('date filters use calendar days in lima', function () {
    $this->travelTo('2026-03-11 04:59:59');
    $lastSecondOfTheTenth = AssetMovement::factory()->create();
    $this->travelTo('2026-03-11 05:00:00');
    AssetMovement::factory()->create();
    $this->travelTo('2026-03-10 04:59:59');
    AssetMovement::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('reports.movements', ['date_from' => '2026-03-10', 'date_to' => '2026-03-10']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/Movements')
            ->has('movements.data', 1)
            ->where('movements.data.0.id', $lastSecondOfTheTenth->id));
});

test('blank dates default to the current month in lima', function (array $query, string $from, string $to) {
    $this->travelTo('2026-04-01 04:30:00');

    $this->actingAs(User::factory()->create())
        ->get(route('reports.movements', $query))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.date_from', $from)
            ->where('filters.date_to', $to));
})->with([
    'no dates' => [[], '2026-03-01', '2026-03-31'],
    'empty dates' => [['date_from' => '', 'date_to' => ''], '2026-03-01', '2026-03-31'],
    'only the initial date' => [['date_from' => '2026-01-15'], '2026-01-15', '2026-03-31'],
    'only the final date' => [['date_to' => '2026-02-10'], '2026-02-01', '2026-02-10'],
]);

test('the default dates also limit the report and its export', function () {
    $this->travelTo('2026-02-15 12:00:00');
    AssetMovement::factory()->create();
    $this->travelTo('2026-03-15 12:00:00');
    $current = AssetMovement::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('reports.movements'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('movements.data', 1)
            ->where('movements.data.0.id', $current->id));

    $response = $this->actingAs($user)->get(route('reports.movements.export'))->assertOk();
    $rows = app(XlsxWorkbook::class)->read($response->baseResponse->getFile()->getPathname());

    expect($rows)->toHaveCount(2)
        ->and($rows[1][2])->toBe($current->asset->code);
});

test('an invalid final date is rejected', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('reports.movements', ['date_to' => 'abc']))
        ->assertSessionHasErrors('date_to');
});

test('the branch filter matches origin and destination', function () {
    $asset = Asset::factory()->create();
    AssetMovement::factory()->for($asset)->create(['to_branch_id' => null, 'from_branch_id' => $asset->branch_id]);
    AssetMovement::factory()->for($asset)->create();
    AssetMovement::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('reports.movements', ['branch_id' => $asset->branch_id]))
        ->assertInertia(fn (Assert $page) => $page->has('movements.data', 2));
});

test('the final date cannot precede the initial date', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('reports.movements', ['date_from' => '2026-03-10', 'date_to' => '2026-03-09']))
        ->assertSessionHasErrors(['date_to' => 'La fecha final no puede ser anterior a la inicial.']);
});

test('the export contains the filtered movements in lima time', function () {
    $this->travelTo('2026-03-11 04:30:00');
    $movement = AssetMovement::factory()->create();
    AssetMovement::factory()->create();

    $response = $this->actingAs(User::factory()->create())
        ->get(route('reports.movements.export', ['user_id' => $movement->user_id]))
        ->assertDownload('movimientos.xlsx');

    $rows = app(XlsxWorkbook::class)->read($response->baseResponse->getFile()->getPathname());
    expect($rows)->toHaveCount(2)
        ->and($rows[1][0])->toBe('10/03/2026 23:30')
        ->and($rows[1][2])->toBe($movement->asset->code);
});

test('a custody document lists only the selected assets of the responsible', function () {
    $responsible = Responsible::factory()->create();
    $selected = Asset::factory()->assigned($responsible)->create();
    Asset::factory()->assigned($responsible)->create();

    $this->actingAs(User::factory()->consulta()->create())
        ->get(route('responsibles.custody-document', [$responsible, 'type' => 'entrega', 'assets' => [$selected->id]]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('print/Custody')
            ->has('assets', 1)
            ->where('assets.0.id', $selected->id));
});

test('a custody document rejects assets held by someone else', function () {
    $responsible = Responsible::factory()->create();
    $foreign = Asset::factory()->assigned()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('responsibles.custody-document', [$responsible, 'type' => 'entrega', 'assets' => [$foreign->id]]))
        ->assertSessionHasErrors('assets.0');
});
