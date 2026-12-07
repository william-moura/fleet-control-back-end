<?php

namespace App\Reports;

use App\Contracts\ReportContract;
use App\DTOs\GenerateReportDTO;
use App\Models\Driver;
use Illuminate\Database\Eloquent\Collection;

class DriverGeneralReport implements ReportContract
{
    public function getDados(GenerateReportDTO $dto): Collection
    {
        $result = $this->getQuery($dto)
            ->get()
            ->map(fn(Driver $driver) => [
                'driver' => $driver->driver_name,
                'cnh' => $driver->driver_license_number . ' / ' . $driver->driver_license_category,
                'driver_vehicles' => $driver->vehicles->pluck('vehicle_plate')->implode(', '),
                'total_trips' => $driver->trips->count(),
                'total_kilometers' => $driver->vehicleFines->sum('vehicle_fine_distance'),
                'total_fines' => $driver->vehicleFines->sum('vehicle_fine_amount'),
                'total_points' => $driver->vehicleFines->sum('vehicle_fine_points'),
                'occurrences' => $driver->vehicleFines->pluck('vehicle_fine_notes')->implode(', '),                
            ]);
        return new Collection($result);
    }
    public function getHeadings(): array
    {
        return [
            'driver' => 'Motorista',
            'cnh' => 'CNH/Categoria',
            'driver_vehicles' => 'Veículos associados',
            'total_trips' => 'Quantidade de viagens',
            'total_kilometers' => 'Kilometragem total percorrida',
            'total_fines' => 'Total de multas',
            'total_points' => 'Total de pontos',
            'occurrences' => 'Ocorrências',
        ];
    }
    public function getTitle(): string
    {
        return 'Relatório geral de motoristas';
    }
    public function getContador(GenerateReportDTO $dto): ?int
    {
        return $this->getQuery($dto)->count();
    }
    public function getTitleContador(): ?string
    {
        return 'Total de motoristas';
    }
    public function getTotal(GenerateReportDTO $dto): ?float
    {
        return $this->getQuery($dto)->sum('total_fines');
    }
    public function getTitleTotal(): ?string
    {
        return 'Total de multas';
    }
    private function getQuery(GenerateReportDTO $dto): \Illuminate\Database\Query\Builder
    {
        return Driver::query()
        ->with(['vehicles', 'vehicleFines', 'trips'])
        ->when($dto->startDate, function($query) use ($dto) {
            $query->whereBetween('driver_admission_date', [$dto->startDate->format('Y-m-d'), $dto->endDate->format('Y-m-d')]);
        })
        ->when($dto->driverId !== null, function($query) use ($dto) {
            $query->where('drivers.id', $dto->driverId);
        });
    }
}