<?php

namespace App\Livewire;

use App\Models\Notifikasi;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Badge jumlah notifikasi + pop-up untuk Portal Unit TJSL.
 * Keputusan tetap: polling (wire:poll, interval config('tjsl.notifikasi.interval_polling_detik')),
 * tanpa WebSocket. Pop-up hanya muncul untuk notifikasi yang dibuat setelah halaman dibuka.
 */
class NotifikasiBadge extends Component
{
    public int $jumlah = 0;

    public int $idTerakhir = 0;

    /** @var array<int, array{id:int, judul:string, pesan:string, url:?string}> */
    public array $daftar = [];

    public function mount(): void
    {
        $this->idTerakhir = (int) Notifikasi::query()->untuk($this->idUser())->max('id_notifikasi');
        $this->muat();
    }

    public function perbarui(): void
    {
        $baru = Notifikasi::query()
            ->untuk($this->idUser())
            ->belumDibaca()
            ->setelah($this->idTerakhir)
            ->orderBy('id_notifikasi')
            ->get(['id_notifikasi', 'judul', 'pesan', 'url']);

        if ($baru->isNotEmpty()) {
            $this->idTerakhir = (int) $baru->max('id_notifikasi');

            $this->dispatch('notifikasi-baru', daftar: $baru->map(fn (Notifikasi $n) => [
                'id' => $n->id_notifikasi,
                'judul' => $n->judul,
                'pesan' => $n->pesan,
                'url' => $n->url,
            ])->values()->all());
        }

        $this->muat();
    }

    public function baca(int $idNotifikasi): mixed
    {
        $notifikasi = Notifikasi::query()->untuk($this->idUser())->findOrFail($idNotifikasi);
        $notifikasi->tandaiDibaca();

        if ($notifikasi->url !== null) {
            return $this->redirect($notifikasi->url, navigate: false);
        }

        $this->muat();

        return null;
    }

    public function bacaSemua(): void
    {
        Notifikasi::query()->untuk($this->idUser())->belumDibaca()->update(['dibaca_pada' => now()]);
        $this->muat();
    }

    public function render(): View
    {
        return view('livewire.notifikasi-badge', [
            'intervalDetik' => max(5, (int) config('tjsl.notifikasi.interval_polling_detik')),
        ]);
    }

    private function muat(): void
    {
        $query = Notifikasi::query()->untuk($this->idUser())->belumDibaca();

        $this->jumlah = (clone $query)->count();
        $this->daftar = (clone $query)
            ->orderByDesc('id_notifikasi')
            ->limit(8)
            ->get(['id_notifikasi', 'judul', 'pesan', 'url'])
            ->map(fn (Notifikasi $n) => [
                'id' => $n->id_notifikasi,
                'judul' => $n->judul,
                'pesan' => $n->pesan,
                'url' => $n->url,
            ])->all();
    }

    private function idUser(): int
    {
        return (int) auth()->id();
    }
}
