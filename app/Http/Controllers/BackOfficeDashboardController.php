<?php

namespace App\Http\Controllers;

use App\Enums\BackOfficeRole;
use App\Models\TableSession;
use App\Models\User;
use App\Services\Reports\SalesReportPeriod;
use App\Support\ShopDashboard;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BackOfficeDashboardController extends Controller
{
    public function employee(): View
    {
        $rounds = TableSession::query()->forTables()->open()
            ->select(['id', 'table_id', 'opened_at', 'closed_at'])
            ->with('table:id,name')->withExists('payment')->get()
            ->sortBy('table.name', SORT_NATURAL | SORT_FLAG_CASE);

        return view('back-office.dashboard', ['rounds' => $rounds]);
    }

    public function shop(Request $request, ShopDashboard $dashboard): View
    {
        $period = $request->query('period') === 'yesterday' ? 'yesterday' : 'today';
        $today = CarbonImmutable::today(SalesReportPeriod::TIMEZONE);
        $date = $period === 'today' ? $today : $today->subDay();
        $day = $date->toDateString();

        return view('back-office.workspace', [
            'role' => BackOfficeRole::Shop,
            'period' => $period,
            'date' => $date,
            'dashboard' => $dashboard->snapshot(new SalesReportPeriod($day, $day)),
        ]);
    }

    public function admin(Request $request): View
    {
        $roles = BackOfficeRole::cases();
        $filter = $request->query('account');
        $selected = is_string($filter) ? BackOfficeRole::tryFrom($filter) : null;

        $accounts = User::query()->whereIn('back_office_role', array_column($roles, 'value'));
        $counts = (clone $accounts)->selectRaw('back_office_role, count(*) as total')
            ->groupBy('back_office_role')->get()
            ->mapWithKeys(fn (User $user) => [$user->back_office_role->value => (int) $user->total]);

        $recentAccounts = (clone $accounts)
            ->when($selected, fn ($query) => $query->where('back_office_role', $selected->value))
            ->latest()->orderByDesc('id')->limit(6)
            ->get(['id', 'name', 'email', 'back_office_role', 'created_at']);

        $today = CarbonImmutable::today('Asia/Bangkok');
        $firstDay = $today->subDays(6);
        $activity = [];

        for ($day = $firstDay; $day <= $today; $day = $day->addDay()) {
            $activity[$day->toDateString()] = ['label' => $day->locale('th')->translatedFormat('j M'), 'value' => 0];
        }

        $createdRecently = $accounts->createdInLastSevenDays($today);
        foreach ($createdRecently->select('created_at')->cursor() as $account) {
            $day = $account->created_at->tz('Asia/Bangkok')->toDateString();
            $activity[$day]['value']++;
        }

        return view('back-office.workspace', [
            'role' => BackOfficeRole::Admin,
            'roles' => $roles,
            'counts' => $counts,
            'selected' => $selected,
            'recentAccounts' => $recentAccounts,
            'activity' => array_values($activity),
        ]);
    }
}
