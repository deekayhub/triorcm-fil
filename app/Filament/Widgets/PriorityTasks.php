<?php

namespace App\Filament\Widgets;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Filament\Resources\Tasks\TaskResource;
use App\Models\Task;
use Filament\Actions\Action;
use Filament\Support\Enums\IconPosition;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class PriorityTasks extends TableWidget
{
    protected static ?int $sort = 9;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Task::query()
                ->whereIn('status', [
                    TaskStatus::Open,
                    TaskStatus::InProgress,
                ])
                ->with('assignedUser')
                ->limit(10))
            ->heading('Tasks needing attention')
            ->description('The 10 open tasks with the nearest due dates.')
            ->headerActions([
                Action::make('viewAll')
                    ->label('View all tasks')
                    ->url(TaskResource::getUrl('index'))
                    ->link()
                    ->icon('heroicon-m-arrow-up-right')
                    ->iconPosition(IconPosition::After),
            ])
            ->columns([
                TextColumn::make('title')
                    ->label('Task')
                    ->searchable()
                    ->wrap()
                    ->limit(60),
                TextColumn::make('priority')
                    ->badge()
                    ->sortable()
                    ->color(fn (TaskPriority $state): string => match ($state) {
                        TaskPriority::Low => 'gray',
                        TaskPriority::Medium => 'info',
                        TaskPriority::High => 'warning',
                        TaskPriority::Urgent => 'danger',
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->sortable()
                    ->color(fn (TaskStatus $state): string => match ($state) {
                        TaskStatus::Open => 'warning',
                        TaskStatus::InProgress => 'info',
                        TaskStatus::Done => 'success',
                        TaskStatus::Cancelled => 'gray',
                    }),
                TextColumn::make('due_at')
                    ->label('Due')
                    ->date('M d, Y')
                    ->placeholder('No due date')
                    ->sortable()
                    ->color(fn (Task $record): ?string => match (true) {
                        $record->due_at === null => null,
                        $record->due_at->isPast() => 'danger',
                        $record->due_at->lte(now()->addDays(3)) => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('assignedUser.name')
                    ->label('Owner')
                    ->placeholder('Unassigned')
                    ->limit(18)
                    ->tooltip(fn (?string $state): ?string => $state),
            ])
            ->defaultSort('due_at')
            ->paginated(false)
            ->searchable(false)
            ->emptyStateHeading('No open tasks')
            ->emptyStateDescription('Everything assigned is complete or cancelled.')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
