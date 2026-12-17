<?php

namespace App\Console\Commands;

use App\Models\Node;
use App\Provisioning\RouterOsProvisioner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('hynet:chr-check {node? : Nama node, default node aktif pertama}')]
#[Description('Uji koneksi API-SSL ke CHR dan cek prasyarat setup-hynet.rsc (hanya membaca, tidak mengubah CHR)')]
class CheckChr extends Command
{
    public function handle(): int
    {
        $node = $this->argument('node')
            ? Node::where('name', $this->argument('node'))->first()
            : Node::where('is_active', true)->orderBy('id')->first();
        if (! $node) {
            $this->error('Node tidak ditemukan.');

            return self::FAILURE;
        }
        if (blank($node->api_username) || blank($node->api_password)) {
            $this->error("User/password API node {$node->name} belum diisi di admin > Infrastruktur > Node.");

            return self::FAILURE;
        }

        $this->line("Menghubungi {$node->api_host}:{$node->api_port} (".($node->api_tls ? 'API-SSL' : 'API').') ...');
        try {
            $r = app(RouterOsProvisioner::class)->check($node);
        } catch (\Throwable $e) {
            $this->error('Gagal terhubung: '.$e->getMessage());
            $this->line('Cek: /ip service print (api-ssl aktif, address berisi IP CT), user hynet-api, dan firewall input CHR.');

            return self::FAILURE;
        }

        $this->info("Terhubung ke {$r['identity']} (RouterOS {$r['version']}).");
        $ok = true;
        foreach ($r['checks'] as $label => $pass) {
            $this->line(($pass ? '  [OK]   ' : '  [BELUM] ').$label);
            $ok = $ok && $pass;
        }
        $this->line('Driver provisioning sekarang: '.config('hynet.provisioning.driver'));
        $ok ? $this->info('Siap untuk PROVISIONING_DRIVER=routeros.') : $this->warn('Lengkapi yang BELUM dari deploy/chr/setup-hynet.rsc dulu.');

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
