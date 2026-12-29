<?php

declare(strict_types=1);

use AlizHarb\ForgePulse\Livewire\WorkflowBuilder;
use AlizHarb\ForgePulse\Models\Workflow;
use AlizHarb\ForgePulse\Models\WorkflowStep;

beforeEach(function () {
    config()->set('forgepulse.permissions.enabled', false);
});

function builderFor(Workflow $workflow): WorkflowBuilder
{
    $component = app(WorkflowBuilder::class);
    $component->workflow = $workflow;

    return $component;
}

it('connects two steps in the same workflow', function () {
    $workflow = Workflow::factory()->create();
    $parent = WorkflowStep::factory()->create(['workflow_id' => $workflow->id]);
    $child = WorkflowStep::factory()->create(['workflow_id' => $workflow->id, 'parent_step_id' => null]);

    builderFor($workflow)->connectSteps($parent->id, $child->id);

    expect($child->fresh()->parent_step_id)->toBe($parent->id);
});

it('disconnects a step from its parent', function () {
    $workflow = Workflow::factory()->create();
    $parent = WorkflowStep::factory()->create(['workflow_id' => $workflow->id]);
    $child = WorkflowStep::factory()->create(['workflow_id' => $workflow->id, 'parent_step_id' => $parent->id]);

    builderFor($workflow)->disconnectStep($child->id);

    expect($child->fresh()->parent_step_id)->toBeNull();
});

it('prevents connecting a step to itself', function () {
    $workflow = Workflow::factory()->create();
    $step = WorkflowStep::factory()->create(['workflow_id' => $workflow->id, 'parent_step_id' => null]);

    builderFor($workflow)->connectSteps($step->id, $step->id);

    expect($step->fresh()->parent_step_id)->toBeNull();
});

it('prevents duplicate parent connections', function () {
    $workflow = Workflow::factory()->create();
    $parent = WorkflowStep::factory()->create(['workflow_id' => $workflow->id]);
    $child = WorkflowStep::factory()->create(['workflow_id' => $workflow->id, 'parent_step_id' => $parent->id]);

    builderFor($workflow)->connectSteps($parent->id, $child->id);

    expect($child->fresh()->parent_step_id)->toBe($parent->id);
});

it('prevents cyclic connections', function () {
    $workflow = Workflow::factory()->create();
    $stepA = WorkflowStep::factory()->create(['workflow_id' => $workflow->id, 'parent_step_id' => null]);
    $stepB = WorkflowStep::factory()->create(['workflow_id' => $workflow->id, 'parent_step_id' => $stepA->id]);

    builderFor($workflow)->connectSteps($stepB->id, $stepA->id);

    expect($stepA->fresh()->parent_step_id)->toBeNull();
});
