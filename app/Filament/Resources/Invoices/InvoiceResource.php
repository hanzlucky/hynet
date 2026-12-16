<?php

namespace App\Filament\Resources\Invoices;

use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Models\Invoice;
use App\Services\PaymentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $modelLabel = 'Invoice';

    protected static string|\UnitEnum|null $navigationGroup = 'Transaksi';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable()->copyable(),
                TextColumn::make('user.email')->label('Pelanggan')->searchable(),
                TextColumn::make('plan.name')->label('Paket'),
                TextColumn::make('type')->label('Jenis')->badge(),
                TextColumn::make('total')->money('IDR', locale: 'id')->sortable(),
                TextColumn::make('discount')->money('IDR', locale: 'id')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Invoice::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'paid' => 'success', 'unpaid' => 'warning', default => 'gray' }),
                TextColumn::make('gateway')->badge(),
                TextColumn::make('gateway_ref')->label('Ref gateway')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('paid_at')->label('Dibayar')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Invoice::STATUSES),
                SelectFilter::make('gateway')->options(['midtrans' => 'Midtrans', 'lynk' => 'Lynk.id', 'manual' => 'Manual']),
            ])
            ->recordActions([
                Action::make('markPaid')->label('Tandai lunas')->icon(Heroicon::OutlinedBanknotes)->color('success')
                    ->visible(fn (Invoice $r) => in_array($r->status, ['unpaid', 'expired']))
                    ->schema([TextInput::make('ref')->label('Referensi pembayaran (mis. refId Lynk / bukti transfer)')->required()])
                    ->modalDescription('Gunakan hanya setelah memastikan dana benar-benar diterima. Layanan akan diproses otomatis.')
                    ->action(function (Invoice $r, array $data) {
                        $ok = app(PaymentService::class)->markPaid($r, 'manual', $data['ref']);
                        Notification::make()->title($ok ? 'Invoice ditandai lunas' : 'Invoice sudah lunas sebelumnya')->{$ok ? 'success' : 'warning'}()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListInvoices::route('/')];
    }
}
