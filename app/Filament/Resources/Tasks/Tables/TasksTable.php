<?php

namespace App\Filament\Resources\Tasks\Tables;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Filament\Resources\Providers\ProviderResource;
use App\Models\Enrollment;
use App\Models\Provider;
use App\Models\Task;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class TasksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('due_at')
            ->columns([
                TextColumn::make('title')
                    ->label('Task')
                    ->weight('medium')
                    ->searchable()
                    ->wrap()
                    ->limit(48)
                    ->tooltip(fn (?string $state): ?string => $state),

                TextColumn::make('related')
                    ->label('Related to')
                    ->formatStateUsing(fn (Task $record): string => self::relatedLabel($record))
                    ->url(fn (Task $record): ?string => self::relatedUrl($record))
                    ->placeholder('—')
                    ->limit(28)
                    ->tooltip(fn (Task $record): ?string => self::relatedLabel($record)),

                TextColumn::make('priority')
                    ->badge()
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('due_at')
                    ->label('Due')
                    ->date('M d, Y')
                    ->placeholder('No due date')
                    ->sortable()
                    ->color(fn (Task $record): ?string => match (true) {
                        $record->due_at === null => null,
                        in_array($record->status, [TaskStatus::Done, TaskStatus::Cancelled], true) => 'gray',
                        $record->due_at->isPast() => 'danger',
                        $record->due_at->lte(today()->addDays(3)) => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('assignedUser.name')
                    ->label('Assigned to')
                    ->placeholder('Unassigned')
                    ->limit(18)
                    ->tooltip(fn (?string $state): ?string => $state),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('M d, Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(TaskStatus::options()),

                SelectFilter::make('priority')
                    ->label('Priority')
                    ->options(TaskPriority::options()),

                SelectFilter::make('assigned_user_id')
                    ->label('Assigned to')
                    ->relationship('assignedUser', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function relatedLabel(Task $record): ?string
    {
        $related = $record->related;

        if ($related instanceof Provider) {
            return $related->full_name;
        }

        if ($related instanceof Enrollment) {
            return $related->tracking_number
                ? "Enrollment {$related->tracking_number}"
                : "Enrollment #{$related->id}";
        }

        return filled($record->related_type)
            ? Str::headline(class_basename($record->related_type))." #{$record->related_id}"
            : null;
    }

    private static function relatedUrl(Task $record): ?string
    {
        $related = $record->related;

        if ($related instanceof Provider) {
            return ProviderResource::getUrl('view', ['record' => $related]);
        }

        if ($related instanceof Enrollment) {
            return EnrollmentResource::getUrl('edit', ['record' => $related]);
        }

        return null;
    }
}
