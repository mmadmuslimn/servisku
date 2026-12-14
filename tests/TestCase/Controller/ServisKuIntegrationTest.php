<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Entity\User;
use Cake\Datasource\ConnectionManager;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Migrations\Migrations;

class ServisKuIntegrationTest extends TestCase
{
    use IntegrationTestTrait;

    protected function setUp(): void
    {
        parent::setUp();

        $conn = ConnectionManager::get('test');
        $conn->execute('SET FOREIGN_KEY_CHECKS = 0');
        foreach ([
            'cake_seeds',
            'reminders',
            'service_record_parts',
            'service_records',
            'parts',
            'service_types',
            'vehicles',
            'vehicle_models',
            'users',
            'workshops',
        ] as $table) {
            $conn->execute("TRUNCATE TABLE `{$table}`");
        }
        $conn->execute('SET FOREIGN_KEY_CHECKS = 1');

        $migrations = new Migrations(['connection' => 'test']);
        $migrations->seed(['seed' => 'ServisKuSeed']);
    }

    private function loginAs(string $email): User
    {
        /** @var User $user */
        $user = TableRegistry::getTableLocator()->get('Users')
            ->find()
            ->where(['email' => $email])
            ->firstOrFail();

        $this->session(['Auth' => $user]);

        return $user;
    }

