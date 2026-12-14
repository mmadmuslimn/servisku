<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\ServiceRecord;
use App\Model\Entity\User;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Response;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * @property \App\Model\Table\ServiceRecordsTable $ServiceRecords
 */
class ServiceRecordsController extends AppController
{
    public function index(): void
    {
        $user = $this->currentUser();
        $search = trim((string) $this->request->getQuery('q', ''));
        $workshopId = trim((string) $this->request->getQuery('workshop_id', ''));
        $serviceTypeId = trim((string) $this->request->getQuery('service_type_id', ''));
        $paymentMethod = trim((string) $this->request->getQuery('payment_method', ''));
        $warranty = trim((string) $this->request->getQuery('under_warranty', ''));

        $query = $this->ServiceRecords->find()
            ->contain(['Vehicles.VehicleModels', 'Vehicles.Owners', 'Workshops', 'ServiceTypes'])
            ->orderBy(['ServiceRecords.service_date' => 'DESC', 'ServiceRecords.id' => 'DESC']);

        if ($user->isOwner()) {
            $query->where(['Vehicles.user_id' => $user->id]);
        }

        if ($search !== '') {
            $query->where([
                'OR' => [
                    'ServiceRecords.invoice_no LIKE' => "%{$search}%",
                    'ServiceRecords.technician_name LIKE' => "%{$search}%",
                    'ServiceRecords.notes LIKE' => "%{$search}%",
                    'Vehicles.plate LIKE' => "%{$search}%",
                    'Owners.name LIKE' => "%{$search}%",
                ],
            ]);
        }

        if ($workshopId !== '') {
            $query->where(['ServiceRecords.workshop_id' => (int) $workshopId]);
        }

        if ($serviceTypeId !== '') {
            $query->where(['ServiceRecords.service_type_id' => (int) $serviceTypeId]);
        }

        if (in_array($paymentMethod, ['cash', 'card', 'ewallet'], true)) {
            $query->where(['ServiceRecords.payment_method' => $paymentMethod]);
        }

        if ($warranty === '1' || $warranty === '0') {
            $query->where(['ServiceRecords.under_warranty' => $warranty === '1']);
        }

        $serviceRecords = $this->paginate($query, ['limit' => 12]);

        $srpTable = $this->fetchTable('ServiceRecordParts');
        $partCounts = [];
        foreach ($srpTable->find()->select(['service_record_id', 'cnt' => $srpTable->find()->func()->count('*')])->groupBy(['service_record_id'])->all() as $row) {
            $partCounts[(int) $row->service_record_id] = (int) $row->cnt;
        }

        $workshops = $this->ServiceRecords->Workshops->find()->orderBy(['name' => 'ASC'])->all()->toList();
        $serviceTypes = $this->ServiceRecords->ServiceTypes->find()->orderBy(['name' => 'ASC'])->all()->toList();

        $this->set(compact(
            'serviceRecords',
            'partCounts',
            'workshops',
            'serviceTypes',
            'search',
            'workshopId',
            'serviceTypeId',
            'paymentMethod',
            'warranty'
        ));
    }

    public function view(int $id): void
    {
        $serviceRecord = $this->ServiceRecords->get($id, contain: [
            'Vehicles.Owners',
            'Vehicles.VehicleModels',
            'Workshops',
            'ServiceTypes',
            'ServiceRecordParts.Parts',
            'Reminders',
        ]);

        $this->authorizeOwnerAccess($this->currentUser(), $serviceRecord);
        $this->set(compact('serviceRecord'));
    }

