<?php

use App\Models\EvaluationCycle;
use App\Models\Vendor;
use App\Support\CycleScheduler;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->actors = seedEvaluationActors();
});

test('a vendor without evaluation history can be deleted and the deletion is logged', function () {
    $vendor = Vendor::factory()->create();

    $this->actingAs($this->actors['vm'])->delete(route('vendors.destroy', $vendor))
        ->assertRedirect(route('vendors.index'))
        ->assertSessionHas('success');

    $this->assertModelMissing($vendor);
    $this->assertDatabaseHas('audit_logs', ['action' => 'DELETE', 'entity_name' => 'vendors', 'entity_id' => $vendor->id]);
});

test('a vendor with evaluation history cannot be deleted', function () {
    $vendor = Vendor::factory()->create();
    app(CycleScheduler::class)->generate($this->actors['vm'], Carbon::parse('2026-07-01'));
    expect(EvaluationCycle::query()->where('vendor_id', $vendor->id)->exists())->toBeTrue();

    $this->actingAs($this->actors['vm'])->delete(route('vendors.destroy', $vendor))
        ->assertRedirect(route('vendors.index'))
        ->assertSessionHas('error');

    $this->assertModelExists($vendor);
});

test('only vendor management can delete vendors', function () {
    $vendor = Vendor::factory()->create();

    $this->actingAs($this->actors['manager'])->delete(route('vendors.destroy', $vendor))->assertForbidden();

    $this->assertModelExists($vendor);
});
