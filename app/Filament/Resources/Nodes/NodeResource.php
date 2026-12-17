<?php

namespace App\Filament\Resources\Nodes;

use App\Filament\Resources\Nodes\Pages\CreateNode;
use App\Filament\Resources\Nodes\Pages\EditNode;
use App\Filament\Resources\Nodes\Pages\ListNodes;
use App\Models\Node;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class NodeResource extends Resource
{
    protected static ?string $model = Node::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $modelLabel = 'Node';

    protected static string|\UnitEnum|null $navigationGroup = 'Infrastruktur';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required(),
            TextInput::make('location')->label('Lokasi'),
            TextInput::make('public_host')->label('Host server VPN (connect-to)')->required()->helperText('mis. vpn-jkt.hynet.my.id. Wajib DNS only (awan abu-abu) di Cloudflare.'),
            TextInput::make('remote_host')->label('Host alamat remote')->helperText('mis. remote.hynet.my.id. Buat A record ke IP publik CHR dengan DNS only (awan abu-abu).'),
            TextInput::make('public_ip')->label('IP publik CHR')->ip()->helperText('Dipakai untuk dst-nat port remote, mis. 157.15.66.253'),
            TextInput::make('api_host')->label('IP API (privat)')->required(),
            TextInput::make('api_port')->numeric()->default(8729)->required(),
            Toggle::make('api_tls')->label('API-SSL')->default(true),
            TextInput::make('api_username')->label('User API')->helperText('Disimpan terenkripsi. Kosongkan untuk tidak mengubah.')
                ->dehydrated(fn ($state) => filled($state))->formatStateUsing(fn () => null),
            TextInput::make('api_password')->label('Password API')->password()->revealable()->helperText('Disimpan terenkripsi. Kosongkan untuk tidak mengubah.')
                ->dehydrated(fn ($state) => filled($state))->formatStateUsing(fn () => null),
            TextInput::make('routeros_version')->label('Versi RouterOS'),
            TextInput::make('vpn_pool_cidr')->label('Pool IP tunnel pelanggan (CIDR)')->helperText('mis. 10.100.0.0/16'),
            TextInput::make('vpn_local_address')->label('IP CHR di sisi tunnel')->ip()->helperText('mis. 10.100.0.1 (sama dengan local-address PPP profile)'),
            TextInput::make('ipsec_secret')->label('IPsec secret L2TP')->password()->revealable()
                ->helperText(fn (?Node $record) => 'Disimpan terenkripsi. Kosongkan untuk tidak mengubah. Status sekarang: '.(filled($record?->ipsec_secret) ? 'TERISI' : 'KOSONG').'.')
                ->dehydrated(fn ($state) => filled($state))->formatStateUsing(fn () => null),
            TextInput::make('port_range_start')->label('Port remote mulai')->numeric()->default(20000),
            TextInput::make('port_range_end')->label('Port remote sampai')->numeric()->default(59999),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('location')
                    ->searchable(),
                TextColumn::make('public_host')
                    ->searchable(),
                TextColumn::make('api_host')
                    ->searchable(),
                TextColumn::make('api_port')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('ipsec_set')->label('IPsec')->boolean()
                    ->state(fn (Node $record) => filled($record->ipsec_secret)),
                TextColumn::make('services_count')->label('Layanan')->counts('services'),
                IconColumn::make('api_tls')
                    ->boolean(),
                TextColumn::make('routeros_version')
                    ->searchable(),
                TextColumn::make('vpn_pool_cidr')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('last_seen_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNodes::route('/'),
            'create' => CreateNode::route('/create'),
            'edit' => EditNode::route('/{record}/edit'),
        ];
    }
}
