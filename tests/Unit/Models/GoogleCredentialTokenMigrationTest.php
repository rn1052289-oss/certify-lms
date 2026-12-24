<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\GoogleCredential;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * 平文で保存済みの Google トークンを暗号化するマイグレーションのテスト。
 */
class GoogleCredentialTokenMigrationTest extends TestCase
{
    use RefreshDatabase;

    private Migration $migration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->migration = require database_path('migrations/2026_11_13_000000_encrypt_google_credential_tokens.php');
    }

    public function test_plain_tokens_are_encrypted_and_encrypted_tokens_are_not_double_encrypted(): void
    {
        $plain = $this->insertRawCredential('plain-access', 'plain-refresh');
        $encrypted = $this->insertRawCredential(Crypt::encryptString('enc-access'), Crypt::encryptString('enc-refresh'));

        $this->migration->up();
        // 再実行しても二重に暗号化しない
        $this->migration->up();

        $this->assertSame('plain-access', GoogleCredential::query()->findOrFail($plain)->access_token);
        $this->assertSame('plain-refresh', GoogleCredential::query()->findOrFail($plain)->refresh_token);
        $this->assertSame('enc-access', GoogleCredential::query()->findOrFail($encrypted)->access_token);
        $this->assertSame('enc-refresh', GoogleCredential::query()->findOrFail($encrypted)->refresh_token);
        $this->assertNotSame('plain-access', DB::table('google_credentials')->where('id', $plain)->value('access_token'));
    }

    public function test_down_restores_plain_tokens(): void
    {
        $id = $this->insertRawCredential('plain-access', 'plain-refresh');

        $this->migration->up();
        $this->migration->down();

        $row = DB::table('google_credentials')->where('id', $id)->first();
        $this->assertSame('plain-access', $row->access_token);
        $this->assertSame('plain-refresh', $row->refresh_token);
    }

    private function insertRawCredential(string $accessToken, string $refreshToken): string
    {
        $id = (string) Str::ulid();

        DB::table('google_credentials')->insert([
            'id' => $id,
            'user_id' => User::factory()->coach()->create()->id,
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_at' => now()->addHour(),
            'calendar_id' => 'primary',
            'connected_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }
}
