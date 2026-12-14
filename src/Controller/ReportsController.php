<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;
use Dompdf\Dompdf;
use Dompdf\Options;

class ReportsController extends AppController
{
    public function index(): void
    {
        [$records, $filters] = $this->filteredRecords();
        $summary = $this->summarize($records);
        $workshops = $this->fetchTable('Workshops')->find()->orderBy(['name' => 'ASC'])->all()->toList();

        $this->set(compact('records', 'filters', 'summary', 'workshops'));
    }

    public function exportPdf(): Response
    {
        [$records, $filters] = $this->filteredRecords();
        $summary = $this->summarize($records);

        $this->viewBuilder()->disableAutoLayout();
        $this->set(compact('records', 'filters', 'summary'));
        $html = (string) $this->render('/Pdf/service_report')->getBody();

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'ServisKu_Summary_Report_' . date('Ymd_His') . '.pdf';
        $disposition = $this->request->getQuery('download') ? 'attachment' : 'inline';

        return $this->response
            ->withType('pdf')
            ->withHeader('Content-Disposition', $disposition . '; filename="' . $filename . '"')
            ->withStringBody($dompdf->output());
    }

    private function filteredRecords(): array
    {
        $user = $this->currentUser();
        $filters = [
            'date_from' => trim((string) $this->request->getQuery('date_from', '')),
            'date_to' => trim((string) $this->request->getQuery('date_to', '')),
            'workshop_id' => trim((string) $this->request->getQuery('workshop_id', '')),
            'category' => trim((string) $this->request->getQuery('category', '')),
            'plate' => strtoupper(trim((string) $this->request->getQuery('plate', ''))),
            'payment_method' => trim((string) $this->request->getQuery('payment_method', '')),
            'under_warranty' => trim((string) $this->request->getQuery('under_warranty', '')),
        ];

        $query = $this->fetchTable('ServiceRecords')->find()
            ->contain(['Vehicles.Owners', 'Vehicles.VehicleModels', 'Workshops', 'ServiceTypes', 'ServiceRecordParts'])
            ->orderBy(['ServiceRecords.service_date' => 'DESC', 'ServiceRecords.id' => 'DESC']);

        if ($user->isOwner()) {
            $query->where(['Vehicles.user_id' => $user->id]);
        }

        if ($filters['date_from'] !== '') {
            $query->where(['ServiceRecords.service_date >=' => $filters['date_from']]);
        }
        if ($filters['date_to'] !== '') {
            $query->where(['ServiceRecords.service_date <=' => $filters['date_to']]);
        }
        if ($filters['workshop_id'] !== '') {
            $query->where(['ServiceRecords.workshop_id' => (int) $filters['workshop_id']]);
        }
        if (in_array($filters['category'], ['periodic', 'repair', 'tyre', 'other'], true)) {
            $query->where(['ServiceTypes.category' => $filters['category']]);
        }
        if ($filters['plate'] !== '') {
            $query->where(['Vehicles.plate LIKE' => '%' . $filters['plate'] . '%']);
        }
        if (in_array($filters['payment_method'], ['cash', 'card', 'ewallet'], true)) {
            $query->where(['ServiceRecords.payment_method' => $filters['payment_method']]);
        }
        if ($filters['under_warranty'] === '1' || $filters['under_warranty'] === '0') {
            $query->where(['ServiceRecords.under_warranty' => $filters['under_warranty'] === '1']);
        }

        $records = $query->all()->toList();

        return [$records, $filters];
    }

    private function summarize(array $records): array
    {
        $totalLabour = 0.0;
        $grandTotal = 0.0;
        $warrantyCount = 0;

        foreach ($records as $sr) {
            $totalLabour += (float) $sr->labour_cost;
            $grandTotal += (float) $sr->total_cost;
            if ($sr->under_warranty) {
                $warrantyCount++;
            }
        }

        $totalParts = max(0.0, round($grandTotal - $totalLabour, 2));

        return [
            'count' => count($records),
            'total_parts' => $totalParts,
            'total_labour' => round($totalLabour, 2),
            'grand_total' => round($grandTotal, 2),
            'warranty_count' => $warrantyCount,
        ];
    }
}
