<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\User;
use App\Model\Entity\Vehicle;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Response;
use Cake\I18n\DateTime;

/**
 * @property \App\Model\Table\RemindersTable $Reminders
 */
class RemindersController extends AppController
{
    public function index(): void
    {
        $user = $this->currentUser();
        $search = trim((string) $this->request->getQuery('q', ''));
        $status = trim((string) $this->request->getQuery('status', ''));

        $query = $this->Reminders->find()
            ->contain(['Vehicles.Owners', 'Vehicles.VehicleModels', 'ServiceRecords'])
            ->orderBy(['Reminders.status' => 'ASC', 'Reminders.due_date' => 'ASC']);

        if ($user->isOwner()) {
            $query->where(['Vehicles.user_id' => $user->id]);
        }

        if ($search !== '') {
            $query->where([
                'OR' => [
                    'Reminders.title LIKE' => "%{$search}%",
                    'Vehicles.plate LIKE' => "%{$search}%",
                    'Owners.name LIKE' => "%{$search}%",
                ],
            ]);
        }

        if (in_array($status, ['open', 'done'], true)) {
            $query->where(['Reminders.status' => $status]);
        }

        $reminders = $query->all()->toList();
        if ($status === 'overdue') {
            $reminders = array_values(array_filter($reminders, fn ($r) => $r->isOverdue()));
        }

        $this->set(compact('reminders', 'search', 'status'));
    }

    public function add(): ?Response
    {
        $user = $this->currentUser();
        $reminder = $this->Reminders->newEmptyEntity();

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $vehicle = $this->Reminders->Vehicles->get((int) ($data['vehicle_id'] ?? 0));
            $this->authorizeVehicleOwner($user, $vehicle);

            $type = (string) ($data['reminder_type'] ?? 'mileage');
            $dueDate = !empty($data['due_date']) ? $data['due_date'] : null;
            $dueMileage = isset($data['due_mileage']) && $data['due_mileage'] !== '' ? (int) $data['due_mileage'] : null;

            $reminder = $this->Reminders->patchEntity($reminder, [
                'vehicle_id' => $vehicle->id,
                'service_record_id' => !empty($data['service_record_id']) ? (int) $data['service_record_id'] : null,
                'title' => trim((string) ($data['title'] ?? '')),
                'reminder_type' => $type,
                'due_date' => $dueDate,
                'due_mileage' => $dueMileage,
                'status' => 'open',
            ]);

            if ($type === 'date' && $dueDate === null) {
                $reminder->setError('due_date', ['Due date is required for Date reminders.']);
            }
            if ($type === 'mileage' && $dueMileage === null) {
                $reminder->setError('due_mileage', ['Due mileage is required for Mileage reminders.']);
            }

            if (!$reminder->hasErrors() && $this->Reminders->save($reminder)) {
                $this->Flash->success('Maintenance reminder scheduled.');

                return $this->redirect(['action' => 'index']);
            }

            $this->Flash->error('Could not save reminder. Please check the errors below.');
        }

        $vehiclesQuery = $this->Reminders->Vehicles->find()->contain(['Owners', 'VehicleModels'])->orderBy(['Vehicles.plate' => 'ASC']);
        $srQuery = $this->Reminders->ServiceRecords->find()->contain(['Vehicles'])->orderBy(['ServiceRecords.service_date' => 'DESC'])->limit(30);

        if ($user->isOwner()) {
            $vehiclesQuery->where(['Vehicles.user_id' => $user->id]);
            $srQuery->where(['Vehicles.user_id' => $user->id]);
        }

        $vehicles = $vehiclesQuery->all()->toList();
        $serviceRecords = $srQuery->all()->toList();
        $selectedVehicleId = $this->request->getQuery('vehicle_id');

        $this->set(compact('reminder', 'vehicles', 'serviceRecords', 'selectedVehicleId'));

