<?php

namespace App\Services\Operations;

use App\Models\BookBorrowing;
use App\Models\BookCopy;
use App\Models\BookReturn;
use App\Models\LibraryBook;
use App\Models\LibraryFine;
use App\Services\Security\AuditService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LibraryService
{
    public function __construct(private readonly AuditService $audit) {}

    public function registerBook(array $data): LibraryBook
    {
        return DB::transaction(function () use ($data) {
            $qty = max(1, (int) $data['total_copies']);
            $book = LibraryBook::create([
                'library_category_id' => $data['library_category_id'],
                'isbn' => $data['isbn'] ?? null,
                'title' => $data['title'],
                'author' => $data['author'],
                'publisher' => $data['publisher'] ?? null,
                'publication_year' => $data['publication_year'] ?? null,
                'total_copies' => $qty,
                'available_copies' => $qty,
                'shelf_location' => $data['shelf_location'] ?? null,
            ]);

            for ($i = 1; $i <= $qty; $i++) {
                BookCopy::create([
                    'library_book_id' => $book->id,
                    'accession_no' => sprintf('LIB-%04d-%02d', $book->id, $i),
                    'status' => 'available',
                ]);
            }

            $this->audit->log('library', 'register_book', "Registered '{$book->title}' ({$qty} copies)", $book);
            return $book;
        });
    }

    public function checkoutCopy(BookCopy $copy, string $borrowerType, int $borrowerId, string $dueDate): BookBorrowing
    {
        return DB::transaction(function () use ($copy, $borrowerType, $borrowerId, $dueDate) {
            /** @var BookCopy $locked */
            $locked = BookCopy::whereKey($copy->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'available') {
                throw new RuntimeException("Book copy {$locked->accession_no} is currently {$locked->status} and cannot be borrowed.");
            }

            $borrowing = BookBorrowing::create([
                'book_copy_id' => $locked->id,
                'borrower_type' => $borrowerType,
                'borrower_id' => $borrowerId,
                'borrowed_at' => now(),
                'due_date' => $dueDate,
                'issued_by' => Auth::id(),
                'status' => 'borrowed',
            ]);

            $locked->update(['status' => 'borrowed']);
            $book = LibraryBook::whereKey($locked->library_book_id)->lockForUpdate()->firstOrFail();
            $book->update(['available_copies' => max(0, $book->available_copies - 1)]);

            $this->audit->log('library', 'checkout', "Checked out {$locked->accession_no} to {$borrowerType} #{$borrowerId}", $borrowing);
            return $borrowing;
        });
    }

    public function returnCopy(BookBorrowing $borrowing, string $condition = 'good', ?string $remarks = null, float $finePerDay = 2.00): BookReturn
    {
        return DB::transaction(function () use ($borrowing, $condition, $remarks, $finePerDay) {
            /** @var BookBorrowing $locked */
            $locked = BookBorrowing::whereKey($borrowing->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'returned') {
                throw new RuntimeException('This borrowing record has already been returned.');
            }

            $return = BookReturn::create([
                'book_borrowing_id' => $locked->id,
                'returned_at' => now(),
                'condition_on_return' => $condition,
                'received_by' => Auth::id(),
                'remarks' => $remarks,
            ]);

            $locked->update(['status' => $condition === 'lost' ? 'lost' : 'returned']);

            $copy = BookCopy::whereKey($locked->book_copy_id)->lockForUpdate()->firstOrFail();
            $copy->update(['status' => $condition === 'good' ? 'available' : $condition]);

            if ($condition === 'good') {
                $book = LibraryBook::whereKey($copy->library_book_id)->lockForUpdate()->firstOrFail();
                $book->update(['available_copies' => min($book->total_copies, $book->available_copies + 1)]);
            }

            $daysOverdue = max(0, Carbon::parse($locked->due_date)->startOfDay()->diffInDays(now()->startOfDay(), false));
            if ($daysOverdue > 0) {
                LibraryFine::create([
                    'book_borrowing_id' => $locked->id,
                    'amount' => round($daysOverdue * $finePerDay, 2),
                    'paid_amount' => 0.00,
                    'status' => 'unpaid',
                ]);
            }

            $this->audit->log('library', 'return', "Returned copy {$copy->accession_no} ({$condition})", $return);
            return $return;
        });
    }
}
