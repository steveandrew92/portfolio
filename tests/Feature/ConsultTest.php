<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConsultTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function brief(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rina Putri',
            'email' => 'rina@example.com',
            'notes' => 'We sell skincare.',
            'answers' => [
                ['q' => 'Project', 'a' => 'Online store'],
                ['q' => 'Products', 'a' => '20–100'],
                ['q' => 'Budget', 'a' => 'Rp 3–7 million'],
            ],
        ], $overrides);
    }

    public function test_home_has_the_ask_chat(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Ask me anything')
            ->assertSee(route('consult.store'), false);
    }

    public function test_brief_is_saved(): void
    {
        $this->postJson('/consult', $this->brief())
            ->assertOk()
            ->assertJson(['ok' => true]);

        $files = Storage::disk('local')->files('leads');
        $this->assertCount(1, $files);

        $lead = json_decode(Storage::disk('local')->get($files[0]), true);
        $this->assertSame('Rina Putri', $lead['name']);
        $this->assertSame('rina@example.com', $lead['email']);
        $this->assertSame('Online store', $lead['answers'][0]['a']);
    }

    public function test_name_and_email_are_required(): void
    {
        $this->postJson('/consult', $this->brief(['name' => '', 'email' => 'not-an-email']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);

        $this->assertCount(0, Storage::disk('local')->files('leads'));
    }

    public function test_bots_filling_the_hidden_field_are_rejected(): void
    {
        $this->postJson('/consult', $this->brief(['website' => 'spam.example']))
            ->assertUnprocessable();

        $this->assertCount(0, Storage::disk('local')->files('leads'));
    }
}
