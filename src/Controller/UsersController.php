<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Event\EventInterface;
use Cake\Http\Response;

/**
 * @property \App\Model\Table\UsersTable $Users
 */
class UsersController extends AppController
{
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        $this->Authentication->addUnauthenticatedActions(['login', 'register']);
    }

    public function login(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $this->viewBuilder()->setLayout('auth');

        $result = $this->Authentication->getResult();
        if ($result && $result->isValid()) {
            $user = $this->currentUser();
            $this->Flash->success('Welcome back, ' . ($user?->name ?? 'User') . '!');
            $redirect = $this->request->getQuery('redirect') ?: ['controller' => 'Dashboard', 'action' => 'index'];

            return $this->redirect($redirect);
        }

        if ($this->request->is('post')) {
            $this->Flash->error('Invalid email address or password.');
        }

        return null;
    }

    public function register(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $this->viewBuilder()->setLayout('auth');

        if ($this->Authentication->getResult()?->isValid()) {
            return $this->redirect(['controller' => 'Dashboard', 'action' => 'index']);
        }

        $user = $this->Users->newEmptyEntity();

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            if (($data['password'] ?? '') !== ($data['password_confirmation'] ?? '')) {
                $user->setError('password_confirmation', ['Password confirmation does not match.']);
            } else {
                $user = $this->Users->patchEntity($user, [
                    'name' => trim((string) ($data['name'] ?? '')),
                    'email' => trim((string) ($data['email'] ?? '')),
                    'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
                    'password' => (string) ($data['password'] ?? ''),
                    'role' => 'owner',
                    'workshop_id' => null,
                ]);

                if ($this->Users->save($user)) {
                    $this->Authentication->setIdentity($user);
                    $this->Flash->success('Owner account created! Welcome to ServisKu, ' . $user->name . '.');

                    return $this->redirect(['controller' => 'Dashboard', 'action' => 'index']);
                }
            }

            $this->Flash->error('Please correct the errors below.');
        }

        $this->set(compact('user'));

        return null;
    }

    public function logout(): Response
    {
        $this->Authentication->logout();
        $this->Flash->info('You have been logged out safely.');

        return $this->redirect(['controller' => 'Users', 'action' => 'login']);
    }

    public function index(): void
    {
        $this->requireRole(['admin']);

        $search = trim((string) $this->request->getQuery('q', ''));
        $role = trim((string) $this->request->getQuery('role', ''));

        $query = $this->Users->find()
            ->contain(['Workshops'])
            ->orderBy(['Users.role' => 'ASC', 'Users.name' => 'ASC']);

        if ($search !== '') {
            $query->where([
                'OR' => [
                    'Users.name LIKE' => "%{$search}%",
                    'Users.email LIKE' => "%{$search}%",
                    'Users.phone LIKE' => "%{$search}%",
                ],
            ]);
        }

        if (in_array($role, ['owner', 'workshop', 'admin'], true)) {
            $query->where(['Users.role' => $role]);
        }

        $users = $query->all()->toList();

        // Count vehicles per user cleanly
        $vehiclesTable = $this->fetchTable('Vehicles');
        $vehicleCounts = [];
        foreach ($vehiclesTable->find()->select(['user_id', 'cnt' => $vehiclesTable->find()->func()->count('*')])->groupBy(['user_id'])->all() as $row) {
            $vehicleCounts[(int) $row->user_id] = (int) $row->cnt;
        }

        $this->set(compact('users', 'vehicleCounts', 'search', 'role'));
    }

    public function add(): ?Response
    {
        $this->requireRole(['admin']);

        $user = $this->Users->newEmptyEntity();
        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $role = (string) ($data['role'] ?? 'owner');
            if ($role === 'workshop' && empty($data['workshop_id'])) {
                $user->setError('workshop_id', ['Assigned workshop is required for Workshop Staff.']);
            } else {
                $data['workshop_id'] = $role === 'workshop' ? (int) $data['workshop_id'] : null;
                $user = $this->Users->patchEntity($user, $data);
                if ($this->Users->save($user)) {
                    $this->Flash->success('User account created.');

                    return $this->redirect(['action' => 'index']);
                }
            }
            $this->Flash->error('Could not create user. Please check the form.');
        }

        $workshops = $this->Users->Workshops->find('list')->orderBy(['Workshops.name' => 'ASC'])->toArray();
        $this->set(compact('user', 'workshops'));

        return null;
    }

    public function edit(int $id): ?Response
    {
        $authUser = $this->requireRole(['admin']);
        $user = $this->Users->get($id);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            $role = (string) ($data['role'] ?? $user->role);

            if ((int) $user->id === (int) $authUser->id && $role !== 'admin') {
                $this->Flash->error('You cannot demote your own active admin account.');
            } elseif ($role === 'workshop' && empty($data['workshop_id'])) {
                $user->setError('workshop_id', ['Assigned workshop is required for Workshop Staff.']);
                $this->Flash->error('Please select a workshop for Workshop Staff.');
            } else {
                $data['workshop_id'] = $role === 'workshop' ? (int) $data['workshop_id'] : null;
                if (empty($data['password'])) {
                    unset($data['password']);
                }
                $user = $this->Users->patchEntity($user, $data);
                if ($this->Users->save($user)) {
                    $this->Flash->success('User account updated.');

                    return $this->redirect(['action' => 'index']);
                }
                $this->Flash->error('Could not update user. Please check the form.');
            }
        }

        $workshops = $this->Users->Workshops->find('list')->orderBy(['Workshops.name' => 'ASC'])->toArray();
        $this->set(compact('user', 'workshops'));

        return null;
    }

    public function delete(int $id): Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $authUser = $this->requireRole(['admin']);

        if ((int) $id === (int) $authUser->id) {
            $this->Flash->error('You cannot delete your own account.');

            return $this->redirect(['action' => 'index']);
        }

        $user = $this->Users->get($id);
        $this->Users->delete($user);
        $this->Flash->success('User account deleted.');

        return $this->redirect(['action' => 'index']);
    }
}