    public function testGuestRedirectAndOwnerRegistration(): void
    {
        $this->get('/dashboard');
        $this->assertRedirectContains('/login');

        $this->enableCsrfToken();
        $this->post('/users/register', [
            'name' => 'Farah Nadia',
            'email' => 'farah@example.test',
            'phone' => '012-999 8877',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);
        $this->assertRedirect(['controller' => 'Dashboard', 'action' => 'index']);

        $users = TableRegistry::getTableLocator()->get('Users');
        $created = $users->find()->where(['email' => 'farah@example.test'])->first();
        $this->assertNotNull($created);
        $this->assertSame('owner', $created->role);
        $this->assertNull($created->workshop_id);
    }

    public function testRbacBlocksOwnerFromAdminCataloguesAndOtherOwnersVehicles(): void
    {
        $aiman = $this->loginAs('aiman@example.test');
        $vehiclesTable = TableRegistry::getTableLocator()->get('Vehicles');

        $siti = TableRegistry::getTableLocator()->get('Users')->find()->where(['email' => 'siti@example.test'])->firstOrFail();
        $sitiVehicle = $vehiclesTable->find()->where(['user_id' => $siti->id])->firstOrFail();
        $aimanVehicle = $vehiclesTable->find()->where(['user_id' => $aiman->id])->firstOrFail();

        foreach (['/users', '/parts', '/workshops', '/vehicle-models', '/service-types', '/service-records/add'] as $url) {
            $this->get($url);
            $this->assertResponseCode(403);
        }

        $this->get("/vehicles/view/{$sitiVehicle->id}");
        $this->assertResponseCode(403);

        $this->get("/vehicles/view/{$aimanVehicle->id}");
        $this->assertResponseOk();
        $this->assertResponseContains('VKB 8821');
    }

    public function testAdminCanManageMasterDataAndStaffAssignment(): void
    {
        $this->loginAs('admin@servisku.my');
        $this->enableCsrfToken();

        $workshop = TableRegistry::getTableLocator()->get('Workshops')->find()->firstOrFail();

        $this->post('/workshops/add', [
            'name' => 'Honda 3S Bangi',
            'city' => 'Bangi',
            'state' => 'Selangor',
            'postcode' => '43650',
            'is_authorised' => '1',
        ]);
        $this->assertResponseCode(302);

        $this->post('/vehicle-models/add', [
            'make' => 'Honda',
            'model' => 'HR-V',
            'variant' => '1.5 E',
            'vehicle_type' => 'car',
            'engine_cc' => 1498,
            'fuel_type' => 'petrol',
            'transmission' => 'cvt',
        ]);
        $this->assertResponseCode(302);

        $this->post('/service-types/add', [
            'name' => '60,000 km major inspection',
            'category' => 'periodic',
            'interval_km' => 10000,
            'interval_months' => 6,
        ]);
        $this->assertResponseCode(302);

        $this->post('/parts/add', [
            'part_no' => 'AF-HND-17220',
            'name' => 'Honda engine air filter',
            'unit_price' => '62.50',
        ]);
        $this->assertResponseCode(302);

        $this->post('/users/add', [
            'name' => 'New Mechanic',
            'email' => 'mech@servisku.my',
            'role' => 'workshop',
            'workshop_id' => $workshop->id,
            'password' => 'password123',
        ]);
        $this->assertResponseCode(302);

        $staff = TableRegistry::getTableLocator()->get('Users')->find()->where(['email' => 'mech@servisku.my'])->first();
        $this->assertNotNull($staff);
        $this->assertSame('workshop', $staff->role);
        $this->assertSame((int) $workshop->id, (int) $staff->workshop_id);
    }

    public function testWorkshopStaffCreatesServiceRecordWithPartsUpdatesMileageAndCreatesReminder(): void
    {
        $staff = $this->loginAs('faizal@servisku.my');
        $this->enableCsrfToken();

        $vehiclesTable = TableRegistry::getTableLocator()->get('Vehicles');
        $vehicle = $vehiclesTable->find()->where(['plate' => 'VKB 8821'])->firstOrFail();
        $serviceType = TableRegistry::getTableLocator()->get('ServiceTypes')->find()->where(['name' => '30,000 km periodic service'])->firstOrFail();
        $oil = TableRegistry::getTableLocator()->get('Parts')->find()->where(['part_no' => 'EO-0W20-4L'])->firstOrFail();
        $filter = TableRegistry::getTableLocator()->get('Parts')->find()->where(['part_no' => 'OF-HND-15400'])->firstOrFail();

        $this->post('/service-records/add', [
            'vehicle_id' => $vehicle->id,
            'workshop_id' => $staff->workshop_id,
            'service_type_id' => $serviceType->id,
            'invoice_no' => 'INV-2026-12-9999',
            'service_date' => '2026-12-13',
            'mileage' => 40500,
            'technician_name' => 'Faizal',
            'labour_cost' => '90.00',
            'payment_method' => 'card',
            'under_warranty' => '1',
            'auto_reminder' => '1',
            'notes' => 'Routine 40k check completed.',
            'parts' => [
                ['part_id' => $oil->id, 'quantity' => 1, 'unit_price' => '180.00'],
                ['part_id' => $filter->id, 'quantity' => 2, 'unit_price' => '38.00'],
            ],
        ]);

        $srTable = TableRegistry::getTableLocator()->get('ServiceRecords');
        $record = $srTable->find()->where(['invoice_no' => 'INV-2026-12-9999'])->firstOrFail();
        $this->assertRedirect(['controller' => 'ServiceRecords', 'action' => 'view', $record->id]);

        // 90 + (1*180) + (2*38) = 346.00
        $this->assertSame('346.00', number_format((float) $record->total_cost, 2, '.', ''));

        $srpCount = TableRegistry::getTableLocator()->get('ServiceRecordParts')
            ->find()
            ->where(['service_record_id' => $record->id])
            ->count();
        $this->assertSame(2, $srpCount);

        // Vehicle odometer auto-updated
        $this->assertSame(40500, (int) $vehiclesTable->get($vehicle->id)->current_mileage);

        // Auto-created reminder (40500 + 10000 = 50500)
        $rem = TableRegistry::getTableLocator()->get('Reminders')
            ->find()
            ->where(['service_record_id' => $record->id])
            ->first();
        $this->assertNotNull($rem);
        $this->assertSame(50500, (int) $rem->due_mileage);
        $this->assertSame('open', $rem->status);
    }

    public function testPdfExportsAndReminderCompletionWorkCleanly(): void
    {
        $this->loginAs('admin@servisku.my');
        $this->enableCsrfToken();

        $record = TableRegistry::getTableLocator()->get('ServiceRecords')->find()->firstOrFail();
        $reminder = TableRegistry::getTableLocator()->get('Reminders')->find()->where(['status' => 'open'])->firstOrFail();

        $this->get("/service-records/export-pdf/{$record->id}");
        $this->assertResponseOk();
        $this->assertContentType('application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $this->_response->getBody());

        $this->get('/reports/export-pdf');
        $this->assertResponseOk();
        $this->assertContentType('application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $this->_response->getBody());

        $this->post("/reminders/mark-done/{$reminder->id}");
        $this->assertRedirect(['controller' => 'Reminders', 'action' => 'index']);

        $updatedRem = TableRegistry::getTableLocator()->get('Reminders')->get($reminder->id);
        $this->assertSame('done', $updatedRem->status);
        $this->assertNotNull($updatedRem->completed_at);
    }

    public function testFormLoginWorksOnBothLoginRoutesWithEmailAndName(): void
    {
        $this->enableCsrfToken();

        // 1. Login via /login using email
        $this->post('/login', [
            'email' => 'admin@servisku.my',
            'password' => 'password123',
        ]);
        $this->assertRedirect(['controller' => 'Dashboard', 'action' => 'index']);
        $this->assertSession('admin@servisku.my', 'Auth.email');

        // Reset session and login via /users/login using full name
        $this->_session = [];
        $this->enableCsrfToken();
        $this->post('/users/login', [
            'email' => 'Aiman Hakim',
            'password' => 'password123',
        ]);
        $this->assertRedirect(['controller' => 'Dashboard', 'action' => 'index']);
        $this->assertSession('aiman@example.test', 'Auth.email');

        // 3. Invalid password shows error
        $this->_session = [];
        $this->enableCsrfToken();
        $this->post('/login', [
            'email' => 'admin@servisku.my',
            'password' => 'wrongpass',
        ]);
        $this->assertResponseOk();
        $this->assertResponseContains('Invalid email address or password.');
    }
}
