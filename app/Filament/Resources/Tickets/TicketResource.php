<?php

namespace App\Filament\Resources\Tickets;

use App\Filament\Resources\Tickets\Pages\CreateTicket;
use App\Filament\Resources\Tickets\Pages\EditTicket;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Models\Ticket;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $modelLabel = 'Tiket';

    protected static string|\UnitEnum|null $navigationGroup = 'Pelanggan';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')->relationship('user', 'email')->searchable()->required(),
            Select::make('service_id')->relationship('service', 'id'),
            TextInput::make('subject')->required()->columnSpanFull(),
            Select::make('priority')->options(['low' => 'Rendah', 'normal' => 'Normal', 'high' => 'Tinggi'])->required(),
            Select::make('status')->options(\App\Models\Ticket::STATUSES)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('service.id')
                    ->searchable(),
                TextColumn::make('subject')
                    ->searchable(),
                TextColumn::make('priority')
                    ->searchable(),
                TextColumn::make('status')
                    ->searchable(),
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
            ->defaultSort('updated_at', 'desc')
            ->recordActions([
                \Filament\Actions\Action::make('reply')->label('Balas')->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->modalHeading(fn (Ticket $r) => 'Tiket #'.$r->id.': '.$r->subject)
                    ->modalDescription(fn (Ticket $r) => $r->messages->map(fn ($m) => ($m->user->isStaff() ? '[Support] ' : '[Pelanggan] ').$m->created_at->format('d/m H:i').': '.$m->body)->implode("\n\n"))
                    ->schema([
                        \Filament\Forms\Components\Textarea::make('body')->label('Balasan')->rows(5)->required(),
                        \Filament\Forms\Components\Toggle::make('close')->label('Tutup tiket setelah membalas'),
                    ])
                    ->action(function (Ticket $r, array $data) {
                        $r->messages()->create(['user_id' => auth()->id(), 'body' => $data['body']]);
                        $r->update(['status' => $data['close'] ? 'closed' : 'answered']);
                    }),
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
            'index' => ListTickets::route('/'),
            'create' => CreateTicket::route('/create'),
            'edit' => EditTicket::route('/{record}/edit'),
        ];
    }
}
