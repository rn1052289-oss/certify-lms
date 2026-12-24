<?php

declare(strict_types=1);

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * 平文で保存されていた Google の OAuth トークンを暗号化する。
 *
 * GoogleCredential の encrypted キャストと同じ Crypt::encryptString を使う。
 * 既に復号できる値(暗号化済み)はそのままにするため、再実行しても二重に暗号化しない。
 */
return new class extends Migration
{
    private const TOKEN_COLUMNS = ['access_token', 'refresh_token'];

    public function up(): void
    {
        $this->convert(function (string $value): ?string {
            return $this->isEncrypted($value) ? null : Crypt::encryptString($value);
        });
    }

    public function down(): void
    {
        $this->convert(function (string $value): ?string {
            return $this->isEncrypted($value) ? Crypt::decryptString($value) : null;
        });
    }

    /**
     * @param callable(string): ?string $transform 変換後の値。変換不要なら null
     */
    private function convert(callable $transform): void
    {
        DB::table('google_credentials')
            ->select(['id', ...self::TOKEN_COLUMNS])
            ->orderBy('id')
            ->chunkById(100, function ($credentials) use ($transform): void {
                foreach ($credentials as $credential) {
                    $changes = [];

                    foreach (self::TOKEN_COLUMNS as $column) {
                        $value = $credential->{$column};

                        if (! is_string($value) || $value === '') {
                            continue;
                        }

                        $converted = $transform($value);

                        if ($converted !== null) {
                            $changes[$column] = $converted;
                        }
                    }

                    if ($changes !== []) {
                        DB::table('google_credentials')->where('id', $credential->id)->update($changes);
                    }
                }
            });
    }

    private function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }
};
