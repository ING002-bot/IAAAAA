<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttendanceResource\Pages\CreateAttendance;
use App\Filament\Resources\AttendanceResource\Pages\EditAttendance;
use App\Filament\Resources\AttendanceResource\Pages\ListAttendances;
use App\Models\Attendance;
use Illuminate\Database\Eloquent\Builder;
use Filament\Resources\Resource;
use Filament\Resources\Form;
use Filament\Resources\Table;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Actions\BulkAction;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Collection;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Blade;
use Filament\Forms\Components\DatePicker;

class AttendanceResource extends Resource
{
    protected static ?string $model = Attendance::class;
    protected static ?string $navigationIcon = 'heroicon-o-user'; // ← ícono corregido
    protected static ?string $navigationLabel = 'Asistencias';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Select::make('user_id')
                ->relationship('user', 'name')
                ->label('Empleado')
                ->searchable()
                ->required(),
            DateTimePicker::make('clock_in_at')
                ->label('Hora de entrada')
                ->required(),
            DateTimePicker::make('clock_out_at')
                ->label('Hora de salida')
                ->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Empleado')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('clock_in_at')
                    ->label('Entrada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('clock_out_at')
                    ->label('Salida')
                    ->dateTime('d/m/Y H:i')
                    ->default(fn () => '—'),
            ])
            ->filters([
                Filter::make('fecha')
                    ->form([
                        DatePicker::make('from')->label('Desde'),
                        DatePicker::make('to')->label('Hasta'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'], fn ($q) =>
                            $q->whereDate('clock_in_at', '>=', $data['from'])
                        )
                        ->when($data['to'], fn ($q) =>
                            $q->whereDate('clock_in_at', '<=', $data['to'])
                        )
                    ),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),

                Action::make('export_pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-document-download')
                    ->action(function (Attendance $record) {
                        $html = Blade::render('pdf.attendance-record', ['record' => $record->load('user')]);
                        return response()->streamDownload(
                            fn () => print(Pdf::loadHTML($html)->output()),
                            'asistencia_' . $record->user->name . '_' . $record->id . '.pdf'
                        );
                    })
                    ->tooltip('Exportar este registro como PDF'),
            ])
            ->bulkActions([
                BulkAction::make('export_multiple_pdf')
                    ->label('Exportar PDF (selección)')
                    ->action(function (Collection $records) {
                        $html = Blade::render('pdf.attendance-records', ['records' => $records->load('user')]);
                        return response()->streamDownload(
                            fn () => print(Pdf::loadHTML($html)->output()),
                            'asistencias_' . now()->format('Y_m_d_His') . '.pdf'
                        );
                    })
                    ->icon('heroicon-o-printer')
                    ->deselectRecordsAfterCompletion(),

                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListAttendances::route('/'),
            'create' => CreateAttendance::route('/create'),
            'edit'   => EditAttendance::route('/{record}/edit'),
        ];
    }
}
