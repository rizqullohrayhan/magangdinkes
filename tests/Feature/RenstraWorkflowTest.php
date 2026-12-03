<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\RenstraItem;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenstraWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_can_create_and_update_renstra_entries_with_audit_history(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $payload = $this->renstraPayload();

        $this->actingAs($admin)
            ->get(route('hr.master.renstra.index'))
            ->assertOk()
            ->assertSee('Kode program/kegiatan/subkegiatan')
            ->assertSee('Program/kegiatan/subkegiatan')
            ->assertSee('Indikator program/kegiatan/subkegiatan')
            ->assertDontSee('Target 2025')
            ->assertDontSee('Kondisi awal');

        $this->post(route('hr.master.renstra.store'), $payload)->assertRedirect();
        $item = RenstraItem::query()->where('code', $payload['code'])->firstOrFail();

        $this->assertDatabaseHas('renstra_items', [
            'id' => $item->id,
            'code' => $payload['code'],
            'program_name' => $payload['program_name'],
            'indicator' => $payload['indicator'],
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'table_name' => 'renstra_items',
            'record_id' => $item->id,
            'action' => 'created',
        ]);

        $this->put(route('hr.master.renstra.update', $item->id), [
            ...$payload,
            'program_name' => 'Program yang diperbarui',
        ])->assertRedirect();

        $this->assertDatabaseHas('renstra_items', [
            'id' => $item->id,
            'program_name' => 'Program yang diperbarui',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'table_name' => 'renstra_items',
            'record_id' => $item->id,
            'action' => 'updated',
        ]);

        $this->delete(route('hr.master.renstra.destroy', $item->id))->assertRedirect();

        $this->assertDatabaseHas('renstra_items', [
            'id' => $item->id,
            'is_active' => false,
        ]);
    }

    public function test_invalid_renstra_values_are_rejected_without_creating_a_record(): void
    {
        $admin = User::factory()->hrAdmin()->create();

        $this->from(route('hr.master.renstra.index'))
            ->actingAs($admin)
            ->post(route('hr.master.renstra.store'), [
                ...$this->renstraPayload(),
                'indicator' => '',
            ])
            ->assertSessionHasErrors('indicator');

        $this->assertDatabaseCount('renstra_items', 0);
    }

    public function test_only_hr_admin_can_open_the_renstra_master_page(): void
    {
        foreach ([
            User::factory()->supervisor()->create(),
            User::factory()->intern()->create(),
            User::factory()->executive()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->get(route('hr.master.renstra.index'))
                ->assertForbidden();
        }
    }

    public function test_supervisor_can_select_and_update_a_project_renstra_item(): void
    {
        $supervisor = Supervisor::factory()->create();
        $item = RenstraItem::factory()->create([
            'code' => '10203',
            'program_name' => 'Peningkatan Kapasitas Sumber Daya Manusia',
            'indicator' => 'Persentase tenaga kesehatan yang lulus uji kompetensi',
        ]);
        $replacementItem = RenstraItem::factory()->create([
            'program_name' => 'Peningkatan Mutu Pelayanan',
        ]);
        $inactiveItem = RenstraItem::factory()->create([
            'program_name' => 'Renstra nonaktif',
            'is_active' => false,
        ]);

        $this->actingAs($supervisor->user)
            ->get(route('sv.projects'))
            ->assertOk()
            ->assertSee('name="renstra_item_id"', false)
            ->assertSee('10203 · Peningkatan Kapasitas Sumber Daya Manusia')
            ->assertDontSee('Renstra nonaktif');

        $this->post(route('sv.projects.store'), [
            'name' => 'Project Terhubung Renstra',
            'status' => 'ongoing',
            'renstra_item_id' => $item->id,
        ])->assertRedirect();
        $project = Project::query()->where('name', 'Project Terhubung Renstra')->firstOrFail();

        $this->assertSame($item->id, $project->renstra_item_id);
        $this->get(route('sv.projects'))
            ->assertOk()
            ->assertSee('Renstra: 10203 · Peningkatan Kapasitas Sumber Daya Manusia · Persentase tenaga kesehatan yang lulus uji kompetensi');

        $this->actingAs(User::factory()->hrAdmin()->create())
            ->delete(route('hr.master.renstra.destroy', $item->id))
            ->assertRedirect();
        $this->actingAs($supervisor->user)
            ->get(route('sv.projects'))
            ->assertOk()
            ->assertSee('Nonaktif · 10203 · Peningkatan Kapasitas Sumber Daya Manusia · Persentase tenaga kesehatan yang lulus uji kompetensi');

        $this->put(route('sv.projects.update', $project), [
            'name' => $project->name,
            'status' => 'ongoing',
            'renstra_item_id' => $inactiveItem->id,
        ])->assertSessionHasErrors('renstra_item_id');

        $this->put(route('sv.projects.update', $project), [
            'name' => $project->name,
            'status' => 'ongoing',
            'renstra_item_id' => $item->id,
        ])->assertRedirect();

        $this->assertSame($item->id, $project->fresh()->renstra_item_id);

        $this->put(route('sv.projects.update', $project), [
            'name' => $project->name,
            'status' => 'ongoing',
            'renstra_item_id' => $replacementItem->id,
        ])->assertRedirect();

        $this->assertSame($replacementItem->id, $project->fresh()->renstra_item_id);
    }

    /**
     * @return array<string, int|string>
     */
    private function renstraPayload(): array
    {
        return [
            'code' => '10203',
            'program_name' => 'Program Peningkatan Kapasitas',
            'indicator' => 'Persentase tenaga kesehatan yang lulus uji kompetensi',
            'is_active' => 1,
        ];
    }
}
