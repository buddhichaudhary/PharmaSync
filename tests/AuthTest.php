<?php
declare(strict_types=1);

namespace PharmaSync\Tests;

use PDO;
use PharmaSync\Auth;
use PharmaSync\Csrf;
use PharmaSync\PharmacyRepository;
use PharmaSync\UserRepository;
use PHPUnit\Framework\TestCase;

/**
 * Tests for FR-01 (login, password hashing), FR-02 (user rules), FR-03 (role and pharmacy access),
 * FR-04 (pharmacies) and the session/CSRF rules of NFR-02.
 * They use an in-memory SQLite database, so MySQL is not needed to run them.
 */
final class AuthTest extends TestCase
{
    private PDO $pdo;
    private UserRepository $users;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec('CREATE TABLE pharmacies (
            pharmacy_id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, address TEXT, phone TEXT,
            is_active INTEGER NOT NULL DEFAULT 1, in_redistribution INTEGER NOT NULL DEFAULT 1)');
        $this->pdo->exec('CREATE TABLE users (
            user_id INTEGER PRIMARY KEY AUTOINCREMENT, pharmacy_id INTEGER NULL, username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL, full_name TEXT NOT NULL, role TEXT NOT NULL, status TEXT NOT NULL DEFAULT \'active\')');
        $this->pdo->exec("INSERT INTO pharmacies (name) VALUES ('Branch A'), ('Branch B')");
        $this->users = new UserRepository($this->pdo);
        $_SESSION = [];
    }

    private function makeUser(string $username = 'sita', string $role = 'cashier', ?int $pharmacy = 1): int
    {
        return $this->users->create([
            'username' => $username, 'password' => 'secret123', 'full_name' => 'Test User',
            'role' => $role, 'pharmacy_id' => $pharmacy,
        ]);
    }

    // ---- FR-01: passwords are stored only as hashes -------------------------------------------------

    public function testPasswordIsStoredAsHashNotPlainText(): void
    {
        $id  = $this->makeUser();
        $row = $this->users->findById($id);

        $this->assertNotSame('secret123', $row['password_hash']);
        $this->assertTrue(password_verify('secret123', $row['password_hash']));
        $this->assertFalse(password_verify('wrong-password', $row['password_hash']));
    }

    public function testNewUsersAreActiveByDefault(): void
    {
        $row = $this->users->findById($this->makeUser());
        $this->assertSame('active', $row['status']);
    }

    // ---- FR-02: user rules --------------------------------------------------------------------------

    public function testDuplicateUsernameIsRejected(): void
    {
        $this->makeUser('ram');
        $errors = $this->users->validate([
            'username' => 'ram', 'password' => 'secret123', 'full_name' => 'Other', 'role' => 'cashier', 'pharmacy_id' => 1,
        ]);
        $this->assertContains('This username is already taken.', $errors);
    }

    public function testEditingAUserMayKeepTheirOwnUsername(): void
    {
        $id = $this->makeUser('ram');
        $errors = $this->users->validate([
            'username' => 'ram', 'password' => '', 'full_name' => 'Ram Updated', 'role' => 'cashier', 'pharmacy_id' => 1,
        ], $id);
        $this->assertSame([], $errors);
    }

    public function testShortPasswordAndInvalidRoleAreRejected(): void
    {
        $errors = $this->users->validate([
            'username' => 'hari', 'password' => 'short', 'full_name' => 'Hari', 'role' => 'superuser', 'pharmacy_id' => 1,
        ]);
        $this->assertContains('Password must be at least 8 characters.', $errors);
        $this->assertContains('Choose a valid role.', $errors);
    }

    public function testPharmacistAndCashierNeedAPharmacy(): void
    {
        $errors = $this->users->validate([
            'username' => 'gita', 'password' => 'secret123', 'full_name' => 'Gita', 'role' => 'pharmacist', 'pharmacy_id' => '',
        ]);
        $this->assertContains('Pharmacist and Cashier must be assigned to a pharmacy.', $errors);
    }

    public function testAdminHasNoPharmacy(): void
    {
        $id  = $this->makeUser('owner', 'admin', 2);
        $row = $this->users->findById($id);
        $this->assertNull($row['pharmacy_id']);
    }

    public function testUsersAreDeactivatedNotDeleted(): void
    {
        $id = $this->makeUser();
        $this->users->setStatus($id, 'inactive');
        $this->assertSame('inactive', $this->users->findById($id)['status']);
        $this->assertCount(1, $this->users->all());   // still in the table (BR-01)
    }

    public function testInvalidStatusIsRefused(): void
    {
        $id = $this->makeUser();
        $this->expectException(\InvalidArgumentException::class);
        $this->users->setStatus($id, 'deleted');
    }

    public function testPasswordCanBeChangedOnEdit(): void
    {
        $id = $this->makeUser();
        $this->users->update($id, [
            'username' => 'sita', 'full_name' => 'Test User', 'role' => 'cashier', 'pharmacy_id' => 1, 'password' => 'newpass456',
        ]);
        $hash = $this->users->findById($id)['password_hash'];
        $this->assertTrue(password_verify('newpass456', $hash));
    }

    public function testEmptyPasswordOnEditKeepsTheOldOne(): void
    {
        $id = $this->makeUser();
        $this->users->update($id, [
            'username' => 'sita', 'full_name' => 'Renamed', 'role' => 'cashier', 'pharmacy_id' => 1, 'password' => '',
        ]);
        $row = $this->users->findById($id);
        $this->assertSame('Renamed', $row['full_name']);
        $this->assertTrue(password_verify('secret123', $row['password_hash']));
    }

    public function testSqlInjectionInUsernameIsHarmless(): void
    {
        $this->makeUser();
        $this->assertNull($this->users->findByUsername("' OR '1'='1"));
        $this->assertCount(1, $this->users->all());
    }

    // ---- FR-03: role and pharmacy access ------------------------------------------------------------

    public function testRoleAllowedChecksTheList(): void
    {
        $this->assertTrue(Auth::roleAllowed('admin', ['admin']));
        $this->assertFalse(Auth::roleAllowed('cashier', ['admin']));
        $this->assertTrue(Auth::roleAllowed('pharmacist', ['admin', 'pharmacist']));
        $this->assertFalse(Auth::roleAllowed(null, ['admin']));
    }

    public function testAdminCanAccessAnyPharmacyOthersOnlyTheirOwn(): void
    {
        $admin      = ['role' => 'admin', 'pharmacy_id' => null];
        $pharmacist = ['role' => 'pharmacist', 'pharmacy_id' => 1];

        $this->assertTrue(Auth::canAccessPharmacy($admin, 1));
        $this->assertTrue(Auth::canAccessPharmacy($admin, 2));
        $this->assertTrue(Auth::canAccessPharmacy($pharmacist, 1));
        $this->assertFalse(Auth::canAccessPharmacy($pharmacist, 2));
    }

    public function testAtLeastOneActiveAdminIsCounted(): void
    {
        $id = $this->makeUser('owner', 'admin', null);
        $this->assertSame(1, $this->users->countActiveAdmins());
        $this->users->setStatus($id, 'inactive');
        $this->assertSame(0, $this->users->countActiveAdmins());
    }

    // ---- NFR-02: session timeout after 30 minutes ----------------------------------------------------

    public function testSessionExpiresAfterThirtyMinutesOfInactivity(): void
    {
        $now = 1_000_000;
        $this->assertFalse(Auth::isExpired($now - 1799, $now, 1800));   // 29 min 59 s: still valid
        $this->assertFalse(Auth::isExpired($now - 1800, $now, 1800));   // exactly 30 min: still valid
        $this->assertTrue(Auth::isExpired($now - 1801, $now, 1800));    // over 30 min: expired
    }

    // ---- NFR-02: CSRF ---------------------------------------------------------------------------------

    public function testCsrfTokenIsAcceptedOnlyWhenItMatches(): void
    {
        $token = Csrf::token();
        $this->assertSame($token, Csrf::token());            // stable within one session
        $this->assertTrue(Csrf::verify($token));
        $this->assertFalse(Csrf::verify('forged-token'));
        $this->assertFalse(Csrf::verify(null));
        $this->assertFalse(Csrf::verify(''));
    }

    public function testCsrfFailsWhenThereIsNoSessionToken(): void
    {
        $_SESSION = [];
        $this->assertFalse(Csrf::verify('anything'));
    }

    // ---- FR-04: pharmacies ----------------------------------------------------------------------------

    public function testPharmacyCanBeAddedAndExcludedFromRedistribution(): void
    {
        $repo = new PharmacyRepository($this->pdo);
        $id = $repo->create(['name' => 'Branch C', 'address' => 'Biratnagar', 'phone' => '021-000000',
                             'is_active' => 1, 'in_redistribution' => 0]);

        $row = $repo->find($id);
        $this->assertSame('Branch C', $row['name']);
        $this->assertSame(0, (int)$row['in_redistribution']);
        $this->assertCount(3, $repo->all());
    }

    public function testPharmacyNameIsRequired(): void
    {
        $repo = new PharmacyRepository($this->pdo);
        $this->assertNotEmpty($repo->validate(['name' => '   ']));
        $this->assertSame([], $repo->validate(['name' => 'Branch D']));
    }

    public function testInactivePharmaciesAreNotListedForNewUsers(): void
    {
        $repo = new PharmacyRepository($this->pdo);
        $repo->update(2, ['name' => 'Branch B', 'address' => '', 'phone' => '', 'is_active' => 0, 'in_redistribution' => 1]);
        $this->assertCount(1, $repo->allActive());
    }
}
