<?php

namespace App\Reports;

use App\Contracts\ReportContract;
use App\DTOs\GenerateReportDTO;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class TotalCostByVehicle implements ReportContract
{
    public function getDados(GenerateReportDTO $dto): Collection
    {
        if (!$dto->startDate || !$dto->endDate) {
            throw new \Exception('Data de início e fim são obrigatórias');
        }
        $result = $this->getQuery($dto)
            ->get()
            ->map(fn(Vehicle $vehicle) => [
                'id' => $vehicle->id,
                'vehicle_plate' => $vehicle->vehicle_plate,
                'vehicle_model' => $vehicle->vehicle_model,
                'total_cost' => number_format($vehicle->total_cost, 2, ',', '.'),
                'total_maintenance_cost' => number_format($vehicle->maintenances->sum('maintenance_control_total_cost'), 2, ',', '.'),
                'total_fines_cost' => number_format($vehicle->fines->sum('vehicle_fine_amount'), 2, ',', '.'),
                'total_fuel_cost' => number_format($vehicle->fuelSuppliers->sum('fuel_supplier_total'), 2, ',', '.'),
            ]);
        return new Collection($result);
    }

    public function getHeadings(): array
    {
        return [
            'id' => 'ID',
            'vehicle_plate' => 'Placa',
            'vehicle_model' => 'Modelo',
            'total_cost' => 'Custo Total',
            'total_maintenance_cost' => 'Custo de Manutenção',
            'total_fines_cost' => 'Custo de Multas',
            'total_fuel_cost' => 'Custo de Combustível',
        ];
    }

    public function getTitle(): string
    {
        return 'Custo Total por Veículo';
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

    private function getQuery(GenerateReportDTO $dto): \Illuminate\Database\Query\Builder
    {
        return Vehicle::query()
        ->with(['fuelSuppliers', 'maintenances', 'fines'])
        ->leftJoin('fuel_suppliers', function($join) use ($dto) {
            $join->on('fuel_suppliers.vehicle_id', '=', 'vehicles.id')
                ->whereBetween('fuel_supplier_date', [$dto->startDate->format('Y-m-d'), $dto->endDate->format('Y-m-d')])
                ->whereNull('fuel_suppliers.deleted_at');
        })
        ->leftJoin('maintenance_control', function($join) use ($dto) {
            $join->on('maintenance_control.vehicle_id', '=', 'vehicles.id')
                ->whereBetween('maintenance_control_date', [$dto->startDate->format('Y-m-d'), $dto->endDate->format('Y-m-d')])
                ->whereNull('maintenance_control.deleted_at');
        })
        ->leftJoin('vehicle_fines', function($join) use ($dto) {
            $join->on('vehicle_fines.vehicle_id', '=', 'vehicles.id')
                ->whereBetween('vehicle_fine_date', [$dto->startDate->format('Y-m-d'), $dto->endDate->format('Y-m-d')])
                ->whereNull('vehicle_fines.deleted_at');
        })
        ->select(['vehicles.id', 'vehicles.vehicle_plate', 'vehicles.vehicle_model'])
        ->selectRaw('COALESCE(SUM(fuel_suppliers.fuel_supplier_total), 0) + COALESCE(SUM(maintenance_control.maintenance_control_total_cost), 0) + COALESCE(SUM(vehicle_fines.vehicle_fine_amount), 0) as total_cost')
        ->groupBy(['vehicles.id', 'vehicles.vehicle_plate', 'vehicles.vehicle_model']);
    }
}