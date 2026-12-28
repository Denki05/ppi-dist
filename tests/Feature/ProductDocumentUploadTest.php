<?php

namespace Tests\Feature;

use App\Entities\Account\Superuser;
use App\Entities\Master\ProductDocument;
use App\Http\Controllers\Superuser\Utility\ProductDocumentController;
use App\Services\DesignDrive\DesignDriveClient;
use App\Services\DesignDrive\DesignDriveException;
use App\Services\DesignDrive\ProductDocumentService;
use App\Services\MenuAccessService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductDocumentUploadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'design_drive.enabled' => true,
        ]);

        DB::purge('sqlite');

        Schema::create('superusers', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('username')->nullable();
            $table->tinyInteger('is_superuser')->default(0);
            $table->string('access_profile')->nullable();
            $table->string('access_addons')->nullable();
            $table->string('division')->nullable();
            $table->string('jabatan')->nullable();
        });

        Schema::create('setting_menu', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('route_name');
            $table->timestamps();
        });

        Schema::create('setting_user_menu', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('menu_id');
            $table->tinyInteger('can_read')->default(0);
            $table->tinyInteger('can_create')->default(0);
            $table->tinyInteger('can_update')->default(0);
            $table->tinyInteger('can_delete')->default(0);
            $table->tinyInteger('can_approve')->default(0);
            $table->tinyInteger('can_print')->default(0);
            $table->timestamps();
            $table->integer('created_by')->nullable();
            $table->integer('updated_by')->nullable();
        });

        Schema::create('log_activities', function (Blueprint $table) {
            $table->increments('id');
            $table->string('subject')->nullable();
            $table->string('url')->nullable();
            $table->string('method')->nullable();
            $table->string('ip')->nullable();
            $table->string('agent')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });

        require_once database_path('migrations/2026_12_21_000001_create_product_documents_table.php');
        (new \CreateProductDocumentsTable)->up();

        DB::table('superusers')->insert([
            'id' => 1,
            'name' => 'Rina',
            'username' => 'rina',
            'is_superuser' => 0,
            'access_profile' => 'Admin Sales',
            'division' => 'Sales',
            'jabatan' => 'Admin Sales',
        ]);

        MenuAccessService::flush();
    }

    protected function tearDown(): void
    {
        MenuAccessService::flush();

        parent::tearDown();
    }

    private function makeUser($id = 1, array $attributes = [])
    {
        $user = new Superuser();

        $defaults = [
            'id' => $id,
            'name' => 'Rina',
            'username' => 'rina',
            'is_superuser' => 1,
            'access_profile' => 'Admin',
            'division' => 'Admin',
            'jabatan' => 'Admin',
        ];

        foreach (array_merge($defaults, $attributes) as $key => $value) {
            $user->setAttribute($key, $value);
        }

        Auth::guard('superuser')->setUser($user);
        Auth::shouldUse('superuser');

        return $user;
    }

    private function pdf($name = 'PL GCF.pdf')
    {
        return UploadedFile::fake()->create($name, 100, 'application/pdf');
    }

    private function createActiveDocument($slotKey = 'pl_gcf', $filename = 'GCF-price_list20261222.pdf')
    {
        return ProductDocument::create([
            'slot_key' => $slotKey,
            'brand' => 'GCF',
            'doc_type' => 'price_list',
            'folder_path' => '01_PRODUCTS/04_PL_GCF',
            'drive_file_id' => '01_PRODUCTS/04_PL_GCF/' . $filename,
            'filename' => $filename,
            'mime' => 'application/pdf',
            'size' => 1024,
            'checksum' => null,
            'version' => 1,
            'is_active' => true,
            'uploaded_by' => 1,
            'notes' => null,
        ]);
    }

    public function testUploadCreatesNewVersionAndDeactivatesPrevious()
    {
        $fake = new FakeDesignDriveClient();
        $fake->uploadCallback = function ($folder, $file) {
            return [
                'success' => true,
                'file_id' => '04_PL_GCF/' . $file->getClientOriginalName(),
                'filename' => $file->getClientOriginalName(),
                'size' => 2048,
                'mime' => 'application/pdf',
                'checksum' => 'sha256:abc',
            ];
        };

        $service = new ProductDocumentService($fake);
        $user = $this->makeUser();

        $first = $service->upload('pl_gcf', $this->pdf('price_list_a.pdf'), $user);
        $second = $service->upload('pl_gcf', $this->pdf('price_list_b.pdf'), $user);

        $this->assertSame(1, $first->version);
        $this->assertSame(2, $second->version);
        $this->assertFalse((bool) $first->fresh()->is_active);
        $this->assertTrue((bool) $second->fresh()->is_active);
        $this->assertSame(1, ProductDocument::slot('pl_gcf')->active()->count());
        $this->assertSame(2, ProductDocument::slot('pl_gcf')->count());
        $this->assertSame(2, DB::table('log_activities')->count());
        $this->assertFalse($fake->uploadCalls[0]['replace']);
    }

    public function testVersionIsAssignedAfterDriveUploadCompletes()
    {
        $fake = new FakeDesignDriveClient();
        $fake->uploadCallback = function () {
            // Simulasikan upload lain yang mencatat versi 1 saat file sedang dikirim ke Drive.
            ProductDocument::create([
                'slot_key' => 'pl_gcf',
                'brand' => 'GCF',
                'doc_type' => 'price_list',
                'folder_path' => '01_PRODUCTS/04_PL_GCF',
                'drive_file_id' => '04_PL_GCF/GCF-price_list20261222.pdf',
                'filename' => 'GCF-price_list20261222.pdf',
                'mime' => 'application/pdf',
                'size' => 1000,
                'checksum' => null,
                'version' => 1,
                'is_active' => true,
                'uploaded_by' => 1,
                'notes' => null,
            ]);

            return [
                'success' => true,
                'file_id' => '04_PL_GCF/PL_GCF.pdf',
                'filename' => 'PL_GCF.pdf',
                'size' => 1000,
                'mime' => 'application/pdf',
                'checksum' => 'sha256:abc',
            ];
        };

        $service = new ProductDocumentService($fake);
        $user = $this->makeUser();
        $document = $service->upload('pl_gcf', $this->pdf('PL GCF.pdf'), $user);

        $this->assertSame(2, $document->version);
        $this->assertSame(1, ProductDocument::slot('pl_gcf')->active()->count());
        $this->assertTrue((bool) ProductDocument::slot('pl_gcf')->where('version', 2)->first()->is_active);
        $this->assertFalse((bool) ProductDocument::slot('pl_gcf')->where('version', 1)->first()->is_active);
    }

    public function testDatabaseFailureAfterDriveUploadReturnsFriendlyRef()
    {
        $fake = new FakeDesignDriveClient();
        $service = new ProductDocumentService($fake);
        $user = $this->makeUser();

        Schema::drop('product_documents');

        try {
            $service->upload('pl_gcf', $this->pdf(), $user);
            $this->fail('Upload seharusnya melempar DesignDriveException saat penyimpanan DB gagal.');
        } catch (DesignDriveException $e) {
            $this->assertSame('DB_SAVE_FAILED', $e->errorCode());
            $this->assertSame(500, $e->httpStatus());
            $this->assertStringContainsString('Hubungi IT dengan kode', $e->getMessage());
        }

        $this->assertCount(1, $fake->uploadCalls);
    }

    public function testStatusKeepsDatabaseActiveDocumentWhenDriveFails()
    {
        $this->createActiveDocument();

        $fake = new FakeDesignDriveClient();
        $fake->errors['01_PRODUCTS/04_PL_GCF'] = 'DRIVE_TIMEOUT';

        $service = new ProductDocumentService($fake);
        $slots = $service->status();

        $this->assertTrue($service->driveError());
        $this->assertCount(8, $slots);

        $pl = $this->slotByKey($slots, 'pl_gcf');
        $this->assertTrue($pl['has_file']);
        $this->assertSame('GCF-price_list20261222.pdf', $pl['document']['filename']);
        $this->assertTrue($pl['drive_error']);
        $this->assertSame([], $pl['drive_files']);

        $senses = $this->slotByKey($slots, 'pl_senses');
        $this->assertFalse($senses['drive_error']);
    }

    public function testStatusSyncsLatestPriceListAndProductListSeparately()
    {
        $fake = new FakeDesignDriveClient();
        $fake->listings['01_PRODUCTS/04_PL_GCF'] = [
            ['name' => 'GCF-price_list20261221.pdf', 'size' => 1000],
            ['name' => 'GCF-price_list20261222.pdf', 'size' => 2000],
            ['name' => 'GCF-product_list20261222.pdf', 'size' => 3000],
            ['name' => 'GCF-product_list20261221.pdf', 'size' => 4000],
        ];

        $service = new ProductDocumentService($fake);
        $this->makeUser();
        $slots = $service->status();

        $pl = $this->slotByKey($slots, 'pl_gcf');
        $pd = $this->slotByKey($slots, 'pd_gcf');

        $this->assertFalse($service->driveError());
        $this->assertSame('GCF-price_list20261222.pdf', $pl['document']['filename']);
        $this->assertSame(1, $pl['versions']);
        $this->assertCount(2, $pl['drive_files']);
        $this->assertSame('GCF-product_list20261222.pdf', $pd['document']['filename']);
        $this->assertSame(1, $pd['versions']);
        $this->assertCount(2, $pd['drive_files']);
    }

    public function testControllerEnforcesUtilityMenuPermissions()
    {
        $fake = new FakeDesignDriveClient();
        $this->app->instance(DesignDriveClient::class, $fake);
        $service = new ProductDocumentService($fake);
        $controller = new ProductDocumentTestController($service);

        DB::table('setting_menu')->insert([
            ['id' => 1, 'route_name' => 'superuser.master.product'],
            ['id' => 2, 'route_name' => 'superuser.utility.product_document'],
        ]);

        // Supervisor tetap boleh walaupun tidak punya baris setting_user_menu.
        $this->makeUser(1);
        $response = $controller->status();
        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->getData(true)['can_upload']);

        // Stefani: hanya punya menu Master Product, tidak boleh membuka menu Utilitas.
        DB::table('superusers')->insert([
            'id' => 31, 'name' => 'Stefani', 'username' => 'stefani',
            'is_superuser' => 0, 'access_profile' => null,
            'division' => 'Finance', 'jabatan' => null,
        ]);
        DB::table('setting_user_menu')->insert([
            'user_id' => 31, 'menu_id' => 1,
            'can_read' => 1, 'can_create' => 1, 'can_update' => 1,
        ]);
        MenuAccessService::flush();

        $this->makeUser(31, [
            'username' => 'stefani', 'access_profile' => null,
            'division' => 'Finance', 'jabatan' => null, 'is_superuser' => 0,
        ]);
        $this->assertSame(403, $controller->status()->getStatusCode());
        $this->assertSame(403, $controller->upload(Request::create('/upload', 'POST'))->getStatusCode());

        // Menu hanya read: boleh lihat, tidak boleh upload.
        DB::table('superusers')->insert([
            'id' => 2, 'name' => 'Admin Sales', 'username' => 'adminsales',
            'is_superuser' => 0, 'access_profile' => 'Admin Sales',
            'division' => 'Sales', 'jabatan' => 'Admin Sales',
        ]);
        DB::table('setting_user_menu')->insert([
            'user_id' => 2, 'menu_id' => 2,
            'can_read' => 1, 'can_create' => 0, 'can_update' => 0,
        ]);
        MenuAccessService::flush();

        $this->makeUser(2, ['access_profile' => 'Admin Sales', 'jabatan' => 'Admin Sales', 'is_superuser' => 0]);
        $response = $controller->status();
        $this->assertSame(200, $response->getStatusCode());
        $this->assertFalse($response->getData(true)['can_upload']);
        $this->assertSame(403, $controller->upload(Request::create('/upload', 'POST'))->getStatusCode());

        // Menu create/update tetapi can_read=0 tetap ditolak (termasuk upload).
        DB::table('superusers')->insert([
            'id' => 3, 'name' => 'Tanpa Baca', 'username' => 'tanpabaca',
            'is_superuser' => 0, 'access_profile' => 'Admin Sales',
            'division' => 'Sales', 'jabatan' => 'Admin Sales',
        ]);
        DB::table('setting_user_menu')->insert([
            'user_id' => 3, 'menu_id' => 2,
            'can_read' => 0, 'can_create' => 1, 'can_update' => 1,
        ]);
        MenuAccessService::flush();

        $this->makeUser(3, ['access_profile' => 'Admin Sales', 'jabatan' => 'Admin Sales', 'is_superuser' => 0]);
        $this->assertSame(403, $controller->status()->getStatusCode());
        $this->assertSame(403, $controller->upload(Request::create('/upload', 'POST'))->getStatusCode());

        // Profil apa pun boleh selama diberi menu Utilitas lewat setting_user_menu.
        DB::table('superusers')->insert([
            'id' => 4, 'name' => 'Sales', 'username' => 'sales',
            'is_superuser' => 0, 'access_profile' => 'Sales',
            'division' => 'Sales', 'jabatan' => 'Sales',
        ]);
        DB::table('setting_user_menu')->insert([
            'user_id' => 4, 'menu_id' => 2,
            'can_read' => 1, 'can_create' => 1, 'can_update' => 1,
        ]);
        MenuAccessService::flush();

        $this->makeUser(4, ['access_profile' => 'Sales', 'jabatan' => 'Sales', 'is_superuser' => 0]);
        $response = $controller->status();
        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->getData(true)['can_upload']);
    }

    public function testAddonGrantsUtilityMenuWithoutMasterProductAccess()
    {
        DB::table('setting_menu')->insert([
            ['id' => 1, 'route_name' => 'superuser.master.product'],
            ['id' => 2, 'route_name' => 'superuser.utility.product_document'],
        ]);

        DB::table('superusers')->insert([
            [
                'id' => 31, 'name' => 'Stefani', 'username' => 'stefani',
                'is_superuser' => 0, 'access_profile' => null,
                'access_addons' => null, 'division' => 'Finance', 'jabatan' => null,
            ],
            [
                'id' => 33, 'name' => 'Putri', 'username' => 'putri',
                'is_superuser' => 0, 'access_profile' => 'Admin',
                'access_addons' => '[]', 'division' => 'Admin', 'jabatan' => 'Admin Sales',
            ],
            [
                'id' => 40, 'name' => 'Sales Addon', 'username' => 'salesaddon',
                'is_superuser' => 0, 'access_profile' => 'Sales',
                'access_addons' => json_encode(['dokumen_produk_plpd']),
                'division' => 'Sales', 'jabatan' => 'Sales',
            ],
        ]);

        $stefani = DB::table('superusers')->where('id', 31)->first();
        $putri = DB::table('superusers')->where('id', 33)->first();
        $addonUser = DB::table('superusers')->where('id', 40)->first();

        MenuAccessService::sync($stefani, true);
        MenuAccessService::sync($putri, true);
        MenuAccessService::sync($addonUser, true);
        MenuAccessService::flush();

        $of = function ($userId) {
            return DB::table('setting_user_menu')
                ->where('user_id', $userId)
                ->pluck('menu_id')
                ->all();
        };

        // Stefani belum diberi akses dokumen produk (opsi a).
        $this->assertSame([], $of(31));

        // Putri (profil Admin) tetap mendapat menu baru tanpa mengubah profil.
        $this->assertContains(2, $of(33));
        $this->assertContains(1, $of(33));
        $putriRow = DB::table('setting_user_menu')
            ->where('user_id', 33)
            ->where('menu_id', 2)
            ->first();
        $this->assertSame(1, (int) $putriRow->can_read);
        $this->assertSame(1, (int) $putriRow->can_create);
        $this->assertSame(1, (int) $putriRow->can_update);

        // Add-on memberi menu Utilitas saja, bukan menu Master Product.
        $this->assertContains(2, $of(40));
        $this->assertNotContains(1, $of(40));
        $this->assertTrue(MenuAccessService::canSeeRoute($addonUser, 'superuser.utility.product_document'));
        $this->assertFalse(MenuAccessService::canSeeRoute($addonUser, 'superuser.master.product'));

        $fake = new FakeDesignDriveClient();
        $controller = new ProductDocumentTestController(new ProductDocumentService($fake));
        $this->makeUser(40, [
            'username' => 'salesaddon', 'access_profile' => 'Sales',
            'division' => 'Sales', 'jabatan' => 'Sales', 'is_superuser' => 0,
        ]);
        $response = $controller->status();
        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->getData(true)['can_upload']);
    }

    public function testUtilityMenuMigrationSyncsNewMenuForEligibleUsersOnly()
    {
        DB::table('superusers')->insert([
            [
                'id' => 31, 'name' => 'Stefani', 'username' => 'stefani',
                'is_superuser' => 0, 'access_profile' => null,
                'access_addons' => null, 'division' => 'Finance', 'jabatan' => null,
            ],
            [
                'id' => 33, 'name' => 'Putri', 'username' => 'putri',
                'is_superuser' => 0, 'access_profile' => 'Admin',
                'access_addons' => '[]', 'division' => 'Admin', 'jabatan' => 'Admin Sales',
            ],
        ]);

        require_once database_path('migrations/2026_12_23_000001_add_product_document_to_setting_menu.php');
        $migration = new \AddProductDocumentToSettingMenu();
        $migration->up();
        $migration->up();

        $menu = DB::table('setting_menu')
            ->where('route_name', 'superuser.utility.product_document')
            ->first();
        $this->assertNotNull($menu);
        $this->assertSame('Utility - Dokumen PL / PD', $menu->name);

        $rows = DB::table('setting_user_menu')
            ->where('menu_id', $menu->id)
            ->get()
            ->keyBy('user_id');

        $this->assertCount(1, $rows);
        $this->assertTrue(isset($rows[33]));
        $this->assertSame(1, (int) $rows[33]->can_read);
        $this->assertSame(1, (int) $rows[33]->can_create);
        $this->assertSame(1, (int) $rows[33]->can_update);

        // Profil dan add-on user tidak diubah.
        $this->assertSame('Admin', DB::table('superusers')->where('id', 33)->value('access_profile'));
        $this->assertSame('[]', DB::table('superusers')->where('id', 33)->value('access_addons'));
        $this->assertNull(DB::table('superusers')->where('id', 31)->value('access_profile'));
        $this->assertNull(DB::table('superusers')->where('id', 31)->value('access_addons'));
    }

    public function testControllerMapsDriveErrorsToHttpStatusAndIndonesianMessage()
    {
        $fake = new FakeDesignDriveClient();
        $fake->uploadCallback = function () {
            throw new DesignDriveException('Folder not found', 'FOLDER_NOT_FOUND', 404);
        };

        $service = new ProductDocumentService($fake);
        $controller = new ProductDocumentTestController($service);
        $this->makeUser();

        $request = Request::create('/upload', 'POST', ['slot_key' => 'pl_gcf'], [], ['file' => $this->pdf()]);
        $response = $controller->upload($request);
        $payload = $response->getData(true);

        $this->assertSame(404, $response->getStatusCode());
        $this->assertFalse($payload['success']);
        $this->assertSame('FOLDER_NOT_FOUND', $payload['code']);
        $this->assertStringContainsString('Folder tujuan tidak ditemukan di Design Drive.', $payload['message']);
        $this->assertStringContainsString('Ref:', $payload['message']);

        $fake->uploadCallback = function () {
            throw new DesignDriveException('timeout', 'DRIVE_TIMEOUT', 502);
        };

        $request = Request::create('/upload', 'POST', ['slot_key' => 'pl_gcf'], [], ['file' => $this->pdf()]);
        $response = $controller->upload($request);

        $this->assertSame(502, $response->getStatusCode());
        $this->assertStringContainsString('Design Drive tidak merespons.', $response->getData(true)['message']);
    }

    public function testDownloadSanitizesFilenameHeader()
    {
        $doc = $this->createActiveDocument();
        $doc->filename = 'bad"name.pdf';
        $doc->drive_file_id = '01_PRODUCTS/04_PL_GCF/bad_name.pdf';
        $doc->save();

        $fake = new FakeDesignDriveClient();
        $this->app->instance(DesignDriveClient::class, $fake);
        $service = new ProductDocumentService($fake);
        $controller = new ProductDocumentTestController($service);
        $this->makeUser();

        $response = $controller->download(Request::create('/download', 'GET'), $doc->id);
        $disposition = $response->headers->get('Content-Disposition');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('filename="badname.pdf"', $disposition);
        $this->assertStringContainsString("filename*=UTF-8''bad%22name.pdf", $disposition);
    }

    private function slotByKey(array $slots, $key)
    {
        foreach ($slots as $slot) {
            if ($slot['slot_key'] === $key) {
                return $slot;
            }
        }

        $this->fail('Slot ' . $key . ' tidak ditemukan.');
    }
}

