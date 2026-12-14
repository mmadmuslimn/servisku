<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Database\Exception\DatabaseException;
use Cake\Event\EventInterface;
use Cake\Http\Response;

/**
 * @property \App\Model\Table\PartsTable $Parts
 */
class PartsController extends AppController
{
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->requireRole(['admin']);
    }

    public function index(): void
    {
        $search = trim((string) $this->request->getQuery('q', ''));
        $query = $this->Parts->find()->orderBy(['name' => 'ASC']);

        if ($search !== '') {
            $query->where([
                'OR' => [
                    'part_no LIKE' => "%{$search}%",
                    'name LIKE' => "%{$search}%",
                ],
            ]);
        }

        $parts = $this->paginate($query, ['limit' => 12]);

        $usageCounts = [];
        $srpTable = $this->fetchTable('ServiceRecordParts');
        foreach ($srpTable->find()->select(['part_id', 'cnt' => $srpTable->find()->func()->count('*')])->groupBy(['part_id'])->all() as $row) {
            $usageCounts[(int) $row->part_id] = (int) $row->cnt;
        }

        $this->set(compact('parts', 'usageCounts', 'search'));
    }

    public function add(): ?Response
    {
        $part = $this->Parts->newEmptyEntity();

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $data['part_no'] = strtoupper(trim((string) ($data['part_no'] ?? '')));
            $part = $this->Parts->patchEntity($part, $data);

            if ($this->Parts->save($part)) {
                $this->Flash->success('Part added to catalogue.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Could not save part.');
        }

        $this->set(compact('part'));

        return null;
    }

    public function edit(int $id): ?Response
    {
        $part = $this->Parts->get($id);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            $data['part_no'] = strtoupper(trim((string) ($data['part_no'] ?? '')));
            $part = $this->Parts->patchEntity($part, $data);

            if ($this->Parts->save($part)) {
                $this->Flash->success('Part updated.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Could not update part.');
        }

        $this->set(compact('part'));

        return null;
    }

    public function delete(int $id): Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $part = $this->Parts->get($id);

        try {
            $this->Parts->delete($part);
            $this->Flash->success('Part removed from catalogue.');
        } catch (DatabaseException $e) {
            $this->Flash->error('Cannot delete this part because it is used in existing service record invoices.');
        }

        return $this->redirect(['action' => 'index']);
    }
}
