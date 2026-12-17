<?php

namespace App\Console\Commands;

use App\Models\Node;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('hynet:set-ipsec {--node= : ID atau nama node. Kosong = semua node}')]
#[Description('Isi IPsec secret L2TP ke node (input tersembunyi, disimpan terenkripsi)')]
class SetIpsec extends Command
{
    public function handle(): int
    {
        $nodes = Node::withCount('services')->orderBy('id')->get();
        if ($nodes->isEmpty()) {
            $this->error('Belum ada node.');

            return self::FAILURE;
        }
        if ($sel = $this->option('node')) {
            $nodes = $nodes->filter(fn (Node $n) => (string) $n->id === $sel || $n->name === $sel);
            if ($nodes->isEmpty()) {
                $this->error("Node {$sel} tidak ditemukan.");

                return self::FAILURE;
            }
        }

        $this->table(['ID', 'Nama', 'Layanan', 'IPsec sekarang'], $nodes->map(fn (Node $n) => [
            $n->id, $n->name, $n->services_count, filled($n->ipsec_secret) ? 'terisi' : 'KOSONG',
        ])->all());

        $secret = (string) $this->secret('IPsec secret (sama dengan /interface l2tp-server server print di CHR)');
        if (trim($secret) === '' || $secret !== (string) $this->secret('Ulangi IPsec secret')) {
            $this->error('Kosong atau tidak sama. Tidak ada yang diubah.');

            return self::FAILURE;
        }

        foreach ($nodes as $n) {
            $n->update(['ipsec_secret' => $secret]);
        }
        $this->info('IPsec secret disimpan ke '.$nodes->count().' node. Refresh halaman layanan pelanggan.');

        return self::SUCCESS;
    }
}
