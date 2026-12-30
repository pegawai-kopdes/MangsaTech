<?php

namespace App\Console\Commands;

use App\Services\Agent\AgentOrchestratorService;
use App\Services\Agent\LlmClient;
use Illuminate\Console\Command;

class AgentTestCommand extends Command
{
    protected $signature = 'agent:test
        {--ping : Uji koneksi sederhana ke API LLM (MT-09.1)}
        {--usaha= : ID usaha milik Owner}
        {--user= : ID pengguna Owner}
        {--lahan= : ID lahan milik usaha}
        {--tanaman= : ID referensi tanaman aktif}
        {--catatan= : Catatan tambahan opsional untuk analisis}';

    protected $description = 'Uji koneksi LLM (MT-09.1) dan jalankan simulasi orkestrasi AI Agent (MT-09.4/MT-09.5) dari CLI.';

    public function handle(LlmClient $llmClient, AgentOrchestratorService $orchestrator): int
    {
        if ((bool) $this->option('ping')) {
            return $this->handlePing($llmClient);
        }

        $usahaId = $this->option('usaha');
        $userId = $this->option('user');
        $lahanId = $this->option('lahan');
        $tanamanId = $this->option('tanaman');

        if (! $usahaId || ! $userId || ! $lahanId || ! $tanamanId) {
            $this->error('Untuk uji orkestrasi, wajib isi: --usaha, --user, --lahan, dan --tanaman.');
            $this->line('Atau gunakan --ping untuk uji koneksi LLM sederhana (MT-09.1).');

            return self::FAILURE;
        }

        $this->info('Menjalankan orkestrasi AI Agent...');

        try {
            $eksekusi = $orchestrator->jalankanAnalisis(
                usahaId: (int) $usahaId,
                penggunaId: (int) $userId,
                lahanId: (int) $lahanId,
                tanamanId: (int) $tanamanId,
                catatanOwner: $this->option('catatan') ?: null,
            );
        } catch (\Throwable $e) {
            $this->error('Gagal memulai orkestrasi: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->line("ID Eksekusi : {$eksekusi->id}");
        $this->line("Status      : {$eksekusi->status}");

        if ($eksekusi->pesan_error) {
            $this->error("Pesan Error : {$eksekusi->pesan_error}");
        }

        $rows = $eksekusi->pemanggilanAlat->map(fn ($call) => [
            $call->id,
            $call->nama_alat,
            $call->status,
            $call->pesan_error ?? '-',
            $call->dijalankan_pada?->toDateTimeString() ?? '-',
        ])->all();

        $this->newLine();
        $this->table(['ID', 'Nama Alat', 'Status', 'Error', 'Waktu'], $rows);

        if ($eksekusi->rekomendasi->isNotEmpty()) {
            $rek = $eksekusi->rekomendasi->first();
            $this->info("Rekomendasi tersimpan: ID {$rek->id} | kesesuaian: {$rek->status_kesesuaian} | status: {$rek->status}");
        }

        return $eksekusi->status === 'selesai' ? self::SUCCESS : self::FAILURE;
    }

    private function handlePing(LlmClient $llmClient): int
    {
        $provider = (string) config('services.llm.provider');
        $model = (string) config('services.llm.model');

        $this->info("Menguji koneksi LLM ({$provider} / {$model})...");

        try {
            $reply = $llmClient->ping();
            $this->info("Berhasil! Respons LLM: {$reply}");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Gagal koneksi LLM: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
