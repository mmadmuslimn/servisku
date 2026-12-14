<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\I18n\Date;

class DashboardController extends AppController
{
    public function index(): void
    {
        $user = $this->currentUser();
        $vehiclesTable = $this->fetchTable('Vehicles');
        $serviceRecordsTable = $this->fetchTable('ServiceRecords');
        $remindersTable = $this->fetchTable('Reminders');
        $usersTable = $this->fetchTable('Users');

        $vehicleQuery = $vehiclesTable->find()->contain(['Owners', 'VehicleModels']);
        $serviceQuery = $serviceRecordsTable->find()
            ->contain(['Vehicles.VehicleModels', 'Vehicles.Owners', 'Workshops', 'ServiceTypes']);
        $reminderQuery = $remindersTable->find()
            ->contain(['Vehicles.VehicleModels', 'Vehicles.Owners']);

        if ($user->isOwner()) {
            $vehicleQuery->where(['Vehicles.user_id' => $user->id]);
            $serviceQuery->matching('Vehicles', fn ($q) => $q->where(['Vehicles.user_id' => $user->id]));
            $reminderQuery->matching('Vehicles', fn ($q) => $q->where(['Vehicles.user_id' => $user->id]));
        } elseif ($user->isWorkshop() && $user->workshop_id) {
            $serviceQuery->where(['ServiceRecords.workshop_id' => $user->workshop_id]);
        }

        $totalVehicles = (clone $vehicleQuery)->count();
        $totalOwners = $user->isOwner() ? 1 : $usersTable->find()->where(['role' => 'owner'])->count();

        $allServices = (clone $serviceQuery)->orderBy(['ServiceRecords.service_date' => 'ASC'])->all()->toList();
        $totalServiceRecords = count($allServices);
        $totalRevenue = 0.0;
        foreach ($allServices as $sr) {
            $totalRevenue += (float) $sr->total_cost;
        }

        $openReminders = (clone $reminderQuery)
            ->where(['Reminders.status' => 'open'])
            ->orderBy(['Reminders.due_date' => 'ASC'])
            ->all()
            ->toList();

        $openRemindersCount = count($openReminders);
        $overdueRemindersCount = count(array_filter($openReminders, fn ($r) => $r->isOverdue()));

        $threshold = Date::today()->addDays(60)->format('Y-m-d');
        $expiringVehiclesCount = (clone $vehicleQuery)
            ->where([
                'OR' => [
                    ['Vehicles.road_tax_expiry IS NOT' => null, 'Vehicles.road_tax_expiry <=' => $threshold],
                    ['Vehicles.insurance_expiry IS NOT' => null, 'Vehicles.insurance_expiry <=' => $threshold],
                ],
            ])
            ->count();

        $recentServices = (clone $serviceQuery)
            ->orderBy(['ServiceRecords.service_date' => 'DESC', 'ServiceRecords.id' => 'DESC'])
            ->limit(6)
            ->all()
            ->toList();

        // Monthly revenue chart (portable grouping across MySQL/Cake Chronos)
        $monthlyMap = [];
        $categoryMap = [];
        foreach ($allServices as $sr) {
            $ym = $sr->service_date->format('Y-m');
            if (!isset($monthlyMap[$ym])) {
                $monthlyMap[$ym] = [
                    'label' => $sr->service_date->format('M Y'),
                    'total' => 0.0,
                ];
            }
            $monthlyMap[$ym]['total'] += (float) $sr->total_cost;

            $cat = ucfirst((string) ($sr->service_type?->category ?? 'other'));
            $categoryMap[$cat] = ($categoryMap[$cat] ?? 0) + 1;
        }
        ksort($monthlyMap);

        $monthLabels = array_column($monthlyMap, 'label');
        $monthTotals = array_map(fn ($v) => round($v, 2), array_column($monthlyMap, 'total'));
        $categoryLabels = array_keys($categoryMap);
        $categoryCounts = array_values($categoryMap);
        $upcomingReminders = array_slice($openReminders, 0, 6);

        $this->set(compact(
            'totalVehicles',
            'totalOwners',
            'totalServiceRecords',
            'totalRevenue',
            'openRemindersCount',
            'overdueRemindersCount',
            'expiringVehiclesCount',
            'recentServices',
            'upcomingReminders',
            'monthLabels',
            'monthTotals',
            'categoryLabels',
            'categoryCounts'
        ));
    }
}
