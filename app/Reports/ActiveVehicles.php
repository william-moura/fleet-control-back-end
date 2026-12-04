<?php

namespace App\Reports;

use App\Contracts\ReportContract;
use App\DTOs\GenerateReportDTO;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ActiveVehicles implements ReportContract
{
    private function getQuery(GenerateReportDTO $dto): Builder
    {
        return Vehicle::query()
        ->with(['brand', 'fuelType', 'maxKilometer', 'secretarias'])
        // ->where('vehicle_status', 1)
        ->when($dto->brandId !== null, function ($query) use ($dto) {
            $query->where('vehicles.brand_id', $dto->brandId);
        })
        ->when($dto->startDate !== null && $dto->endDate !== null, function($query) use ($dto) {
            $query->whereBetween('vehicles.vehicle_purchase_date', [$dto->startDate->format('Y-m-d'), $dto->endDate->format('Y-m-d')]);
        });
    }
    public function getDados(GenerateReportDTO $dto): Collection
    {
        $result = $this->getQuery($dto)
            ->get()
            ->map(fn(object $vehicle) => [
                'vehicle_plate' => $vehicle->vehicle_plate,
                'vehicle_model' => $vehicle->vehicle_model,
                'vehicle_year' => $vehicle->vehicle_year,
                'vehicle_brand' => $vehicle->brand->brand_name,
                'vehicle_fuel_type' => $vehicle->fuelType->fuel_type_name,
                'vehicle_tank_capacity' => number_format($vehicle->vehicle_tank_capacity, 2, ',', '.'),
                'vehicle_current_mileage' => number_format($vehicle->maxKilometer?->kilometers_value ?? $vehicle->vehicle_current_mileage, 0, '', '.'),
                'vehicle_status' => $this->getStatus($vehicle->vehicle_status),
                'secretaria' => $vehicle->secretarias->pluck('secretaria_name')->implode(', '),                
            ]);
        return new Collection($result);
    }

    public function getHeadings(): array
    {
        return [
            'vehicle_plate' => 'Placa',
            'vehicle_model' => 'Modelo',
            'vehicle_brand' => 'Marca',
            'vehicle_year' => 'Ano',
            'secretaria' => 'Secretaria/setor',
            'vehicle_status' => 'Situação',
            'vehicle_current_mileage' => 'Kilometragem Atual',
            'vehicle_fuel_type' => 'Combustível',            
        ];
    }

    public function getTitle(): string
    {
        return 'Relatório geral de Veículos';
    }

    private function getStatus(string $status): string
    {
        return match ($status) {
            '1' => 'Ativo',
            '0' => 'Inativo',
            '2' => 'Manutenção',
            default => $status,
        };
    }

    public function getContador(GenerateReportDTO $dto): ?int
    {
        return $this->getQuery($dto)->count();
    }
    public function getTitleContador(): ?string
    {
        return 'Total de veículos';
    }
    public function getTotal(GenerateReportDTO $dto): ?float
    {
        return null;
    }
    public function getTitleTotal(): ?string
    {
        return null;
    }
}