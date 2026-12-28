<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventFlowTest extends TestCase
{
    use RefreshDatabase;

    private function event(User $owner, array $changes = []): Event
    {
        $event = new Event([
            'title' => 'Oficina de fotografia', 'description' => str_repeat('Descrição do evento. ', 3),
            'category' => 'Cultura', 'city' => 'Curitiba', 'location' => 'Centro',
            'starts_at' => now()->addDays(5), 'ends_at' => now()->addDays(5)->addHours(2),
            'capacity' => 10, 'status' => 'published', 'color' => 'blue', ...$changes,
        ]);
        $event->user_id = $owner->id;
        $event->save();

        return $event;
    }

    public function test_visitor_can_create_account_and_publish_event(): void
    {
        $this->postJson('/app-api/register', [
            'name' => 'Pessoa Teste', 'email' => 'pessoa@example.test',
            'password' => 'senha-de-teste', 'password_confirmation' => 'senha-de-teste',
        ])->assertCreated();

        $this->postJson('/app-api/events', [
            'title' => 'Roda de conversa', 'description' => str_repeat('Descrição do evento. ', 3),
            'category' => 'Comunidade', 'city' => 'São Paulo', 'location' => 'Centro',
            'starts_at' => now()->addDay()->toISOString(), 'ends_at' => now()->addDays(2)->toISOString(),
            'capacity' => 20, 'status' => 'published', 'color' => 'violet',
        ])->assertCreated();

        $this->getJson('/app-api/events?q=roda')->assertOk()->assertJsonPath('total', 1);
    }

    public function test_registration_respects_duplicates_and_capacity(): void
    {
        $event = $this->event(User::factory()->create(), ['capacity' => 1]);

        $this->actingAs(User::factory()->create());
        $this->postJson("/app-api/events/{$event->id}/registrations")->assertCreated();
        $this->postJson("/app-api/events/{$event->id}/registrations")->assertUnprocessable();

        $this->actingAs(User::factory()->create());
        $this->postJson("/app-api/events/{$event->id}/registrations")->assertUnprocessable();
    }

    public function test_only_the_organizer_can_check_in_and_only_once(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $event = $this->event($owner);
        $code = $this->actingAs($guest)->postJson("/app-api/events/{$event->id}/registrations")->json('code');

        $this->postJson("/app-api/events/{$event->id}/checkin", ['code' => $code])->assertForbidden();
        $this->getJson("/app-api/events/{$event->id}/attendees")->assertForbidden();

        $this->actingAs($owner);
        $this->postJson("/app-api/events/{$event->id}/checkin", ['code' => $code])->assertOk();
        $this->postJson("/app-api/events/{$event->id}/checkin", ['code' => $code])->assertUnprocessable();
    }

    public function test_saved_events_can_be_listed_by_id(): void
    {
        $owner = User::factory()->create();
        $saved = $this->event($owner);
        $this->event($owner);

        $this->getJson("/app-api/events?ids={$saved->id}")->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/app-api/events?ids=abc')->assertUnprocessable();
    }

    public function test_drafts_are_hidden_from_other_people(): void
    {
        $event = $this->event(User::factory()->create(), ['status' => 'draft']);

        $this->getJson("/app-api/events/{$event->id}")->assertNotFound();
        $this->getJson('/app-api/events')->assertOk()->assertJsonPath('total', 0);
    }
}
