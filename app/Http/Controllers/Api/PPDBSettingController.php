<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePPDBBankAccountRequest;
use App\Http\Requests\UpdatePPDBBankAccountRequest;
use App\Http\Requests\UpdatePPDBSettingsRequest;
use App\Models\PPDBBankAccount;
use App\Models\PPDBSetting;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class PPDBSettingController extends Controller
{
    public function show()
    {
        return [
            'settings' => PPDBSetting::current(),
            'bank_accounts' => $this->bankAccounts(),
        ];
    }

    public function update(UpdatePPDBSettingsRequest $request)
    {
        $this->ensureAdminUtama($request);

        $settings = PPDBSetting::current();
        $old = $settings->toArray();
        $settings->update($request->validated());

        ActivityLogger::log('ppdb_settings.update', $request->user(), PPDBSetting::class, $settings->id, [
            'old' => $old,
            'new' => $settings->fresh()->toArray(),
        ]);

        return [
            'settings' => $settings->fresh(),
            'bank_accounts' => $this->bankAccounts(),
        ];
    }

    public function publicShow()
    {
        $settings = PPDBSetting::current();

        return [
            'offline_enabled' => $settings->offline_enabled,
            'payment_deadline_days' => $settings->payment_deadline_days,
            'payment_amount' => $settings->payment_amount,
            'bank_accounts' => PPDBBankAccount::query()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'bank_name', 'account_number', 'account_holder']),
        ];
    }

    public function storeBank(StorePPDBBankAccountRequest $request)
    {
        $this->ensureAdminUtama($request);

        $account = PPDBBankAccount::create($request->validated());

        ActivityLogger::log('ppdb_bank_account.create', $request->user(), PPDBBankAccount::class, $account->id, [
            'bank_name' => $account->bank_name,
            'account_number' => $account->account_number,
        ]);

        return response()->json($account, 201);
    }

    public function updateBank(UpdatePPDBBankAccountRequest $request, PPDBBankAccount $ppdbBankAccount)
    {
        $this->ensureAdminUtama($request);

        $old = $ppdbBankAccount->toArray();
        $ppdbBankAccount->update($request->validated());

        ActivityLogger::log('ppdb_bank_account.update', $request->user(), PPDBBankAccount::class, $ppdbBankAccount->id, [
            'old' => $old,
            'new' => $ppdbBankAccount->fresh()->toArray(),
        ]);

        return $ppdbBankAccount->fresh();
    }

    public function destroyBank(Request $request, PPDBBankAccount $ppdbBankAccount)
    {
        $this->ensureAdminUtama($request);

        ActivityLogger::log('ppdb_bank_account.delete', $request->user(), PPDBBankAccount::class, $ppdbBankAccount->id, [
            'bank_name' => $ppdbBankAccount->bank_name,
            'account_number' => $ppdbBankAccount->account_number,
        ]);

        $ppdbBankAccount->delete();

        return response()->noContent();
    }

    /**
     * @return Collection<int, PPDBBankAccount>
     */
    private function bankAccounts()
    {
        return PPDBBankAccount::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    private function ensureAdminUtama(Request $request): void
    {
        abort_unless($request->user()?->isAdminUtama(), 403, 'Hanya admin utama yang dapat mengubah pengaturan PPDB.');
    }
}
