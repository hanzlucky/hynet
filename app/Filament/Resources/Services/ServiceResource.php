<?php

namespace App\Filament\Resources\Services;

use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Jobs\ProvisionServiceJob;
use App\Models\AuditLog;
use App\Models\Service;
use App\Notifications\ServiceStatusChanged;
use App\Provisioning\Credentials;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static ?string $modelLabel = 'Layanan';

    protected static ?string $pluralModelLabel = 'Layanan';

    protected static string|\UnitEnum|null $navigationGroup = 'Pelanggan';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $n = Service::whereIn('provisioning_status', ['manual', 'error'])->count();

        return $n ? (string) $n : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Layanan')->columns(2)->schema([
                Select::make('user_id')->relationship('user', 'email')->searchable()->required(),
                Select::make('product_id')->relationship('product', 'name')->required(),
                Select::make('plan_id')->relationship('plan', 'name'),
                Select::make('node_id')->relationship('node', 'name'),
                Select::make('status')->options(Service::STATUSES)->required()->default('pending'),
                Select::make('provisioning_status')->options([
                    'waiting' => 'waiting', 'queued' => 'queued', 'manual' => 'manual (perlu admin)', 'done' => 'done', 'error' => 'error',
                ])->required()->default('waiting'),
                DateTimePicker::make('starts_at')->label('Mulai'),
                DateTimePicker::make('expires_at')->label('Berakhir'),
                TextInput::make('label'),
                Textarea::make('provisioning_error')->columnSpanFull()->disabled(),
            ]),
            Section::make('Kredensial & konfigurasi (tersimpan terenkripsi)')->columns(2)->schema([
                TextInput::make('username')->unique(ignoreRecord: true),
                TextInput::make('secret')->label('Password VPN')->password()->revealable(),
                TextInput::make('ip_address')->label('IP tunnel')->ip(),
                KeyValue::make('config')->label('Konfigurasi untuk pelanggan')
                    ->helperText('Kunci yang dikenali: server, ipsec_secret, remote_port, panel_url, cwmp_url, notes')
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')->sortable(),
                TextColumn::make('user.email')->label('Pelanggan')->searchable(),
                TextColumn::make('product.name')->label('Produk'),
                TextColumn::make('username')->searchable()->copyable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Service::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'active' => 'success', 'suspended', 'failed' => 'danger', 'provisioning', 'pending' => 'warning', default => 'gray' }),
                TextColumn::make('provisioning_status')->label('Provisioning')->badge()
                    ->color(fn ($state) => match ($state) { 'done' => 'success', 'error' => 'danger', 'manual' => 'warning', default => 'gray' }),
                TextColumn::make('ip_address')->label('IP')->toggleable(),
                TextColumn::make('expires_at')->label('Berakhir')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Service::STATUSES),
                SelectFilter::make('provisioning_status')->options(['manual' => 'manual', 'error' => 'error', 'done' => 'done', 'queued' => 'queued']),
                SelectFilter::make('product')->relationship('product', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('chrScript')->label('Script CHR')->icon(Heroicon::OutlinedCommandLine)
                        ->visible(fn (Service $r) => filled($r->username) && $r->ip_address)
                        ->modalHeading(fn (Service $r) => 'Perintah CHR untuk layanan #'.$r->id)
                        ->modalDescription('Mode manual: tempel di terminal CHR untuk membuat akun dan port forward, lalu tekan "Tandai aktif". Bagian bawah untuk isolir manual.')
                        ->modalSubmitAction(false)
                        ->schema([
                            \Filament\Infolists\Components\TextEntry::make('create')->label('Buat / perbarui')
                                ->state(fn (Service $r) => \App\Provisioning\ScriptBuilder::chr($r))->fontFamily('mono')->copyable()
                                ->formatStateUsing(fn ($state) => new \Illuminate\Support\HtmlString('<pre style="white-space:pre-wrap;font-size:12px">'.e($state).'</pre>')),
                            \Filament\Infolists\Components\TextEntry::make('suspend')->label('Isolir')
                                ->state(fn (Service $r) => \App\Provisioning\ScriptBuilder::chrSuspend($r))->fontFamily('mono')->copyable()
                                ->formatStateUsing(fn ($state) => new \Illuminate\Support\HtmlString('<pre style="white-space:pre-wrap;font-size:12px">'.e($state).'</pre>')),
                        ]),
                    Action::make('activate')->label('Tandai aktif (manual)')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                        ->visible(fn (Service $r) => in_array($r->status, ['pending', 'provisioning']))
                        ->requiresConfirmation()
                        ->action(function (Service $r) {
                            Credentials::ensure($r);
                            $r->update(['status' => 'active', 'provisioning_status' => 'done', 'provisioning_error' => null]);
                            AuditLog::record('service.activated_manual', $r);
                            $r->user->notify(new ServiceStatusChanged($r));
                            Notification::make()->title('Layanan diaktifkan')->success()->send();
                        }),
                    Action::make('provision')->label('Jalankan provisioning')->icon(Heroicon::OutlinedArrowPath)
                        ->requiresConfirmation()
                        ->action(fn (Service $r) => ProvisionServiceJob::dispatch($r->id, 'provision')),
                    Action::make('suspend')->label('Suspend')->icon(Heroicon::OutlinedPause)->color('danger')
                        ->visible(fn (Service $r) => $r->status === 'active')->requiresConfirmation()
                        ->action(fn (Service $r) => ProvisionServiceJob::dispatch($r->id, 'suspend')),
                    Action::make('unsuspend')->label('Aktifkan kembali')->icon(Heroicon::OutlinedPlay)
                        ->visible(fn (Service $r) => $r->status === 'suspended')->requiresConfirmation()
                        ->action(fn (Service $r) => ProvisionServiceJob::dispatch($r->id, 'unsuspend')),
                    Action::make('terminate')->label('Terminate')->icon(Heroicon::OutlinedTrash)->color('danger')
                        ->visible(fn (Service $r) => $r->status !== 'terminated')->requiresConfirmation()
                        ->modalDescription('Konfigurasi di router akan dihapus. Tidak bisa dibatalkan.')
                        ->action(fn (Service $r) => ProvisionServiceJob::dispatch($r->id, 'terminate')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
