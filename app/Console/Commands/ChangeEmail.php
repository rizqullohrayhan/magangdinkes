<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\EmailChangeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Emergency interactive recovery for privileged accounts only. */
class ChangeEmail extends Command
{
    protected $signature = 'user:change-email {id} {email} {--reason=}';

    protected $description = 'Ganti email SDMK atau pimpinan dengan konfirmasi dan audit';

    /**
     * Fail closed for invalid input, unattended execution or a collision.
     *
     * @param  EmailChangeService  $service
     * @return int
     */
    public function handle(EmailChangeService $service): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        $reason = trim((string) $this->option('reason'));
        $user = User::find($this->argument('id'));
        if (! $user || ! in_array($user->role->value, ['hr_admin', 'executive'], true) || Validator::make(compact('email', 'reason'), ['email' => 'required|email|max:255', 'reason' => 'required|min:10|max:1000'])->fails()) {
            $this->error('Periksa akun SDMK/pimpinan, email dan alasan minimal 10 karakter.');

            return self::FAILURE;
        }
        if (! $this->confirm("Ganti email akun #{$user->id} menjadi {$email}?")) {
            return self::FAILURE;
        }
        try {
            $service->console($user, $email, $reason);
        } catch (ValidationException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info('Email diubah. Tautan pengaturan kata sandi dikirim.');

        return self::SUCCESS;
    }
}
