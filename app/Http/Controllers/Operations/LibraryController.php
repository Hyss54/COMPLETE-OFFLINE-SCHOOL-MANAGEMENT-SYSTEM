<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\BookBorrowing;
use App\Models\BookCopy;
use App\Models\LibraryBook;
use App\Models\LibraryCategory;
use App\Models\LibraryFine;
use App\Models\Staff;
use App\Models\Student;
use App\Services\Operations\LibraryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class LibraryController extends Controller
{
    public function __construct(private readonly LibraryService $library) {}

    public function index(Request $request): View
    {
        $query = LibraryBook::with(['category', 'copies']);
        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('author', 'like', "%{$search}%")
                ->orWhere('isbn', 'like', "%{$search}%"));
        }

        return view('operations.library.index', [
            'books' => $query->orderBy('title')->paginate(15)->withQueryString(),
            'categories' => LibraryCategory::orderBy('name')->get(),
            'availableCopies' => BookCopy::with('book')->where('status', 'available')->orderBy('accession_no')->get(),
            'activeBorrowings' => BookBorrowing::with(['copy.book'])->whereIn('status', ['borrowed', 'overdue'])->latest('borrowed_at')->get(),
            'fines' => LibraryFine::with(['borrowing.copy.book'])->latest()->get(),
            'students' => Student::where('status', 'active')->orderBy('surname')->get(),
            'staffList' => Staff::where('employment_status', 'active')->orderBy('surname')->get(),
        ]);
    }

    public function storeBook(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'library_category_id' => ['required', 'integer', 'exists:library_categories,id'],
            'isbn' => ['nullable', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:200'],
            'author' => ['required', 'string', 'max:150'],
            'publisher' => ['nullable', 'string', 'max:150'],
            'publication_year' => ['nullable', 'integer', 'min:1900', 'max:2035'],
            'total_copies' => ['required', 'integer', 'min:1', 'max:500'],
            'shelf_location' => ['nullable', 'string', 'max:50'],
        ]);

        $this->library->registerBook($validated);
        return back()->with('success', 'Book and individual copies registered in library catalog.');
    }

    public function checkout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_copy_id' => ['required', 'integer', 'exists:book_copies,id'],
            'borrower_type' => ['required', 'in:student,staff'],
            'borrower_id' => ['required', 'integer'],
            'due_date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        try {
            $copy = BookCopy::findOrFail($validated['book_copy_id']);
            $this->library->checkoutCopy($copy, $validated['borrower_type'], (int) $validated['borrower_id'], $validated['due_date']);
            return back()->with('success', "Copy {$copy->accession_no} issued.");
        } catch (Throwable $e) {
            return back()->withErrors(['library' => $e->getMessage()]);
        }
    }

    public function returnBook(Request $request, BookBorrowing $borrowing): RedirectResponse
    {
        $validated = $request->validate([
            'condition_on_return' => ['required', 'in:good,damaged,lost'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->library->returnCopy($borrowing, $validated['condition_on_return'], $validated['remarks'] ?? null);
            return back()->with('success', 'Book return processed.');
        } catch (Throwable $e) {
            return back()->withErrors(['library' => $e->getMessage()]);
        }
    }

    public function payFine(LibraryFine $fine): RedirectResponse
    {
        $fine->update([
            'paid_amount' => $fine->amount,
            'status' => 'paid',
            'collected_by' => Auth::id(),
        ]);

        return back()->with('success', 'Library fine marked as paid.');
    }

    public function myBorrowings(): View
    {
        $student = Auth::user()->studentProfile;
        $borrowings = $student
            ? BookBorrowing::with(['copy.book', 'bookReturn', 'fines'])
                ->where('borrower_type', 'student')
                ->where('borrower_id', $student->id)
                ->latest('borrowed_at')
                ->get()
            : collect();

        return view('operations.library.my-borrowings', compact('borrowings', 'student'));
    }
}