    public function add(): ?Response
    {
        $user = $this->requireRole(['admin', 'workshop']);
        $serviceRecord = $this->ServiceRecords->newEmptyEntity();

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $partsInput = is_array($data['parts'] ?? null) ? $data['parts'] : [];

            $partsTotal = 0.0;
            $cleanParts = [];
            foreach ($partsInput as $item) {
                $pid = (int) ($item['part_id'] ?? 0);
                $qty = (int) ($item['quantity'] ?? 0);
                $price = (float) ($item['unit_price'] ?? 0);
                if ($pid > 0 && $qty > 0) {
                    $cleanParts[] = [
                        'part_id' => $pid,
                        'quantity' => $qty,
                        'unit_price' => round(max(0.0, $price), 2),
                    ];
                    $partsTotal += $qty * round(max(0.0, $price), 2);
                }
            }

            $labourCost = round(max(0.0, (float) ($data['labour_cost'] ?? 0)), 2);
            $totalCost = round($labourCost + $partsTotal, 2);

            $invoiceNo = !empty($data['invoice_no'])
                ? strtoupper(trim((string) $data['invoice_no']))
                : $this->generateInvoiceNumber();

            $payload = [
                'vehicle_id' => (int) ($data['vehicle_id'] ?? 0),
                'workshop_id' => !empty($data['workshop_id']) ? (int) $data['workshop_id'] : null,
                'service_type_id' => !empty($data['service_type_id']) ? (int) $data['service_type_id'] : null,
                'invoice_no' => $invoiceNo,
                'service_date' => $data['service_date'] ?? date('Y-m-d'),
                'mileage' => (int) ($data['mileage'] ?? 0),
                'technician_name' => trim((string) ($data['technician_name'] ?? '')) ?: null,
                'labour_cost' => $labourCost,
                'total_cost' => $totalCost,
                'payment_method' => !empty($data['payment_method']) ? $data['payment_method'] : null,
                'under_warranty' => !empty($data['under_warranty']),
                'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            ];

            $serviceRecord = $this->ServiceRecords->patchEntity($serviceRecord, $payload);

            if (!$serviceRecord->hasErrors()) {
                $saved = $this->ServiceRecords->getConnection()->transactional(function () use ($serviceRecord, $cleanParts, $data) {
                    if (!$this->ServiceRecords->save($serviceRecord)) {
                        return false;
                    }

                    $srpTable = $this->fetchTable('ServiceRecordParts');
                    foreach ($cleanParts as $cp) {
                        $partRow = $srpTable->newEntity([
                            'service_record_id' => $serviceRecord->id,
                            'part_id' => $cp['part_id'],
                            'quantity' => $cp['quantity'],
                            'unit_price' => $cp['unit_price'],
                        ]);
                        $srpTable->saveOrFail($partRow);
                    }

                    // Update vehicle current_mileage if higher
                    $vehicle = $this->ServiceRecords->Vehicles->get($serviceRecord->vehicle_id);
                    if ((int) $serviceRecord->mileage > (int) $vehicle->current_mileage) {
                        $vehicle->current_mileage = (int) $serviceRecord->mileage;
                        $this->ServiceRecords->Vehicles->saveOrFail($vehicle);
                    }

                    // Auto-create next service reminder if checked and service type has intervals
                    if (!empty($data['auto_reminder']) && $serviceRecord->service_type_id) {
                        $st = $this->ServiceRecords->ServiceTypes->get($serviceRecord->service_type_id);
                        if ($st->interval_km || $st->interval_months) {
                            $remindersTable = $this->fetchTable('Reminders');
                            $dueDate = $st->interval_months
                                ? $serviceRecord->service_date->addMonths((int) $st->interval_months)->format('Y-m-d')
                                : null;
                            $dueMileage = $st->interval_km
                                ? ((int) $serviceRecord->mileage + (int) $st->interval_km)
                                : null;

                            $rem = $remindersTable->newEntity([
                                'vehicle_id' => $serviceRecord->vehicle_id,
                                'service_record_id' => $serviceRecord->id,
                                'title' => 'Next ' . $st->name,
                                'reminder_type' => $st->interval_km ? 'mileage' : 'date',
                                'due_date' => $dueDate,
                                'due_mileage' => $dueMileage,
                                'status' => 'open',
                            ]);
                            $remindersTable->saveOrFail($rem);
                        }
                    }

                    return true;
                });

                if ($saved) {
                    $this->Flash->success("Service record {$serviceRecord->invoice_no} saved with total RM " . number_format((float) $serviceRecord->total_cost, 2) . '.');

                    return $this->redirect(['action' => 'view', $serviceRecord->id]);
                }
            }

            $this->Flash->error('Could not save service record. Please check the form.');
        }

        $vehicles = $this->ServiceRecords->Vehicles->find()->contain(['Owners', 'VehicleModels'])->orderBy(['Vehicles.plate' => 'ASC'])->all()->toList();
        $workshops = $this->ServiceRecords->Workshops->find()->orderBy(['name' => 'ASC'])->all()->toList();
        $serviceTypes = $this->ServiceRecords->ServiceTypes->find()->orderBy(['name' => 'ASC'])->all()->toList();
        $parts = $this->fetchTable('Parts')->find()->orderBy(['name' => 'ASC'])->all()->toList();

        $selectedVehicleId = $this->request->getQuery('vehicle_id');
        $defaultWorkshopId = $user->workshop_id;
        $suggestedInvoiceNo = $this->generateInvoiceNumber();

        $this->set(compact('serviceRecord', 'vehicles', 'workshops', 'serviceTypes', 'parts', 'selectedVehicleId', 'defaultWorkshopId', 'suggestedInvoiceNo'));

        return null;
    }

