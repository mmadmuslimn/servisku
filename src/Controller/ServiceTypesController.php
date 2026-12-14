<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Event\EventInterface;
use Cake\Http\Response;

/**
 * @property \App\Model\Table\ServiceTypesTable $ServiceTypes
 */
class ServiceTypesController extends AppController
{
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->requireRole(['admin']);
    }

    public function index(): void
    {
        $search = trim((string) $this->request->getQuery('q', ''));
        $category = trim((string) $this->request->getQuery('category', ''));

        $query = $this->ServiceTypes->find()->orderBy(['category' => 'ASC', 'name' => 'ASC']);

        if ($search !== '') {
            $query->where([
                'OR' => [
                    'name LIKE' => "%{$search}%",
                    'description LIKE' => "%{$search}%",
                ],
            ]);
        }
        if (in_array($category, ['periodic', 'repair', 'tyre', 'other'], true)) {
            $query->where(['category' => $category]);
        }

        $serviceTypes = $this->paginate($query, ['limit' => 12]);

        $usageCounts = [];
        $srTable = $this->fetchTable('ServiceRecords');
        foreach ($srTable->find()->select(['service_type_id', 'cnt' => $srTable->find()->func()->count('*')])->where(['service_type_id IS NOT' => null])->groupBy(['service_type_id'])->all() as $row) {
            $usageCounts[(int) $row->service_type_id] = (int) $row->cnt;
        }

        $this->set(compact('serviceTypes', 'usageCounts', 'search', 'category'));
    }

    public function add(): ?Response
    {
        $serviceType = $this->ServiceTypes->newEmptyEntity();

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $data['interval_km'] = isset($data['interval_km']) && $data['interval_km'] !== '' ? (int) $data['interval_km'] : null;
            $data['interval_months'] = isset($data['interval_months']) && $data['interval_months'] !== '' ? (int) $data['interval_months'] : null;
            $serviceType = $this->ServiceTypes->patchEntity($serviceType, $data);

            if ($this->ServiceTypes->save($serviceType)) {
                $this->Flash->success('Service type created.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Could not save service type.');
        }

        $this->set(compact('serviceType'));

        return null;
    }

    public function edit(int $id): ?Response
    {
        $serviceType = $this->ServiceTypes->get($id);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            $data['interval_km'] = isset($data['interval_km']) && $data['interval_km'] !== '' ? (int) $data['interval_km'] : null;
            $data['interval_months'] = isset($data['interval_months']) && $data['interval_months'] !== '' ? (int) $data['interval_months'] : null;
            $serviceType = $this->ServiceTypes->patchEntity($serviceType, $data);

            if ($this->ServiceTypes->save($serviceType)) {
                $this->Flash->success('Service type updated.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Could not update service type.');
        }

        $this->set(compact('serviceType'));

        return null;
    }

    public function delete(int $id): Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $serviceType = $this->ServiceTypes->get($id);
        $this->ServiceTypes->delete($serviceType);
        $this->Flash->success('Service type deleted.');

        return $this->redirect(['action' => 'index']);
    }
}
