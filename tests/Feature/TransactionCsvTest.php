<?php

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\UploadedFile;

test('guests cannot access csv export or import routes', function () {
    $this->get('/transactions/export')->assertRedirect('/login');
    $this->post('/transactions/import')->assertRedirect('/login');
});

test('csv export streams filtered user transactions with exact headers, minor unit formatting, and formula injection protection', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $food = Category::factory()->expense()->create(['name' => 'Élelmiszer']);
    $salary = Category::factory()->income()->create(['name' => 'Fizetés']);

    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 125050,
        'date' => '2026-12-05',
        'description' => '=CMD|calc',
    ]);

    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 500000,
        'date' => '2026-12-06',
        'description' => '@SUM(A1:A2)',
    ]);

    // Excluded by date_from/date_to filter
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 999900,
        'date' => '2026-11-20',
        'description' => 'Előző hónap',
    ]);

    // Excluded by type/category filter
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $salary->id,
        'type' => TransactionType::Income,
        'amount_minor' => 40000000,
        'date' => '2026-12-01',
        'description' => '+400000',
    ]);

    // Excluded by ownership
    Transaction::factory()->create([
        'user_id' => $otherUser->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 777700,
        'date' => '2026-12-05',
        'description' => 'Másik felhasználó',
    ]);

    $response = $this->actingAs($user)
        ->get("/transactions/export?date_from=2026-12-01&date_to=2026-12-31&type=expense&category_id={$food->id}");

    $response->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $contentDisposition = (string) $response->headers->get('content-disposition');
    expect($contentDisposition)->toContain('attachment;')
        ->toContain('.csv');

    $csvContent = $response->streamedContent();
    $lines = array_values(array_filter(
        explode("\n", str_replace("\r\n", "\n", trim($csvContent))),
        static fn (string $line): bool => $line !== '',
    ));

    expect($lines)->toHaveCount(3)
        ->and($lines[0])->toBe('date,type,category,amount,description')
        ->and($lines[1])->toBe('2026-12-06,expense,Élelmiszer,5000.00,\'@SUM(A1:A2)')
        ->and($lines[2])->toBe('2026-12-05,expense,Élelmiszer,1250.50,\'=CMD|calc')
        ->and($csvContent)->not->toContain('Előző hónap')
        ->and($csvContent)->not->toContain('Másik felhasználó')
        ->and($csvContent)->not->toContain('400000.00');
});

test('csv import validates and saves all rows atomically with exact minor units', function () {
    $user = User::factory()->create();
    $food = Category::factory()->expense()->create(['user_id' => null, 'name' => 'Élelmiszer']);
    $ownIncome = Category::factory()->income()->forUser($user)->create(['name' => 'Bónusz']);

    $csv = "\xEF\xBB\xBF".implode("\n", [
        'date,type,category,amount,description',
        '2026-12-01,expense,élelmiszer,1250.50,Ebéd',
        '2026-12-02,income,Bónusz,"19,99",',
        '2026-12-03,expense,Élelmiszer,5000,Bevásárlás',
    ]);

    $file = UploadedFile::fake()->createWithContent('transactions.csv', $csv);

    $this->actingAs($user)
        ->from('/transactions')
        ->post('/transactions/import', ['file' => $file])
        ->assertRedirect('/transactions')
        ->assertSessionHas('success');

    $this->assertDatabaseCount('transactions', 3);

    $transactions = Transaction::where('user_id', $user->id)
        ->orderBy('date')
        ->get();

    expect($transactions[0]->amount_minor)->toBe(125050)
        ->and($transactions[0]->category_id)->toBe($food->id)
        ->and($transactions[0]->description)->toBe('Ebéd')
        ->and($transactions[1]->amount_minor)->toBe(1999)
        ->and($transactions[1]->category_id)->toBe($ownIncome->id)
        ->and($transactions[1]->description)->toBeNull()
        ->and($transactions[2]->amount_minor)->toBe(500000);
});

test('csv import rolls back all rows and returns line-numbered validation errors when any row fails', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    Category::factory()->expense()->create(['user_id' => null, 'name' => 'Élelmiszer']);
    Category::factory()->income()->create(['user_id' => null, 'name' => 'Fizetés']);
    Category::factory()->expense()->forUser($otherUser)->create(['name' => 'Titkos']);

    $badCsv = implode("\n", [
        'date,type,category,amount,description',
        '2026-12-01,expense,Élelmiszer,1500.00,Érvényes első sor',
        '2026-13-40,expense,Élelmiszer,1000.00,Hibás dátum',
        '2026-12-02,expense,Fizetés,1000.00,Típus eltérés',
        '2026-12-03,expense,Titkos,0,Másik felhasználó kategóriája és nulla összeg',
    ]);

    $file = UploadedFile::fake()->createWithContent('bad.csv', $badCsv);

    $response = $this->actingAs($user)
        ->from('/transactions')
        ->post('/transactions/import', ['file' => $file]);

    $response->assertRedirect('/transactions')
        ->assertSessionHasErrors(['file', 'rows']);

    $errors = session('errors');
    $rowMessages = $errors->get('rows');

    expect($rowMessages)->toHaveCount(3)
        ->and($rowMessages[0])->toContain('3. sor:')
        ->and($rowMessages[1])->toContain('4. sor:')
        ->and($rowMessages[2])->toContain('5. sor:');

    // Complete rollback: not even the valid first row was persisted
    $this->assertDatabaseCount('transactions', 0);
});

test('csv import rejects malformed headers', function () {
    $user = User::factory()->create();

    $file = UploadedFile::fake()->createWithContent(
        'wrong-header.csv',
        "datum,tipus,kategoria,osszeg\n2026-12-01,expense,Élelmiszer,1000",
    );

    $this->actingAs($user)
        ->from('/transactions')
        ->post('/transactions/import', ['file' => $file])
        ->assertRedirect('/transactions')
        ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('transactions', 0);
});
