<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use App\Models\Beneficiary;
use App\Models\User;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReencryptDataTest extends TestCase
{
    use RefreshDatabase;

    private string $oldKeyFile;

    private string $newKey;

    protected function setUp(): void
    {
        parent::setUp();

        $oldKey           = (string) config('app.key');
        $this->newKey     = 'base64:' . base64_encode(random_bytes(32));
        $this->oldKeyFile = (string) tempnam(sys_get_temp_dir(), 'key');

        file_put_contents($this->oldKeyFile, $oldKey . "\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->oldKeyFile);

        parent::tearDown();
    }

    public function test_moves_data_and_code_hashes_to_the_new_key(): void
    {
        $servant     = User::factory()->create(['role' => 'servant', 'personal_code' => 'ABCD2345']);
        $beneficiary = Beneficiary::factory()->create(['medical_notes' => 'ملاحظة طبية']);
        DB::table('beneficiaries')->where('id', $beneficiary->id)->update(['doctor_name' => 'plain legacy']);

        $this->switchToNewKey();

        $this->artisan('security:reencrypt', ['--old-key-file' => $this->oldKeyFile])->assertSuccessful();

        // Readable with the new key alone.
        $onlyNew = new Encrypter((string) base64_decode(substr($this->newKey, 7)), (string) config('app.cipher'));
        $row     = DB::table('beneficiaries')->find($beneficiary->id);

        $this->assertSame('ملاحظة طبية', $onlyNew->decryptString($row->medical_notes));
        $this->assertSame('plain legacy', $onlyNew->decryptString($row->doctor_name));
        $this->assertSame('ABCD2345', $servant->fresh()->personal_code);
        $this->assertSame(User::hashPersonalCode('ABCD2345'), $servant->fresh()->personal_code_hash);
    }

    public function test_dry_run_writes_nothing(): void
    {
        $servant = User::factory()->create(['role' => 'servant', 'personal_code' => 'ABCD2345']);
        $before  = DB::table('users')->where('id', $servant->id)->value('personal_code');

        $this->switchToNewKey();

        $this->artisan('security:reencrypt', ['--old-key-file' => $this->oldKeyFile, '--dry-run' => true])
            ->assertSuccessful();

        $this->assertSame($before, DB::table('users')->where('id', $servant->id)->value('personal_code'));
    }

    public function test_an_unreadable_value_rolls_everything_back(): void
    {
        $servant = User::factory()->create(['role' => 'servant', 'personal_code' => 'ABCD2345']);
        $before  = DB::table('users')->where('id', $servant->id)->value('personal_code');

        $stranger    = new Encrypter(random_bytes(32), (string) config('app.cipher'));
        $beneficiary = Beneficiary::factory()->create();
        DB::table('beneficiaries')->where('id', $beneficiary->id)
            ->update(['medical_notes' => $stranger->encryptString('x')]);

        $this->switchToNewKey();

        $this->artisan('security:reencrypt', ['--old-key-file' => $this->oldKeyFile])->assertFailed();

        $this->assertSame($before, DB::table('users')->where('id', $servant->id)->value('personal_code'));
    }

    private function switchToNewKey(): void
    {
        config(['app.key' => $this->newKey]);
        app()->forgetInstance('encrypter');
        Crypt::clearResolvedInstance('encrypter');
    }
}
