<?php

use App\Enums\AssignmentStatus;
use App\Enums\Department;
use App\Models\AssessmentItem;
use App\Models\Vendor;
use App\Support\CycleScheduler;
use App\Support\EvaluationWorkflow;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->actors = seedEvaluationActors();
    $this->workflow = app(EvaluationWorkflow::class);
});

test('engineering assesses trade vendors', function () {
    $cycle = createOpenCycle($this->actors, Vendor::factory()->trade()->create());

    expect($cycle->assignments->pluck('department')->all())
        ->toEqualCanonicalizing([Department::Finance, Department::Engineering, Department::Procurement, Department::VendorManagement])
        ->and($cycle->assignments->firstWhere('department', Department::Engineering)->assessor_id)
        ->toBe($this->actors['assessors']['Engineering']->id);
});

test('general affair assesses the engineering items of non-trade vendors', function () {
    $cycle = createOpenCycle($this->actors, Vendor::factory()->nonTrade()->create());
    $generalAffair = $cycle->assignments->firstWhere('department', Department::GeneralAffair);
    $engineeringItemIds = AssessmentItem::query()->where('assessor_department', Department::Engineering->value)->pluck('id')->sort()->values();

    expect($cycle->assignments->pluck('department')->all())
        ->toEqualCanonicalizing([Department::Finance, Department::GeneralAffair, Department::Procurement, Department::VendorManagement])
        ->and($generalAffair->assessor_id)->toBe($this->actors['assessors']['General_Affair']->id)
        ->and($this->workflow->itemsFor($generalAffair)->pluck('id')->sort()->values()->all())->toBe($engineeringItemIds->all());
});

test('a non-trade evaluation is complete once general affair submits alongside the other assessors', function () {
    $cycle = submitAllScores(createOpenCycle($this->actors, Vendor::factory()->nonTrade()->create()), fn () => 3);

    expect($cycle->evaluation->is_complete)->toBeTrue()
        ->and((float) $cycle->evaluation->total_weighted_score)->toBe(3.0);
});

test('general affair users can open and submit their assigned form', function () {
    $cycle = createOpenCycle($this->actors, Vendor::factory()->nonTrade()->create());
    $assignment = $cycle->assignments->firstWhere('department', Department::GeneralAffair);
    $user = $this->actors['assessors']['General_Affair'];
    $scores = $this->workflow->itemsFor($assignment)->mapWithKeys(fn ($item) => [$item->id => ['score' => 4]])->all();

    $this->actingAs($user)->get(route('assessments.index'))->assertOk()->assertSee($cycle->vendor->name);
    $this->actingAs($user)->get(route('assessments.edit', $assignment))->assertOk()->assertSee('General Affair');
    $this->actingAs($user)
        ->put(route('assessments.update', $assignment), ['scores' => $scores, 'action' => 'submit'])
        ->assertRedirect(route('assessments.index'));

    expect($assignment->refresh()->status)->toBe(AssignmentStatus::Submitted);
});

test('engineering assessors cannot fill the general affair form of a non-trade vendor', function () {
    $cycle = createOpenCycle($this->actors, Vendor::factory()->nonTrade()->create());
    $assignment = $cycle->assignments->firstWhere('department', Department::GeneralAffair);

    $this->actingAs($this->actors['assessors']['Engineering'])
        ->put(route('assessments.update', $assignment), ['action' => 'draft'])
        ->assertForbidden();
});

test('the VM specialist assigns a general affair assessor when creating a non-trade cycle', function () {
    $vendor = Vendor::factory()->nonTrade()->create();

    $this->actingAs($this->actors['vm'])->get(route('cycles.create'))
        ->assertOk()
        ->assertSee('assessors[General_Affair]', false)
        ->assertSee($this->actors['assessors']['General_Affair']->full_name);

    $this->actingAs($this->actors['vm'])->post(route('cycles.store'), [
        'vendor_id' => $vendor->id,
        'cycle_type' => 'Semester',
        'start_date' => now()->toDateString(),
        'sla_days' => 14,
        'assessors' => [
            'Finance' => $this->actors['assessors']['Finance']->id,
            'General_Affair' => $this->actors['assessors']['General_Affair']->id,
            'Procurement' => $this->actors['assessors']['Procurement']->id,
            'Vendor_Management' => $this->actors['vm']->id,
        ],
        'send_now' => '1',
    ])->assertRedirect();

    expect($vendor->evaluationCycles()->firstOrFail()->assignments()->where('department', Department::GeneralAffair->value)->exists())->toBeTrue();
});

test('default assessors include general affair', function () {
    expect(CycleScheduler::defaultAssessors())
        ->toHaveKey('General_Affair', $this->actors['assessors']['General_Affair']->id);
});