    public function edit(int $id): ?Response
    {
        $this->requireRole(['admin', 'workshop']);
        $serviceRecord = $this->ServiceRecords->get($id, contain: ['ServiceRecordParts']);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            $partsInput = is_array($data['parts'] ?? null) ? $data['parts'] : [];

            $partsTotal = 0.0;
            $cleanParts = [];
            foreach ($partsInput as $item) {
                $pid = (int) ($item['part_id'] ?? 0);
                $qty = (int) ($item['quantity'] ?? 0);
                $price = (float) ($item['unit_price'] ?? 0);
                if ($pid > 0 && $qty > 0) {
                    $cleanParts[] = [
                        'part_id' => $pid,
                        'quantity' => $qty,
                        'unit_price' => round(max(0.0, $price), 2),
                    ];
                    $partsTotal += $qty * round(max(0.0, $price), 2);
                }
            }

            $labourCost = round(max(0.0, (float) ($data['labour_cost'] ?? 0)), 2);
            $totalCost = round($labourCost + $partsTotal, 2);

            $payload = [
                'vehicle_id' => (int) ($data['vehicle_id'] ?? $serviceRecord->vehicle_id),
                'workshop_id' => !empty($data['workshop_id']) ? (int) $data['workshop_id'] : null,
                'service_type_id' => !empty($data['service_type_id']) ? (int) $data['service_type_id'] : null,
                'invoice_no' => !empty($data['invoice_no'])
                    ? strtoupper(trim((string) $data['invoice_no']))
                    : $serviceRecord->invoice_no,
                'service_date' => $data['service_date'] ?? $serviceRecord->service_date,
                'mileage' => (int) ($data['mileage'] ?? $serviceRecord->mileage),
                'technician_name' => trim((string) ($data['technician_name'] ?? '')) ?: null,
                'labour_cost' => $labourCost,
                'total_cost' => $totalCost,
                'payment_method' => !empty($data['payment_method']) ? $data['payment_method'] : null,
                'under_warranty' => !empty($data['under_warranty']),
                'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            ];

            $serviceRecord = $this->ServiceRecords->patchEntity($serviceRecord, $payload);

            if (!$serviceRecord->hasErrors()) {
                $saved = $this->ServiceRecords->getConnection()->transactional(function () use ($serviceRecord, $cleanParts) {
                    if (!$this->ServiceRecords->save($serviceRecord)) {
                        return false;
                    }

                    $srpTable = $this->fetchTable('ServiceRecordParts');
                    $srpTable->deleteAll(['service_record_id' => $serviceRecord->id]);
                    foreach ($cleanParts as $cp) {
                        $srpTable->saveOrFail($srpTable->newEntity([
                            'service_record_id' => $serviceRecord->id,
                            'part_id' => $cp['part_id'],
                            'quantity' => $cp['quantity'],
                            'unit_price' => $cp['unit_price'],
                        ]));
                    }

                    $vehicle = $this->ServiceRecords->Vehicles->get($serviceRecord->vehicle_id);
                    if ((int) $serviceRecord->mileage > (int) $vehicle->current_mileage) {
                        $vehicle->current_mileage = (int) $serviceRecord->mileage;
                        $this->ServiceRecords->Vehicles->saveOrFail($vehicle);
                    }

                    return true;
                });

                if ($saved) {
                    $this->Flash->success("Service record {$serviceRecord->invoice_no} updated successfully.");

                    return $this->redirect(['action' => 'view', $serviceRecord->id]);
                }
            }

            $this->Flash->error('Could not update service record. Please check the form.');
        }

        $vehicles = $this->ServiceRecords->Vehicles->find()->contain(['Owners', 'VehicleModels'])->orderBy(['Vehicles.plate' => 'ASC'])->all()->toList();
        $workshops = $this->ServiceRecords->Workshops->find()->orderBy(['name' => 'ASC'])->all()->toList();
        $serviceTypes = $this->ServiceRecords->ServiceTypes->find()->orderBy(['name' => 'ASC'])->all()->toList();
        $parts = $this->fetchTable('Parts')->find()->orderBy(['name' => 'ASC'])->all()->toList();

        $this->set(compact('serviceRecord', 'vehicles', 'workshops', 'serviceTypes', 'parts'));

        return null;
    }

    public function delete(int $id): Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $this->requireRole(['admin', 'workshop']);

        $serviceRecord = $this->ServiceRecords->get($id);
        $inv = $serviceRecord->invoice_no ?? ('#' . $serviceRecord->id);
        $this->ServiceRecords->delete($serviceRecord);
        $this->Flash->success("Service record {$inv} deleted.");

        return $this->redirect(['action' => 'index']);
    }

    public function exportPdf(int $id): Response
    {
        $serviceRecord = $this->ServiceRecords->get($id, contain: [
            'Vehicles.Owners',
            'Vehicles.VehicleModels',
            'Workshops',
            'ServiceTypes',
            'ServiceRecordParts.Parts',
        ]);

        $this->authorizeOwnerAccess($this->currentUser(), $serviceRecord);

        $this->viewBuilder()->disableAutoLayout();
        $this->set(compact('serviceRecord'));
        $html = (string) $this->render('/Pdf/service_invoice')->getBody();

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'ServisKu_' . ($serviceRecord->invoice_no ?: 'REC-' . $serviceRecord->id) . '.pdf';

        return $this->response
            ->withType('pdf')
            ->withHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->withStringBody($dompdf->output());
    }

    private function generateInvoiceNumber(): string
    {
        $prefix = 'INV-' . date('Y-m') . '-';
        $latest = $this->ServiceRecords->find()
            ->select(['invoice_no'])
            ->where(['invoice_no LIKE' => $prefix . '%'])
            ->orderBy(['id' => 'DESC'])
            ->first();

        $next = 1;
        if ($latest && $latest->invoice_no && preg_match('/(\d+)$/', $latest->invoice_no, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function authorizeOwnerAccess(User $user, ServiceRecord $serviceRecord): void
    {
        if ($user->isOwner() && (int) $serviceRecord->vehicle?->user_id !== (int) $user->id) {
            throw new ForbiddenException('You can only view your own vehicle service records.');
        }
    }
}
