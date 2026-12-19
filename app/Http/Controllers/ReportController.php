<?php

namespace App\Http\Controllers;

use App\Models\CampusReport;
use App\Models\User;
use App\Support\ReportPhotoStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends AuthenticatedPageController implements HasMiddleware
{
    private readonly ReportPhotoStorage $photos;

    public function __construct(ReportPhotoStorage $photos)
    {
        $this->photos = $photos;
    }

    /** @return list<string> */
    #[\Override]
    public static function middleware(): array
    {
        return ['auth'];
    }

    /** @return array{isStaff: bool} */
    #[\Override]
    protected function viewData(User $user): array
    {
        return ['isStaff' => $user->isStaff()];
    }

    #[\Override]
    protected function viewName(): string
    {
        return 'reports.index';
    }

    public function create(): View
    {
        Gate::authorize('create', CampusReport::class);

        return view('reports.form', ['report' => null]);
    }

    public function show(CampusReport $report): View
    {
        Gate::authorize('view', $report);

        return view('reports.show', compact('report'));
    }

    public function edit(CampusReport $report): View
    {
        Gate::authorize('update', $report);

        return view('reports.form', compact('report'));
    }

    public function destroy(CampusReport $report): RedirectResponse
    {
        Gate::authorize('delete', $report);

        if (! $report->withdraw()) {
            return redirect()->route('reports.show', $report)
                ->with('notice', 'Bildirim güncellendiği için geri çekilemedi.');
        }

        return redirect()->route('reports.index')->with('notice', 'Bildirim geri çekildi.');
    }

    public function photo(CampusReport $report): StreamedResponse
    {
        Gate::authorize('view', $report);
        abort_if($report->photo_path === null, 404);

        return $this->photos->response($report->photo_path);
    }
}
