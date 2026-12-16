<?php

namespace App\Filament\Resources\PaymentEvents;

use App\Filament\Resources\PaymentEvents\Pages\ListPaymentEvents;
use App\Models\Invoice;
use App\Models\PaymentEvent;
use App\Services\PaymentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentEventResource extends Resource
{
    protected static ?string $model = PaymentEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static ?string $modelLabel = 'Webhook pembayaran';

    protected static string|\UnitEnum|null $navigationGroup = 'Transaksi';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = PaymentEvent::where('result', 'ignored')->whereNull('invoice_id')->count();

        return $n ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i:s')->sortable(),
                TextColumn::make('gateway')->badge(),
                TextColumn::make('event_key')->label('Event')->searchable()->limit(30),
                TextColumn::make('invoice.number')->label('Invoice')->searchable(),
                TextColumn::make('amount')->money('IDR', locale: 'id'),
                TextColumn::make('status'),
                TextColumn::make('result')->badge()->color(fn ($state) => match ($state) { 'applied' => 'success', 'rejected' => 'danger', 'ignored' => 'warning', default => 'gray' }),
                TextColumn::make('note')->limit(50)->wrap(),
            ])
            ->filters([
                SelectFilter::make('gateway')->options(['midtrans' => 'Midtrans', 'lynk' => 'Lynk.id']),
                SelectFilter::make('result')->options(['applied' => 'applied', 'ignored' => 'ignored', 'rejected' => 'rejected']),
            ])
            ->recordActions([
                Action::make('payload')->label('Payload')->icon(Heroicon::OutlinedCodeBracket)
                    ->modalSubmitAction(false)
                    ->schema([TextEntry::make('payload')->state(fn (PaymentEvent $r) => json_encode($r->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))->fontFamily('mono')]),
                Action::make('match')->label('Cocokkan ke invoice')->icon(Heroicon::OutlinedLink)->color('warning')
                    ->visible(fn (PaymentEvent $r) => $r->invoice_id === null && $r->result === 'ignored')
                    ->schema([Select::make('invoice_id')->label('Invoice belum lunas')->searchable()->required()
                        ->options(fn (PaymentEvent $r) => Invoice::whereIn('status', ['unpaid', 'expired'])
                            ->when($r->amount, fn ($q) => $q->where('total', $r->amount))
                            ->latest()->limit(50)->get()
                            ->mapWithKeys(fn ($i) => [$i->id => "{$i->number} · {$i->user->email} · Rp".number_format($i->total, 0, ',', '.')]))])
                    ->requiresConfirmation()
                    ->action(function (PaymentEvent $r, array $data) {
                        $invoice = Invoice::findOrFail($data['invoice_id']);
                        if ($r->amount && $r->amount !== $invoice->total) {
                            Notification::make()->title('Nominal tidak sama')->danger()->send();

                            return;
                        }
                        $ok = app(PaymentService::class)->markPaid($invoice, $r->gateway, $r->event_key);
                        $r->update(['invoice_id' => $invoice->id, 'result' => 'applied', 'note' => 'Dicocokkan manual oleh '.auth()->user()->email]);
                        Notification::make()->title($ok ? 'Invoice lunas, layanan diproses' : 'Invoice sudah lunas')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPaymentEvents::route('/')];
    }
}
