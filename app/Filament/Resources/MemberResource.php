<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AuthorizesResource;
use App\Filament\Resources\MemberResource\Pages;
use App\Models\Member;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MemberResource extends Resource
{
    use AuthorizesResource;

    protected static ?string $model = Member::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'People';

    protected static function permissionPrefix(): string
    {
        return 'members';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required(),
            TextInput::make('phone'),
            TextInput::make('email')->email(),
            Toggle::make('is_guest')->default(false),
            Toggle::make('is_active')->default(true),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('phone'),
                TextColumn::make('email'),
                IconColumn::make('is_guest')->boolean(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('statement')
                    ->label('Statement')
                    ->icon('heroicon-o-document-text')
                    ->url(fn (Member $record) => route('members.pledge-statement', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Member $record) => $record->pledges()->whereNull('voided_at')->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMembers::route('/'),
        ];
    }
}