class ProductDocumentTestController extends ProductDocumentController
{
    public function __construct(ProductDocumentService $service)
    {
        $this->service = $service;
        $this->route = 'superuser.utility.product_document';
    }
}

class FakeDesignDriveClient extends DesignDriveClient
{
    public $uploadCalls = [];

    public $uploadCallback;

    public $listings = [];

    public $errors = [];

    public $fetchedPaths = [];

    public function upload($folderPath, UploadedFile $file, $replace, $uploadedBy)
    {
        $this->uploadCalls[] = [
            'folder' => $folderPath,
            'name' => $file->getClientOriginalName(),
            'replace' => $replace,
            'uploaded_by' => $uploadedBy,
        ];

        if (is_callable($this->uploadCallback)) {
            return call_user_func($this->uploadCallback, $folderPath, $file, $replace, $uploadedBy);
        }

        $base = preg_replace('/[^A-Za-z0-9_\-]+/', '_', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));

        return [
            'success' => true,
            'file_id' => '04_PL_GCF/' . $base . '.pdf',
            'path' => '04_PL_GCF',
            'filename' => $base . '.pdf',
            'size' => 1024,
            'mime' => 'application/pdf',
            'checksum' => 'sha256:abc',
        ];
    }

    public function listFilesMany(array $folders)
    {
        $files = [];
        $errors = [];

        foreach ($folders as $folder) {
            $files[$folder] = isset($this->listings[$folder]) ? $this->listings[$folder] : [];

            if (isset($this->errors[$folder])) {
                $errors[$folder] = $this->errors[$folder];
            }
        }

        return ['files' => $files, 'errors' => $errors];
    }

    public function fetch($path)
    {
        $this->fetchedPaths[] = $path;

        return ['body' => '%PDF-1.4', 'mime' => 'application/pdf'];
    }
}
