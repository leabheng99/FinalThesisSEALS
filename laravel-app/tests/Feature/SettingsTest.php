<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'school_name' => 'SS-ONE',
            'school_name_kh' => 'សាលា',
            'school_phone' => '081919139',
            'school_email' => null,
            'school_address' => 'Phnom Penh',
            'school_logo' => null,
            'exchange_rate' => 4070,
            'invoice_note' => 'ការបង់ប្រាក់រួច មិនអាចដកវិញបានទេ។',
            'invoice_note_en' => 'Payments are not refundable.',
        ], $overrides);
    }

    public function test_super_admin_can_save_settings_and_change_is_audited(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->putJson('/api/settings', $this->payload())
            ->assertOk()
            ->assertJsonPath('settings.school_phone', '081919139')
            ->assertJsonPath('settings.exchange_rate', '4070');

        // Settings have text keys: the key goes into the description, auditable_id stays a number (or null)
        $log = AuditLog::where('auditable_type', 'Setting')->where('description', 'like', '%[school_phone]%')->first();
        $this->assertNotNull($log);
        $this->assertNull($log->auditable_id);
    }

    public function test_settings_validation_and_permission(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->putJson('/api/settings', $this->payload(['school_name' => '', 'exchange_rate' => 0, 'school_logo' => 'data:text/html;base64,AAAA']))
            ->assertStatus(422)->assertJsonValidationErrors(['school_name', 'exchange_rate', 'school_logo']);

        Sanctum::actingAs(User::factory()->role('accountant')->create());
        $this->getJson('/api/settings')->assertOk();
        $this->putJson('/api/settings', $this->payload())->assertStatus(403);
    }
}
