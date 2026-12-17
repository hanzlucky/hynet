<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Node;
use App\Models\User;
use App\Provisioning\RouterOsProvisioner;
use App\Provisioning\ScriptBuilder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('hynet:customer {email} {--reset : Hapus semua layanan & invoice pelanggan ini (akun tetap), termasuk di CHR} {--force : Lewati konfirmasi}')]
#[Description('Lihat kondisi layanan pelanggan (node, IPsec, port). Dengan --reset: kosongkan untuk uji ulang, trial bisa dipakai lagi')]
class CustomerInfo extends Command
{
    public function handle(): int
    {
        $user = User::where('email', strtolower($this->argument('email')))->first();
        if (! $user) {
            $this->error('Pelanggan tidak ditemukan.');

            return self::FAILURE;
        }

        $this->info("{$user->name} <{$user->email}> · role {$user->role} · WA ".($user->phone ?: '-'));
        $this->line('Node: '.Node::orderBy('id')->get()->map(fn (Node $n) => "#{$n->id} {$n->name}".($n->is_active ? '' : ' (nonaktif)').' IPsec '.(filled($n->ipsec_secret) ? 'terisi' : 'KOSONG'))->implode(' | '));

        $services = $user->services()->with('node', 'plan', 'product', 'remotePorts')->orderBy('id')->get();
        $rows = $services->map(fn ($s) => [
            $s->id, $s->product->name.($s->plan?->is_trial ? ' (trial)' : ''), $s->status, $s->provisioning_status,
            $s->node ? "#{$s->node->id} {$s->node->name}" : '-',
            filled(ScriptBuilder::ipsecSecret($s)) ? 'ya' : 'TIDAK',
            $s->ip_address ?? '-',
            $s->remotePorts->map(fn ($p) => $p->public_port.'→'.($p->target_host ?: '?').':'.$p->target_port)->implode(', ') ?: '-',
            $s->provisioning_error ? mb_substr($s->provisioning_error, 0, 60) : '',
        ]);
        $this->table(['ID', 'Produk', 'Status', 'Provisioning', 'Node', 'IPsec', 'IP tunnel', 'Port', 'Error'], $rows->all());
        $this->line('Invoice: '.Invoice::where('user_id', $user->id)->count());

        if (! $this->option('reset')) {
            return self::SUCCESS;
        }
        if ($user->role === 'admin') {
            $this->error('Akun admin tidak boleh di-reset dengan perintah ini.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm("Hapus {$services->count()} layanan dan semua invoice {$user->email}? Akun di CHR juga dihapus.")) {
            $this->line('Dibatalkan.');

            return self::SUCCESS;
        }

        foreach ($services as $s) {
            if (config('hynet.provisioning.driver') === 'routeros' && $s->node && $s->status !== 'terminated' && $s->username) {
                try {
                    app(RouterOsProvisioner::class)->terminate($s);
                    $this->line("Layanan #{$s->id}: akun & NAT di CHR dihapus.");
                } catch (\Throwable $e) {
                    $this->warn("Layanan #{$s->id}: gagal hapus di CHR ({$e->getMessage()}). Hapus manual: /ppp secret remove [find comment=\"".ScriptBuilder::comment($s).'"] dan /ip firewall nat remove [find comment~"^'.ScriptBuilder::comment($s).':"]');
                }
            } elseif ($s->status !== 'terminated' && $s->username) {
                $this->warn("Mode manual: hapus sendiri di CHR: /ppp secret remove [find comment=\"".ScriptBuilder::comment($s).'"] ; /ip firewall nat remove [find comment~"^'.ScriptBuilder::comment($s).':"]');
            }
        }

        DB::transaction(function () use ($user, $services) {
            foreach ($services as $s) {
                $s->ipAddress?->update(['service_id' => null]);
                $s->remotePorts()->delete();
            }
            Invoice::where('user_id', $user->id)->delete();
            $user->services()->delete();
        });
        AuditLog::record('customer.reset', $user, ['services' => $services->pluck('id')->all()]);
        $this->info('Selesai. Pelanggan bisa memakai trial lagi.');

        return self::SUCCESS;
    }
}