        return null;
    }

    public function edit(int $id): ?Response
    {
        $user = $this->currentUser();
        $reminder = $this->Reminders->get($id, contain: ['Vehicles']);
        $this->authorizeVehicleOwner($user, $reminder->vehicle);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            $targetVehicle = $this->Reminders->Vehicles->get((int) ($data['vehicle_id'] ?? $reminder->vehicle_id));
            $this->authorizeVehicleOwner($user, $targetVehicle);

            $type = (string) ($data['reminder_type'] ?? $reminder->reminder_type);
            $status = (string) ($data['status'] ?? $reminder->status);
            $dueDate = !empty($data['due_date']) ? $data['due_date'] : null;
            $dueMileage = isset($data['due_mileage']) && $data['due_mileage'] !== '' ? (int) $data['due_mileage'] : null;

            $reminder = $this->Reminders->patchEntity($reminder, [
                'vehicle_id' => $targetVehicle->id,
                'service_record_id' => !empty($data['service_record_id']) ? (int) $data['service_record_id'] : null,
                'title' => trim((string) ($data['title'] ?? '')),
                'reminder_type' => $type,
                'due_date' => $dueDate,
                'due_mileage' => $dueMileage,
                'status' => $status,
                'completed_at' => $status === 'done' ? ($reminder->completed_at ?? DateTime::now()) : null,
            ]);

            if (!$reminder->hasErrors() && $this->Reminders->save($reminder)) {
                $this->Flash->success('Maintenance reminder updated.');

                return $this->redirect(['action' => 'index']);
            }

            $this->Flash->error('Could not update reminder.');
        }

        $vehiclesQuery = $this->Reminders->Vehicles->find()->contain(['Owners', 'VehicleModels'])->orderBy(['Vehicles.plate' => 'ASC']);
        $srQuery = $this->Reminders->ServiceRecords->find()->contain(['Vehicles'])->orderBy(['ServiceRecords.service_date' => 'DESC'])->limit(30);

        if ($user->isOwner()) {
            $vehiclesQuery->where(['Vehicles.user_id' => $user->id]);
            $srQuery->where(['Vehicles.user_id' => $user->id]);
        }

        $vehicles = $vehiclesQuery->all()->toList();
        $serviceRecords = $srQuery->all()->toList();

        $this->set(compact('reminder', 'vehicles', 'serviceRecords'));

        return null;
    }

    public function markDone(int $id): Response
    {
        $this->request->allowMethod(['post']);
        $reminder = $this->Reminders->get($id, contain: ['Vehicles']);
        $this->authorizeVehicleOwner($this->currentUser(), $reminder->vehicle);

        $reminder->status = 'done';
        $reminder->completed_at = DateTime::now();
        $this->Reminders->saveOrFail($reminder);

        $this->Flash->success("Reminder \"{$reminder->title}\" marked as done.");

        return $this->redirect(['action' => 'index']);
    }

    public function markNotified(int $id): Response
    {
        $this->request->allowMethod(['post']);
        $reminder = $this->Reminders->get($id, contain: ['Vehicles']);
        $this->authorizeVehicleOwner($this->currentUser(), $reminder->vehicle);

        $reminder->notified_at = DateTime::now();
        $this->Reminders->saveOrFail($reminder);

        $this->Flash->info("Notification timestamp logged for \"{$reminder->title}\".");

        return $this->redirect(['action' => 'index']);
    }

    public function delete(int $id): Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $reminder = $this->Reminders->get($id, contain: ['Vehicles']);
        $this->authorizeVehicleOwner($this->currentUser(), $reminder->vehicle);

        $this->Reminders->delete($reminder);
        $this->Flash->success('Maintenance reminder deleted.');

        return $this->redirect(['action' => 'index']);
    }

    private function authorizeVehicleOwner(User $user, Vehicle $vehicle): void
    {
        if ($user->isOwner() && (int) $vehicle->user_id !== (int) $user->id) {
            throw new ForbiddenException('You can only manage reminders for your own vehicles.');
        }
    }
}
