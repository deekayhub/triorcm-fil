<?php

namespace App\Filament\Resources\Tasks\Schemas;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Enrollment;
use App\Models\Provider;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\MorphToSelect\Type;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class TaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Task details')
                    ->description('Capture what needs to happen, who owns it, and when it is due.')
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Title')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g. Chase malpractice insurance renewal')
                            ->columnSpanFull(),

                        MorphToSelect::make('related')
                            ->label('Related to')
                            ->types([
                                Type::make(Provider::class)
                                    ->label('Provider')
                                    ->titleAttribute('last_name')
                                    ->getOptionLabelFromRecordUsing(fn (Provider $record): string => $record->full_name)
                                    ->searchColumns(['first_name', 'last_name', 'npi']),
                                Type::make(Enrollment::class)
                                    ->label('Enrollment')
                                    ->titleAttribute('tracking_number')
                                    ->getOptionLabelFromRecordUsing(
                                        fn (Enrollment $record): string => $record->tracking_number
                                            ? "Enrollment {$record->tracking_number}"
                                            : "Enrollment #{$record->id}"
                                    )
                                    ->searchColumns(['tracking_number']),
                            ])
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),

                        Select::make('priority')
                            ->options(TaskPriority::class)
                            ->default(TaskPriority::Medium->value)
                            ->required(),

                        Select::make('status')
                            ->options(TaskStatus::class)
                            ->default(TaskStatus::Open->value)
                            ->required(),

                        Select::make('assigned_user_id')
                            ->label('Assigned to')
                            ->relationship('assignedUser', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('Unassigned'),

                        DatePicker::make('due_at')
                            ->label('Due date')
                            ->helperText('Leave blank when the task has no deadline.'),
                    ]),
            ]);
    }
}
