<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\TelegramBotNodecheckController;
use Tests\TestCase;

class TelegramBotNodecheckTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        config(['telegram.link_internal_api_token' => 'test-internal-token']);
        $this->file = storage_path(TelegramBotNodecheckController::REQUEST_FILE);
        @unlink($this->file);
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    public function test_request_puts_marker_once(): void
    {
        $h = ['Authorization' => 'Bearer test-internal-token'];

        $this->postJson('/api/internal/telegram/bot/nodecheck', ['telegram_user_id' => 7], $h)
            ->assertOk()->assertJsonPath('already', false);
        $this->assertFileExists($this->file);

        $this->postJson('/api/internal/telegram/bot/nodecheck', ['telegram_user_id' => 7], $h)
            ->assertOk()->assertJsonPath('already', true);
    }

    public function test_request_requires_internal_token(): void
    {
        $this->postJson('/api/internal/telegram/bot/nodecheck', [])->assertForbidden();
        $this->assertFileDoesNotExist($this->file);
    }
}
