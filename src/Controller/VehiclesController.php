<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\User;
use App\Model\Entity\Vehicle;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Response;

/**
 * @property \App\Model\Table\VehiclesTable $Vehicles
 */
class VehiclesController extends AppController
{
    public function index(): void
    {
        $user = $this->currentUser();
        $search = trim((string) $this->request->getQuery('q', ''));
        $vehicleType = trim((string) $this->request->getQuery('vehicle_type', ''));
        $fuelType = trim((string) $this->request->getQuery('fuel_type', ''));

        $query = $this->Vehicles->find()
            ->contain(['Owners', 'VehicleModels'])
            ->orderBy(['Vehicles.created_at' => 'DESC']);

        if ($user->isOwner()) {
            $query->where(['Vehicles.user_id' => $user->id]);
        }

        if ($search !== '') {
            $query->where([
                'OR' => [
                    'Vehicles.plate LIKE' => "%{$search}%",
                    'Vehicles.chassis_no LIKE' => "%{$search}%",
                    'Vehicles.colour LIKE' => "%{$search}%",
                    'Owners.name LIKE' => "%{$search}%",
                    'VehicleModels.make LIKE' => "%{$search}%",
                    'VehicleModels.model LIKE' => "%{$search}%",
                    'VehicleModels.variant LIKE' => "%{$search}%",
                ],
            ]);
        }

        if (in_array($vehicleType, ['car', 'motorcycle'], true)) {
            $query->where(['VehicleModels.vehicle_type' => $vehicleType]);
        }

        if (in_array($fuelType, ['petrol', 'hybrid', 'ev'], true)) {
            $query->where(['VehicleModels.fuel_type' => $fuelType]);
        }

        $vehicles = $this->paginate($query, ['limit' => 12]);

        $srTable = $this->fetchTable('ServiceRecords');
        $serviceCounts = [];
        foreach ($srTable->find()->select(['vehicle_id', 'cnt' => $srTable->find()->func()->count('*')])->groupBy(['vehicle_id'])->all() as $row) {
            $serviceCounts[(int) $row->vehicle_id] = (int) $row->cnt;
        }

        $this->set(compact('vehicles', 'serviceCounts', 'search', 'vehicleType', 'fuelType'));
    }

    public function view(int $id): void
    {
        $vehicle = $this->Vehicles->get($id, contain: [
            'Owners',
            'VehicleModels',
            'ServiceRecords' => fn ($q) => $q->contain(['Workshops', 'ServiceTypes'])->orderBy(['ServiceRecords.service_date' => 'DESC', 'ServiceRecords.id' => 'DESC']),
            'Reminders' => fn ($q) => $q->orderBy(['Reminders.status' => 'ASC', 'Reminders.due_date' => 'ASC']),
        ]);

        $this->authorizeOwnerAccess($this->currentUser(), $vehicle);
        $this->set(compact('vehicle'));
    }

    public function add(): ?Response
    {
        $user = $this->currentUser();
        $vehicle = $this->Vehicles->newEmptyEntity();

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $data['user_id'] = $user->isOwner() ? $user->id : (int) ($data['user_id'] ?? 0);
            $data['plate'] = strtoupper(trim((string) ($data['plate'] ?? '')));
            $data['chassis_no'] = !empty($data['chassis_no'])
                ? strtoupper(trim((string) $data['chassis_no']))
                : null;
            $data['road_tax_expiry'] = !empty($data['road_tax_expiry']) ? $data['road_tax_expiry'] : null;
            $data['insurance_expiry'] = !empty($data['insurance_expiry']) ? $data['insurance_expiry'] : null;

            $vehicle = $this->Vehicles->patchEntity($vehicle, $data);
            if ($this->Vehicles->save($vehicle)) {
                $this->Flash->success("Vehicle {$vehicle->plate} registered successfully.");

                return $this->redirect(['action' => 'view', $vehicle->id]);
            }
            $this->Flash->error('Could not register vehicle. Please check the errors below.');
        }

        $owners = $this->Vehicles->Owners->find()
            ->where(['role' => 'owner'])
            ->orderBy(['name' => 'ASC'])
            ->all()
            ->toList();

        $vehicleModels = $this->Vehicles->VehicleModels->find()
            ->orderBy(['make' => 'ASC', 'model' => 'ASC', 'variant' => 'ASC'])
            ->all()
            ->toList();

        $selectedOwnerId = $this->request->getQuery('user_id');
        $this->set(compact('vehicle', 'owners', 'vehicleModels', 'selectedOwnerId'));

        return null;
    }

    public function edit(int $id): ?Response
    {
        $user = $this->currentUser();
        $vehicle = $this->Vehicles->get($id);
        $this->authorizeOwnerAccess($user, $vehicle);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            $data['user_id'] = $user->isOwner() ? $vehicle->user_id : (int) ($data['user_id'] ?? $vehicle->user_id);
            $data['plate'] = strtoupper(trim((string) ($data['plate'] ?? '')));
            $data['chassis_no'] = !empty($data['chassis_no'])
                ? strtoupper(trim((string) $data['chassis_no']))
                : null;
            $data['road_tax_expiry'] = !empty($data['road_tax_expiry']) ? $data['road_tax_expiry'] : null;
            $data['insurance_expiry'] = !empty($data['insurance_expiry']) ? $data['insurance_expiry'] : null;

            $vehicle = $this->Vehicles->patchEntity($vehicle, $data);
            if ($this->Vehicles->save($vehicle)) {
                $this->Flash->success("Vehicle {$vehicle->plate} updated successfully.");

                return $this->redirect(['action' => 'view', $vehicle->id]);
            }
            $this->Flash->error('Could not update vehicle. Please check the errors below.');
        }

        $owners = $this->Vehicles->Owners->find()
            ->where(['role' => 'owner'])
            ->orderBy(['name' => 'ASC'])
            ->all()
            ->toList();

        $vehicleModels = $this->Vehicles->VehicleModels->find()
            ->orderBy(['make' => 'ASC', 'model' => 'ASC', 'variant' => 'ASC'])
            ->all()
            ->toList();

        $this->set(compact('vehicle', 'owners', 'vehicleModels'));

        return null;
    }

    public function delete(int $id): Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $vehicle = $this->Vehicles->get($id);
        $this->authorizeOwnerAccess($this->currentUser(), $vehicle);

        $plate = $vehicle->plate;
        $this->Vehicles->delete($vehicle);
        $this->Flash->success("Vehicle {$plate} and its linked records were deleted.");

        return $this->redirect(['action' => 'index']);
    }

    private function authorizeOwnerAccess(User $user, Vehicle $vehicle): void
    {
        if ($user->isOwner() && (int) $vehicle->user_id !== (int) $user->id) {
            throw new ForbiddenException('You can only view or manage your own vehicles.');
        }
    }
}
