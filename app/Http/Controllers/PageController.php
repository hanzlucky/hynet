<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PageController extends Controller
{
    public const DOCS = [
        'memulai' => 'Memulai dengan Hynet',
        'vpn-remote-mikrotik' => 'Setup VPN Remote di MikroTik',
        'vpn-speedtest' => 'Memakai VPN Speedtest',
        'ip-public' => 'Memasang IP Public',
        'genieacs-cloud' => 'Memulai GenieACS Cloud',
        'pembayaran-qris' => 'Cara bayar dengan QRIS',
    ];

    public function home()
    {
        return view('pages.home', ['products' => Product::active()->with('activePlans')->get()]);
    }

    public function products()
    {
        return view('pages.products', ['products' => Product::active()->with('activePlans')->get()]);
    }

    public function product(Product $product)
    {
        abort_unless($product->is_active, 404);

        return view('pages.product', ['product' => $product->load('activePlans')]);
    }

    public function docs()
    {
        return view('pages.docs', ['docs' => self::DOCS]);
    }

    public function doc(string $slug)
    {
        abort_unless(isset(self::DOCS[$slug]) && view()->exists("docs.$slug"), 404);

        return view('pages.doc', ['slug' => $slug, 'title' => self::DOCS[$slug], 'docs' => self::DOCS]);
    }

    public function contact()
    {
        return view('pages.contact');
    }

    public function sendContact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
            'website' => ['prohibited'], // honeypot anti-bot
        ]);
        Log::channel('stack')->info('Pesan kontak', $data);
        AuditLog::record('contact.message', null, ['email' => $data['email']]);

        return back()->with('status', 'Terima kasih, pesan Anda sudah terkirim. Kami akan membalas lewat email.');
    }

    public function terms()
    {
        return view('pages.legal', ['title' => 'Syarat & Ketentuan', 'doc' => 'terms']);
    }

    public function privacy()
    {
        return view('pages.legal', ['title' => 'Kebijakan Privasi', 'doc' => 'privacy']);
    }

    public function refund()
    {
        return view('pages.legal', ['title' => 'Kebijakan Refund', 'doc' => 'refund']);
    }
}
