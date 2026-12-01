<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PPDBRegistration;
use App\Services\ActivityLogger;
use App\Services\PPDBArchiveService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PPDBArchiveController extends Controller
{
    public function __construct(private readonly PPDBArchiveService $archives) {}

    public function download(Request $request, PPDBRegistration $ppdbRegistration)
    {
        $path = $this->archives->build(collect([$ppdbRegistration]), false);

        ActivityLogger::log('ppdb_registration.zip_download', $request->user(), PPDBRegistration::class, $ppdbRegistration->id, [
            'registration_number' => $ppdbRegistration->registration_number,
        ]);

        return response()
            ->download($path, $this->archives->zipFileName($ppdbRegistration))
            ->deleteFileAfterSend(true);
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'ids' => 'nullable|array',
            'ids.*' => 'integer|exists:p_p_d_b_registrations,id',
            'wave_id' => 'nullable|integer|exists:p_p_d_b_waves,id',
            'status' => 'nullable|in:pending,diterima,ditolak,cadangan',
            'payment_status' => 'nullable|in:belum_bayar,menunggu_verifikasi,lunas,ditolak',
            'source' => 'nullable|in:online,offline',
            'jenjang' => 'nullable|in:lanjut,sma,smp,salafiyah',
            'search' => 'nullable|string|max:100',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        $limit = (int) config('ppdb.zip_max_registrations', 100);

        $ids = array_values(array_filter($data['ids'] ?? []));
        if ($ids !== []) {
            $query = PPDBRegistration::query()->whereIn('id', $ids);
        } else {
            $query = $this->applyFilters(PPDBRegistration::query(), $data);
        }

        $count = (clone $query)->count();

        if ($count === 0) {
            throw ValidationException::withMessages([
                'ids' => 'Tidak ada pendaftar yang dapat diunduh. Pilih pendaftar atau sesuaikan filter.',
            ]);
        }

        if ($count > $limit) {
            throw ValidationException::withMessages([
                'ids' => "Maksimal {$limit} pendaftar per unduhan ZIP. Saat ini terpilih/terfilter {$count} pendaftar; pilih lebih sedikit atau persempit filter.",
            ]);
        }

        $registrations = $query
            ->with(['documents', 'payment', 'wave:id,name'])
            ->orderBy('registration_number')
            ->get();

        $path = $this->archives->build($registrations, true);

        ActivityLogger::log('ppdb_registration.zip_download_bulk', $request->user(), PPDBRegistration::class, null, [
            'count' => $registrations->count(),
            'ids' => $registrations->pluck('id')->all(),
        ]);

        return response()
            ->download($path, $this->archives->bulkZipFileName())
            ->deleteFileAfterSend(true);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<PPDBRegistration>
     */
    private function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['wave_id'] ?? null, fn (Builder $q, $value) => $q->where('wave_id', $value))
            ->when($filters['status'] ?? null, fn (Builder $q, $value) => $q->where('status', $value))
            ->when($filters['source'] ?? null, fn (Builder $q, $value) => $q->where('source', $value))
            ->when($filters['payment_status'] ?? null, function (Builder $builder, string $value) {
                if ($value === 'belum_bayar') {
                    $builder->where(fn (Builder $q) => $q
                        ->whereDoesntHave('payment')
                        ->orWhereHas('payment', fn (Builder $p) => $p->where('status', 'belum_bayar')));

                    return;
                }

                $builder->whereHas('payment', fn (Builder $p) => $p->where('status', $value));
            })
            ->when($filters['jenjang'] ?? null, fn (Builder $q, $value) => $q->where('jenjang', $value))
            ->when($filters['date_from'] ?? null, fn (Builder $q, $value) => $q->where('created_at', '>=', Carbon::parse($value, 'Asia/Jakarta')->startOfDay()->utc()))
            ->when($filters['date_to'] ?? null, fn (Builder $q, $value) => $q->where('created_at', '<=', Carbon::parse($value, 'Asia/Jakarta')->endOfDay()->utc()))
            ->when($filters['search'] ?? null, fn (Builder $q, $value) => $q->where(fn (Builder $qq) => $qq
                ->where('name', 'like', "%{$value}%")
                ->orWhere('nisn', 'like', "%{$value}%")
                ->orWhere('registration_number', 'like', "%{$value}%")));
    }
}
